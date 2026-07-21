import os
import uvicorn
import numpy as np
import warnings
# Compatibility shim: some third-party libs check for `np.object` which previously
# emitted FutureWarnings in recent NumPy versions. Quietly ensure the attribute
# exists without polluting logs by suppressing NumPy-specific FutureWarnings.
with warnings.catch_warnings():
    # Use a raw string for the regex to avoid "invalid escape sequence" SyntaxWarning
    warnings.filterwarnings("ignore", category=FutureWarning, message=r".*np\.object.*")
    try:
        if not hasattr(np, 'object'):
            # prefer the numpy scalar alias if available
            if hasattr(np, 'object_'):
                np.object = np.object_
            else:
                np.object = object
    except Exception:
        np.object = object
from fastapi import FastAPI, BackgroundTasks, Header, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from typing import List, Optional, Dict, Any
import json
import re
import pymysql
from services import db as db
import subprocess
import threading
import uuid
import os
try:
    import torch
except Exception:
    torch = None
from functools import lru_cache
from datetime import datetime
import logging
import threading
import time
try:
    from annoy import AnnoyIndex  # type: ignore[reportMissingImports]
except Exception:
    AnnoyIndex = None
_ann_index = None
_ann_ids: List[int] = []
_ann_dim = 512
_reranker = None
_enable_reranker = os.environ.get("ENABLE_RERANKER", "0") == "1"
_use_ann = os.environ.get("USE_ANN", "0") == "1"
logging.basicConfig(level=logging.INFO)

# Load credentials.env from project root into os.environ for local dev if keys are not already set.
# This ensures services started via the provided batch scripts can access GEMINI_API_KEY, etc.
def _load_credentials_env_into_os():
    try:
        root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
        env_path = os.path.join(root, 'credentials.env')
        if os.path.isfile(env_path):
            with open(env_path, 'r', encoding='utf-8') as f:
                for line in f:
                    s = line.strip()
                    if not s or s.startswith('#') or '=' not in s:
                        continue
                    k, v = s.split('=', 1)
                    k = k.strip()
                    v = v.strip().strip('"').strip("'")
                    if k and os.environ.get(k) is None:
                        os.environ[k] = v
            logging.info('Loaded credentials.env into process environment for local dev')
    except Exception as e:
        logging.warning(f'Failed to load credentials.env into environment: {e}')

_load_credentials_env_into_os()

from contextlib import asynccontextmanager
from datetime import timezone

@asynccontextmanager
async def lifespan(app):
    """Lifespan context: run startup tasks (GPU logging, optional migrations) and start background workers."""
    # Startup actions (was previously an @app.on_event startup handler)
    try:
        log_gpu_status()
    except Exception:
        logging.info("log_gpu_status failed")

    # Optionally apply DB migrations automatically at startup
    try:
        if os.environ.get('APPLY_MIGRATIONS_ON_STARTUP', '0') in ('1','true','True'):
            logging.info('APPLY_MIGRATIONS_ON_STARTUP set: running migrations')
            try:
                subprocess.check_call([sys.executable, os.path.join(os.path.dirname(__file__), '..', 'scripts', 'apply_migrations.py')])
                logging.info('Migrations applied successfully')
            except Exception as e:
                logging.warning(f'Automatic migration failed: {e}')
        else:
            logging.info('Automatic migrations disabled (APPLY_MIGRATIONS_ON_STARTUP not set)')
    except Exception as e:
        logging.warning(f'Failed to run migrations check: {e}')

    # Start background embedding worker in a separate thread
    threading.Thread(target=_auto_embedding_worker, daemon=True).start()

    try:
        yield
    finally:
        # No shutdown actions required at the moment
        pass

app = FastAPI(title="Embedding Service", version="1.0", lifespan=lifespan)

# Lazily import optional RAG module only when explicitly needed.
# This avoids importing heavy ML stacks (transformers/tensorflow) at service startup.
_rag_module_cache = None


def _get_rag_module():
    global _rag_module_cache
    if _rag_module_cache is not None:
        return _rag_module_cache
    from services import rag as _rag_module
    _rag_module_cache = _rag_module
    return _rag_module_cache

# Lazy global model
_model = None
_model_name = os.environ.get("EMBEDDING_MODEL", "clip-ViT-B-32")


def log_gpu_status():
    """Log basic GPU and CUDA status at startup for diagnostics."""
    try:
        import torch as _torch
        try:
            logging.info(f"torch version={getattr(_torch,'__version__', 'n/a')}, cuda_available={_torch.cuda.is_available()}, device_count={_torch.cuda.device_count()}")
            if _torch.cuda.is_available():
                try:
                    logging.info(f"CUDA device[0]={_torch.cuda.get_device_name(0)}")
                except Exception:
                    pass
        except Exception as e:
            logging.info(f"Error querying torch CUDA status: {e}")
    except Exception:
        logging.info("torch not installed; skipping torch GPU checks")

    # nvidia-smi info (if available)
    try:
        out = subprocess.check_output(['nvidia-smi', '--query-gpu=name,driver_version,memory.total', '--format=csv,noheader'], stderr=subprocess.STDOUT, universal_newlines=True)
        logging.info("nvidia-smi: " + out.strip())
    except Exception as e:
        logging.info("nvidia-smi not available or failed: " + str(e))

# Background worker to auto-process new properties
def _auto_embedding_worker():
    interval_seconds = 120
    try:
        interval_seconds = int(os.environ.get('AUTO_EMBED_INTERVAL_SECONDS', '120'))
    except Exception:
        interval_seconds = 120

    # How many newest properties to check per tick for legacy embedding_club
    try:
        legacy_limit = int(os.environ.get('AUTO_EMBED_LEGACY_LIMIT', '20'))
    except Exception:
        legacy_limit = 20

    # How many PSC rows missing embedding_club_new to fill per tick
    try:
        club_new_limit = int(os.environ.get('AUTO_EMBED_CLUB_NEW_LIMIT', '50'))
    except Exception:
        club_new_limit = 50

    # Whether to combine with existing embedding_club_new (default: overwrite)
    combine_existing = os.environ.get('EMBEDDING_COMBINE_EXISTING', '0') in ('1', 'true', 'True')

    while True:
        conn = None
        try:
            # Use shared DB helper so credentials.env / env vars are honored
            conn = db.connect(autocommit=True)
            try:
                cols = _ensure_psc_schema(conn)
                if 'embedding_club' not in cols:
                    time.sleep(interval_seconds)
                    continue
                model = get_model()
                with conn.cursor() as cur:
                    # Find properties missing embedding_club
                    cur.execute(
                        "SELECT p.iPropertyID FROM property p LEFT JOIN property_inspection_speech_clubbed psc ON p.iPropertyID=psc.iPropertyID AND psc.cStatus='A' "
                        "WHERE p.cStatus IN ('I','A') AND (psc.embedding_club IS NULL OR psc.embedding_club='') "
                        "ORDER BY p.iPropertyID DESC LIMIT %s",
                        (legacy_limit,),
                    )
                    rows = cur.fetchall()
                for row in rows:
                    pid = row['iPropertyID']
                    try:
                        with conn.cursor() as curp:
                            curp.execute("SELECT * FROM property WHERE iPropertyID=%s", (pid,))
                            prow = curp.fetchone()
                        if not prow:
                            continue
                        emb = _compute_property_embedding(model, prow, conn)
                        if not emb:
                            continue
                        emb_json = json.dumps(emb)
                        with conn.cursor() as curu:
                            curu.execute("SELECT iClubID FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
                            ex = curu.fetchone()
                            if ex:
                                curu.execute("UPDATE property_inspection_speech_clubbed SET embedding_club=%s, last_embedding_update=NOW() WHERE iClubID=%s", (emb_json, ex['iClubID']))
                            else:
                                curu.execute("INSERT INTO property_inspection_speech_clubbed (iPropertyID, embedding_club, cStatus, last_embedding_update) VALUES (%s,%s,'A',NOW())", (pid, emb_json))
                        logging.info(f"Auto-embedded property {pid}")

                        # Also compute embedding_club_new automatically for RAG (if column exists)
                        try:
                            cols = _ensure_psc_schema(conn)
                            if 'embedding_club_new' in cols:
                                new_emb = _compute_embedding_club_new_for_property(conn, prow)
                                if new_emb and len(new_emb) == _ann_dim:
                                    combined = new_emb
                                    if combine_existing:
                                        try:
                                            with conn.cursor() as curn:
                                                curn.execute("SELECT embedding_club_new FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
                                                ex = curn.fetchone()
                                            if ex and ex.get('embedding_club_new'):
                                                old_arr = json.loads(ex.get('embedding_club_new')) if isinstance(ex.get('embedding_club_new'), str) else ex.get('embedding_club_new')
                                                if isinstance(old_arr, list) and len(old_arr) == _ann_dim:
                                                    combined = _combine_vectors([old_arr, new_emb])
                                        except Exception:
                                            combined = new_emb

                                    new_json = json.dumps(combined)
                                    with conn.cursor() as curn:
                                        curn.execute("UPDATE property_inspection_speech_clubbed SET embedding_club_new=%s, last_embedding_update=NOW() WHERE iPropertyID=%s AND cStatus='A'", (new_json, pid))
                        except Exception as e:
                            logging.warning(f"Failed to compute embedding_club_new for property {pid}: {e}")
                    except Exception as e:
                        logging.warning(f"Auto-embedding failed for property {pid}: {e}")
                        continue
            except Exception as e:
                logging.exception("Auto-embedding inner loop failed")
                # short backoff so we don't spin on persistent errors
                time.sleep(1)
                continue

                # After handling newly-embedded properties, ensure we backfill embedding_club_new for existing rows
                try:
                    cols = _ensure_psc_schema(conn)
                    if 'embedding_club_new' in cols:
                        with conn.cursor() as cur2:
                            cur2.execute(
                                "SELECT iClubID, iPropertyID FROM property_inspection_speech_clubbed "
                                "WHERE cStatus='A' AND (embedding_club_new IS NULL OR embedding_club_new='') "
                                "LIMIT %s",
                                (club_new_limit,),
                            )
                            psc_rows = cur2.fetchall() or []
                        for pr in psc_rows:
                            try:
                                pid = int(pr['iPropertyID'])
                                with conn.cursor() as curp:
                                    curp.execute("SELECT * FROM property WHERE iPropertyID=%s LIMIT 1", (pid,))
                                    prow = curp.fetchone()
                                if not prow:
                                    continue
                                new_emb = _compute_embedding_club_new_for_property(conn, prow)
                                if new_emb and len(new_emb) == _ann_dim:
                                    combined = new_emb
                                    if combine_existing:
                                        try:
                                            with conn.cursor() as curn:
                                                curn.execute("SELECT embedding_club_new FROM property_inspection_speech_clubbed WHERE iClubID=%s LIMIT 1", (pr['iClubID'],))
                                                ex = curn.fetchone()
                                            if ex and ex.get('embedding_club_new'):
                                                old_arr = json.loads(ex.get('embedding_club_new')) if isinstance(ex.get('embedding_club_new'), str) else ex.get('embedding_club_new')
                                                if isinstance(old_arr, list) and len(old_arr) == _ann_dim:
                                                    combined = _combine_vectors([old_arr, new_emb])
                                        except Exception:
                                            combined = new_emb

                                    new_json = json.dumps(combined)
                                    with conn.cursor() as curu:
                                        curu.execute("UPDATE property_inspection_speech_clubbed SET embedding_club_new=%s, last_embedding_update=NOW() WHERE iClubID=%s", (new_json, pr['iClubID']))
                                    logging.info(f"Auto-computed embedding_club_new for property {pid}")
                            except Exception as e:
                                logging.warning(f"Auto-compute embedding_club_new failed for property {pr.get('iPropertyID')}: {e}")
                                continue
                except Exception:
                    # Non-fatal: plugin output may fail for reasons; continue loop
                    logging.info("Backfill pass for embedding_club_new failed; will retry later")
        except Exception as e:
            logging.warning(f"Auto-embedding worker error: {e}")
        finally:
            if conn:
                try:
                    conn.close()
                except Exception:
                    pass
        time.sleep(interval_seconds)  # default every 2 minutes

# Startup handled via FastAPI lifespan context manager (see lifespan defined above).

    threading.Thread(target=_auto_embedding_worker, daemon=True).start()

# CORS to allow the browser to call this service if needed
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Simple in-memory job registry for admin backfill jobs
_backfill_jobs: Dict[str, Dict[str, Any]] = {}


def _check_admin_token(token: Optional[str]):
    expected = os.environ.get('BACKFILL_ADMIN_TOKEN')
    if not expected:
        # Admin token not configured — disallow admin endpoints
        raise HTTPException(status_code=403, detail="Admin token not configured")
    if token != expected:
        raise HTTPException(status_code=401, detail="Invalid admin token")


def _start_backfill_job(limit: Optional[int], full: bool, force: bool, dry_run: bool, job_type: str = 'embedding_club_new'):
    """Start a backfill job. `job_type` decides which backfill script to use (e.g., 'embedding_club_new' or 'feature_tokens')."""
    job_id = str(uuid.uuid4())
    params = {'limit': limit, 'full': full, 'force': force, 'dry_run': dry_run, 'job_type': job_type}

    # store in-memory immediately
    _backfill_jobs[job_id] = {
        'id': job_id,
        'status': 'queued',
        'started_at': None,
        'finished_at': None,
        'result': None,
        'params': params
    }

    # try persisting the job to DB; if it fails, we will continue with in-memory only
    try:
        conn = _db_connect(autocommit=True)
        try:
            cols = db.get_table_columns(conn, 'backfill_jobs')
            if 'id' in cols:
                with conn.cursor() as cur:
                    cur.execute("INSERT INTO backfill_jobs (id, status, params, created_at) VALUES (%s,%s,%s,NOW())", (job_id, 'queued', json.dumps(params)))
        finally:
            try:
                conn.close()
            except Exception:
                pass
    except Exception:
        # non-fatal; proceed with in-memory registry
        logging.info('Could not persist backfill job to DB; falling back to in-memory job registry')

    def _worker():
        _backfill_jobs[job_id]['status'] = 'running'
        _backfill_jobs[job_id]['started_at'] = datetime.now(timezone.utc).isoformat()

        # persist "running" status if possible
        try:
            conn = _db_connect(autocommit=True)
            try:
                cols = db.get_table_columns(conn, 'backfill_jobs')
                if 'id' in cols:
                    with conn.cursor() as cur:
                        cur.execute("UPDATE backfill_jobs SET status=%s, started_at=NOW() WHERE id=%s", ('running', job_id))
            finally:
                try:
                    conn.close()
                except Exception:
                    pass
        except Exception:
            logging.info('Could not persist job running status to DB')

        try:
            conn = _db_connect(autocommit=True)
            try:
                # Choose backfill implementation based on job_type
                try:
                    if job_type == 'feature_tokens':
                        import scripts.backfill_feature_tokens as backfill
                    else:
                        import scripts.backfill_embedding_club_new as backfill
                except Exception as e:
                    raise RuntimeError(f"Could not import backfill module for job_type='{job_type}': {e}")

                if full:
                    updated, skipped, failed = backfill.run_full(conn, force=force, batch_size=(limit or 200), dry_run=dry_run)
                    res = {'updated': updated, 'skipped': skipped, 'failed': failed}
                else:
                    updated, skipped, failed = backfill.run_once(conn, force=force, limit=limit or 100, dry_run=dry_run)
                    res = {'updated': updated, 'skipped': skipped, 'failed': failed}
                _backfill_jobs[job_id]['result'] = res
                _backfill_jobs[job_id]['status'] = 'finished'

                # persist result
                try:
                    conn2 = _db_connect(autocommit=True)
                    try:
                        cols = db.get_table_columns(conn2, 'backfill_jobs')
                        if 'id' in cols:
                            with conn2.cursor() as cur:
                                cur.execute("UPDATE backfill_jobs SET status=%s, result=%s, finished_at=NOW() WHERE id=%s", ('finished', json.dumps(res), job_id))
                    finally:
                        try:
                            conn2.close()
                        except Exception:
                            pass
                except Exception:
                    logging.info('Could not persist job result to DB')
            finally:
                try:
                    conn.close()
                except Exception:
                    pass
        except Exception as e:
            _backfill_jobs[job_id]['status'] = 'failed'
            _backfill_jobs[job_id]['result'] = {'error': str(e)}
            try:
                conn3 = _db_connect(autocommit=True)
                try:
                    cols = db.get_table_columns(conn3, 'backfill_jobs')
                    if 'id' in cols:
                        with conn3.cursor() as cur:
                            cur.execute("UPDATE backfill_jobs SET status=%s, result=%s, finished_at=NOW() WHERE id=%s", ('failed', json.dumps({'error': str(e)}), job_id))
                finally:
                    conn3.close()
            except Exception:
                logging.info('Could not persist job failure to DB')
        finally:
            _backfill_jobs[job_id]['finished_at'] = datetime.now(timezone.utc).isoformat()

    t = threading.Thread(target=_worker, daemon=True)
    t.start()
    return job_id

class EmbedRequest(BaseModel):
    text: str

class EmbedResponse(BaseModel):
    model: str
    embedding: List[float]
    dim: int

class ParseRequest(BaseModel):
    text: str

class ParseResponse(BaseModel):
    cleaned_query: str
    min_price_cr: Optional[float] = None
    max_price_cr: Optional[float] = None
    property_types: List[str] = []
    locations: List[str] = []
    tokens: Dict[str, Any] = {}

class SearchRequest(BaseModel):
    query: str
    limit: int = 10
    # Default to RAG-based search so callers don't need to toggle 'rag' explicitly
    search_type: str = "rag"  # rag|hybrid|visual|text|smart
    # RAG-specific options
    rag_mode: Optional[str] = None  # 'rerank', 'llm', or 'smart' (LangChain-powered)
    rag_top_k_retrieval: int = 200
    rag_top_k_rerank: int = 20
    rag_include_explanations: bool = False
    # Deprioritize results that have no useful metadata (feature_summary, overview, or images)
    deprioritize_empty: bool = True
    # Hard filter out results that have no useful metadata (DEFAULT: False; set True to enforce)
    hard_filter_empty: bool = False
    # LangChain smart search - use intent extraction
    use_langchain: bool = True  # Enable LangChain intent extraction for smart search

class PropertyResult(BaseModel):
    property_id: int
    similarity: float
    visual_similarity: float
    text_similarity: float
    has_images: bool
    property_code: Optional[str] = None
    location: Optional[str] = None
    price: Optional[float] = None
    price_listed: Optional[float] = None
    complex_name: Optional[str] = None
    layout: Optional[str] = None
    overview: Optional[str] = None
    amenities: Optional[str] = None
    area: Optional[float] = None
    area_built_up: Optional[float] = None
    date_of_registration: Optional[str] = None
    development_status: Optional[str] = None
    possession_date: Optional[str] = None
    brokerage_percentage: Optional[float] = None
    clear_title: Optional[str] = None
    tags: Optional[str] = None
    featured: Optional[str] = None
    status: Optional[str] = None
    notes: Optional[str] = None
    feature_summary: Optional[str] = None
    visual_features: Optional[str] = None
    has_visual_features: Optional[bool] = None
    embedding_count: Optional[int] = None
    image_url: Optional[str] = None
    image_name: Optional[str] = None
    similarity_percentage: Optional[float] = None
    price_formatted: Optional[str] = None
    price_listed_formatted: Optional[str] = None
    area_formatted: Optional[str] = None
    area_built_up_formatted: Optional[str] = None
    status_text: Optional[str] = None
    development_status_text: Optional[str] = None
    clear_title_text: Optional[str] = None
    explanation: Optional[str] = None
    llm_score: Optional[float] = None
    is_featured: Optional[bool] = None

class SearchResponse(BaseModel):
    query: str
    total_results: int
    properties: List[PropertyResult]

class PropertyImage(BaseModel):
    pic_id: int
    name: Optional[str] = None
    filename: Optional[str] = None
    features: Optional[Dict[str, Any]] = None

class PropertyDetailResponse(BaseModel):
    property_id: int
    code: Optional[str] = None
    location: Optional[str] = None
    price: Optional[float] = None
    price_listed: Optional[float] = None
    overview: Optional[str] = None
    amenities: Optional[str] = None
    tags: Optional[str] = None
    layout: Optional[str] = None
    complex_name: Optional[str] = None
    area_total: Optional[int] = None
    area_built_up: Optional[int] = None
    inspection_date: Optional[str] = None
    date_of_registration: Optional[str] = None
    last_visit: Optional[str] = None
    brokerage_percent: Optional[float] = None
    clear_title: Optional[str] = None
    has_liabilities: Optional[str] = None
    liabilities_desc: Optional[str] = None
    is_sold: Optional[str] = None
    sold_amount: Optional[float] = None
    sold_date: Optional[str] = None
    status: Optional[str] = None
    features: Optional[Dict[str, Any]] = None
    images: List[PropertyImage] = []

class PendingProperty(BaseModel):
    iPropertyID: int
    cCode: Optional[str] = None
    iLocID: Optional[int] = None
    vLocation: Optional[str] = None

class PropertyKeywordResult(BaseModel):
    property_id: int
    code: Optional[str] = None
    location: Optional[str] = None
    name: Optional[str] = None
    overview: Optional[str] = None
    complex_name: Optional[str] = None
    tags: Optional[str] = None
    feature_summary: Optional[str] = None
    price: Optional[float] = None
    area: Optional[int] = None
    area_built_up: Optional[int] = None
    image_filename: Optional[str] = None
    score: float

class PropertyKeywordSearchResponse(BaseModel):
    query: str
    total: int
    limit: int
    offset: int
    results: List[PropertyKeywordResult]

@lru_cache(maxsize=1)
def get_model():
    global _model
    if _model is None:
        from sentence_transformers import SentenceTransformer
        device = 'cpu'
        try:
            import torch as _torch
            if _torch.cuda.is_available():
                device = 'cuda'
        except Exception:
            # torch not available or failed to import
            device = 'cpu'
        logging.info(f"Loading SentenceTransformer model '{_model_name}' on device '{device}'")
        try:
            _model = SentenceTransformer(_model_name, device=device)
        except Exception as e:
            logging.warning(f"Failed to load model '{_model_name}' on device '{device}': {e}; falling back to small CPU model")
            _model = SentenceTransformer("all-MiniLM-L6-v2", device='cpu')
    return _model

@app.get("/health")
def health():
    return {"status": "ok", "model": _model_name}

@app.get('/rag/status')
def rag_status():
    """Return RAG-related availability flags for the server."""
    return {
        'enabled': os.environ.get('RAG_ENABLED', '0') == '1',
        'local_enabled': os.environ.get('RAG_LOCAL_ENABLED', '0') == '1',
        'note': 'Set RAG_ENABLED=1 to enable RAG mode on this service.'
    }
@app.post("/embed", response_model=EmbedResponse)
def embed(req: EmbedRequest):
    txt = (req.text or "").strip()
    if not txt:
        return EmbedResponse(model=_model_name, embedding=[], dim=0)
    model = get_model()
    vec = model.encode(txt, convert_to_numpy=True, show_progress_bar=False)
    emb = vec.astype(np.float32).tolist()
    return EmbedResponse(model=_model_name, embedding=emb, dim=len(emb))

def _to_crore(num: float, unit: str) -> float:
    u = (unit or '').lower()
    if u in ('lakh', 'lakhs', 'lac', 'lacs'):
        return float(num) / 100.0
    # crore variants
    return float(num)

def _db_connect(autocommit: bool = True):
    # Delegate to shared db helper
    return db.connect(autocommit=autocommit)


def _compute_feature_matched_ids(conn, query: str, limit_per_token: int = 500):
    """Return a set of property IDs that match query tokens in feature_tokens or feature_summary.
    Non-fatal: returns empty set on error."""
    try:
        words = [w for w in re.findall(r"[a-z0-9]+(?:'[a-z0-9]+)?", (query or '').lower()) if len(w) > 1 and w not in ('the','and','or','a','an','of','in','on','with','for','to','at','by','is','are','from','that','this','it','be')]
        if not words:
            return set()
        grams = set(words)
        if len(words) > 1:
            grams.update(f"{words[i]} {words[i+1]}" for i in range(len(words) - 1))
        out = set()
        with conn.cursor() as cur:
            for t in grams:
                like = f"%{t}%"
                try:
                    cur.execute(
                        "SELECT DISTINCT p.iPropertyID FROM property p LEFT JOIN property_inspection_speech_clubbed psc ON p.iPropertyID=psc.iPropertyID WHERE p.cStatus IN ('A','I') AND (LOWER(psc.feature_tokens) LIKE %s OR LOWER(p.feature_summary) LIKE %s OR LOWER(psc.feature_summary) LIKE %s) LIMIT %s",
                        (like, like, like, limit_per_token),
                    )
                    for rr in cur.fetchall() or []:
                        try:
                            out.add(int(rr['iPropertyID']))
                        except Exception:
                            continue
                except Exception:
                    # If a per-token query fails, continue with next token
                    continue
        return out
    except Exception:
        return set()

# Admin endpoints (requires BACKFILL_ADMIN_TOKEN):
# - POST /admin/backfill to trigger a backfill job
# - GET  /admin/backfill/status to list job statuses
# - GET  /admin/backfill/progress to get percent complete

@app.post('/admin/backfill')
def admin_backfill(limit: Optional[int] = None, full: bool = False, force: bool = False, dry_run: bool = False, job_type: Optional[str] = 'embedding_club_new', x_admin_token: Optional[str] = Header(None)):
    """Trigger background backfill job. Requires header `X-ADMIN-TOKEN: <token>` where token matches `BACKFILL_ADMIN_TOKEN` env var.

    Optional param `job_type` may be set to 'feature_tokens' to run the feature-tokens backfill.
    """
    _check_admin_token(x_admin_token)
    job_id = _start_backfill_job(limit=limit, full=full, force=force, dry_run=dry_run, job_type=(job_type or 'embedding_club_new'))
    return {'job_id': job_id, 'status': 'queued', 'job_type': job_type or 'embedding_club_new'}


@app.post('/admin/backfill/properties')
def admin_backfill_properties(property_ids: list[int], force: bool = False, x_admin_token: Optional[str] = Header(None)):
    """Synchronously compute and store `embedding_club_new` for the given property IDs.

    - Requires `X-ADMIN-TOKEN` header (matches BACKFILL_ADMIN_TOKEN).
    - Safe for ad-hoc backfills and debugging specific properties (returns per-property status).
    """
    _check_admin_token(x_admin_token)
    out = {}
    conn = _db_connect(autocommit=False)
    try:
        with conn.cursor() as cur:
            for pid in (property_ids or []):
                try:
                    cur.execute("SELECT * FROM property WHERE iPropertyID=%s AND cStatus IN ('A','I') LIMIT 1", (pid,))
                    prow = cur.fetchone()
                    if not prow:
                        out[int(pid)] = {'status': 'missing_property'}
                        continue

                    # Compute embedding_club_new using existing helper
                    new_emb = _compute_embedding_club_new_for_property(conn, prow)
                    club_json = json.dumps(new_emb)

                    # Upsert into property_inspection_speech_clubbed
                    cur.execute("SELECT iClubID FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
                    ex = cur.fetchone()
                    if ex and ex.get('iClubID'):
                        cur.execute("UPDATE property_inspection_speech_clubbed SET embedding_club_new=%s, last_embedding_update=NOW() WHERE iPropertyID=%s AND cStatus='A'", (club_json, pid))
                    else:
                        cur.execute("INSERT INTO property_inspection_speech_clubbed (iPropertyID, embedding_club_new, last_embedding_update, cStatus) VALUES (%s, %s, NOW(), 'A')", (pid, club_json))

                    conn.commit()
                    out[int(pid)] = {'status': 'ok', 'emb_len': len(club_json)}

                except Exception as e:
                    try:
                        conn.rollback()
                    except Exception:
                        pass
                    out[int(pid)] = {'status': 'error', 'error': str(e)}
    finally:
        try:
            conn.close()
        except Exception:
            pass
    return {'results': out}


@app.get('/admin/backfill/status')
def admin_backfill_status(x_admin_token: Optional[str] = Header(None)):
    _check_admin_token(x_admin_token)
    # Prefer persisted jobs from DB if available, fallback to in-memory jobs
    try:
        conn = _db_connect(autocommit=True)
        try:
            cols = db.get_table_columns(conn, 'backfill_jobs')
            if 'id' in cols:
                with conn.cursor() as cur:
                    cur.execute("SELECT id, status, params, result, started_at, finished_at, created_at FROM backfill_jobs ORDER BY created_at DESC LIMIT 100")
                    rows = cur.fetchall() or []
                out = []
                for r in rows:
                    try:
                        params = json.loads(r.get('params')) if r.get('params') else {}
                    except Exception:
                        params = r.get('params')
                    try:
                        result = json.loads(r.get('result')) if r.get('result') else None
                    except Exception:
                        result = r.get('result')
                    out.append({'id': r.get('id'), 'status': r.get('status'), 'params': params, 'result': result, 'started_at': r.get('started_at'), 'finished_at': r.get('finished_at'), 'created_at': r.get('created_at')})
                return {'jobs': out}
        finally:
            try:
                conn.close()
            except Exception:
                pass
    except Exception:
        logging.info('Could not read persisted backfill jobs; returning in-memory jobs')
    return {'jobs': list(_backfill_jobs.values())}


@app.get('/admin/backfill/progress')
def admin_backfill_progress(x_admin_token: Optional[str] = Header(None)):
    _check_admin_token(x_admin_token)
    conn = _db_connect(autocommit=True)
    try:
        with conn.cursor() as cur:
            cur.execute("SELECT COUNT(*) as total FROM property_inspection_speech_clubbed WHERE cStatus='A'")
            total = int(cur.fetchone().get('total') or 0)
            # Treat empty strings as missing (some historical rows stored '' instead of NULL)
            cur.execute("SELECT COUNT(*) as done FROM property_inspection_speech_clubbed WHERE cStatus='A' AND embedding_club_new IS NOT NULL AND embedding_club_new<>''")
            done = int(cur.fetchone().get('done') or 0)
        pct = (done / total * 100.0) if total else 0.0
        return {'total': total, 'done': done, 'percent_complete': round(pct, 2)}
    finally:
        try:
            conn.close()
        except Exception:
            pass


# Migration preview and apply admin endpoints
_migration_jobs: Dict[str, Dict[str, Any]] = {}

@app.get('/admin/migrations/pending')
def admin_migrations_pending(x_admin_token: Optional[str] = Header(None)):
    """List migration files in migrations/ that have not yet been applied."""
    _check_admin_token(x_admin_token)
    import glob
    mig_dir = os.path.join(os.path.dirname(__file__), '..', 'migrations')
    files = sorted([os.path.basename(f) for f in glob.glob(os.path.join(mig_dir, '*.sql'))])
    conn = _db_connect(autocommit=True)
    try:
        applied = set()
        cols = db.get_table_columns(conn, 'schema_migrations') if db else []
        if cols and 'filename' in cols:
            with conn.cursor() as cur:
                cur.execute("SELECT filename FROM schema_migrations")
                for r in cur.fetchall() or []:
                    applied.add(r['filename'])
        pending = [f for f in files if f not in applied]
        return {'pending': pending, 'all_migrations': files, 'applied_count': len(applied)}
    finally:
        try:
            conn.close()
        except Exception:
            pass


@app.post('/admin/migrations/apply')
def admin_migrations_apply(filename: Optional[str] = None, apply_all: bool = False, x_admin_token: Optional[str] = Header(None)):
    """Apply a single migration file by filename, or apply_all if set. Runs in background."""
    _check_admin_token(x_admin_token)
    import glob
    mig_dir = os.path.join(os.path.dirname(__file__), '..', 'migrations')

    def _worker_apply(targets):
        job_id = str(uuid.uuid4())
        _migration_jobs[job_id] = {'id': job_id, 'status': 'running', 'targets': targets, 'started_at': datetime.now(timezone.utc).isoformat(), 'finished_at': None, 'results': []}
        try:
            conn = _db_connect(autocommit=True)
            try:
                for t in targets:
                    path = os.path.join(mig_dir, t)
                    try:
                        from scripts.apply_migrations import apply_sql, ensure_migrations_table
                        ensure_migrations_table(conn)
                        apply_sql(conn, path)
                        _migration_jobs[job_id]['results'].append({'file': t, 'status': 'applied'})
                    except Exception as e:
                        _migration_jobs[job_id]['results'].append({'file': t, 'status': 'failed', 'error': str(e)})
            finally:
                try:
                    conn.close()
                except Exception:
                    pass
        except Exception as e:
            _migration_jobs[job_id]['results'].append({'status': 'failed', 'error': str(e)})
        finally:
            _migration_jobs[job_id]['status'] = 'finished'
            _migration_jobs[job_id]['finished_at'] = datetime.now(timezone.utc).isoformat()
    # build target list
    files = sorted([os.path.basename(f) for f in glob.glob(os.path.join(mig_dir, '*.sql'))])
    targets = []
    if apply_all:
        targets = files
    elif filename:
        if filename not in files:
            raise HTTPException(status_code=404, detail='Migration file not found')
        targets = [filename]
    else:
        raise HTTPException(status_code=400, detail='Specify filename or set apply_all=true')

    t = threading.Thread(target=_worker_apply, args=(targets,), daemon=True)
    t.start()
    return {'job_id': t.name, 'targets': targets}


@app.get('/admin/migrations/jobs')
def admin_migrations_jobs(x_admin_token: Optional[str] = Header(None)):
    """Return current in-memory migration jobs status."""
    _check_admin_token(x_admin_token)
    return {'jobs': list(_migration_jobs.values())}


@app.get('/admin/migrations/file')
def admin_migration_file(filename: str, x_admin_token: Optional[str] = Header(None)):
    """Return contents of a migration SQL file for preview."""
    _check_admin_token(x_admin_token)
    import glob
    mig_dir = os.path.join(os.path.dirname(__file__), '..', 'migrations')
    files = sorted([os.path.basename(f) for f in glob.glob(os.path.join(mig_dir, '*.sql'))])
    if filename not in files:
        raise HTTPException(status_code=404, detail='Migration file not found')
    path = os.path.join(mig_dir, filename)
    try:
        with open(path, 'r', encoding='utf-8') as f:
            content = f.read()
        return {'filename': filename, 'content': content}
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@app.get("/properties/all", response_model=PropertyKeywordSearchResponse)
def get_all_properties(limit: int = 50, offset: int = 0):
    """
    Fetch all properties ordered by property ID (ascending) with prices and images.
    """
    limit = max(1, min(int(limit), 200))
    offset = max(0, int(offset))
    
    conn = _db_connect(autocommit=True)
    try:
        prop_cols = set(db.get_table_columns(conn, 'property'))
        
        # Select relevant columns including prices and area
        wanted = ['iPropertyID','cCode','vLocation','vOverview','vName','vComplexName','feature_summary','vTags',
                  'iPrice','iPriceListed','iArea','iAreaBuiltUp','cStatus']
        select_cols = [w for w in wanted if w in prop_cols]
        if not select_cols:
            select_cols = ['iPropertyID']
        
        # Count total active properties
        with conn.cursor() as cur:
            cur.execute("SELECT COUNT(*) as total FROM property WHERE cStatus IN ('A','I')")
            total = int(cur.fetchone()['total'])
        
        # Fetch properties ordered by ID ascending (lowest to highest)
        sql = f"SELECT {', '.join(select_cols)} FROM property WHERE cStatus IN ('A','I') ORDER BY iPropertyID ASC LIMIT {limit} OFFSET {offset}"
        with conn.cursor() as cur:
            cur.execute(sql)
            rows = cur.fetchall() or []
        
        # Fetch first image for each property (using same logic as smart search)
        property_ids = [int(r['iPropertyID']) for r in rows]
        image_map = {}
        if property_ids:
            placeholders = ','.join(['%s'] * len(property_ids))
            sql_images = f"""
                SELECT iPropertyID, vName 
                FROM inspection_pics 
                WHERE iPropertyID IN ({placeholders}) 
                  AND cStatus='A' 
                  AND bImage_embedding IS NOT NULL
                GROUP BY iPropertyID
            """
            with conn.cursor() as cur:
                cur.execute(sql_images, property_ids)
                for img_row in cur.fetchall() or []:
                    image_map[int(img_row['iPropertyID'])] = img_row.get('vName')
        
        results: List[PropertyKeywordResult] = []
        for r in rows:
            prop_id = int(r['iPropertyID'])
            
            # Format price
            price = r.get('iPrice')
            price_listed = r.get('iPriceListed')
            price_val = price_listed if price_listed else price
            
            # Format area
            area = r.get('iArea')
            area_built_up = r.get('iAreaBuiltUp')
            
            # Get image filename
            image_filename = image_map.get(prop_id)
            
            results.append(PropertyKeywordResult(
                property_id=prop_id,
                code=r.get('cCode'),
                location=r.get('vLocation'),
                name=r.get('vName'),
                overview=r.get('vOverview'),
                complex_name=r.get('vComplexName'),
                tags=r.get('vTags') if 'vTags' in r else None,
                feature_summary=r.get('feature_summary'),
                price=float(price_val) if price_val else None,
                area=int(area) if area else None,
                area_built_up=int(area_built_up) if area_built_up else None,
                image_filename=image_filename,
                score=0.0  # No scoring for "view all"
            ))
        
        return PropertyKeywordSearchResponse(
            query="all",
            total=total,
            limit=limit,
            offset=offset,
            results=results
        )
    finally:
        try:
            conn.close()
        except Exception:
            pass

@app.get("/property/search", response_model=PropertyKeywordSearchResponse)
def property_keyword_search(q: str, limit: int = 10, offset: int = 0):
    import re
    limit = max(1, min(int(limit), 100))
    offset = max(0, int(offset))
    query = (q or '').strip()
    if not query:
        return PropertyKeywordSearchResponse(query=query, total=0, limit=limit, offset=offset, results=[])

    # numeric/price/area parsing helpers (mirror PHP logic approximately)
    def _normalize_num(s: str) -> str:
        s = str(s or '')
        for tok in ['₹', 'Rs', 'Rs.', '$', '£', '€', ' ', ',', '.']:
            s = s.replace(tok, '')
        return s

    q_lower_full = query.lower()
    price_min = None
    price_max = None
    area_clause = None

    # comparators
    m = re.search(r"\b(under|below|less than)\s+(\d[\d,\.\s]*)(?:\s*(cr|crore|crores|lakh|lakhs|lac|lacs|k|thousand|m|million|mn))?", q_lower_full)
    if m:
        raw = _normalize_num(m.group(2))
        unit = m.group(3) or ''
        val = float(raw or 0)
        if re.search(r'lakh|lac', unit):
            val *= 0.01
        elif re.search(r'k|thousand', unit):
            val = (val * 1000) / 10000000.0
        elif re.search(r'm|million|mn', unit):
            val = (val * 1000000) / 10000000.0
        elif len(re.sub(r'[^0-9]', '', raw)) >= 5:
            val = float(raw or 0) / 10000000.0
        price_max = val * 1.05
        price_min = 0.0

    m = re.search(r"\b(over|above|more than)\s+(\d[\d,\.\s]*)(?:\s*(cr|crore|crores|lakh|lakhs|lac|lacs|k|thousand|m|million|mn))?", q_lower_full)
    if m:
        raw = _normalize_num(m.group(2))
        unit = m.group(3) or ''
        val = float(raw or 0)
        if re.search(r'lakh|lac', unit):
            val *= 0.01
        elif re.search(r'k|thousand', unit):
            val = (val * 1000) / 10000000.0
        elif re.search(r'm|million|mn', unit):
            val = (val * 1000000) / 10000000.0
        elif len(re.sub(r'[^0-9]', '', raw)) >= 5:
            val = float(raw or 0) / 10000000.0
        price_min = val * 0.95
        price_max = price_max if price_max is not None else None

    # tokenization and preferred columns (from schema)
    conn = _db_connect(autocommit=True)
    try:
        prop_text_cols = db.get_text_columns(conn, 'property')
        prop_all_cols = set(db.get_table_columns(conn, 'property'))
        insp_text_cols = db.get_text_columns(conn, 'property_inspection_speech_clubbed')

        tokens = [t for t in re.split(r"\s+", query) if t]
        like_clauses: list[str] = []
        preferred_cols = list({*prop_text_cols, 'vAmenities','vTags','feature_summary','vOverview','vLayout','vComplexName','vLocation','vName'})
        for t in tokens:
            safe = t.strip().lower()
            if not safe:
                continue
            for col in preferred_cols:
                if col in prop_all_cols:
                    esc = pymysql.converters.escape_string(safe)
                    if isinstance(esc, bytes):
                        esc = esc.decode()
                    like_clauses.append(f"LOWER({col}) LIKE '%{esc}%'")

        # area (sqm and sqft) tokens
        area_clause_local = None
        for t in tokens:
            m = re.match(r"^(\d+[\d,]*)\s*(sq\.?m|sqm|sq m|m2|m²)$", t, flags=re.I)
            if m and 'iArea' in prop_all_cols:
                num = int((m.group(1) or '').replace(',', ''))
                area_clause_local = f"(iArea BETWEEN {max(0, num-50)} AND {num+50})"
                break
            m = re.match(r"^(\d+[\d,]*)\s*(sq\.?ft|sqft|sq ft|ft2)$", t, flags=re.I)
            if m and 'iArea' in prop_all_cols:
                num = int((m.group(1) or '').replace(',', ''))
                sqm = int(round(num / 10.7639))
                area_clause_local = f"(iArea BETWEEN {max(0, sqm-50)} AND {sqm+50})"
                break
        area_clause = area_clause_local

        # price tokens like '3 cr' or numbers with many digits (rupees)
        for t in tokens:
            m = re.match(r"^(\d+(?:\.\d+)?)\s*(cr|crore|crores)$", t, flags=re.I)
            if m:
                num = float(m.group(1))
                price_min = max(0.0, num * 0.9)
                price_max = num * 1.1
            m = re.match(r"^(\d+(?:\.\d+)?)\s*(lakh|lac|lakhs|lacs)$", t, flags=re.I)
            if m:
                num = float(m.group(1)) * 0.01
                price_min = max(0.0, num * 0.9)
                price_max = num * 1.1
            if re.match(r"^[\d,]{5,}$", t) or re.match(r"^[\d]{5,}$", _normalize_num(t)):
                raw = float(t.replace(',', ''))
                crores = raw / 10000000.0
                price_min = max(0.0, crores * 0.9)
                price_max = crores * 1.1

        # phrase LIKEs
        qLowerPhrase_val = pymysql.converters.escape_string(query.lower())
        if isinstance(qLowerPhrase_val, bytes):
            qLowerPhrase_val = qLowerPhrase_val.decode()
        qLowerPhrase = qLowerPhrase_val
        phraseCols = ['vLocation','vName','vComplexName','vOverview']
        for pc in phraseCols:
            if pc in prop_all_cols:
                like_clauses.append(f"LOWER({pc}) LIKE '%{qLowerPhrase}%'")

        where_parts = []
        if like_clauses:
            where_parts.append('(' + ' OR '.join(like_clauses) + ')')
        if 'iPriceListed' in prop_all_cols and (price_min is not None or price_max is not None):
            if price_min is not None and price_max is not None:
                where_parts.append(f"(iPriceListed BETWEEN {price_min} AND {price_max})")
            elif price_min is not None:
                where_parts.append(f"(iPriceListed >= {price_min})")
            elif price_max is not None:
                where_parts.append(f"(iPriceListed <= {price_max})")
        if area_clause:
            where_parts.append(area_clause)
        where_kw = '(' + ' AND '.join(where_parts) + ')' if where_parts else '1=0'

        # Fetch candidates from property
        wanted = ['iPropertyID','cCode','vLocation','vOverview','vName','vComplexName','feature_summary','vTags']
        select_cols = [w for w in wanted if w in prop_all_cols]
        if not select_cols:
            select_cols = ['iPropertyID']
        sql_prop = f"SELECT {', '.join(select_cols)} FROM property WHERE cStatus IN ('A','I') AND {where_kw} LIMIT 200"
        with conn.cursor() as cur:
            cur.execute(sql_prop)
            rows = cur.fetchall() or []
        candidates: Dict[int, Dict[str, Any]] = {}
        for r in rows:
            pid = int(r.get('iPropertyID'))
            candidates[pid] = r

        # Also check inspection table for keyword matches on text columns
        if insp_text_cols:
            ins_like = []
            qLower = qLowerPhrase
            for col in insp_text_cols:
                ins_like.append(f"LOWER({col}) LIKE '%{qLower}%'")
            ins_where = '(' + ' OR '.join(ins_like) + ')'
            sql_ins = f"SELECT DISTINCT iPropertyID FROM property_inspection_speech_clubbed WHERE {ins_where} AND cStatus='A' LIMIT 500"
            with conn.cursor() as cur:
                cur.execute(sql_ins)
                pids = [int(ir['iPropertyID']) for ir in (cur.fetchall() or []) if ir.get('iPropertyID')]
            if pids:
                # fetch missing property rows for these ids
                missing = [pid for pid in pids if pid not in candidates]
                if missing:
                    placeholders = ','.join(['%s'] * len(missing))
                    sql_prop2 = f"SELECT {', '.join(select_cols)} FROM property WHERE iPropertyID IN ({placeholders}) AND cStatus IN ('A','I')"
                    with conn.cursor() as cur:
                        cur.execute(sql_prop2, missing)
                        for r in cur.fetchall() or []:
                            candidates[int(r['iPropertyID'])] = r

        # score candidates using simple keyword similarity to rank
        scored: List[PropertyKeywordResult] = []
        for pid, r in candidates.items():
            data = {
                'location': r.get('vLocation'),
                'overview': r.get('vOverview'),
                'amenities': r.get('vAmenities') if 'vAmenities' in r else None,
                'layout': r.get('vLayout') if 'vLayout' in r else None,
                'complex_name': r.get('vComplexName'),
                'tags': r.get('vTags') if 'vTags' in r else None,
                'feature_summary': r.get('feature_summary'),
            }
            score = _keyword_similarity(query, data)
            scored.append(PropertyKeywordResult(
                property_id=pid,
                code=r.get('cCode'),
                location=r.get('vLocation'),
                name=r.get('vName'),
                overview=r.get('vOverview'),
                complex_name=r.get('vComplexName'),
                tags=r.get('vTags') if 'vTags' in r else None,
                feature_summary=r.get('feature_summary'),
                score=float(score)
            ))

        scored.sort(key=lambda x: x.score, reverse=True)
        total = len(scored)
        sliced = scored[offset: offset + limit]
        return PropertyKeywordSearchResponse(query=query, total=total, limit=limit, offset=offset, results=sliced)
    finally:
        try:
            conn.close()
        except Exception:
            pass

@app.get("/property/{property_id}", response_model=PropertyDetailResponse)
def get_property_detail(property_id: int):
    conn = _db_connect(autocommit=True)
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT iPropertyID, cCode, vLocation, iPrice, iPriceListed,
                       vOverview, vAmenities, vTags, vLayout, vComplexName,
                       iArea, iAreaBuiltUp, dInspection, dDor, dLastVisit,
                       fBrokeragePerc, cClearTitle, cLiabilities, vLiabilitiesDesc,
                       cSold, fAmtSold, dSold, feature_summary, cStatus
                  FROM property
                 WHERE iPropertyID=%s AND cStatus IN ('A','I')
                """,
                (property_id,)
            )
            prop = cur.fetchone()
            if not prop:
                from fastapi import HTTPException
                raise HTTPException(status_code=404, detail="Property not found")

            cur.execute(
                """
                SELECT iPicID, vName, vPic, tImage_features
                  FROM inspection_pics
                 WHERE iPropertyID=%s AND cStatus='A'
                 ORDER BY iRank ASC
                """,
                (property_id,)
            )
            rows = cur.fetchall()

        images: List[PropertyImage] = []
        for r in rows or []:
            feats = None
            try:
                if r.get('tImage_features'):
                    feats = json.loads(r['tImage_features'])
            except Exception:
                feats = None
            images.append(PropertyImage(
                pic_id=int(r.get('iPicID') or 0),
                name=r.get('vName'),
                filename=r.get('vPic'),
                features=feats,
            ))

        features_parsed = None
        try:
            if prop.get('feature_summary'):
                features_parsed = json.loads(prop['feature_summary'])
        except Exception:
            features_parsed = None

        return PropertyDetailResponse(
            property_id=int(prop['iPropertyID']),
            code=prop.get('cCode'),
            location=prop.get('vLocation'),
            price=float(prop['iPrice']) if prop.get('iPrice') is not None else None,
            price_listed=float(prop['iPriceListed']) if prop.get('iPriceListed') is not None else None,
            overview=prop.get('vOverview'),
            amenities=prop.get('vAmenities'),
            tags=prop.get('vTags'),
            layout=prop.get('vLayout'),
            complex_name=prop.get('vComplexName'),
            area_total=int(prop['iArea']) if prop.get('iArea') is not None else None,
            area_built_up=int(prop['iAreaBuiltUp']) if prop.get('iAreaBuiltUp') is not None else None,
            inspection_date=prop.get('dInspection'),
            date_of_registration=prop.get('dDor'),
            last_visit=prop.get('dLastVisit'),
            brokerage_percent=float(prop['fBrokeragePerc']) if prop.get('fBrokeragePerc') is not None else None,
            clear_title=prop.get('cClearTitle'),
            has_liabilities=prop.get('cLiabilities'),
            liabilities_desc=prop.get('vLiabilitiesDesc'),
            is_sold=prop.get('cSold'),
            sold_amount=float(prop['fAmtSold']) if prop.get('fAmtSold') is not None else None,
            sold_date=prop.get('dSold'),
            status=prop.get('cStatus'),
            features=features_parsed,
            images=images
        )
    finally:
        try:
            conn.close()
        except Exception:
            pass

@app.get("/properties/pending_inspection", response_model=List[PendingProperty])
def get_pending_properties():
    conn = _db_connect(autocommit=True)
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT iPropertyID, cCode, iLocID, vLocation
                  FROM property
                 WHERE dInspection IS NULL AND cStatus LIKE '%A%'
                """
            )
            rows = cur.fetchall() or []
        out: List[PendingProperty] = []
        for r in rows:
            out.append(PendingProperty(
                iPropertyID=int(r.get('iPropertyID') or 0),
                cCode=r.get('cCode'),
                iLocID=int(r['iLocID']) if r.get('iLocID') is not None else None,
                vLocation=r.get('vLocation')
            ))
        return out
    finally:
        try:
            conn.close()
        except Exception:
            pass

@app.post("/parse_query", response_model=ParseResponse)
def parse_query(req: ParseRequest):
    """Parse a free-text search query and extract structured pieces like price, locations, property_types and feature tokens.

    For now we implement a deterministic, lexicon-based feature extractor that returns
    feature tokens in `tokens['features']` so other flows can boost properties that
    explicitly match features (e.g., 'granite', 'modern kitchen', 'gated community').
    """
    text = (req.text or '').strip()
    cleaned = text

    # Lowercase for matching
    low = text.lower()

    # Feature lexicon: longer phrases first to capture multi-word features
    feature_phrases = [
        'granite countertops', 'granite',
        'modern kitchen', 'modular kitchen', 'kitchen',
        'swimming pool', 'pool',
        'gated community', 'gated',
        'white cabinets', 'white',
        'sea view', 'lake view', 'sea',
        'marble', 'hardwood', 'wooden floor', 'wooden flooring', 'hardwood floors'
    ]

    found = []
    for ph in feature_phrases:
        if ph in low:
            if ph not in found:
                found.append(ph)
            # also include component words for broader matching
            if ' ' in ph:
                for w in ph.split():
                    if w not in found:
                        found.append(w)

    # Fallback: if nothing found, do a token scan for single words that look like features
    if not found:
        tokens = [t for t in re.findall(r"[a-z0-9]+(?:'[a-z0-9]+)?", low) if len(t) > 2]
        # heuristics for common feature tokens
        heuristics = {'granite','pool','sea','modern','kitchen','modular','gated','white','marble','hardwood'}
        for t in tokens:
            if t in heuristics and t not in found:
                found.append(t)

    tokens_out: Dict[str, Any] = {'features': found}

    q = (req.text or '').strip()
    lower = q.lower()

    min_price = None
    max_price = None
    working = lower

    # between X unit and Y unit
    m = re.search(r"between\s+([\d\.]+)\s*(cr|crores?|lakh|lakhs?|lac|lacs)\s+and\s+([\d\.]+)\s*(cr|crores?|lakh|lakhs?|lac|lacs)", working)
    if m:
        min_price = _to_crore(float(m.group(1)), m.group(2))
        max_price = _to_crore(float(m.group(3)), m.group(4))
        working = re.sub(m.re, ' ', working)

    # under/below/less than/upto/up to <= X unit
    m = re.search(r"\b(under|below|less than|<=|upto|up to)\s+([\d\.]+)\s*(cr|crores?|lakh|lakhs?|lac|lacs)\b", working)
    if m:
        max_price = _to_crore(float(m.group(2)), m.group(3))
        working = re.sub(m.re, ' ', working)

    # above/over/more than/>= X unit
    m = re.search(r"\b(above|over|more than|>=)\s+([\d\.]+)\s*(cr|crores?|lakh|lakhs?|lac|lacs)\b", working)
    if m:
        min_price = _to_crore(float(m.group(2)), m.group(3))
        working = re.sub(m.re, ' ', working)

    # generic standalone number with unit – remove from semantic text to avoid embedding noise
    working = re.sub(r"\b([\d\.]+)\s*(cr|crores?|lakh|lakhs?|lac|lacs)\b", ' ', working)

    # property types
    type_map = {
        'villa': ['villa', 'bungalow', 'independent house', 'row house'],
        'apartment': ['apartment', 'flat'],
        'penthouse': ['penthouse'],
        'plot': ['plot', 'land', 'residential plot'],
        'farmhouse': ['farmhouse'],
        'office': ['office', 'commercial office'],
        'shop': ['shop', 'showroom', 'retail'],
        'warehouse': ['warehouse', 'godown'],
        'industrial': ['industrial']
    }
    found_types: List[str] = []
    for t, kws in type_map.items():
        for kw in kws:
            if kw in working:
                found_types.append(t)
                # remove exact keyword occurrences to clean text
                working = working.replace(kw, ' ')
                break

    # naive location extraction: phrases after in/at/near
    locations: List[str] = []
    for pre in (' in ', ' at ', ' near '):
        if pre in working:
            part = working.split(pre, 1)[1]
            # stop at next preposition or end
            stop_tokens = [' under ', ' below ', ' above ', ' over ', ' between ', ' less than ', ' more than ']
            end_idx = len(part)
            for st in stop_tokens:
                idx = part.find(st)
                if idx != -1:
                    end_idx = min(end_idx, idx)
            loc = part[:end_idx].strip()
            # trim off common trailing qualifiers like 'with ...' or clauses
            if ' with ' in loc:
                loc = loc.split(' with ', 1)[0].strip()
            loc = loc.rstrip(' ,;.')
            if loc:
                locations.append(loc)
                working = working.replace(pre + loc, ' ')

    cleaned = re.sub(r"\s+", ' ', working).strip()

    # Feature extraction (expanded lexicon + token matching)
    FEATURE_LEXICON = [
        'modern kitchen', 'modular kitchen', 'granite countertops', 'granite', 'marble countertops', 'marble',
        'swimming pool', 'pool', 'jacuzzi', 'gated community', 'gated', 'white cabinets', 'wooden flooring',
        'sea view', 'lake view', 'garden', 'balcony', 'terrace', 'covered parking', 'parking', 'clubhouse', 'gym',
        'lift', 'intercom', 'walk-in wardrobe', 'built-in wardrobe', 'service room', 'maid room', 'ready to move',
        'newly renovated', 'renovated', 'corner', 'duplex', 'penthouse', 'studio'
    ]
    found_features: List[str] = []
    lower_clean = (cleaned or '').lower()
    for feat in FEATURE_LEXICON:
        if feat in lower_clean and feat not in found_features:
            found_features.append(feat)
            # remove phrase from cleaned copy for embedding cleanliness
            lower_clean = lower_clean.replace(feat, ' ')

    # also include important single word tokens that may indicate features
    extra_tokens = [t for t in re.findall(r"[a-z0-9]+(?:'[a-z0-9]+)?", lower_clean) if len(t) > 1]
    for t in extra_tokens:
        if t in ('granite', 'marble', 'pool', 'jacuzzi', 'gated', 'balcony', 'garden', 'modern', 'kitchen', 'parking', 'gym') and t not in found_features:
            found_features.append(t)

    return ParseResponse(
        cleaned_query=cleaned or q,
        min_price_cr=min_price,
        max_price_cr=max_price,
        property_types=sorted(list(set(found_types))),
        locations=locations,
        tokens={'features': found_features}
    )

@app.get("/property/search", response_model=PropertyKeywordSearchResponse)
def property_keyword_search(q: str, limit: int = 10, offset: int = 0):
    import re
    limit = max(1, min(int(limit), 100))
    offset = max(0, int(offset))
    query = (q or '').strip()
    if not query:
        return PropertyKeywordSearchResponse(query=query, total=0, limit=limit, offset=offset, results=[])

    # numeric/price/area parsing helpers (mirror PHP logic approximately)
    def _normalize_num(s: str) -> str:
        s = str(s or '')
        for tok in ['₹', 'Rs', 'Rs.', '$', '£', '€', ' ', ',', '.']:
            s = s.replace(tok, '')
        return s

    q_lower_full = query.lower()
    price_min = None
    price_max = None
    area_clause = None

    # comparators
    m = re.search(r"\b(under|below|less than)\s+(\d[\d,\.\s]*)(?:\s*(cr|crore|crores|lakh|lakhs|lac|lacs|k|thousand|m|million|mn))?", q_lower_full)
    if m:
        raw = _normalize_num(m.group(2))
        unit = m.group(3) or ''
        val = float(raw or 0)
        if re.search(r'lakh|lac', unit):
            val *= 0.01
        elif re.search(r'k|thousand', unit):
            val = (val * 1000) / 10000000.0
        elif re.search(r'm|million|mn', unit):
            val = (val * 1000000) / 10000000.0
        elif len(re.sub(r'[^0-9]', '', raw)) >= 5:
            val = float(raw or 0) / 10000000.0
        price_max = val * 1.05
        price_min = 0.0

    m = re.search(r"\b(over|above|more than)\s+(\d[\d,\.\s]*)(?:\s*(cr|crore|crores|lakh|lakhs|lac|lacs|k|thousand|m|million|mn))?", q_lower_full)
    if m:
        raw = _normalize_num(m.group(2))
        unit = m.group(3) or ''
        val = float(raw or 0)
        if re.search(r'lakh|lac', unit):
            val *= 0.01
        elif re.search(r'k|thousand', unit):
            val = (val * 1000) / 10000000.0
        elif re.search(r'm|million|mn', unit):
            val = (val * 1000000) / 10000000.0
        elif len(re.sub(r'[^0-9]', '', raw)) >= 5:
            val = float(raw or 0) / 10000000.0
        price_min = val * 0.95
        price_max = price_max if price_max is not None else None

    # tokenization and preferred columns (from schema)
    conn = _db_connect(autocommit=True)
    try:
        prop_text_cols = db.get_text_columns(conn, 'property')
        prop_all_cols = set(db.get_table_columns(conn, 'property'))
        insp_text_cols = db.get_text_columns(conn, 'property_inspection_speech_clubbed')

        tokens = [t for t in re.split(r"\s+", query) if t]
        like_clauses: list[str] = []
        preferred_cols = list({*prop_text_cols, 'vAmenities','vTags','feature_summary','vOverview','vLayout','vComplexName','vLocation','vName'})
        for t in tokens:
            safe = t.strip().lower()
            if not safe:
                continue
            for col in preferred_cols:
                if col in prop_all_cols:
                    esc = pymysql.converters.escape_string(safe)
                    if isinstance(esc, bytes):
                        esc = esc.decode()
                    like_clauses.append(f"LOWER({col}) LIKE '%{esc}%'")

        # area (sqm and sqft) tokens
        area_clause_local = None
        for t in tokens:
            m = re.match(r"^(\d+[\d,]*)\s*(sq\.?m|sqm|sq m|m2|m²)$", t, flags=re.I)
            if m and 'iArea' in prop_all_cols:
                num = int((m.group(1) or '').replace(',', ''))
                area_clause_local = f"(iArea BETWEEN {max(0, num-50)} AND {num+50})"
                break
            m = re.match(r"^(\d+[\d,]*)\s*(sq\.?ft|sqft|sq ft|ft2)$", t, flags=re.I)
            if m and 'iArea' in prop_all_cols:
                num = int((m.group(1) or '').replace(',', ''))
                sqm = int(round(num / 10.7639))
                area_clause_local = f"(iArea BETWEEN {max(0, sqm-50)} AND {sqm+50})"
                break
        area_clause = area_clause_local

        # price tokens like '3 cr' or numbers with many digits (rupees)
        for t in tokens:
            m = re.match(r"^(\d+(?:\.\d+)?)\s*(cr|crore|crores)$", t, flags=re.I)
            if m:
                num = float(m.group(1))
                price_min = max(0.0, num * 0.9)
                price_max = num * 1.1
            m = re.match(r"^(\d+(?:\.\d+)?)\s*(lakh|lac|lakhs|lacs)$", t, flags=re.I)
            if m:
                num = float(m.group(1)) * 0.01
                price_min = max(0.0, num * 0.9)
                price_max = num * 1.1
            if re.match(r"^[\d,]{5,}$", t) or re.match(r"^[\d]{5,}$", _normalize_num(t)):
                raw = float(t.replace(',', ''))
                crores = raw / 10000000.0
                price_min = max(0.0, crores * 0.9)
                price_max = crores * 1.1

        # phrase LIKEs
        qLowerPhrase_val = pymysql.converters.escape_string(query.lower())
        if isinstance(qLowerPhrase_val, bytes):
            qLowerPhrase_val = qLowerPhrase_val.decode()
        qLowerPhrase = qLowerPhrase_val
        phraseCols = ['vLocation','vName','vComplexName','vOverview']
        for pc in phraseCols:
            if pc in prop_all_cols:
                like_clauses.append(f"LOWER({pc}) LIKE '%{qLowerPhrase}%'")

        where_parts = []
        if like_clauses:
            where_parts.append('(' + ' OR '.join(like_clauses) + ')')
        if 'iPriceListed' in prop_all_cols and (price_min is not None or price_max is not None):
            if price_min is not None and price_max is not None:
                where_parts.append(f"(iPriceListed BETWEEN {price_min} AND {price_max})")
            elif price_min is not None:
                where_parts.append(f"(iPriceListed >= {price_min})")
            elif price_max is not None:
                where_parts.append(f"(iPriceListed <= {price_max})")
        if area_clause:
            where_parts.append(area_clause)
        where_kw = '(' + ' AND '.join(where_parts) + ')' if where_parts else '1=0'

        # Fetch candidates from property
        wanted = ['iPropertyID','cCode','vLocation','vOverview','vName','vComplexName','feature_summary','vTags']
        select_cols = [w for w in wanted if w in prop_all_cols]
        if not select_cols:
            select_cols = ['iPropertyID']
        sql_prop = f"SELECT {', '.join(select_cols)} FROM property WHERE cStatus IN ('A','I') AND {where_kw} LIMIT 200"
        with conn.cursor() as cur:
            cur.execute(sql_prop)
            rows = cur.fetchall() or []
        candidates: Dict[int, Dict[str, Any]] = {}
        for r in rows:
            pid = int(r.get('iPropertyID'))
            candidates[pid] = r

        # Also check inspection table for keyword matches on text columns
        if insp_text_cols:
            ins_like = []
            qLower = qLowerPhrase
            for col in insp_text_cols:
                ins_like.append(f"LOWER({col}) LIKE '%{qLower}%'")
            ins_where = '(' + ' OR '.join(ins_like) + ')'
            sql_ins = f"SELECT DISTINCT iPropertyID FROM property_inspection_speech_clubbed WHERE {ins_where} AND cStatus='A' LIMIT 500"
            with conn.cursor() as cur:
                cur.execute(sql_ins)
                pids = [int(ir['iPropertyID']) for ir in (cur.fetchall() or []) if ir.get('iPropertyID')]
            if pids:
                # fetch missing property rows for these ids
                missing = [pid for pid in pids if pid not in candidates]
                if missing:
                    placeholders = ','.join(['%s'] * len(missing))
                    sql_prop2 = f"SELECT {', '.join(select_cols)} FROM property WHERE iPropertyID IN ({placeholders}) AND cStatus IN ('A','I')"
                    with conn.cursor() as cur:
                        cur.execute(sql_prop2, missing)
                        for r in cur.fetchall() or []:
                            candidates[int(r['iPropertyID'])] = r

        # score candidates using simple keyword similarity to rank
        scored: List[PropertyKeywordResult] = []
        for pid, r in candidates.items():
            data = {
                'location': r.get('vLocation'),
                'overview': r.get('vOverview'),
                'amenities': r.get('vAmenities') if 'vAmenities' in r else None,
                'layout': r.get('vLayout') if 'vLayout' in r else None,
                'complex_name': r.get('vComplexName'),
                'tags': r.get('vTags') if 'vTags' in r else None,
                'feature_summary': r.get('feature_summary'),
            }
            score = _keyword_similarity(query, data)
            scored.append(PropertyKeywordResult(
                property_id=pid,
                code=r.get('cCode'),
                location=r.get('vLocation'),
                name=r.get('vName'),
                overview=r.get('vOverview'),
                complex_name=r.get('vComplexName'),
                tags=r.get('vTags') if 'vTags' in r else None,
                feature_summary=r.get('feature_summary'),
                score=float(score)
            ))

        scored.sort(key=lambda x: x.score, reverse=True)
        total = len(scored)
        sliced = scored[offset: offset + limit]
        return PropertyKeywordSearchResponse(query=query, total=total, limit=limit, offset=offset, results=sliced)
    finally:
        try:
            conn.close()
        except Exception:
            pass

def _cosine(a: List[float], b: List[float]) -> float:
    if not a or not b or len(a) != len(b):
        return 0.0
    an = np.array(a, dtype=np.float32)
    bn = np.array(b, dtype=np.float32)
    da = np.dot(an, bn)
    na = np.linalg.norm(an)
    nb = np.linalg.norm(bn)
    if na == 0 or nb == 0:
        return 0.0
    return float(da / (na * nb))

def _club_similarity(qvec: List[float], club_emb: Any) -> float:
    """Compute similarity between query vector and a club embedding.

    Supports both formats:
    - single vector: [512 floats]
    - multi vector: [[512 floats], [512 floats], ...]

    For multi-vector, returns max cosine across chunk vectors.
    """
    if not qvec or len(qvec) != _ann_dim or not club_emb:
        return 0.0

    if isinstance(club_emb, list):
        # Single-vector case
        if len(club_emb) == _ann_dim and (not club_emb or isinstance(club_emb[0], (int, float))):
            return _cosine(qvec, club_emb)

        # Multi-vector case
        best = 0.0
        # Safety cap; legacy rows are typically small (2-7)
        for v in club_emb[:32]:
            if isinstance(v, list) and len(v) == _ann_dim:
                best = max(best, _cosine(qvec, v))
        return float(best)

    return 0.0

def _to_iso_date_str(v: Any) -> Optional[str]:
    if v is None:
        return None
    try:
        import datetime as _dt
        if isinstance(v, (_dt.date, _dt.datetime)):
            return v.isoformat()
    except Exception:
        pass
    try:
        return str(v)
    except Exception:
        return None

def _keyword_similarity(query: str, prop: Dict[str, Any]) -> float:
    q = (query or '').lower()
    if not q:
        return 0.0
    score = 0.0
    max_score = 0.0
    fields = [
        (prop.get('location') or '', 3.0),
        (prop.get('overview') or '', 2.0),
        (prop.get('amenities') or '', 2.0),
        (prop.get('visual_features') or '', 2.5),
        (prop.get('layout') or '', 1.5),
        (prop.get('complex_name') or '', 1.0),
        (prop.get('tags') or '', 1.0),
        (prop.get('feature_summary') or '', 1.0),
    ]
    for text, w in fields:
        max_score += w
        t = text.lower()
        if not t:
            continue
        if q in t:
            score += w
        else:
            qwords = [wrd for wrd in q.split(' ') if len(wrd) > 2]
            matched = sum(1 for wrd in qwords if wrd in t)
            if qwords:
                score += (matched / len(qwords)) * w * 0.7
    if max_score == 0:
        return 0.0
    return score / max_score

def _format_price_cr(val: Optional[float]) -> Optional[str]:
    if val is None:
        return None
    try:
        return f"₹{float(val):.2f} Cr"
    except Exception:
        return None

@lru_cache(maxsize=4096)
def _encode_text_cached(text: str) -> List[float]:
    """
    Encode text using the current embedding model with safety for CLIP's 77-token limit.
    We conservatively truncate to ~50 words before encoding to avoid ValueError in CLIP encoder.
    """
    t = (text or '').strip()
    if not t:
        return []
    # Token-safe truncation: CLIP max_position_embeddings=77. Cap to ~30 words to stay well under the limit.
    words = t.split()
    if len(words) > 30:
        t = ' '.join(words[:30])
    # Attempt to encode with progressively smaller truncations if necessary to avoid tokenizer errors
    model = get_model()
    for word_limit in (30, 20, 15, 10, 5):
        try:
            # Try tokenizer-based truncation first
            try:
                from transformers import AutoTokenizer
                tokenizer = AutoTokenizer.from_pretrained(_model_name, use_fast=True)
                tokenized = tokenizer(t, truncation=True, max_length=70)
                t_try = tokenizer.decode(tokenized['input_ids'], skip_special_tokens=True)
            except Exception:
                # Fallback to simple word truncation
                words = t.split()
                t_try = ' '.join(words[:word_limit]) if len(words) > word_limit else t
            vec = model.encode(t_try, convert_to_numpy=True, show_progress_bar=False)
            return vec.astype(np.float32).tolist()
        except Exception as e:
            logging.debug(f"Encoding attempt with word_limit={word_limit} failed: {e}")
            # try smaller word_limit
            continue
    # final fallback: single-word encode or fail
    try:
        vec = model.encode(t.split()[0] if t.split() else t, convert_to_numpy=True, show_progress_bar=False)
        return vec.astype(np.float32).tolist()
    except Exception as e:
        logging.error(f"Failed to encode text after retries: {e}")
        raise

def _normalize(vec: List[float]) -> List[float]:
    if not vec:
        return []
    v = np.array(vec, dtype=np.float32)
    n = np.linalg.norm(v)
    if n == 0:
        return vec
    return (v / n).tolist()

def _combine_vectors(vectors: List[List[float]]) -> List[float]:
    vs = [np.array(v, dtype=np.float32) for v in vectors if v]
    if not vs:
        return []
    s = np.sum(vs, axis=0)
    n = np.linalg.norm(s)
    if n == 0:
        return s.tolist()
    return (s / n).tolist()

def _ensure_ann_index(conn) -> bool:
    global _ann_index, _ann_ids
    if not _use_ann or AnnoyIndex is None:
        return False
    if _ann_index is not None and _ann_ids:
        return True
    # build index from DB
    idx = AnnoyIndex(_ann_dim, 'angular')
    ids: List[int] = []
    with conn.cursor() as cur:
        cur.execute("SELECT psc.iPropertyID, COALESCE(psc.embedding_club_new, psc.embedding_club) AS embedding_club FROM property_inspection_speech_clubbed psc WHERE psc.cStatus='A' AND (psc.embedding_club_new IS NOT NULL OR psc.embedding_club IS NOT NULL)")
        k = 0
        for row in cur.fetchall():
            try:
                pid = int(row['iPropertyID'])
                emb = json.loads(row['embedding_club'])
                if isinstance(emb, list) and len(emb) == _ann_dim:
                    ids.append(pid)
                    idx.add_item(k, np.array(emb, dtype=np.float32))
                    k += 1
            except Exception:
                continue
    if not ids:
        return False
    idx.build(10)
    _ann_index = idx
    _ann_ids = ids
    logging.info(f"ANN index built with {len(ids)} items")
    return True

def _get_ann_candidates(qvec: List[float], topn: int = 300) -> List[int]:
    if not _use_ann or _ann_index is None or not _ann_ids or not qvec or len(qvec) != _ann_dim:
        return []
    idxs = _ann_index.get_nns_by_vector(qvec, topn, include_distances=False)
    return [ _ann_ids[i] for i in idxs ]

def _load_reranker():
    global _reranker
    if _reranker is not None:
        return _reranker
    if not _enable_reranker:
        return None
    try:
        from sentence_transformers import CrossEncoder
        # Prefer GPU if available, but handle failures (e.g., meta-tensor move errors) by retrying on CPU
        device = 'cpu'
        try:
            import torch as _torch
            if _torch.cuda.is_available():
                device = 'cuda'
        except Exception:
            pass
        try:
            _reranker = CrossEncoder('cross-encoder/ms-marco-MiniLM-L-6-v2', device=device)
            return _reranker
        except Exception as e:
            logging.warning(f"Reranker load on {device} failed: {e}; retrying on cpu")
            try:
                _reranker = CrossEncoder('cross-encoder/ms-marco-MiniLM-L-6-v2', device='cpu')
                return _reranker
            except Exception:
                logging.warning("Reranker not available; proceeding without it")
                return None
    except Exception:
        logging.warning("Reranker not available; proceeding without it")
        return None

def _rerank(query: str, candidates: List[Dict[str, Any]], topk: int = 20) -> List[Dict[str, Any]]:
    rr = _load_reranker()
    if rr is None or not candidates:
        return candidates
    pairs = []
    for c in candidates:
        text = ' '.join([
            str(c.get('location') or ''),
            str(c.get('overview') or ''),
            str(c.get('amenities') or ''),
            str(c.get('layout') or ''),
            str(c.get('feature_summary') or ''),
        ])
        pairs.append((query, text))
    try:
        scores = rr.predict(pairs)
        for c, s in zip(candidates, scores):
            c['similarity'] = float(0.7 * c.get('similarity', 0.0) + 0.3 * float(s))
        candidates.sort(key=lambda x: x['similarity'], reverse=True)
    except Exception:
        pass
    return candidates[:topk]

def _ensure_psc_schema(conn) -> Dict[str, bool]:
    cols = {}
    with conn.cursor() as cur:
        cur.execute("SHOW COLUMNS FROM property_inspection_speech_clubbed")
        for row in cur.fetchall():
            cols[row['Field']] = True
    return cols


def _compact_words(text: str, max_words: int) -> str:
    t = str(text or '').strip()
    if not t:
        return ''
    # Normalize common newline encodings so the text is readable and tokenization is stable.
    # Some stored summaries contain literal "\\n" sequences; others contain real newlines.
    t = t.replace('\\n', ' ').replace('\n', ' ').replace('\r', ' ')
    t = ' '.join(t.split())
    words = t.split()
    if len(words) <= max_words:
        return t
    return ' '.join(words[:max_words]).strip()


def _compact_chars(text: str, max_chars: int) -> str:
    """Normalize whitespace and cap by character count.

    This is better than word-capping when we want to preserve more of a long
    structured blob (like feature_summary) for chunking.
    """
    t = str(text or '').strip()
    if not t:
        return ''
    t = t.replace('\\n', '\n')  # convert literal \n to real newline
    # Remove some known noisy error payloads that occasionally get appended.
    # Example: "FEATURES DETECTED: - {'error': {'code': 'BadRequest', ...}}"
    if "{'error'" in t or '"error"' in t:
        t = t.replace("{'error':", "error:")
        t = t.replace('"error":', 'error:')
    # Normalize whitespace
    t = t.replace('\r', '\n')
    # Keep newlines but collapse excessive blank lines/spaces.
    # Also drop some known noisy error blobs that occasionally get appended to feature summaries.
    lines = []
    for ln in t.split('\n'):
        s = (ln or '').strip()
        if not s:
            continue
        low = s.lower()
        if 'invalid image data' in low:
            continue
        if 'badrequest' in low and 'invalid image' in low:
            continue
        # Drop lines that look like raw error dicts serialized into text
        if "{'error'" in s or '"error"' in s:
            if 'code' in low and 'message' in low:
                continue
        lines.append(s)
    t = '\n'.join(lines)
    if max_chars and len(t) > max_chars:
        t = t[:max_chars].rstrip()
    return t


def _build_embedding_club_new_text(property_row: Dict[str, Any], psc_row: Dict[str, Any]) -> str:
    """Build a short but information-dense text blob for `embedding_club_new`.

    Requirement: always include core `property` table fields (as available) such as
    location/price/overview/layout/amenities, along with PSC-derived text (feature_summary/vKeywordText).

    Notes:
    - We keep this compact because CLIP-based embedding models are sensitive to token limits.
    - Longer text can still be handled via optional chunking in `_encode_text_long`.
    """
    parts: List[str] = []

    # If we can chunk long text, we can afford to include more detail.
    use_langchain = os.environ.get('USE_LANGCHAIN_SPLITTER', '0') in ('1', 'true', 'True')
    # Cap feature_summary by chars (not words) so long structured text is preserved for chunking.
    try:
        fs_max_chars = int(os.environ.get('FEATURE_SUMMARY_MAX_CHARS', '24000' if use_langchain else '1200'))
    except Exception:
        fs_max_chars = 24000 if use_langchain else 1200

    fs_words = 120 if use_langchain else 18
    overview_words = 80 if use_langchain else 18
    amenities_words = 40 if use_langchain else 12
    layout_words = 24 if use_langchain else 8
    location_words = 12 if use_langchain else 8
    tags_words = 20 if use_langchain else 10
    keywords_words = 30 if use_langchain else 12

    # Strongest signal first
    fs = (psc_row or {}).get('feature_summary') or property_row.get('feature_summary')
    if fs:
        # Use char-capping so we can keep a larger slice of structured summaries.
        fs_clean = _compact_chars(fs, fs_max_chars)
        if fs_clean:
            # For readability (and to keep fields separated), keep newlines inside feature_summary.
            parts.append("feature_summary:\n" + fs_clean)

    # Property table fields the user explicitly wants included
    if property_row.get('vLocation'):
        parts.append("location: " + _compact_words(property_row.get('vLocation'), location_words))
    if property_row.get('vLayout'):
        parts.append("layout: " + _compact_words(property_row.get('vLayout'), layout_words))
    if property_row.get('vAmenities'):
        parts.append("amenities: " + _compact_words(property_row.get('vAmenities'), amenities_words))
    if property_row.get('vOverview'):
        parts.append("overview: " + _compact_words(property_row.get('vOverview'), overview_words))

    # Helpful metadata
    if property_row.get('vComplexName'):
        parts.append("complex: " + _compact_words(property_row.get('vComplexName'), 8))
    if property_row.get('vTags'):
        parts.append("tags: " + _compact_words(property_row.get('vTags'), tags_words))

    # Price (keep compact and stable)
    try:
        if property_row.get('iPriceListed'):
            parts.append(f"listed_price_cr: {float(property_row.get('iPriceListed')):.2f}")
        elif property_row.get('iPrice'):
            parts.append(f"price_cr: {float(property_row.get('iPrice')):.2f}")
    except Exception:
        pass

    # Fallback textual keywords (kept short)
    vk = (psc_row or {}).get('vKeywordText')
    if vk:
        parts.append("keywords: " + _compact_words(vk, keywords_words))

    return "\n".join([p for p in parts if p]).strip()


def _encode_text_long(text: str) -> List[float]:
    """Encode longer text robustly.

    - Default: encode compacted text directly.
    - Optional improvement: if `USE_LANGCHAIN_SPLITTER=1` and langchain_text_splitters is installed,
      split text into chunks and combine (append) the chunk embeddings.
    """
    t = (text or '').strip()
    if not t:
        return []

    use_langchain = os.environ.get('USE_LANGCHAIN_SPLITTER', '0') in ('1', 'true', 'True')
    if not use_langchain:
        return _encode_text_cached(t)

    try:
        from langchain_text_splitters import RecursiveCharacterTextSplitter
        try:
            chunk_size = int(os.environ.get('LANGCHAIN_CHUNK_SIZE', '200'))
        except Exception:
            chunk_size = 200
        try:
            chunk_overlap = int(os.environ.get('LANGCHAIN_CHUNK_OVERLAP', '30'))
        except Exception:
            chunk_overlap = 30
        try:
            max_chunks = int(os.environ.get('LANGCHAIN_MAX_CHUNKS', '8'))
        except Exception:
            max_chunks = 8

        splitter = RecursiveCharacterTextSplitter(chunk_size=chunk_size, chunk_overlap=chunk_overlap)
        chunks = splitter.split_text(t)
    except Exception:
        chunks = []

    if not chunks:
        return _encode_text_cached(t)

    vecs: List[List[float]] = []
    for ch in chunks[:max_chunks]:
        try:
            v = _encode_text_cached(ch)
            if v and len(v) == _ann_dim:
                vecs.append(v)
        except Exception:
            continue
    if not vecs:
        return _encode_text_cached(t)
    return _combine_vectors(vecs)


def _compute_embedding_club_new_for_property(conn, property_row: Dict[str, Any]) -> List[float]:
    """Compute embedding_club_new.

    Requirements:
    - Must include `property` table fields like price/location/overview/layout/amenities.
    - Must prefer descriptive text (feature_summary) when present.
    - Does NOT use `vKeywordEmbedding`.

    Returns normalized 512-d list or empty list on failure.
    """
    pid = int(property_row.get('iPropertyID'))
    with conn.cursor() as cur:
        cur.execute("SELECT vKeywordEmbedding, vKeywordText, feature_summary FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
        row = cur.fetchone()
    if not row:
        return []

    text_blob = _build_embedding_club_new_text(property_row, row)
    if not text_blob:
        return []

    try:
        # Prefer cached encoder; optionally chunk with LangChain splitter
        vec = _encode_text_long(text_blob) if _encode_text_cached is not None else []
        if not vec and get_model is not None:
            model = get_model()
            vec = model.encode(text_blob, convert_to_numpy=True, show_progress_bar=False).astype(np.float32).tolist()
        if vec and len(vec) == _ann_dim:
            return _normalize(vec)
    except Exception:
        pass
    return []

def _compute_property_embedding(model, row: Dict[str, Any], conn) -> List[float]:
    # Build text corpus
    parts = []
    # Core textual fields from property table
    for key in ('vLocation','vLayout','vOverview','vAmenities','vComplexName','vTags','vNotes'):
        if row.get(key):
            parts.append(str(row.get(key)))
    # include feature summary from psc
    with conn.cursor() as cur2:
        cur2.execute("SELECT feature_summary, vKeywordEmbedding FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (row['iPropertyID'],))
        r2 = cur2.fetchone()
        if r2:
            if r2.get('feature_summary'):
                parts.append(str(r2['feature_summary']))
            if r2.get('vKeywordEmbedding'):
                parts.append(str(r2['vKeywordEmbedding']))
    # numeric fields as text
    try:
        if row.get('iPrice'):
            parts.append(f"price {float(row['iPrice']):.2f} cr")
        if row.get('iPriceListed'):
            parts.append(f"listed price {float(row['iPriceListed']):.2f} cr")
    except Exception:
        pass
    try:
        if row.get('iArea'):
            parts.append(f"area {float(row['iArea']):.0f} sq m")
        if row.get('iAreaBuiltUp'):
            parts.append(f"built up {float(row['iAreaBuiltUp']):.0f} sq m")
    except Exception:
        pass

    # categorical fields as readable text
    try:
        if row.get('cDevelStatus') is not None:
            parts.append("development status " + ("developed" if str(row.get('cDevelStatus')) == 'Y' else "under development"))
        if row.get('cClearTitle') is not None:
            parts.append("clear title " + ("yes" if str(row.get('cClearTitle')) == 'Y' else "no"))
        if row.get('cFeature') is not None:
            parts.append("featured " + ("yes" if str(row.get('cFeature')) == 'Y' else "no"))
        if row.get('cStatus'):
            parts.append(f"status {row.get('cStatus')}")
        if row.get('cCode'):
            parts.append(f"code {row.get('cCode')}")
    except Exception:
        pass

    text_blob = ' \n '.join(parts).strip()
    tvec = _encode_text_cached(text_blob) if text_blob else []

    # image mean embedding
    imgs: List[List[float]] = []
    with conn.cursor() as cur3:
        cur3.execute("SELECT bImage_embedding FROM inspection_pics WHERE iPropertyID=%s AND bImage_embedding IS NOT NULL LIMIT 50", (row['iPropertyID'],))
        for r3 in cur3.fetchall():
            try:
                emb = json.loads(r3['bImage_embedding'])
                if isinstance(emb, list) and len(emb) == _ann_dim:
                    imgs.append(emb)
            except Exception:
                continue
    img_vec = []
    if imgs:
        img_vec = _normalize(np.mean(np.array(imgs, dtype=np.float32), axis=0).tolist())

    combined = _combine_vectors([tvec, img_vec])
    return combined

@app.post("/build_embeddings_club")
def build_embeddings_club(property_id: Optional[int] = None, limit: int = 200, append: bool = True, process_all: bool = False, batch_size: int = 500, max_id: Optional[int] = None):
    conn = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor, autocommit=True)
    try:
        cols = _ensure_psc_schema(conn)
        if 'embedding_club' not in cols:
            return {"status":"error","message":"Column embedding_club not found in property_inspection_speech_clubbed. Aborting without schema change."}

        model = get_model()
        updated = 0
        appended = 0
        processed = 0
        last_min_id: Optional[int] = None

        def _process_rows(rows_local):
            nonlocal updated, appended, processed
            nonlocal last_min_id
            for row in rows_local:
                processed += 1
                try:
                    emb = _compute_property_embedding(model, row, conn)
                    if not emb:
                        continue
                    emb_to_store = emb
                    # always append or update embedding_club
                    with conn.cursor() as curu:
                        curu.execute("SELECT iClubID, embedding_club FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (row['iPropertyID'],))
                        ex = curu.fetchone()
                        if ex:
                            # combine with existing embedding if append enabled and valid
                            if append and ex.get('embedding_club'):
                                try:
                                    old = json.loads(ex['embedding_club'])
                                    if isinstance(old, list) and len(old) == _ann_dim and len(emb) == _ann_dim:
                                        emb_to_store = _combine_vectors([old, emb])
                                        appended += 1
                                except Exception:
                                    pass
                            emb_json = json.dumps(emb_to_store)
                            curu.execute("UPDATE property_inspection_speech_clubbed SET embedding_club=%s, last_embedding_update=NOW() WHERE iClubID=%s", (emb_json, ex['iClubID']))
                        else:
                            emb_json = json.dumps(emb_to_store)
                            curu.execute("INSERT INTO property_inspection_speech_clubbed (iPropertyID, embedding_club, cStatus, last_embedding_update) VALUES (%s,%s,'A',NOW())", (row['iPropertyID'], emb_json))
                except Exception as e:
                    logging.warning(f"Failed embedding for property {row.get('iPropertyID')}: {e}")
                    continue

                # Compute and store embedding_club_new when building embeddings
                try:
                    cols = _ensure_psc_schema(conn)
                    if 'embedding_club_new' in cols:
                        new_emb = _compute_embedding_club_new_for_property(conn, row)
                        if new_emb and len(new_emb) == _ann_dim:
                            try:
                                # If an existing embedding exists, append by combining
                                with conn.cursor() as curn:
                                    curn.execute("SELECT embedding_club_new FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (row['iPropertyID'],))
                                    ex = curn.fetchone()
                                combined = new_emb
                                if ex and ex.get('embedding_club_new'):
                                    try:
                                        old_arr = json.loads(ex.get('embedding_club_new')) if isinstance(ex.get('embedding_club_new'), str) else ex.get('embedding_club_new')
                                        if isinstance(old_arr, list) and len(old_arr) == _ann_dim:
                                            combined = _combine_vectors([old_arr, new_emb])
                                    except Exception:
                                        pass
                                new_json = json.dumps(combined)
                                with conn.cursor() as curn:
                                    curn.execute("UPDATE property_inspection_speech_clubbed SET embedding_club_new=%s, last_embedding_update=NOW() WHERE iPropertyID=%s AND cStatus='A'", (new_json, row['iPropertyID']))
                            except Exception:
                                # Fallback to direct write of new emb if combine fails
                                new_json = json.dumps(new_emb)
                                with conn.cursor() as curn:
                                    curn.execute("UPDATE property_inspection_speech_clubbed SET embedding_club_new=%s, last_embedding_update=NOW() WHERE iPropertyID=%s AND cStatus='A'", (new_json, row['iPropertyID']))
                            updated += 1
                except Exception as e:
                    logging.warning(f"Failed to compute embedding_club_new for property {row.get('iPropertyID')}: {e}")
            # track min id of this batch to enable paging
            try:
                if rows_local:
                    m = min(int(r['iPropertyID']) for r in rows_local if 'iPropertyID' in r)
                    if last_min_id is None:
                        last_min_id = m
                    else:
                        last_min_id = min(last_min_id, m)
            except Exception:
                pass

        if property_id is not None:
            with conn.cursor() as cur:
                cur.execute("SELECT * FROM property WHERE iPropertyID=%s", (property_id,))
                rows = cur.fetchall()
            _process_rows(rows)
        elif process_all:
            # Iterate in descending id batches for scalability
            last_id = None
            with conn.cursor() as cur:
                cur.execute("SELECT MAX(iPropertyID) AS max_id FROM property WHERE cStatus IN ('I','A')")
                r = cur.fetchone()
                last_id = int(r['max_id'] or 0)
            while last_id and last_id > 0:
                with conn.cursor() as cur:
                    cur.execute(
                        "SELECT * FROM property WHERE cStatus IN ('I','A') AND iPropertyID <= %s ORDER BY iPropertyID DESC LIMIT %s",
                        (last_id, batch_size),
                    )
                    batch_rows = cur.fetchall()
                if not batch_rows:
                    break
                _process_rows(batch_rows)
                # advance
                last_id = min(int(r['iPropertyID']) for r in batch_rows) - 1
        else:
            with conn.cursor() as cur:
                if max_id is not None:
                    cur.execute("SELECT * FROM property WHERE cStatus IN ('I','A') AND iPropertyID <= %s ORDER BY iPropertyID DESC LIMIT %s", (max_id, limit))
                else:
                    cur.execute("SELECT * FROM property WHERE cStatus IN ('I','A') ORDER BY iPropertyID DESC LIMIT %s", (limit,))
                rows = cur.fetchall()
            _process_rows(rows)

        # Rebuild ANN index in background if enabled
        if _use_ann and AnnoyIndex is not None:
            def _reb():
                c2 = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor)
                try:
                    _ensure_ann_index(c2)
                finally:
                    c2.close()
            threading.Thread(target=_reb, daemon=True).start()

        next_max_id = (last_min_id - 1) if last_min_id is not None else None
        return {"status":"ok","updated":updated, "appended": appended, "processed": processed, "append_mode": append, "process_all": process_all, "next_max_id": next_max_id}
    finally:
        try:
            conn.close()
        except Exception:
            pass

@app.post("/rebuild_index")
def rebuild_index():
    if not _use_ann or AnnoyIndex is None:
        return {"status":"disabled"}
    conn = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor)
    try:
        ok = _ensure_ann_index(conn)
        return {"status":"ok" if ok else "empty"}
    finally:
        try:
            conn.close()
        except Exception:
            pass

@app.post("/search", response_model=SearchResponse)
def search(req: SearchRequest):
    # Wrap the search flow in a broad try/except to capture unexpected errors and log full tracebacks
    try:
        # Parse intent
        parsed = parse_query(ParseRequest(text=req.query))
        cleaned = parsed.cleaned_query
        min_cr = parsed.min_price_cr
        max_cr = parsed.max_price_cr
        locations = parsed.locations

        # Embed cleaned query when needed
        model = get_model()
        try:
            qvec = model.encode(cleaned, convert_to_numpy=True, show_progress_bar=False)
            qvec = qvec.astype(np.float32).tolist()
            embedding_failed = False
        except Exception:
            qvec = []
            embedding_failed = True

        # Placeholder for optional lazy-imported RAG helpers (set only when needed)
        rag_module = None

        # If RAG is the default but the service isn't configured for RAG, fall back to classic search
        # This removes the need for callers to toggle 'rag' explicitly and avoids returning 400 errors when RAG is disabled.
        if req.search_type == 'rag' and os.environ.get('RAG_ENABLED', '0') != '1':
            logging.info("RAG mode not enabled (RAG_ENABLED != 1); falling back to classic search behavior")
            req.search_type = 'hybrid'

        # DB fetch
        conn = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor)
        try:
            # Smart search mode: LangChain-powered intent extraction + filtered semantic search
            if req.search_type == 'smart' or (req.search_type == 'rag' and (req.rag_mode or '').lower() == 'smart'):
                try:
                    from services import rag_langchain
                    
                    # Define embedding function for the smart search
                    def embed_text(text: str) -> List[float]:
                        vec = model.encode(text, convert_to_numpy=True, show_progress_bar=False)
                        return vec.astype(np.float32).tolist()
                    
                    result = rag_langchain.search_with_intent(
                        conn=conn,
                        query=req.query,
                        embedding_func=embed_text,
                        top_k=int(req.limit or 10),
                        use_langchain=req.use_langchain
                    )
                    
                    # Format results for response
                    properties = []
                    for r in result.get('results', []):
                        prop = {
                            'property_id': r['property_id'],
                            'similarity': float(r.get('similarity', 0.0)),
                            'similarity_percentage': round(float(r.get('similarity', 0.0)) * 100, 2),
                            'visual_similarity': 0.0,
                            'text_similarity': float(r.get('base_similarity', 0.0)),
                            'has_images': False,
                            'property_code': r.get('property_code'),
                            'location': r.get('location'),
                            'price': r.get('price'),
                            'price_listed': r.get('price_listed'),
                            'overview': r.get('overview'),
                            'amenities': r.get('amenities'),
                            'layout': r.get('layout'),
                            'complex_name': r.get('complex_name'),
                            'feature_summary': r.get('feature_summary'),
                            'boost': r.get('boost', 1.0),
                        }

                        # Generate explanation if requested
                        if req.rag_include_explanations:
                            try:
                                explanation = rag_langchain.generate_property_explanation(req.query, r)
                                if explanation:
                                    prop['explanation'] = explanation
                            except Exception:
                                pass

                        properties.append(prop)
                
                    return {
                        'query': req.query,
                        'total_results': len(properties),
                        'properties': properties,
                        'search_intent': result.get('intent', {}),
                        'search_explanation': result.get('explanation', ''),
                        'total_filtered': result.get('total_filtered', 0),
                    }

                except Exception as e:
                    logging.exception("Smart search failed")
                    req.search_type = 'rag'
                    req.rag_mode = 'rerank'

        except Exception as e:
            logging.exception(f"DB fetch failed: {e}")
            # Fallback to RAG
            req.search_type = 'rag'
            req.rag_mode = 'rerank'

        # RAG mode: use retrieval + rerank or LLM explanations
        if req.search_type == 'rag':
            try:
                pass
            except Exception:
                # no-op placeholder to ensure the top-level try/except can capture RAG errors with a full traceback
                raise

            # Ensure RAG is explicitly enabled via env var to avoid surprise LLM usage
            if os.environ.get('RAG_ENABLED', '0') != '1':
                from fastapi import HTTPException
                raise HTTPException(status_code=400, detail="RAG mode is disabled on this service (set RAG_ENABLED=1 to enable)")

            try:
                rag_module = _get_rag_module()
            except Exception as e:
                raise HTTPException(status_code=500, detail=f"Failed to load RAG module: {e}")

            if embedding_failed or not qvec:
                from fastapi import HTTPException
                raise HTTPException(status_code=400, detail="embedding_failed")
            # Retrieve candidates: support parent-child mode (image->property) or clubbed embeddings
            if (req.rag_mode or '').lower() == 'parent_child':
                # Parent-Child retrieval with optional location-first prefilter
                allowed_parents = None
                if locations:
                    try:
                        loc_matches = rag_module.find_property_ids_by_location(conn, locations)
                        if loc_matches:
                            allowed_parents = set(loc_matches)
                            logging.info(f"Applying location prefilter, matched {len(loc_matches)} properties for locations={locations}")
                    except Exception as e:
                        logging.warning(f"Location prefilter failed: {e}")
                parents = rag_module.retrieve_candidates_by_child_embeddings(
                    conn,
                    qvec,
                    top_k_children=int(req.rag_top_k_retrieval or 500),
                    top_k_parents=int(req.rag_top_k_retrieval or 200),
                    allowed_parent_ids=allowed_parents
                )
                # Convert to same candidate shape used by rerankers (use combined_score as similarity)
                candidates_rag = []
                for p in parents:
                    c = {
                        'property_id': int(p['property_id']),
                        'similarity': float(p.get('combined_score', 0.0)),
                        'location': p.get('location'),
                        'overview': p.get('overview'),
                        'feature_summary': p.get('feature_summary'),
                        'price': p.get('price'),
                        'price_listed': p.get('price_listed'),
                        'property_code': p.get('property_code'),
                        'embedding_count': 0,
                        'matched_images': p.get('matched_images', []),
                    }
                    candidates_rag.append(c)
            else:
                # Default retrieval via clubbed embeddings
                candidates_rag = rag_module.retrieve_candidates_by_club(conn, qvec, top_k=int(req.rag_top_k_retrieval or 200))

            if not candidates_rag:
                return SearchResponse(query=req.query, total_results=0, properties=[])
            # Rerank
            # Determine rerank mode: prefer local agent if configured and rag_mode indicates llm/agent
            # Use the larger of rag_top_k_rerank and limit to ensure we have enough candidates after reranking
            effective_rerank_k = max(int(req.rag_top_k_rerank or 20), int(req.limit or 10))
            reranked = None
            if (req.rag_mode or '').lower() in ('llm', 'agent') and os.environ.get('RAG_LOCAL_ENABLED', '0') == '1':
                try:
                    from services import rag_agent
                    reranked = rag_agent.agent_rerank_and_explain(req.query, candidates_rag, top_k=effective_rerank_k)
                except Exception as e:
                    logging.warning(f"Local agent rerank failed: {e}")
                    reranked = None

            if reranked is None:
                if (req.rag_mode or '').lower() == 'llm':
                    reranked = rag_module.llm_rerank_explain(req.query, candidates_rag, top_k=effective_rerank_k)
                else:
                    reranked = rag_module.rerank_cross_encoder(req.query, candidates_rag, top_k=effective_rerank_k)

            # Post-process: ensure strong retrieval matches aren't accidentally filtered out by reranker
            # If a property had a high retrieval similarity, but isn't present in the reranked top-K, inject it so users see relevant results.
            try:
                retrieval_sims = {int(c['property_id']): float(c.get('similarity', 0.0)) for c in candidates_rag}
                HIGH_RETRIEVAL_THRESHOLD = float(os.environ.get('HIGH_RETRIEVAL_THRESHOLD', 0.7))
                reranked_ids = {int(c['property_id']) for c in (reranked or [])}
                for pid, sim in retrieval_sims.items():
                    if sim >= HIGH_RETRIEVAL_THRESHOLD and pid not in reranked_ids:
                        # Add fallback candidate using retrieval similarity as combined_score
                        reranked.append({
                            'property_id': pid,
                            'similarity': sim,
                            'combined_score': sim,
                            'rerank_score': 0.0,
                        })
            except Exception:
                pass

            # Rely on the cross-encoder reranker for semantic ranking of candidates. No manual score bumps here.
            # If reranker isn't available, the candidates remain as returned from retrieval.
            # Format results to match SearchResponse/PropertyResult fields
            # Sort reranked to ensure these injected items are correctly ordered
            reranked = sorted(reranked, key=lambda x: x.get('combined_score', x.get('similarity', 0.0)), reverse=True)

            # Compute feature-token matched property IDs (non-fatal)
            feature_matched_ids = set()
            try:
                feats = []
                try:
                    feats = parsed.tokens.get('features') if parsed and getattr(parsed, 'tokens', None) else []
                except Exception:
                    feats = []
                if feats:
                    # use the joined phrase list to find matching properties
                    feature_matched_ids = _compute_feature_matched_ids(conn, ' '.join([str(f) for f in feats]))
            except Exception:
                feature_matched_ids = set()

            results = []
            for c in reranked:
                prop_id = int(c['property_id'])
                has_images = bool(int(c.get('embedding_count', 0)))
                image_url = None
                image_name = None
                if has_images:
                    cur2 = conn.cursor()
                    try:
                        cur2.execute("SELECT vName FROM inspection_pics WHERE iPropertyID=%s AND bImage_embedding IS NOT NULL LIMIT 1", (prop_id,))
                        one = cur2.fetchone()
                        if one and one.get('vName'):
                            image_name = one['vName']
                            image_url = f"/internship/pmg_crm_stage/public/uploads/inspection_images/{image_name}"
                    finally:
                        cur2.close()

                similarity = float(c.get('_adjusted_score', c.get('combined_score', c.get('similarity', 0.0))))
                res = {
                    'property_id': prop_id,
                    'similarity': similarity,
                    'visual_similarity': 0.0,
                    'text_similarity': 0.0,
                    'has_images': has_images,
                    'property_code': c.get('property_code'),
                    'location': c.get('location'),
                    'price': c.get('price'),
                    'price_listed': c.get('price_listed'),
                    'complex_name': c.get('complex_name'),
                    'layout': c.get('layout'),
                    'overview': c.get('overview'),
                    'amenities': c.get('amenities'),
                    'area': None,
                    'area_built_up': None,
                    'date_of_registration': None,
                    'development_status': None,
                    'possession_date': None,
                    'brokerage_percentage': None,
                    'clear_title': None,
                    'tags': None,
                    'featured': None,
                    'status': None,
                    'notes': None,
                    'feature_summary': c.get('feature_summary'),
                    'visual_features': None,
                    'has_visual_features': bool(c.get('feature_summary')),
                    'embedding_count': int(c.get('embedding_count', 0)),
                    'image_url': image_url,
                    'image_name': image_name,
                    # Parent-child matched images (if present)
                    'matched_images': c.get('matched_images', []),
                }
                # Optionally include explanation/llm_score when provided by reranker and requested
                if req.rag_include_explanations and c.get('explanation'):
                    res['explanation'] = c.get('explanation')
                if c.get('llm_score') is not None:
                    try:
                        res['llm_score'] = float(c.get('llm_score'))
                    except Exception:
                        pass

                # Hard filter: skip any property missing either location or price (treating placeholders as missing)
                try:
                    def _is_missing(val):
                        try:
                            return rag_module._is_missing_value(val)
                        except Exception:
                            return val is None or (isinstance(val, str) and not str(val).strip())
                    loc_val = c.get('location')
                    price_val = c.get('price') if c.get('price') is not None else c.get('price_listed')
                    price_missing = (price_val is None) or (isinstance(price_val, str) and _is_missing(price_val))
                    if _is_missing(loc_val) or price_missing:
                        # skip this property if either field missing
                        continue
                except Exception:
                    # If anything goes wrong, don't crash the whole request; continue processing normally
                    pass
                # Apply small boosts to favor properties with feature_summary and matched images
                try:
                    fs_boost = float(os.environ.get('FEATURE_SUMMARY_BOOST', '0.05'))
                except Exception:
                    fs_boost = 0.05
                try:
                    img_boost = float(os.environ.get('IMAGE_MATCH_BOOST', '0.05'))
                except Exception:
                    img_boost = 0.05

                bonus = 0.0
                has_desc = False
                # Check for actual non-empty content in text fields
                if res.get('feature_summary') and str(res.get('feature_summary')).strip():
                    bonus += fs_boost
                    has_desc = True
                if res.get('overview') and str(res.get('overview')).strip():
                    has_desc = True
                if res.get('location') and str(res.get('location')).strip():
                    has_desc = True
                # matched_images is present for parent-child RAG
                if res.get('matched_images') and len(res.get('matched_images')) > 0:
                    bonus += img_boost
                    has_desc = True
                if res.get('embedding_count') and int(res.get('embedding_count',0)) > 0:
                    has_desc = True
                # Also check the has_content flag from retrieval if available
                if c.get('has_content'):
                    has_desc = True

                # Apply feature token boost if matched
                try:
                    ft_boost = float(os.environ.get('FEATURE_TOKEN_BOOST', '0.15'))
                except Exception:
                    ft_boost = 0.15
                if prop_id in feature_matched_ids:
                    bonus += ft_boost

                if bonus:
                    try:
                        res['similarity'] = min(1.0, float(res['similarity']) * (1.0 + float(bonus)))
                    except Exception:
                        pass

                # Deprioritize or filter items with no useful metadata according to request params
                try:
                    deprioritize = bool(getattr(req, 'deprioritize_empty', True))
                    hard_filter = bool(getattr(req, 'hard_filter_empty', False))  # Default to False
                except Exception:
                    deprioritize = True
                    hard_filter = True  # Default to filtering out empty results

                if not has_desc:
                    # When hard_filter is enabled, ALWAYS skip properties without content
                    if hard_filter:
                        # skip adding this result - no exceptions
                        continue
                    
                    # If not hard filtering, check if we should preserve high retrieval matches
                    try:
                        HIGH_RETRIEVAL_THRESHOLD = float(os.environ.get('HIGH_RETRIEVAL_THRESHOLD', '0.7'))
                        high_retrieval = False
                        if 'retrieval_sims' in locals() and isinstance(retrieval_sims, dict):
                            high_retrieval = float(retrieval_sims.get(prop_id, 0.0)) >= HIGH_RETRIEVAL_THRESHOLD
                    except Exception:
                        high_retrieval = False

                    if high_retrieval:
                        # preserve high retrieval matches even if metadata is empty (only when not hard filtering)
                        pass
                    elif deprioritize:
                        try:
                            penalty = float(os.environ.get('DEPRIORITIZE_PENALTY', '0.2'))
                            res['similarity'] = float(res['similarity']) * (1.0 - penalty)
                        except Exception:
                            res['similarity'] = float(res['similarity']) * 0.8

                res['similarity_percentage'] = round(res['similarity'] * 100.0, 2)
                # lightweight formatting for price/area
                try:
                    if res.get('price') is not None:
                        res['price_formatted'] = _format_price_cr(float(res['price']))
                except Exception:
                    pass
                results.append(res)

            results.sort(key=lambda x: x['similarity'], reverse=True)
            # truncate to limit
            top = results[: max(1, int(req.limit or 10))]
            return SearchResponse(query=req.query, total_results=len(top), properties=top)

        candidates = []
        if _use_ann and _ensure_ann_index(conn) and qvec and len(qvec) == _ann_dim:
            candidates = _get_ann_candidates(qvec, topn=500)
        with conn.cursor() as cur:
            # Build SELECT list defensively based on available columns/tables
            prop_cols = set(db.get_table_columns(conn, 'property'))
            # start SELECT with DISTINCT and the primary id in a single token to avoid stray commas
            select_parts = [
                "SELECT DISTINCT p.iPropertyID",
            ]
            if 'cCode' in prop_cols:
                select_parts.append("p.cCode as property_code")
            if 'vLocation' in prop_cols:
                select_parts.append("p.vLocation")
            if 'iPrice' in prop_cols:
                select_parts.append("p.iPrice")
            if 'iPriceListed' in prop_cols:
                select_parts.append("p.iPriceListed")
            if 'vComplexName' in prop_cols:
                select_parts.append("p.vComplexName")
            if 'vLayout' in prop_cols:
                select_parts.append("p.vLayout")
            if 'vOverview' in prop_cols:
                select_parts.append("p.vOverview")
            if 'vAmenities' in prop_cols:
                select_parts.append("p.vAmenities")
            if 'iArea' in prop_cols:
                select_parts.append("p.iArea")
            if 'iAreaBuiltUp' in prop_cols:
                select_parts.append("p.iAreaBuiltUp")
            if 'dDor' in prop_cols:
                select_parts.append("p.dDor as date_of_registration")
            if 'cDevelStatus' in prop_cols:
                select_parts.append("p.cDevelStatus as development_status")
            if 'dPossessionDate' in prop_cols:
                select_parts.append("p.dPossessionDate as possession_date")
            if 'fBrokeragePerc' in prop_cols:
                select_parts.append("p.fBrokeragePerc as brokerage_percentage")
            if 'cClearTitle' in prop_cols:
                select_parts.append("p.cClearTitle as clear_title")
            if 'vTags' in prop_cols:
                select_parts.append("p.vTags as tags")
            if 'cFeature' in prop_cols:
                select_parts.append("p.cFeature as featured")
            if 'cStatus' in prop_cols:
                select_parts.append("p.cStatus as status")
            if 'vNotes' in prop_cols:
                select_parts.append("p.vNotes as notes")
            if 'feature_summary' in prop_cols:
                select_parts.append("p.feature_summary")

            # Subselects from inspection_pics
            select_parts.append("(SELECT ip.bImage_embedding FROM inspection_pics ip WHERE ip.iPropertyID = p.iPropertyID AND ip.bImage_embedding IS NOT NULL LIMIT 1) as bImage_embedding")
            select_parts.append("(SELECT COUNT(*) FROM inspection_pics ip2 WHERE ip2.iPropertyID = p.iPropertyID AND ip2.bImage_embedding IS NOT NULL) as embedding_count")

            # Optional: text_embedding from property_embeddings if table exists
            try:
                cur.execute("SHOW TABLES LIKE 'property_embeddings'")
                if cur.fetchone():
                    select_parts.append("(SELECT pe.vEmbedding FROM property_embeddings pe WHERE pe.iPropertyID = p.iPropertyID LIMIT 1) as text_embedding")
            except Exception:
                pass

            # Clubbed embedding and visual features from PSC
            select_parts.append("(SELECT COALESCE(psc.embedding_club_new, psc.embedding_club) FROM property_inspection_speech_clubbed psc WHERE psc.iPropertyID = p.iPropertyID AND psc.cStatus = 'A' LIMIT 1) as embedding_club")
            # Legacy club embedding (may be multi-vector / chunked)
            select_parts.append("(SELECT psc.embedding_club FROM property_inspection_speech_clubbed psc WHERE psc.iPropertyID = p.iPropertyID AND psc.cStatus = 'A' LIMIT 1) as embedding_club_legacy")
            select_parts.append("(SELECT psc.feature_summary FROM property_inspection_speech_clubbed psc WHERE psc.iPropertyID = p.iPropertyID AND psc.cStatus = 'A' LIMIT 1) as visual_features")
            select_parts.append("(SELECT psc.vKeywordEmbedding FROM property_inspection_speech_clubbed psc WHERE psc.iPropertyID = p.iPropertyID AND psc.cStatus = 'A' LIMIT 1) as visual_keywords")

            base_select = ", ".join(select_parts) + " FROM property p WHERE p.cStatus IN ('I','A')"
            where = ""
            params = []
            if candidates:
                # Limit to ANN candidates
                placeholders = ",".join(["%s"] * len(candidates))
                where = f" AND p.iPropertyID IN ({placeholders})"
                params = candidates
            order = " ORDER BY embedding_count DESC, p.iPropertyID"
            sql = base_select + where + order
            try:
                cur.execute(sql, params)
                rows = cur.fetchall()
            except Exception as e:
                # Provide clearer debugging info in errors
                logging.exception(f"SQL execution failed. SQL: {sql} Params: {params}")
                # Also append to a debug log file for quick inspection
                try:
                    import traceback
                    with open(os.path.join(os.getcwd(), 'debug_api_calls.log'), 'a', encoding='utf-8') as f:
                        f.write("\n[SQL_ERROR] " + datetime.now().strftime('%Y-%m-%d %H:%M:%S') + "\n")
                        f.write(sql + "\n")
                        f.write("Params: " + repr(params) + "\n")
                        f.write(''.join(traceback.format_exc()) + "\n")
                except Exception:
                    pass
                from fastapi import HTTPException
                raise HTTPException(status_code=500, detail=f"SQL error: {e}")

            results: List[Dict[str, Any]] = []
            for row in rows:
                prop_id = int(row.get('iPropertyID'))
                visual_sim = 0.0
                text_sim = 0.0

                # Budget factor (soft)
                price_cr = float(row.get('iPrice') or 0.0)
                budget_factor = 1.0
                if price_cr > 0:
                    if max_cr is not None and max_cr > 0 and price_cr > max_cr:
                        over_ratio = (price_cr - max_cr) / max(max_cr, 0.1)
                        budget_factor *= max(0.5, 1.0 - (over_ratio * 0.6))
                    if min_cr is not None and min_cr > 0 and price_cr < min_cr:
                        under_ratio = (min_cr - price_cr) / max(min_cr, 0.1)
                        budget_factor *= max(0.6, 1.0 - (under_ratio * 0.5))

                # Primary similarity using embedding_club if present
                if qvec:
                    for k in ("embedding_club", "embedding_club_legacy"):
                        if not row.get(k):
                            continue
                        try:
                            club = json.loads(row[k])
                            text_sim = max(text_sim, _club_similarity(qvec, club))
                        except Exception:
                            continue

                # Visual similarity (image embedding)
                if req.search_type in ("visual", "hybrid"):
                    if qvec and row.get('bImage_embedding'):
                        try:
                            img_vec = json.loads(row['bImage_embedding'])
                            raw_vs = _cosine(qvec, img_vec)
                            # validation with keywords in visual content
                            if raw_vs > 0.3:
                                visual_content = ' '.join([
                                    str(row.get('visual_features') or ''),
                                    str(row.get('feature_summary') or ''),
                                    str(row.get('visual_keywords') or ''),
                                    str(row.get('vAmenities') or ''),
                                    str(row.get('vOverview') or ''),
                                ]).lower()
                                qwords = [w for w in cleaned.lower().split(' ') if len(w) > 3]
                                has_kw = any(w in visual_content for w in qwords)
                                if raw_vs > 0.5:
                                    has_phrase = cleaned.lower() in visual_content
                                    strong_kw = any((len(w) > 4 and w in visual_content) for w in qwords)
                                    if has_phrase or strong_kw:
                                        visual_sim = raw_vs
                                elif has_kw:
                                    visual_sim = raw_vs
                            else:
                                visual_sim = raw_vs
                        except Exception:
                            pass

                    # fallback keyword similarity on visual fields
                    if (req.search_type in ("visual", "hybrid")) and (embedding_failed or visual_sim == 0.0):
                        visual_data = {
                            'visual_features': row.get('visual_features'),
                            'feature_summary': row.get('feature_summary'),
                            'visual_keywords': row.get('visual_keywords'),
                            'amenities': row.get('vAmenities'),
                            'overview': row.get('vOverview'),
                        }
                        visual_sim = _keyword_similarity(cleaned, visual_data)

                # Text similarity
                if req.search_type in ("text", "hybrid"):
                    max_text_sim = 0.0
                    if qvec and row.get('text_embedding'):
                        try:
                            txt_vec = json.loads(row['text_embedding'])
                            clip_ts = _cosine(qvec, txt_vec)
                            all_text = ' '.join([
                                str(row.get('vLocation') or ''),
                                str(row.get('vOverview') or ''),
                                str(row.get('vAmenities') or ''),
                                str(row.get('vLayout') or ''),
                            ]).lower()
                            qwords = [w for w in cleaned.lower().split(' ') if len(w) > 3]
                            if clip_ts > 0.3:
                                has_kw = any(w in all_text for w in qwords)
                                if clip_ts > 0.5:
                                    has_phrase = cleaned.lower().strip() in all_text
                                    if has_phrase or (has_kw and clip_ts < 0.7):
                                        max_text_sim = max(max_text_sim, clip_ts)
                                else:
                                    if has_kw:
                                        max_text_sim = max(max_text_sim, clip_ts)
                            else:
                                if any(all_text):
                                    max_text_sim = max(max_text_sim, clip_ts)
                        except Exception:
                            pass

                    # visual feature embeddings
                    if qvec and row.get('visual_feature_embeddings'):
                        try:
                            feats = json.loads(row['visual_feature_embeddings'])
                            if isinstance(feats, list):
                                for emb in feats:
                                    if isinstance(emb, list) and len(emb) == 512:
                                        simv = _cosine(qvec, emb)
                                        has_vis_content = bool(row.get('feature_summary') or row.get('visual_features'))
                                        if has_vis_content or simv < 0.5:
                                            max_text_sim = max(max_text_sim, simv)
                        except Exception:
                            pass

                    if max_text_sim == 0.0:
                        kw_data = {
                            'location': row.get('vLocation'),
                            'overview': row.get('vOverview'),
                            'amenities': row.get('vAmenities'),
                            'layout': row.get('vLayout'),
                            'complex_name': row.get('vComplexName'),
                            'tags': row.get('tags'),
                            'feature_summary': row.get('feature_summary'),
                            'visual_features': row.get('visual_features'),
                            'price': row.get('iPrice'),
                        }
                        max_text_sim = _keyword_similarity(cleaned, kw_data)
                    text_sim = max_text_sim

                # Combine
                if req.search_type == 'visual':
                    final_sim = visual_sim
                elif req.search_type == 'text':
                    final_sim = text_sim
                else:
                    if embedding_failed:
                        final_sim = (visual_sim * 0.5) + (text_sim * 0.5)
                    else:
                        if not row.get('bImage_embedding'):
                            final_sim = text_sim
                        else:
                            final_sim = (visual_sim * 0.3) + (text_sim * 0.7)

                # Location similarity via embeddings (smooth boost)
                if locations:
                    try:
                        loc_phrase = " ".join(locations)
                        loc_vec = _encode_text_cached(loc_phrase)
                        if loc_vec:
                            prop_loc = row.get('vLocation') or ''
                            prop_loc_vec = _encode_text_cached(prop_loc) if prop_loc else []
                            if prop_loc_vec:
                                loc_sim = _cosine(loc_vec, prop_loc_vec)
                                final_sim *= (1.0 + 0.2 * max(0.0, loc_sim))
                    except Exception:
                        pass

                # Type boost for villa
                if 'villa' in (req.query or '').lower() or 'villa' in cleaned.lower():
                    prop_texts = ' '.join([
                        str(row.get('vLayout') or ''),
                        str(row.get('vTags') if row.get('vTags') is not None else row.get('tags') or ''),
                        str(row.get('vOverview') or ''),
                        str(row.get('feature_summary') or ''),
                        str(row.get('visual_features') or ''),
                    ]).lower()
                    if 'villa' in prop_texts:
                        final_sim *= 1.1

                if final_sim > 0.02:
                    has_images = bool(row.get('bImage_embedding'))
                    image_url = None
                    image_name = None
                    if has_images:
                        # fetch a sample image name
                        cur2 = conn.cursor()
                        try:
                            cur2.execute("SELECT vName FROM inspection_pics WHERE iPropertyID=%s AND bImage_embedding IS NOT NULL LIMIT 1", (prop_id,))
                            one = cur2.fetchone()
                            if one and one.get('vName'):
                                image_name = one['vName']
                                image_url = f"/internship/pmg_crm_stage/public/uploads/inspection_images/{image_name}"
                        finally:
                            cur2.close()

                    # format extra fields
                    status_map = {'A': 'Active', 'I': 'Inactive', 'S': 'Sold', 'H': 'Hold'}
                    development_status_text = 'Developed' if (row.get('development_status') == 'Y') else 'Under Development'
                    clear_title_text = 'Yes' if (row.get('clear_title') == 'Y') else 'No'

                    res = {
                        'property_id': prop_id,
                        'similarity': float(final_sim * budget_factor),  # include budget factor at the end
                        'visual_similarity': float(visual_sim),
                        'text_similarity': float(text_sim),
                        'has_images': has_images,
                        'property_code': row.get('property_code'),
                        'location': row.get('vLocation'),
                        'price': row.get('iPrice'),
                        'price_listed': row.get('iPriceListed'),
                        'complex_name': row.get('vComplexName'),
                        'layout': row.get('vLayout'),
                        'overview': row.get('vOverview'),
                        'amenities': row.get('vAmenities'),
                        'area': row.get('iArea'),
                        'area_built_up': row.get('iAreaBuiltUp'),
                        'date_of_registration': _to_iso_date_str(row.get('date_of_registration')),
                        'development_status': row.get('development_status'),
                        'possession_date': _to_iso_date_str(row.get('possession_date')),
                        'brokerage_percentage': row.get('brokerage_percentage'),
                        'clear_title': row.get('clear_title'),
                        'tags': row.get('tags'),
                        'featured': row.get('featured'),
                        'status': row.get('status'),
                        'notes': row.get('notes'),
                        'feature_summary': row.get('feature_summary'),
                        'visual_features': row.get('visual_features'),
                        'has_visual_features': bool(row.get('visual_features')),
                        'embedding_count': row.get('embedding_count'),
                        'image_url': image_url,
                        'image_name': image_name,
                    }

                    # Post-formatting
                    res['similarity_percentage'] = round(res['similarity'] * 100.0, 2)
                    if res.get('price') is not None:
                        try:
                            res['price_formatted'] = _format_price_cr(float(res['price']))
                        except Exception:
                            pass
                    if res.get('price_listed') is not None:
                        try:
                            res['price_listed_formatted'] = _format_price_cr(float(res['price_listed']))
                        except Exception:
                            pass
                    if res.get('area'):
                        try:
                            res['area_formatted'] = f"{int(float(res['area'])):,} sq m"
                        except Exception:
                            pass
                    if res.get('area_built_up'):
                        try:
                            res['area_built_up_formatted'] = f"{int(float(res['area_built_up'])):,} sq m"
                        except Exception:
                            pass
                    res['status_text'] = status_map.get(res.get('status'), 'Unknown')
                    res['development_status_text'] = development_status_text
                    res['clear_title_text'] = clear_title_text
                    res['is_featured'] = (res.get('featured') == 'Y')
                    results.append(res)

        # sort and slice
        results.sort(key=lambda x: x['similarity'], reverse=True)
        # Optional reranker for top-K
        prelim = results[: max(50, int(req.limit))]
        reranked = _rerank(req.query, prelim, topk=max(1, int(req.limit)))
        top = reranked
        return SearchResponse(query=req.query, total_results=len(top), properties=top)
    except Exception as e:
        # Top-level guard: log and return structured 500
        try:
            import traceback
            with open(os.path.join(os.getcwd(), 'debug_api_calls.log'), 'a', encoding='utf-8') as f:
                f.write("\n[SEARCH_ERROR] " + datetime.now().strftime('%Y-%m-%d %H:%M:%S') + "\n")
                f.write(f"Query: {req.query} | type={req.search_type} | limit={req.limit}\n")
                f.write(''.join(traceback.format_exc()) + "\n")
        except Exception:
            pass
        from fastapi import HTTPException
        raise HTTPException(status_code=500, detail="search_failed")
    finally:
        try:
            conn.close()
        except Exception:
            pass


# ============================================================================
# CHATBOT ENDPOINTS - PropertyGuru AI Consultant
# ============================================================================

class ChatRequest(BaseModel):
    session_id: str
    message: str
    context: Optional[Dict[str, Any]] = None

class ChatResponse(BaseModel):
    success: bool
    message: str
    context: Dict[str, Any]
    should_search: bool = False
    search_results: Optional[List[Dict[str, Any]]] = None
    search_suggestions: Optional[List[Dict[str, Any]]] = None
    gathered_requirements: Optional[str] = None

class ChatSearchRequest(BaseModel):
    session_id: str
    context: Dict[str, Any]

@app.post("/chatbot/chat", response_model=ChatResponse)
async def chatbot_chat(req: ChatRequest):
    """
    Main chatbot endpoint - processes user message and returns conversational response.
    Uses LangChain + GPT-4.1-mini for intelligent property search assistance.
    """
    try:
        # Import chatbot agent
        from chatbot_agent import PropertyChatbotAgent, ConversationContext, create_chatbot_agent, create_new_session
        
        # Create or restore context
        if req.context:
            context = ConversationContext.from_dict(req.context)
        else:
            context = create_new_session(req.session_id)
        
        # Create agent
        agent = create_chatbot_agent()
        
        # Process message
        result = agent.chat(context, req.message)
        
        # Check if we should search
        search_results = None
        search_suggestions = None
        if result.get('should_search') and result.get('search_criteria'):
            # Perform search with gathered criteria
            sr = await _chatbot_search(result['search_criteria'])
            # _chatbot_search may return either a list of results or a dict with 'results' and 'suggestions'
            if isinstance(sr, dict):
                search_results = sr.get('results', [])
                search_suggestions = sr.get('suggestions', [])
            else:
                search_results = sr
        
        return ChatResponse(
            success=True,
            message=result['message'],
            context=result['context'],
            should_search=result.get('should_search', False),
            search_results=search_results,
            search_suggestions=search_suggestions,
            gathered_requirements=result.get('gathered_requirements')
        )
        
    except ImportError as e:
        logging.exception("Chatbot import error")
        # Fallback to simple response
        return ChatResponse(
            success=True,
            message="I'm here to help you find your dream property in Goa! Tell me more about what you're looking for - location, budget, property type?",
            context=req.context or {'session_id': req.session_id, 'conversation_history': []},
            should_search=False
        )
    except Exception as e:
        logging.exception("Chatbot error")
        return ChatResponse(
            success=False,
            message=f"I apologize, I encountered an error. Please try again.",
            context=req.context or {'session_id': req.session_id},
            should_search=False
        )

async def _chatbot_search(criteria: Dict[str, Any], limit: int = 5) -> List[Dict[str, Any]]:
    """Perform property search based on chatbot-gathered criteria.

    This re-uses the main `/search` logic (RAG/hybrid) so the chatbot's search
    behavior matches the primary site search. If features are supplied and no
    matching properties are returned, a DB fallback using LIKE across key text
    columns is run to ensure feature-driven queries (e.g., "jacuzzi") return
    reasonable results.
    """
    # Compose an NL query from provided criteria so SearchRequest parsing picks up tokens
    parts: List[str] = []
    if criteria.get('property_types'):
        parts.extend([str(t) for t in criteria.get('property_types', []) if t])
    if criteria.get('features'):
        parts.append(' '.join([str(f) for f in criteria.get('features', []) if f]))
    if criteria.get('locations'):
        parts.extend([str(l) for l in criteria.get('locations', []) if l])

    composed_query = ' '.join(parts).strip()

    # Build a SearchRequest and call the internal search() implementation directly
    try:
        sr = SearchRequest(
            query=composed_query,
            limit=int(limit or 5),
            search_type='rag',
            rag_mode='rerank',
            rag_top_k_retrieval=200,
            rag_top_k_rerank=20,
            rag_include_explanations=False,
            deprioritize_empty=True,
            hard_filter_empty=False,
            use_langchain=True,
        )
        resp = search(sr)

        props: List[Dict[str, Any]] = []
        for p in resp.properties:
            props.append({
                'property_id': p.property_id,
                'property_code': p.property_code,
                'location': p.location,
                'price': p.price,
                'overview': (p.overview or '')[:200],
                'image_url': p.image_url if getattr(p, 'image_url', None) else None,
                'image_name': p.image_name if getattr(p, 'image_name', None) else None,
                'has_images': bool(p.has_images),
                'similarity': float(p.similarity),
                'similarity_percentage': float(p.similarity_percentage) if getattr(p, 'similarity_percentage', None) is not None else round(float(p.similarity) * 100.0, 2),
            })

        # If features were requested but none of the returned properties contain the feature
        # in their brief text, run a DB fallback that looks for the feature token with LIKE
        db_fallback_needed = False
        suggestion_meta: Dict[str, Any] = {}
        fuzzy_suggestions: List[str] = []
        suggestion_properties: List[Dict[str, Any]] = []
        if criteria.get('features') and props:
            feature_tokens = [str(f).lower() for f in criteria.get('features', []) if f]
            matched = False
            for r in props:
                text = ' '.join([str(r.get('overview','') or ''), str(r.get('location','') or ''), str(r.get('property_code','') or '')]).lower()
                for t in feature_tokens:
                    if t in text:
                        matched = True
                        break
                if matched:
                    break
            if not matched:
                db_fallback_needed = True

        if (not props) or db_fallback_needed:
            logging.info('Chatbot: invoking DB fallback for feature-driven search')
            conn = db.connect()
            try:
                with conn.cursor() as cur:
                    feats = criteria.get('features', [])
                    if not feats:
                        return {'results': props, 'suggestions': []}

                    clauses = []
                    params: List[Any] = []
                    for f in feats:
                        token = f.lower().strip()
                        if not token:
                            continue
                        like = f"%{token}%"
                        clauses.append("(LOWER(p.feature_summary) LIKE %s OR LOWER(p.vOverview) LIKE %s OR LOWER(p.vAmenities) LIKE %s OR LOWER(psc.feature_summary) LIKE %s)")
                        params.extend([like, like, like, like])

                    where_clause = "p.cStatus IN ('A','I') AND (" + ' OR '.join(clauses) + ")"
                    sql = f"""
                        SELECT p.iPropertyID as property_id, p.cCode as property_code, p.vLocation as location, p.iPrice as price,
                               p.vOverview as overview,
                               (SELECT pic.vName FROM inspection_pics pic WHERE pic.iPropertyID = p.iPropertyID AND pic.bImage_embedding IS NOT NULL LIMIT 1) as image_with_embedding,
                               (SELECT pic.vName FROM inspection_pics pic WHERE pic.iPropertyID = p.iPropertyID LIMIT 1) as any_image
                        FROM property p
                        LEFT JOIN property_inspection_speech_clubbed psc ON p.iPropertyID = psc.iPropertyID AND psc.cStatus = 'A'
                        WHERE {where_clause}
                        ORDER BY p.iPropertyID DESC
                        LIMIT %s
                    """
                    params.append(limit)
                    cur.execute(sql, params)
                    rows = cur.fetchall()
                    results: List[Dict[str, Any]] = []
                    for r in rows:
                        image_name = r.get('image_with_embedding') or r.get('any_image')
                        image_url = f"/internship/pmg_crm_stage/public/uploads/inspection_images/{image_name}" if image_name else None
                        results.append({
                            'property_id': r.get('property_id'),
                            'property_code': r.get('property_code'),
                            'location': r.get('location'),
                            'price': r.get('price'),
                            'overview': (r.get('overview') or '')[:200],
                            'image_name': image_name,
                            'image_url': image_url,
                            'has_images': bool(image_name),
                            'has_image_embedding': bool(r.get('image_with_embedding')),
                        })
                    if results:
                        return {'results': results, 'suggestions': []}

                    # No direct matches found; attempt fuzzy token correction using available feature text
                    try:
                        import difflib
                        # build a small vocabulary from feature-related columns
                        cur.execute("SELECT psc.feature_summary as fs, p.vOverview as ov, p.vAmenities as am FROM property p LEFT JOIN property_inspection_speech_clubbed psc ON p.iPropertyID = psc.iPropertyID WHERE psc.cStatus='A' OR p.cStatus IN ('A','I') LIMIT 2000")
                        vocab_texts = []
                        for rr in cur.fetchall():
                            for key in ('fs', 'ov', 'am'):
                                if rr.get(key):
                                    vocab_texts.append(rr.get(key).lower())
                        vocab_words = set()
                        for t in vocab_texts:
                            for w in re.split(r"\W+", t):
                                if len(w) >= 4:
                                    vocab_words.add(w)
                        vocab = list(vocab_words)
                        for f in feats:
                            token = f.lower().strip()
                            if not token:
                                continue
                            matches = difflib.get_close_matches(token, vocab, n=3, cutoff=0.6)
                            if matches and matches[0] != token:
                                fuzzy_suggestions.append(matches[0])

                        if fuzzy_suggestions:
                            logging.info(f"Chatbot: fuzzy feature suggestions for {feats} -> {fuzzy_suggestions}")
                            # Re-run DB fallback with suggested tokens
                            clauses = []
                            params = []
                            for s in fuzzy_suggestions:
                                like = f"%{s}%"
                                clauses.append("(LOWER(p.feature_summary) LIKE %s OR LOWER(p.vOverview) LIKE %s OR LOWER(p.vAmenities) LIKE %s OR LOWER(psc.feature_summary) LIKE %s)")
                                params.extend([like, like, like, like])

                            where_clause = "p.cStatus IN ('A','I') AND (" + ' OR '.join(clauses) + ")"
                            sql2 = f"""
                                SELECT p.iPropertyID as property_id, p.cCode as property_code, p.vLocation as location, p.iPrice as price,
                                       p.vOverview as overview,
                                       (SELECT pic.vName FROM inspection_pics pic WHERE pic.iPropertyID = p.iPropertyID AND pic.bImage_embedding IS NOT NULL LIMIT 1) as image_with_embedding,
                                       (SELECT pic.vName FROM inspection_pics pic WHERE pic.iPropertyID = p.iPropertyID LIMIT 1) as any_image
                                FROM property p
                                LEFT JOIN property_inspection_speech_clubbed psc ON p.iPropertyID = psc.iPropertyID AND psc.cStatus = 'A'
                                WHERE {where_clause}
                                ORDER BY p.iPropertyID DESC
                                LIMIT %s
                            """
                            params.append(limit)
                            cur.execute(sql2, params)
                            rows2 = cur.fetchall()
                            for r in rows2:
                                image_name = r.get('image_with_embedding') or r.get('any_image')
                                image_url = f"/internship/pmg_crm_stage/public/uploads/inspection_images/{image_name}" if image_name else None
                                suggestion_properties.append({
                                    'property_id': r.get('property_id'),
                                    'property_code': r.get('property_code'),
                                    'location': r.get('location'),
                                    'price': r.get('price'),
                                    'overview': (r.get('overview') or '')[:200],
                                    'image_name': image_name,
                                    'image_url': image_url,
                                    'has_images': bool(image_name),
                                    'has_image_embedding': bool(r.get('image_with_embedding')),
                                })
                            if suggestion_properties:
                                suggestion_meta['fuzzy_suggestions'] = fuzzy_suggestions
                                return {'results': [], 'suggestions': suggestion_properties, 'suggestion_meta': suggestion_meta}
                    except Exception:
                        logging.exception('Fuzzy feature suggestion failed')

                    # Final graceful fallback: suggest top villas if user asked for villa or similar premium properties
                    try:
                        ptype = None
                        if criteria.get('property_types'):
                            ptype = criteria.get('property_types')[0].lower()
                        if ptype and ptype in ('villa','villas','villa '):
                            cur.execute("SELECT iPropertyID as property_id, cCode as property_code, vLocation as location, iPrice as price, vOverview as overview FROM property p WHERE p.cStatus IN ('A','I') AND p.cCode LIKE 'VL_%' ORDER BY iPrice DESC LIMIT %s", (limit,))
                        else:
                            cur.execute("SELECT iPropertyID as property_id, cCode as property_code, vLocation as location, iPrice as price, vOverview as overview FROM property p WHERE p.cStatus IN ('A','I') ORDER BY iPrice DESC LIMIT %s", (limit,))
                        rows3 = cur.fetchall()
                        for r in rows3:
                            suggestion_properties.append({
                                'property_id': r.get('property_id'),
                                'property_code': r.get('property_code'),
                                'location': r.get('location'),
                                'price': r.get('price'),
                                'overview': (r.get('overview') or '')[:200],
                                'image_name': None,
                                'image_url': None,
                                'has_images': False,
                                'suggested_reason': 'no_direct_feature_match'
                            })
                        if suggestion_properties:
                            suggestion_meta['fallback'] = True
                            return {'results': [], 'suggestions': suggestion_properties, 'suggestion_meta': suggestion_meta}
                    except Exception:
                        logging.exception('Fallback suggestion query failed')
            except Exception:
                logging.exception('Chatbot DB fallback failed')
            finally:
                try:
                    conn.close()
                except Exception:
                    pass

        return {'results': props, 'suggestions': []}

    except Exception:
        logging.exception('Chatbot search error (RAG path) - falling back to simple DB query')
        # Final fallback: simple DB query similar to the previous implementation
        conn = db.connect()
        try:
            with conn.cursor() as cur:
                conditions = ["p.cStatus IN ('A', 'I')"]
                params: List[Any] = []
                # property types as prefixes
                if criteria.get('property_types'):
                    type_prefixes = {
                        'villa': ['VL_', 'VL'],
                        'apartment': ['AP_', 'FL_'],
                        'flat': ['AP_', 'FL_'],
                        'plot': ['PL_'],
                        'land': ['PL_', 'LD_'],
                        'penthouse': ['PH_'],
                    }
                    type_conditions = []
                    for ptype in criteria.get('property_types', []):
                        ptype_lower = ptype.lower()
                        for prefix in type_prefixes.get(ptype_lower, []):
                            type_conditions.append("p.cCode LIKE %s")
                            params.append(f"{prefix}%")
                    if type_conditions:
                        conditions.append(f"({' OR '.join(type_conditions)})")
                if criteria.get('locations'):
                    loc_conditions = []
                    for loc in criteria.get('locations', []):
                        loc_conditions.append("LOWER(p.vLocation) LIKE %s")
                        params.append(f"%{loc.lower()}%")
                    if loc_conditions:
                        conditions.append(f"({' OR '.join(loc_conditions)})")

                where_clause = ' AND '.join(conditions)
                sql = f"""
                    SELECT 
                        p.iPropertyID as property_id,
                        p.cCode as property_code,
                        p.vLocation as location,
                        p.iPrice as price,
                        p.vOverview as overview,
                        (SELECT pic.vName FROM inspection_pics pic 
                         WHERE pic.iPropertyID = p.iPropertyID AND pic.cStatus = 'A' 
                         LIMIT 1) as thumbnail
                    FROM property p
                    WHERE {where_clause}
                    ORDER BY p.iPropertyID DESC
                    LIMIT %s
                """
                params.append(limit)
                cur.execute(sql, params)
                results = []
                for row in cur.fetchall():
                    thumbnail = row.get('thumbnail')
                    if thumbnail:
                        thumbnail = f"uploads/inspection_images/{thumbnail}"
                    results.append({
                        'property_id': row.get('property_id'),
                        'property_code': row.get('property_code'),
                        'location': row.get('location'),
                        'price': row.get('price'),
                        'overview': row.get('overview', '')[:200] if row.get('overview') else '',
                        'thumbnail': thumbnail
                    })
                return results
        except Exception:
            logging.exception('Chatbot fallback DB error')
            return []
        finally:
            try:
                conn.close()
            except Exception:
                pass
        
        return results
        
    except Exception as e:
        logging.exception("Chatbot search error")
        return []
    finally:
        try:
            conn.close()
        except Exception:
            pass

@app.post("/chatbot/search")
async def chatbot_search(req: ChatSearchRequest):
    """Explicit search endpoint for chatbot."""
    try:
        criteria = {
            'property_types': req.context.get('property_types', []),
            'locations': req.context.get('locations', []),
            'min_price_cr': req.context.get('min_price_cr'),
            'max_price_cr': req.context.get('max_price_cr'),
            'features': req.context.get('features', [])
        }
        
        sr = await _chatbot_search(criteria, limit=10)
        results = None
        suggestions = None
        if isinstance(sr, dict):
            results = sr.get('results', [])
            suggestions = sr.get('suggestions', [])
        else:
            results = sr

        return {
            'success': True,
            'results': results,
            'suggestions': suggestions,
            'count': len(results)
        }
    except Exception as e:
        logging.exception("Chatbot search endpoint error")
        return {'success': False, 'error': str(e), 'results': []}

@app.get("/chatbot/welcome")
async def chatbot_welcome():
    """Get welcome message for chatbot."""
    return {
        'message': """🏠 **Hello! I'm PropertyGuru**, your personal Goa property consultant.

I'm here to help you find your dream property in beautiful Goa! Whether you're looking for a beachside villa, a cozy apartment, or a plot to build your vision - I'm here to guide you.

**To get started, tell me a bit about what you're looking for:**
- What brings you to Goa? (Living, investment, vacation home?)
- Any particular area you have in mind?
- What's your budget range?

Feel free to describe your dream property in your own words! 🌴"""
    }


if __name__ == "__main__":
    # Default port changed to 8810 to avoid common conflicts on 8009/8010
    env_port = os.environ.get("EMBEDDING_PORT")
    default_port = 8810
    host = "127.0.0.1"

    import socket, sys

    def _port_available(host, port):
        s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        try:
            s.bind((host, port))
            s.close()
            return True
        except OSError:
            return False

    # If user explicitly set EMBEDDING_PORT, respect it and fail fast when occupied
    if env_port:
        port = int(env_port)
        if not _port_available(host, port):
            logging.error(f"Port {port} on {host} is already in use. Check running processes with 'netstat -ano | findstr :{port}' or change EMBEDDING_PORT to an available port.")
            print(f"ERROR: Port {port} on {host} is already in use. Check running processes with 'netstat -ano | findstr :{port}' or set EMBEDDING_PORT to a different port.")
            sys.exit(1)
    else:
        # Try to pick an available port starting from default_port up to a range
        port = None
        for p in range(default_port, default_port + 100):
            if _port_available(host, p):
                port = p
                if p != default_port:
                    logging.warning(f"Default port {default_port} was in use; selected available port {p} instead. To force a specific port set EMBEDDING_PORT.")
                    print(f"Notice: chosen available port {p} (default {default_port} was in use). To force a port set EMBEDDING_PORT environment variable.")
                break
        if port is None:
            logging.error(f"No available ports in range {default_port}-{default_port+99} on {host}.")
            print(f"ERROR: No available ports in range {default_port}-{default_port+99} on {host}.")
            sys.exit(1)

    uvicorn.run("embedding_service:app", host=host, port=port, reload=False)

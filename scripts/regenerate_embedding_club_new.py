#!/usr/bin/env python3
"""Regenerate clubbed embeddings into a new column `embedding_club_new`.

Logic:
- Adds column `embedding_club_new` (LONGTEXT) to `property_inspection_speech_clubbed` if missing.
- For each active row, attempts to build a 512-d embedding from (priority):
  1) `vKeywordEmbedding` if it already contains a JSON list of 512 floats
  2) otherwise, encode combined text from `vKeywordText` and `feature_summary` using SentenceTransformer model
- Stores normalized embedding (unit vector) as JSON in `embedding_club_new` and updates `last_embedding_update`.

Usage:
    python scripts/regenerate_embedding_club_new.py [--force] [--limit N]

--force: recompute even if `embedding_club_new` is present
--limit N: process only N rows (for testing)
"""

import os
import json
import argparse
import logging
import sys

# Ensure project root is on sys.path when running from scripts/
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)

from typing import Optional

logging.basicConfig(level=logging.INFO, format='[%(levelname)s] %(message)s')

from services import db as db

# Import encoding helpers from embedding_service if available
try:
    from services.embedding_service import _encode_text_cached, _encode_text_long, _normalize, _ann_dim
    # get_model used for fallback if needed
    from services.embedding_service import get_model
    from services.embedding_service import _build_embedding_club_new_text
except Exception:
    _encode_text_cached = None
    _encode_text_long = None
    _normalize = None
    _ann_dim = 512
    get_model = None
    _build_embedding_club_new_text = None


def ensure_column(conn):
    cols = db.get_table_columns(conn, 'property_inspection_speech_clubbed')
    if 'embedding_club_new' in cols:
        logging.info('Column embedding_club_new already exists')
        return True
    logging.info('Adding column embedding_club_new (LONGTEXT)')
    with conn.cursor() as cur:
        cur.execute("ALTER TABLE property_inspection_speech_clubbed ADD COLUMN embedding_club_new LONGTEXT NULL")
    return True


def try_parse_embedding_field(val: Optional[str]):
    if not val:
        return None
    try:
        # vKeywordEmbedding might be stored as a JSON array or stringified representation
        if isinstance(val, (list, tuple)):
            arr = val
        else:
            arr = json.loads(val)
        if isinstance(arr, list) and len(arr) == _ann_dim:
            # Ensure floats
            vec = [float(x) for x in arr]
            return vec
    except Exception:
        return None
    return None


def compute_embedding_from_text(text: str):
    t = (text or '').strip()
    if not t:
        return None
    if _encode_text_cached is not None:
        try:
            # Prefer long-text encoder if available (optionally chunked via LangChain)
            vec = _encode_text_long(t) if _encode_text_long is not None else _encode_text_cached(t)
            if vec and len(vec) == _ann_dim:
                return _normalize(vec) if _normalize is not None else vec
        except Exception as e:
            logging.warning(f'Local cached encoder failed: {e}')
    # Fallback: use SentenceTransformer directly
    try:
        # Conservative truncation to avoid tokenizer position limit errors (CLIP models ~77 tokens).
        words = t.split()
        if len(words) > 30:
            t = ' '.join(words[:30])
        model = get_model() if get_model is not None else None
        if model is None:
            from sentence_transformers import SentenceTransformer
            model = SentenceTransformer(os.environ.get('EMBEDDING_MODEL', 'clip-ViT-B-32'))
        # Try to use a tokenizer to safely truncate by tokens
        try:
            from transformers import AutoTokenizer
            tokenizer = AutoTokenizer.from_pretrained(os.environ.get('EMBEDDING_MODEL', 'clip-ViT-B-32'), use_fast=True)
            tokenized = tokenizer(t, truncation=True, max_length=70)
            t = tokenizer.decode(tokenized['input_ids'], skip_special_tokens=True)
        except Exception:
            pass
        # Iteratively attempt encoding with progressively smaller truncations to handle tokenizer limits
        for word_limit in (30, 20, 15, 10, 5):
            try:
                try:
                    from transformers import AutoTokenizer
                    tokenizer = AutoTokenizer.from_pretrained(os.environ.get('EMBEDDING_MODEL', 'clip-ViT-B-32'), use_fast=True)
                    tokenized = tokenizer(t, truncation=True, max_length=70)
                    t_try = tokenizer.decode(tokenized['input_ids'], skip_special_tokens=True)
                except Exception:
                    words = t.split()
                    t_try = ' '.join(words[:word_limit]) if len(words) > word_limit else t
                vec = model.encode(t_try, convert_to_numpy=True, show_progress_bar=False)
                vlist = vec.astype('float32').tolist()
                import numpy as _np
                v = _np.array(vlist, dtype=_np.float32)
                n = _np.linalg.norm(v)
                if n == 0:
                    return None
                return (v / n).tolist()
            except Exception as e:
                logging.debug(f"Encoding attempt with word_limit={word_limit} failed: {e}")
                continue
        # Final fallback: try single word
        try:
            vec = model.encode(t.split()[0] if t.split() else t, convert_to_numpy=True, show_progress_bar=False)
            vlist = vec.astype('float32').tolist()
            import numpy as _np
            v = _np.array(vlist, dtype=_np.float32)
            n = _np.linalg.norm(v)
            if n == 0:
                return None
            return (v / n).tolist()
        except Exception as e:
            logging.error(f'Failed to compute embedding from text after retries: {e}')
            return None
    except Exception as e:
        # Helpful hint for common environment issue
        msg = str(e)
        if 'Keras' in msg or 'tf-keras' in msg:
            logging.error(f'Failed to compute embedding from text overall: {e} - try: pip install tf-keras')
        else:
            logging.error(f'Failed to compute embedding from text: {e}')
        return None


def process_rows(conn, force: bool = False, limit: Optional[int] = None):
    combine_existing = os.environ.get('EMBEDDING_COMBINE_EXISTING', '0') in ('1', 'true', 'True')
    with conn.cursor() as cur:
        # include legacy embedding_cl to allow fallback
        sql = "SELECT iClubID, iPropertyID, vKeywordText, vKeywordEmbedding, feature_summary, embedding_club_new, embedding_club FROM property_inspection_speech_clubbed WHERE cStatus='A'"
        # Default behavior: only fill missing embeddings (terminates in finite time)
        if not force:
            sql += " AND (embedding_club_new IS NULL OR embedding_club_new='')"
        sql += " ORDER BY iClubID ASC"
        if limit is not None:
            sql += f" LIMIT {int(limit)}"
        cur.execute(sql)
        rows = cur.fetchall() or []

    updated = 0
    skipped = 0
    failed = 0

    for row in rows:
        try:
            club_id = int(row['iClubID'])
            pid = int(row['iPropertyID'])
            existing = row.get('embedding_club_new') or ''

            # Safety: if we somehow fetched an existing embedding in non-force mode, skip it.
            if existing and not force:
                skipped += 1
                continue

            # Pull property row once so we can always include property fields in the embedding text
            prow = None
            try:
                with conn.cursor() as curp:
                    curp.execute(
                        "SELECT vOverview, vAmenities, vLayout, vComplexName, vLocation, vTags, feature_summary, iPrice, iPriceListed FROM property WHERE iPropertyID=%s LIMIT 1",
                        (pid,),
                    )
                    prow = curp.fetchone()
            except Exception as e:
                logging.warning(f'Failed to read property fields for club_id={club_id} property_id={pid}: {e}')
                prow = None

            # Prefer feature_summary (ignore vKeywordEmbedding field)
            emb = None
            if _build_embedding_club_new_text is not None:
                try:
                    text_blob = _build_embedding_club_new_text(prow or {}, row or {})
                except Exception:
                    text_blob = ''
            else:
                # Minimal fallback if the shared builder is not importable
                text_parts = []
                if row.get('feature_summary'):
                    text_parts.append(str(row.get('feature_summary')))
                if prow:
                    for fld in ('vLocation', 'vLayout', 'vAmenities', 'vOverview', 'vComplexName', 'vTags'):
                        if prow.get(fld):
                            text_parts.append(str(prow.get(fld)))
                    try:
                        if prow.get('iPriceListed'):
                            text_parts.append(f"listed_price_cr: {float(prow.get('iPriceListed')):.2f}")
                        elif prow.get('iPrice'):
                            text_parts.append(f"price_cr: {float(prow.get('iPrice')):.2f}")
                    except Exception:
                        pass
                if row.get('vKeywordText'):
                    text_parts.append(str(row.get('vKeywordText')))
                text_blob = ' \n '.join([p for p in text_parts if p]).strip()

            if text_blob:
                emb = compute_embedding_from_text(text_blob)

            if not emb:
                # Final fallback: use existing `embedding_club` if present and valid
                old = row.get('embedding_club') if 'embedding_club' in row else None
                if old:
                    try:
                        arr = json.loads(old) if isinstance(old, str) else old
                        if isinstance(arr, list) and len(arr) == _ann_dim:
                            emb = [float(x) for x in arr]
                            logging.info(f"Used legacy embedding_club as fallback for club_id={club_id} property_id={pid}")
                        else:
                            emb = None
                    except Exception:
                        emb = None

            if not emb:
                # Additional fallback: use vKeywordEmbedding if it already contains a valid embedding
                parsed_kw = try_parse_embedding_field(row.get('vKeywordEmbedding'))
                if parsed_kw is not None and len(parsed_kw) == _ann_dim:
                    try:
                        if _normalize is not None:
                            emb = _normalize(parsed_kw)
                        else:
                            import numpy as _np
                            v = _np.array(parsed_kw, dtype=_np.float32)
                            n = _np.linalg.norm(v)
                            emb = (v / n).tolist() if n != 0 else None
                    except Exception:
                        emb = parsed_kw
                    if emb:
                        logging.info(f"Used vKeywordEmbedding as fallback for club_id={club_id} property_id={pid}")

            if not emb:
                logging.warning(f'Could not compute embedding for club_id={club_id} property_id={pid}');
                failed += 1
                continue

            # If an existing embedding_club_new is present, optionally combine with the new embedding.
            # Default behavior is overwrite so force-mode can rebuild embeddings from the latest `property` table fields.
            new_emb = [float(x) for x in emb]
            combined_emb = new_emb
            if existing and combine_existing:
                try:
                    old_arr = try_parse_embedding_field(existing)
                    if old_arr and len(old_arr) == _ann_dim:
                        try:
                            # use local combine routine if available
                            from services.embedding_service import _combine_vectors
                            combined = _combine_vectors([old_arr, new_emb])
                        except Exception:
                            # fallback simple average then normalize
                            import numpy as _np
                            combined = _np.array(old_arr, dtype=_np.float32) + _np.array(new_emb, dtype=_np.float32)
                            n = _np.linalg.norm(combined)
                            if n != 0:
                                combined = (combined / n).tolist()
                            else:
                                combined = combined.tolist()
                        combined_emb = combined
                except Exception:
                    # If anything fails, fall back to using the newly computed embedding
                    combined_emb = new_emb

            emb_json = json.dumps([float(x) for x in combined_emb])
            with conn.cursor() as cur:
                cur.execute("UPDATE property_inspection_speech_clubbed SET embedding_club_new=%s, last_embedding_update=NOW() WHERE iClubID=%s", (emb_json, club_id))
            updated += 1
        except Exception as e:
            logging.exception(f'Row processing failed: {e}')
            failed += 1

    logging.info(f'Processed: updated={updated}, skipped={skipped}, failed={failed}')
    return updated, skipped, failed


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--force', action='store_true', help='Recompute even if embedding_club_new exists')
    parser.add_argument('--limit', type=int, help='Process only N rows (useful for testing)')
    args = parser.parse_args()

    conn = db.connect(autocommit=True)
    try:
        ensure_column(conn)
        process_rows(conn, force=args.force, limit=args.limit)
    finally:
        conn.close()


if __name__ == '__main__':
    main()

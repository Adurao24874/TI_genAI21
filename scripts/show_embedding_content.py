#!/usr/bin/env python3
"""Quick script: show human-readable textual snippets that best match `embedding_club_new` for a property.
Usage: python scripts/show_embedding_content.py --property-id 16 --top 10
"""
import os
import sys
import json
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)
from services import db as db
from services.embedding_service import _ann_dim, _encode_text_cached, get_model
import numpy as np

def load_vec(val):
    if not val:
        return None
    try:
        if isinstance(val, (list, tuple)):
            arr = val
        else:
            arr = json.loads(val)
        if isinstance(arr, list) and len(arr) == _ann_dim:
            return [float(x) for x in arr]
    except Exception:
        return None
    return None

def cosine(a,b):
    if not a or not b:
        return 0.0
    va = np.array(a, dtype=np.float32)
    vb = np.array(b, dtype=np.float32)
    na = np.linalg.norm(va)
    nb = np.linalg.norm(vb)
    if na == 0 or nb == 0:
        return 0.0
    return float(np.dot(va,vb)/(na*nb))

if __name__ == '__main__':
    import argparse
    parser = argparse.ArgumentParser()
    parser.add_argument('--property-id', type=int, required=False)
    parser.add_argument('--top', type=int, default=10)
    args = parser.parse_args()

    conn = db.connect()
    try:
        pid = args.property_id
        if not pid:
            with conn.cursor() as cur:
                cur.execute("SELECT DISTINCT iPropertyID FROM property_inspection_speech_clubbed WHERE embedding_club_new IS NOT NULL AND cStatus='A' LIMIT 1")
                r = cur.fetchone()
                if not r:
                    print('No property with embedding_club_new found')
                    sys.exit(1)
                pid = int(r['iPropertyID'])
        print(f'Decoding property {pid}...')
        with conn.cursor() as cur:
            cur.execute("SELECT embedding_club_new, feature_summary FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
            row = cur.fetchone()
        if not row:
            print('No club row found')
            sys.exit(1)
        new_vec = load_vec(row.get('embedding_club_new'))
        if not new_vec:
            print('No valid embedding found')
            sys.exit(1)
        # Build candidate snippets from PSC feature_summary and property overview/name
        candidates = []
        with conn.cursor() as cur:
            cur.execute("SELECT iPropertyID, feature_summary, vKeywordText FROM property_inspection_speech_clubbed WHERE cStatus='A' AND (feature_summary IS NOT NULL OR vKeywordText IS NOT NULL)")
            for r in cur.fetchall() or []:
                pidc = int(r['iPropertyID'])
                fs = r.get('feature_summary') or ''
                kt = r.get('vKeywordText') or ''
                if fs:
                    for part in [p.strip() for p in fs.splitlines() if p.strip()][:10]:
                        candidates.append((f'psc:{pidc}', part))
                if kt:
                    for part in [p.strip() for p in kt.splitlines() if p.strip()][:5]:
                        candidates.append((f'key:{pidc}', part))
            # vName may not exist in all schemas; select only vOverview safely
            try:
                cur.execute("SELECT iPropertyID, vOverview FROM property WHERE cStatus IN ('A','I') AND (vOverview IS NOT NULL)")
                for r in cur.fetchall() or []:
                    pidc = int(r['iPropertyID'])
                    ov = r.get('vOverview') or ''
                    if ov:
                        for part in [p.strip() for p in ov.splitlines() if p.strip()][:5]:
                            candidates.append((f'prop:{pidc}', part))
            except Exception:
                # ignore if column missing or query fails
                pass
            # Try to fetch name column if it exists
            try:
                cur.execute("SELECT iPropertyID, vName FROM property WHERE cStatus IN ('A','I') AND (vName IS NOT NULL)")
                for r in cur.fetchall() or []:
                    pidc = int(r['iPropertyID'])
                    nm = r.get('vName') or ''
                    if nm:
                        candidates.append((f'name:{pidc}', nm.strip()))
            except Exception:
                pass
        # deduplicate
        seen = set()
        uniq = []
        for tid, txt in candidates:
            k = (tid, txt)
            if k in seen: continue
            seen.add(k)
            uniq.append((tid, txt))
        texts = [t for (_id, t) in uniq]
        # encode
        vecs = []
        try:
            if _encode_text_cached is not None:
                for t in texts:
                    try:
                        v = _encode_text_cached(t)
                        if v and len(v)==_ann_dim:
                            vecs.append(v)
                        else:
                            vecs.append(None)
                    except Exception:
                        vecs.append(None)
            if any(v is None for v in vecs):
                model = get_model()
                for i,t in enumerate(texts):
                    if vecs and vecs[i] is not None:
                        continue
                    v = model.encode(t, convert_to_numpy=True, show_progress_bar=False).astype('float32').tolist()
                    if not vecs:
                        vecs = [None]*len(texts)
                    vecs[i] = v
        except Exception as e:
            print('Failed to encode candidate texts:', e)
            sys.exit(1)
        # score
        sims = []
        for (tid, txt), v in zip(uniq, vecs):
            if not v: continue
            s = cosine(new_vec, v)
            sims.append((s, tid, txt))
        sims.sort(key=lambda x: x[0], reverse=True)
        print('\nTop textual snippets for property', pid)
        for i, (s, tid, txt) in enumerate(sims[:args.top], 1):
            print(f"{i}. score={s:.4f} source={tid} text={txt}")
    finally:
        conn.close()
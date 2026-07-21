#!/usr/bin/env python3
"""Inspect `embedding_club_new` for a property and run simple checks:
- show norm/length
- compare to `embedding_club` (legacy)
- find top-N nearest properties using `embedding_club_new` in the table
- compute similarity to `feature_summary` text by encoding it

Usage:
  python scripts/inspect_embedding_club_new.py --property-id 146
  python scripts/inspect_embedding_club_new.py  (auto-picks one with embedding_club_new present)
"""

import os
import sys
import json
import math
from typing import Optional

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)

from services import db as db
from services.embedding_service import _ann_dim, _normalize, _encode_text_cached, get_model
import numpy as np


def _cosine_arr(a, b):
    if not a or not b:
        return 0.0
    va = np.array(a, dtype=np.float32)
    vb = np.array(b, dtype=np.float32)
    na = np.linalg.norm(va)
    nb = np.linalg.norm(vb)
    if na == 0 or nb == 0:
        return 0.0
    return float(np.dot(va, vb) / (na * nb))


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


if __name__ == '__main__':
    import argparse
    parser = argparse.ArgumentParser()
    parser.add_argument('--property-id', type=int, help='Property ID to inspect')
    parser.add_argument('--top', type=int, default=5, help='Top N nearest properties to show')
    parser.add_argument('--decode', action='store_true', help='Attempt to decode embedding into human-readable text by ranking candidate snippets')
    parser.add_argument('--text-top', type=int, default=10, help='Top N textual snippets to show when using --decode')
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

        print(f"Inspecting property_id={pid}")
        with conn.cursor() as cur:
            cur.execute("SELECT iClubID, embedding_club_new, embedding_club, feature_summary, vKeywordText FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
            row = cur.fetchone()
        if not row:
            print('No club row found for property')
            sys.exit(1)

        new_vec = load_vec(row.get('embedding_club_new'))
        old_vec = load_vec(row.get('embedding_club'))
        print('club_id:', row.get('iClubID'))
        print('feature_summary (snippet):', (row.get('feature_summary') or '')[:200])
        print('vKeywordText (snippet):', (row.get('vKeywordText') or '')[:200])

        if not new_vec:
            print('No valid embedding_club_new vector present')
            sys.exit(1)

        nrm = np.linalg.norm(np.array(new_vec, dtype=np.float32))
        print(f'embedding_club_new: length={len(new_vec)}, norm={nrm:.6f}')

        if old_vec:
            cos = _cosine_arr(new_vec, old_vec)
            print(f'Cosine(new, old embedding_club): {cos:.4f}')

        # Show similarity to feature_summary using encoder
        text = row.get('feature_summary') or row.get('vKeywordText') or ''
        if text:
            try:
                tvec = _encode_text_cached(text) if _encode_text_cached is not None else None
                if (not tvec) and get_model is not None:
                    model = get_model()
                    tvec = model.encode(text, convert_to_numpy=True, show_progress_bar=False).astype(np.float32).tolist()
                if tvec:
                    sim = _cosine_arr(new_vec, tvec)
                    print(f'Cosine(new, feature_summary text encoding): {sim:.4f}')
            except Exception as e:
                print('Failed to encode feature_summary:', e)

        # Find top-N nearest properties by embedding_club_new
        rows = []
        with conn.cursor() as cur:
            cur.execute("SELECT iPropertyID, embedding_club_new, feature_summary FROM property_inspection_speech_clubbed WHERE embedding_club_new IS NOT NULL AND cStatus='A'")
            for r in cur.fetchall() or []:
                vec = load_vec(r.get('embedding_club_new'))
                if vec:
                    rows.append((int(r['iPropertyID']), vec, r.get('feature_summary') or ''))

        sims = []
        for rp in rows:
            if rp[0] == pid:
                continue
            s = _cosine_arr(new_vec, rp[1])
            sims.append((rp[0], s, rp[2]))
        sims.sort(key=lambda x: x[1], reverse=True)

        print(f'Nearest {args.top} properties by embedding_club_new similarity:')
        for i, (pid2, sc, fs) in enumerate(sims[:args.top], 1):
            print(f'{i}. property_id={pid2}, sim={sc:.4f}, feature_summary_snippet={fs[:120]!r}')

        # Optional: decode embedding into human-readable text by finding nearest text snippets
        if args.decode:
            print('\nDecoding embedding_club_new into human-readable candidate texts...')
            candidates = []  # list of (text_id, text)
            with conn.cursor() as cur:
                # gather various text fields from property_inspection_speech_clubbed and property
                cur.execute("SELECT iPropertyID, feature_summary, vKeywordText FROM property_inspection_speech_clubbed WHERE cStatus='A' AND (feature_summary IS NOT NULL OR vKeywordText IS NOT NULL)")
                for r in cur.fetchall() or []:
                    pidc = int(r['iPropertyID'])
                    fs = r.get('feature_summary') or ''
                    kt = r.get('vKeywordText') or ''
                    if fs:
                        # split into sentences/lines to get more granular snippets
                        for part in [p.strip() for p in fs.splitlines() if p.strip()][:10]:
                            candidates.append((f'psc:{pidc}', part))
                    if kt:
                        for part in [p.strip() for p in kt.splitlines() if p.strip()][:5]:
                            candidates.append((f'key:{pidc}', part))
                # also include property overview / name
                cur.execute("SELECT iPropertyID, vOverview, vName FROM property WHERE cStatus IN ('A','I') AND (vOverview IS NOT NULL OR vName IS NOT NULL)")
                for r in cur.fetchall() or []:
                    pidc = int(r['iPropertyID'])
                    ov = r.get('vOverview') or ''
                    nm = r.get('vName') or ''
                    if ov:
                        for part in [p.strip() for p in ov.splitlines() if p.strip()][:5]:
                            candidates.append((f'prop:{pidc}', part))
                    if nm:
                        candidates.append((f'name:{pidc}', nm.strip()))

            # deduplicate and encode candidates
            seen = set()
            uniq = []
            for tid, txt in candidates:
                tkey = (tid, txt)
                if tkey in seen: continue
                seen.add(tkey)
                uniq.append((tid, txt))

            # encode in batches
            texts = [t for (_id, t) in uniq]
            text_vecs = []
            try:
                # try cached encoder first
                text_vecs = []
                if _encode_text_cached is not None:
                    for t in texts:
                        try:
                            v = _encode_text_cached(t)
                            if v and len(v) == _ann_dim:
                                text_vecs.append(v)
                            else:
                                text_vecs.append(None)
                        except Exception:
                            text_vecs.append(None)
                # fallback to model encode for misses
                if any(v is None for v in text_vecs):
                    model = get_model()
                    for i, t in enumerate(texts):
                        if text_vecs and text_vecs[i] is not None:
                            continue
                        v = model.encode(t, convert_to_numpy=True, show_progress_bar=False).astype('float32').tolist()
                        text_vecs[i] = v
            except Exception as e:
                print('Failed to encode candidate texts for decode step:', e)
                text_vecs = [None]*len(texts)

            sims_text = []
            for (tid, txt), vec in zip(uniq, text_vecs):
                if not vec: continue
                sc = _cosine_arr(new_vec, vec)
                sims_text.append((sc, tid, txt))
            sims_text.sort(key=lambda x: x[0], reverse=True)

            print('\nTop textual snippets that match the embedding:')
            for i, (sc, tid, txt) in enumerate(sims_text[:args.text_top], 1):
                print(f'{i}. score={sc:.4f} source={tid} text={txt[:200]!r}')

    finally:
        conn.close()
#!/usr/bin/env python3
"""Debug why a property did or did not appear for a given query.
Usage: python scripts/debug_search_for_property.py --property-id 16 --query "living room sofa"
"""
import os, sys, json
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)
from services import db as db
from services import rag as rag_module
from services.embedding_service import get_model
import numpy as np

def _cosine(a,b):
    va = np.array(a, dtype=np.float32)
    vb = np.array(b, dtype=np.float32)
    na = np.linalg.norm(va)
    nb = np.linalg.norm(vb)
    if na == 0 or nb == 0: return 0.0
    return float(np.dot(va, vb) / (na * nb))

if __name__ == '__main__':
    import argparse
    parser = argparse.ArgumentParser()
    parser.add_argument('--property-id', type=int, required=True)
    parser.add_argument('--query', type=str, required=True)
    parser.add_argument('--top-k', type=int, default=500)
    args = parser.parse_args()

    conn = db.connect()
    try:
        model = get_model()
        qvec = model.encode(args.query, convert_to_numpy=True, show_progress_bar=False).astype('float32').tolist()
        # load property embedding_club (coalesced)
        cur = conn.cursor()
        cur.execute("SELECT COALESCE(embedding_club_new, embedding_club) AS embedding FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (args.property_id,))
        r = cur.fetchone()
        if not r or not r.get('embedding'):
            print('Property has no clubbed embedding (new or old)')
            sys.exit(1)
        emb = json.loads(r['embedding']) if isinstance(r['embedding'], str) else r['embedding']
        sim = _cosine(qvec, emb)
        print(f'Query -> property {args.property_id} similarity: {sim:.4f}')

        # Retrieve top-k candidates using retrieve_candidates_by_club
        candidates = rag_module.retrieve_candidates_by_club(conn, qvec, top_k=args.top_k)
        props = [c['property_id'] for c in candidates]
        if args.property_id in props:
            rank = props.index(args.property_id) + 1
            print(f'Property is in retrieval candidates at rank {rank} (of {len(props)})')
        else:
            print('Property is NOT in retrieval top-k candidates')

        # If present, show its retrieval similarity
        for c in candidates[:30]:
            if c['property_id'] == args.property_id:
                print('Retrieval candidate similarity:', c['similarity'])

        # Rerank top candidates with cross-encoder (if available)
        reranked = rag_module.rerank_cross_encoder(args.query, candidates, top_k=50)
        r_props = [c['property_id'] for c in reranked]
        if args.property_id in r_props:
            rr = r_props.index(args.property_id) + 1
            item = reranked[r_props.index(args.property_id)]
            print(f'Property rank after rerank: {rr}, combined_score={item.get("combined_score")}, rerank_score={item.get("rerank_score")}')
        else:
            print('Property NOT in reranked top-50')

    finally:
        conn.close()
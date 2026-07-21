#!/usr/bin/env python3
import os, sys
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)
from services import db
from services import rag as rag_module
from services.embedding_service import get_model
import argparse

parser = argparse.ArgumentParser()
parser.add_argument('--query', '-q', required=True)
parser.add_argument('--topk', type=int, default=500)
args = parser.parse_args()

conn = db.connect()
try:
    model = get_model()
    qvec = model.encode(args.query, convert_to_numpy=True, show_progress_bar=False).astype('float32').tolist()
    cands = rag_module.retrieve_candidates_by_club(conn, qvec, top_k=args.topk)
    print('Retrieved candidates:', len(cands))
    print('\nTop 10 retrieval results:')
    for i,c in enumerate(cands[:10],1):
        print(i, c['property_id'], round(c.get('similarity',0),4), c.get('property_code'))
    rer = rag_module.rerank_cross_encoder(args.query, cands, top_k=50)
    print('\nTop 10 reranked results:')
    for i,c in enumerate(rer[:10],1):
        print(i, c['property_id'], 'combined', round(c.get('combined_score',0),4), 'rerank', round(c.get('rerank_score',0),4), 'retrieval', round(c.get('similarity',0),4))
finally:
    conn.close()
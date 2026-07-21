#!/usr/bin/env python3
import os, sys
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)
from services import db
from services import rag as rag_module

def main(pid, query):
    conn = db.connect()
    try:
        cur = conn.cursor()
        cur.execute("SELECT p.vLocation, p.vOverview, p.feature_summary FROM property p LEFT JOIN property_inspection_speech_clubbed psc ON p.iPropertyID=psc.iPropertyID WHERE p.iPropertyID=%s LIMIT 1", (pid,))
        r = cur.fetchone()
        if not r:
            print('No row')
            return
        text = ' '.join([str(r.get('vLocation') or ''), str(r.get('vOverview') or ''), str(r.get('feature_summary') or '')])
        print('candidate text snippet:', text[:400])
        rer = rag_module._load_reranker()
        if rer is None:
            print('No cross-encoder available')
            return
        sc = rer.predict([(query, text)])[0]
        print('raw cross-encoder score:', sc)
    finally:
        conn.close()

if __name__ == '__main__':
    import argparse
    parser = argparse.ArgumentParser()
    parser.add_argument('--pid', type=int, required=True)
    parser.add_argument('--query', required=True)
    args = parser.parse_args()
    main(args.pid, args.query)

#!/usr/bin/env python3
import os,sys
sys.path.insert(0, os.path.abspath('.'))
import argparse, json
from services import db

p = argparse.ArgumentParser()
p.add_argument('club_id', type=int)
args = p.parse_args()
conn = db.connect(autocommit=True)
with conn.cursor() as cur:
    cur.execute('SELECT iClubID, embedding_club FROM property_inspection_speech_clubbed WHERE iClubID=%s LIMIT 1', (args.club_id,))
    r = cur.fetchone()
    if not r:
        print('Row not found')
    else:
        emb_old = r.get('embedding_club')
        if not emb_old:
            print('No legacy embedding present')
        else:
            try:
                arr = json.loads(emb_old) if isinstance(emb_old, str) else emb_old
                if isinstance(arr, list) and len(arr) == 512:
                    emb_json = json.dumps([float(x) for x in arr])
                    cur.execute('UPDATE property_inspection_speech_clubbed SET embedding_club_new=%s, last_embedding_update=NOW() WHERE iClubID=%s', (emb_json, args.club_id))
                    print('Updated embedding_club_new for', args.club_id)
                else:
                    print('Legacy embedding invalid shape')
            except Exception as e:
                print('Failed to parse legacy embedding:', e)
conn.close()
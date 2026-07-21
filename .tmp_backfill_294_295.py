import os, sys, json
root = r'C:\xampp\htdocs\internship\pmg_crm_stage'
if root not in sys.path:
    sys.path.insert(0, root)
from services import embedding_service as es

pids = [294,295]
conn = es._db_connect(autocommit=False)
out = {}
try:
    with conn.cursor() as cur:
        for pid in pids:
            try:
                cur.execute("SELECT * FROM property WHERE iPropertyID=%s AND cStatus IN ('A','I') LIMIT 1", (pid,))
                prow = cur.fetchone()
                if not prow:
                    out[pid] = {'status':'missing_property'}
                    continue
                new_emb = es._compute_embedding_club_new_for_property(conn, prow)
                club_json = json.dumps(new_emb)
                cur.execute("SELECT iClubID FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
                ex = cur.fetchone()
                if ex and ex.get('iClubID'):
                    cur.execute("UPDATE property_inspection_speech_clubbed SET embedding_club_new=%s, last_embedding_update=NOW() WHERE iPropertyID=%s AND cStatus='A'", (club_json, pid))
                else:
                    cur.execute("INSERT INTO property_inspection_speech_clubbed (iPropertyID, embedding_club_new, last_embedding_update, cStatus) VALUES (%s, %s, NOW(), 'A')", (pid, club_json))
                conn.commit()
                out[pid] = {'status':'ok','emb_len': len(club_json)}
            except Exception as e:
                try:
                    conn.rollback()
                except:
                    pass
                out[pid] = {'status':'error','error': str(e)}
finally:
    try:
        conn.close()
    except:
        pass
print(json.dumps(out, indent=2))

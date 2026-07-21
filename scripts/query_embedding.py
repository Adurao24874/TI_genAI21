import sys, json, pymysql
pid = int(sys.argv[1]) if len(sys.argv) > 1 else 65
conn = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor)
try:
    with conn.cursor() as cur:
        cur.execute("SELECT iClubID, iPropertyID, cStatus, last_embedding_update, LENGTH(embedding_club) AS json_len, embedding_club FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
        row = cur.fetchone()
        if not row:
            print("NOT_FOUND")
            sys.exit(0)
        emb_raw = row.get('embedding_club')
        if not emb_raw:
            print("EMPTY|", row)
            sys.exit(0)
        try:
            emb = json.loads(emb_raw)
        except Exception as e:
            print("PARSE_ERROR|", str(e), "|json_len=", row.get('json_len'))
            sys.exit(1)
        if not isinstance(emb, list):
            print("INVALID_TYPE|", type(emb))
            sys.exit(1)
    n = len(emb)
    inner_len = len(emb[0]) if emb and isinstance(emb[0], list) else None
    head = emb[:1] if n > 0 else []
    tail = emb[-1:] if n > 0 else []
    print(f"OK pid={pid} len={n} inner_len={inner_len} clubID={row.get('iClubID')} updated={row.get('last_embedding_update')}")
    print("HEAD(first vector head 8):", head[0][:8] if head else [])
    print("TAIL(last vector tail 8):", tail[-1][-8:] if tail else [])
finally:
    conn.close()
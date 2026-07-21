import sys, json, pymysql, math, statistics
pid = int(sys.argv[1]) if len(sys.argv) > 1 else 65
conn = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor)
try:
    with conn.cursor() as cur:
        cur.execute("SELECT iClubID, iPropertyID, cStatus, last_embedding_update, embedding_club FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
        row = cur.fetchone()
        if not row:
            print("NOT_FOUND")
            sys.exit(0)
        raw = row.get('embedding_club')
        if not raw:
            print("EMPTY")
            sys.exit(0)
        try:
            emb = json.loads(raw)
        except Exception as e:
            print("PARSE_ERROR:", e)
            sys.exit(1)
        # normalize structure: either flat list of floats or nested [ [floats] ]
        flat = None
        if isinstance(emb, list) and emb and isinstance(emb[0], list):
            flat = emb[0]
            outer_len = len(emb)
        else:
            flat = emb if isinstance(emb, list) else []
            outer_len = 1
        n = len(flat)
        if not n:
            print("EMPTY_LIST")
            sys.exit(0)
        # stats
        min_v = min(flat)
        max_v = max(flat)
        mean_v = statistics.fmean(flat)
        # population std dev
        var = statistics.fmean([(x-mean_v)*(x-mean_v) for x in flat])
        std_v = math.sqrt(var)
        l2 = math.sqrt(sum(x*x for x in flat))
        head = flat[:16]
        tail = flat[-16:]
        print(f"pid={pid} outer_len={outer_len} dim={n} min={min_v:.6f} max={max_v:.6f} mean={mean_v:.6f} std={std_v:.6f} l2={l2:.6f}")
        print("HEAD16:", head)
        print("TAIL16:", tail)
finally:
    conn.close()
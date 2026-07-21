import pymysql

DB = dict(host='127.0.0.1', user='root', password='', database='pmg', charset='utf8mb4', cursorclass=pymysql.cursors.DictCursor)
TOKENS = ['granite', 'gated', 'community', 'modern kitchen', 'swimming pool', 'white cabinets']

con = pymysql.connect(**DB)
try:
    with con.cursor() as cur:
        for t in TOKENS:
            like = f"%{t}%"
            # search both property.feature_summary and property_inspection_speech_clubbed.feature_summary
            sql = ("SELECT COUNT(DISTINCT p.iPropertyID) as cnt FROM property p "
                   "LEFT JOIN property_inspection_speech_clubbed psc ON p.iPropertyID = psc.iPropertyID "
                   "WHERE p.cStatus IN ('A','I') AND (LOWER(p.feature_summary) LIKE %s OR LOWER(psc.feature_summary) LIKE %s) ")
            cur.execute(sql, (like, like))
            cnt = cur.fetchone().get('cnt')
            print(f"Token '{t}': {cnt} properties")

            # show up to 8 sample properties
            sql2 = ("SELECT DISTINCT p.iPropertyID, p.cCode, p.vLocation, COALESCE(psc.feature_summary, p.feature_summary) AS feat "
                    "FROM property p LEFT JOIN property_inspection_speech_clubbed psc ON p.iPropertyID=psc.iPropertyID "
                    "WHERE p.cStatus IN ('A','I') AND (LOWER(p.feature_summary) LIKE %s OR LOWER(psc.feature_summary) LIKE %s) "
                    "LIMIT 8")
            cur.execute(sql2, (like, like))
            rows = cur.fetchall()
            for r in rows:
                print(f"  - {r['iPropertyID']} {r['cCode']} @ {r['vLocation']} => { (r['feat'] or '')[:120].replace('\n',' ') }")
            print()
finally:
    try:
        con.close()
    except Exception:
        pass

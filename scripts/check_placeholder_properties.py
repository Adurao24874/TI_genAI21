import pymysql

conn = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor)
cur = conn.cursor()
cur.execute("SELECT iPropertyID, vLocation, iPrice, iPriceListed FROM property WHERE LOWER(COALESCE(vLocation,'')) LIKE '%not%'")
rows = cur.fetchall()
print('found', len(rows))
for r in rows[:50]:
    print(r)
cur.close()
conn.close()
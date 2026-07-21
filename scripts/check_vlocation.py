import pymysql
conn = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor)
try:
    cur = conn.cursor()
    cur.execute("SHOW COLUMNS FROM property LIKE 'vLocation'")
    rows = cur.fetchall()
    print(rows)
finally:
    conn.close()

import pymysql
from services import rag

conn = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor)
try:
    qvec = [0.0]*512
    res = rag.retrieve_candidates_by_club(conn, qvec, top_k=5)
    print('ok', res[:3])
except Exception as e:
    print('error', e)
finally:
    conn.close()

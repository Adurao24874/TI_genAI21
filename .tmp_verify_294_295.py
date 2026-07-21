import sys, json
sys.path.insert(0, r'C:\xampp\htdocs\internship\pmg_crm_stage')
from services import embedding_service as es
import pymysql, requests

conn = es._db_connect(autocommit=True)
try:
    with conn.cursor() as cur:
        cur.execute("SELECT iPicID, iPropertyID, vName, CHAR_LENGTH(bImage_embedding) AS emb_len FROM inspection_pics WHERE iPropertyID IN (294,295) AND cStatus='A' ORDER BY iPicID")
        pics = cur.fetchall()
    print('\n[inspection_pics]')
    print(json.dumps(pics, indent=2))

    # RAG search
    url = 'http://127.0.0.1:8810/search'
    body = {
        'query': 'villa in sangolda',
        'search_type': 'rag',
        'rag_mode': 'smart',
        'limit': 10,
        'rag_include_explanations': True
    }
    try:
        r = requests.post(url, json=body, timeout=30)
        print('\n[RAG search status]', r.status_code)
        j = r.json()
        # print brief summary
        print(json.dumps({'total_results': j.get('total_results'), 'top_properties': [p.get('property_id') for p in j.get('results', [])][:10]}, indent=2))
    except Exception as e:
        print('\n[RAG query error]', str(e))
finally:
    conn.close()

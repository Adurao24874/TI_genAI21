import sys, json, requests

SERVER = 'http://127.0.0.1:8810'

def run_query(q):
    payload = {
        'query': q,
        'limit': 5,
        'search_type': 'rag',
        'rag_mode': 'parent_child',
        'rag_top_k_retrieval': 200,
        'rag_top_k_rerank': 20,
        'rag_include_explanations': True
    }
    try:
        r = requests.post(SERVER + '/search', json=payload, timeout=60)
        print('\n=== QUERY:', q)
        print('HTTP', r.status_code)
        try:
            data = r.json()
        except Exception:
            print('Non-JSON response:', r.text[:1000])
            return
        print(json.dumps(data, indent=2, ensure_ascii=False)[:4000])
    except Exception as e:
        print('ERROR contacting server:', e)

if __name__ == '__main__':
    queries = sys.argv[1:] or ['villa in sangolda', 'modern kitchen island', 'pool and garden']
    for qq in queries:
        run_query(qq)

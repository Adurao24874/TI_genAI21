import requests, json
SERVER = 'http://127.0.0.1:8810'
payload = {
    'query': 'villa in sangolda',
    'limit': 10,
    'search_type': 'rag',
    'rag_mode': 'parent_child',
    'rag_top_k_retrieval': 200,
    'rag_top_k_rerank': 20,
    'rag_include_explanations': False
}
resp = requests.post(SERVER + '/search', json=payload, timeout=60)
print('HTTP', resp.status_code)
try:
    print(json.dumps(resp.json(), indent=2, ensure_ascii=False)[:8000])
except Exception:
    print('Non-JSON response:', resp.text[:2000])

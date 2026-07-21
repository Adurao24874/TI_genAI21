import requests
import json

def call_php(query, search_type='rag'):
    url = 'http://localhost/internship/pmg_crm_stage/public/api/property_search.php'
    payload = {'query': query, 'limit': 10, 'search_type': search_type}
    try:
        r = requests.post(url, json=payload, timeout=30)
        print('PHP', search_type, 'status', r.status_code)
        try:
            j = r.json()
            props = j.get('properties', [])
            for i,p in enumerate(props[:10],1):
                print(f"  {i}. code={p.get('property_code')} loc={p.get('location')} sim={p.get('similarity')}")
        except Exception as e:
            print('  Could not parse JSON, response text snippet:', r.text[:800])
    except Exception as e:
        print('  Request failed:', e)


def call_python_keyword(query):
    url = 'http://localhost:8810/property/search'
    params = {'q': query, 'limit': 10}
    try:
        r = requests.get(url, params=params, timeout=30)
        print('PY keyword status', r.status_code)
        try:
            j = r.json()
            for i,p in enumerate(j.get('results',[])[:10],1):
                print(f"  {i}. id={p.get('property_id')} code={p.get('code')} loc={p.get('location')}")
        except Exception as e:
            print('  Could not parse JSON from Python keyword search')
    except Exception as e:
        print('  Request failed:', e)


if __name__ == '__main__':
    q = 'modern kitchen with granite countertops'
    print('=== PHP RAG ===')
    call_php(q,'rag')
    print('\n=== PHP TEXT ===')
    call_php(q,'text')
    print('\n=== Python keyword ===')
    call_python_keyword(q)

import requests
r = requests.post('http://localhost/internship/pmg_crm_stage/public/api/property_search.php', json={'query':'Divar island property for sale','limit':5,'search_type':'rag'}, timeout=30)
print('status', r.status_code)
try:
    print('json', r.json())
except Exception as e:
    print('text', r.text[:1000])

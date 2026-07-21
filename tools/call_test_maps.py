import requests
try:
    r = requests.get('http://127.0.0.1/internship/pmg_crm_stage/public/api/test_maps_key.php', timeout=10)
    print('HTTP', r.status_code)
    print(r.text)
except Exception as e:
    print('FAILED', e)

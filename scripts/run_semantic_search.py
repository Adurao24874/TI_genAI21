import json
import sys
import urllib.request
import urllib.error

url = 'http://127.0.0.1:8810/search'
body = json.dumps({
    'query': 'sea view',
    'limit': 3,
    'search_type': 'text'
}).encode('utf-8')
req = urllib.request.Request(url, data=body, headers={'Content-Type':'application/json'}, method='POST')
try:
    with urllib.request.urlopen(req, timeout=30) as resp:
        data = resp.read().decode('utf-8', errors='replace')
        print(data)
except urllib.error.HTTPError as e:
    try:
        err = e.read().decode('utf-8', errors='replace')
        print('HTTP', e.code, err)
    except Exception:
        print('HTTP', e.code, str(e))
    sys.exit(2)
except Exception as e:
    print('ERROR:', e)
    sys.exit(1)

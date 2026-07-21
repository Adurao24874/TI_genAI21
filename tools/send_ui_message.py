#!/usr/bin/env python3
import requests, json
url = 'http://127.0.0.1/internship/pmg_crm_stage/public/api/chatbot_api.php'
body = { 'action': 'chat', 'message': 'villa old style like poutugese', 'session_id': 'ui-test-session', 'provider': 'gemini' }
resp = requests.post(url, json=body, timeout=60)
print('HTTP', resp.status_code)
try:
    data = resp.json()
except Exception:
    print('Non-JSON response:', resp.text)
    raise
print(json.dumps(data, indent=2, ensure_ascii=False))
print('\nAssistant message:')
print(data.get('message'))
if data.get('search_results'):
    print('\nFound properties count:', len(data.get('search_results')))
else:
    print('\nNo search_results returned.')

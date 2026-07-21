#!/usr/bin/env python3
import requests, json
url = 'http://127.0.0.1/internship/pmg_crm_stage/public/api/chatbot_api.php'
body = { 'action': 'chat', 'message': 'send villa in porvorim near river', 'session_id': 'test-session-1' }
resp = requests.post(url, json=body, timeout=60)
try:
    data = resp.json()
except Exception:
    print('Non-JSON response:', resp.text)
    raise
print('HTTP', resp.status_code)
print('Assistant reply:')
print(data.get('message'))
print('\nContext locations:', data.get('context', {}).get('locations'))
print('Should search:', data.get('should_search'))
print('Found properties count:', len(data.get('search_results') or []))

#!/usr/bin/env python3
import requests
url = 'http://127.0.0.1/internship/pmg_crm_stage/public/api/chatbot_api.php'
body = { 'action': 'chat', 'message': 'Quick check: are you online and able to answer?', 'session_id': 'test-session-llm' }
resp = requests.post(url, json=body, timeout=60)
print('HTTP', resp.status_code)
try:
    data = resp.json()
except Exception:
    print('Non-JSON response:', resp.text)
    raise
print('success:', data.get('success'))
print('message:', data.get('message'))
print('llm_status:', data.get('llm_status'))
print('search_results count:', len(data.get('search_results') or []))

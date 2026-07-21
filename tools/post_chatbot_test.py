import requests
url='http://127.0.0.1/internship/pmg_crm_stage/public/api/chatbot_api.php'
payload={'action':'chat','session_id':'test-session','message':'Hello from python'}
res=requests.post(url,json=payload,timeout=15)
print(res.status_code)
print(res.text)

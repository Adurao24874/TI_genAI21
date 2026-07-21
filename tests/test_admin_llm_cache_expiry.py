import json
import os
import pytest

try:
    import requests
except Exception:
    requests = None

BASE_API = "http://localhost/internship/pmg_crm_stage/public/api/chatbot_api.php"
CACHE_DIR = os.path.join(os.path.dirname(os.path.dirname(__file__)), 'public', 'cache', 'llm_responses')


@pytest.mark.skipif(requests is None, reason="requests library not available")
def test_expire_llm_simple_key_api_and_no_fallback_cache_created():
    # 1) Post a short-message chat
    msg = "hi"
    chat_payload = {"action": "chat", "session_id": "test-short-msg", "message": msg}
    try:
        r_chat = requests.post(BASE_API, json=chat_payload, timeout=15)
    except requests.RequestException as e:
        pytest.skip(f"chatbot_api not reachable: {e}")

    assert r_chat.status_code == 200
    j = r_chat.json()
    assert j.get("success") is True

    # 2) Request the simple-key (dry run)
    expire_payload = {"action": "expire_llm_simple_key", "message": msg, "dry_run": True}
    r_exp = requests.post(BASE_API, json=expire_payload, timeout=8)
    assert r_exp.status_code == 200
    ej = r_exp.json()
    assert ej.get("success") is True
    key = ej.get("key")
    assert key and isinstance(key, str) and len(key) == 32

    # 3) If a cache file exists for this key, ensure it is NOT a fallback cache entry
    cache_file = os.path.join(CACHE_DIR, f"{key}.json")
    if os.path.exists(cache_file):
        data = json.loads(open(cache_file, 'r', encoding='utf-8').read())
        # The guard prevents writing fallback caches for very short messages
        assert data.get('fallback') is not True, 'Short message was incorrectly cached as a fallback'
    else:
        # No cache file is fine (common)
        assert True

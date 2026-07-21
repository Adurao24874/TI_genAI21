import pytest

try:
    import requests
except Exception:
    requests = None

BASE_URL = "http://localhost/internship/pmg_crm_stage/public/api"


@pytest.mark.skipif(requests is None, reason="requests library not available")
def test_provider_override_github_is_ignored():
    payload = {"action": "chat", "message": "Hello", "session_id": "test-gemini", "provider_override": "github"}
    try:
        r = requests.post(f"{BASE_URL}/chatbot_api.php", json=payload, timeout=20)
    except requests.RequestException:
        pytest.skip("chatbot_api not reachable")
    assert r.status_code == 200
    j = r.json()
    assert j.get('success') is True
    # provider override should be ignored and Gemini used
    assert 'github' not in (str(j).lower())


@pytest.mark.skipif(requests is None, reason="requests library not available")
def test_llm_status_reports_gemini_only():
    payload = {"action": "llm_status"}
    try:
        r = requests.post(f"{BASE_URL}/chatbot_api.php", json=payload, timeout=10)
    except requests.RequestException:
        pytest.skip("chatbot_api not reachable")
    assert r.status_code == 200
    j = r.json()
    assert j.get('success') is True
    assert 'covo' not in j
    assert j.get('model') == 'Gemini'
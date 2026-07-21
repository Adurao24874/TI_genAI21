import pytest

try:
    import requests
except Exception:
    requests = None

BASE = "http://localhost/internship/pmg_crm_stage/public/api/chatbot_api.php"


@pytest.mark.skipif(requests is None, reason="requests library not available")
def test_llm_status_includes_gemini_key_and_last_failure():
    payload = {"action": "llm_status", "session_id": "test-observability"}
    try:
        r = requests.post(BASE, json=payload, timeout=10)
    except requests.RequestException as e:
        pytest.skip(f"chatbot_api not reachable: {e}")

    assert r.status_code == 200
    j = r.json()
    assert j.get("success") is True
    status = j.get("status") or {}
    # Observability fields added
    assert "gemini_key_present" in status, "gemini_key_present missing from llm_status"
    assert isinstance(status.get("gemini_key_present"), bool)
    assert "last_failure_reason" in status, "last_failure_reason missing from llm_status"
    # last_failure_reason may be null or a short string
    lfr = status.get("last_failure_reason")
    assert (lfr is None) or (isinstance(lfr, str) and len(lfr) < 1000)

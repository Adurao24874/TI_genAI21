import json
import pytest

try:
    import requests
except Exception:
    requests = None

BASE_URL = "http://localhost/internship/pmg_crm_stage/public/api"

@pytest.mark.skipif(requests is None, reason="requests library not available")
def test_chatbot_search_matches_property_search():
    query = "property in Dona Paula"

    # Call property_search.php
    ps_payload = {"query": query, "limit": 5, "search_type": "rag"}
    try:
        r_ps = requests.post(f"{BASE_URL}/property_search.php", json=ps_payload, timeout=60)
    except requests.RequestException as e:
        pytest.skip(f"property_search not reachable: {e}")

    assert r_ps.status_code == 200
    ps_data = r_ps.json()
    ps_props = ps_data.get("properties", [])
    assert isinstance(ps_props, list)
    assert len(ps_props) > 0, "property_search returned no properties"

    # Call chatbot_api.php
    cb_payload = {"action": "chat", "message": query, "session_id": "test-integration"}
    try:
        r_cb = requests.post(f"{BASE_URL}/chatbot_api.php", json=cb_payload, timeout=30)
    except requests.RequestException as e:
        pytest.skip(f"chatbot_api not reachable: {e}")

    assert r_cb.status_code == 200
    cb_data = r_cb.json()
    assert cb_data.get("success") is True
    # The chatbot should decide to search for this query
    assert cb_data.get("should_search") is True
    cb_results = cb_data.get("search_results") or []
    assert isinstance(cb_results, list)
    assert len(cb_results) > 0, "chatbot returned no search_results"

    # Ensure chatbot results include image fields for UI parity
    for r in cb_results:
        assert 'image_url' in r, "chatbot result missing 'image_url'"
        assert 'image_name' in r, "chatbot result missing 'image_name'"

    # Compare top results: ensure at least one property_code overlaps between the two responses
    ps_codes = {p.get("property_code") for p in ps_props[:5] if p.get("property_code")}
    cb_codes = {p.get("property_code") for p in cb_results[:5] if p.get("property_code")}

    overlap = ps_codes.intersection(cb_codes)
    assert len(overlap) > 0, f"No overlap between property_search ({ps_codes}) and chatbot ({cb_codes})"


def test_location_boost_divar():
    query = "Divar island property for sale"

    # Call property_search.php
    ps_payload = {"query": query, "limit": 5, "search_type": "rag"}
    try:
        r_ps = requests.post(f"{BASE_URL}/property_search.php", json=ps_payload, timeout=60)
    except requests.RequestException as e:
        pytest.skip(f"property_search not reachable: {e}")

    assert r_ps.status_code == 200
    ps_data = r_ps.json()
    ps_props = ps_data.get("properties", [])
    assert isinstance(ps_props, list)
    assert len(ps_props) > 0, "property_search returned no properties"

    # Check if at least one top result is in Divar (case-insensitive), prefer exact location
    top_locations = [ (p.get('location') or '').lower() for p in ps_props[:3] ]
    matched = any('divar' in loc for loc in top_locations)
    assert matched, f"No Divar property in top-3 results: {top_locations}"


def test_location_promotion_divar():
    """Hard-promotion check: ensure first result is Divar when query explicitly names Divar"""
    query = "Divar island property for sale"

    ps_payload = {"query": query, "limit": 5, "search_type": "rag"}
    try:
        r_ps = requests.post(f"{BASE_URL}/property_search.php", json=ps_payload, timeout=60)
    except requests.RequestException as e:
        pytest.skip(f"property_search not reachable: {e}")

    assert r_ps.status_code == 200
    ps_data = r_ps.json()
    ps_props = ps_data.get("properties", [])
    assert isinstance(ps_props, list)
    assert len(ps_props) > 0, "property_search returned no properties"

    first_loc = (ps_props[0].get('location') or '').lower()
    assert 'divar' in first_loc, f"First result not Divar: {first_loc}"


def test_rag_modern_kitchen_returns_results():
    """Ensure RAG search (or its fallback) returns results for kitchen queries"""
    query = "modern kitchen with granite countertops"

    ps_payload = {"query": query, "limit": 5, "search_type": "rag"}
    try:
        r_ps = requests.post(f"{BASE_URL}/property_search.php", json=ps_payload, timeout=60)
    except requests.RequestException as e:
        pytest.skip(f"property_search not reachable: {e}")

    assert r_ps.status_code == 200
    ps_data = r_ps.json()
    ps_props = ps_data.get("properties", [])
    assert isinstance(ps_props, list)
    assert len(ps_props) > 0, "RAG search returned no properties for modern kitchen"


def test_mocked_rag_promotion():
    """Simulate a RAG-success response that omits Divar and ensure DB promotion adds Divar as first result"""
    query = "Divar island property for sale"

    # Create a mock RAG response with top properties NOT in Divar
    mock_props = [
        {"property_id": 1001, "property_code": "TEST_MIR", "location": "Miramar", "similarity": 0.95},
        {"property_id": 1002, "property_code": "TEST_BAM", "location": "Bambolim", "similarity": 0.90},
        {"property_id": 1003, "property_code": "TEST_RIB", "location": "Ribandar", "similarity": 0.88}
    ]

    ps_payload = {"query": query, "limit": 5, "search_type": "rag", "test_rag_properties": mock_props}
    try:
        r_ps = requests.post(f"{BASE_URL}/property_search.php", json=ps_payload, timeout=60)
    except requests.RequestException as e:
        pytest.skip(f"property_search not reachable: {e}")

    assert r_ps.status_code == 200
    ps_data = r_ps.json()
    ps_props = ps_data.get("properties", [])
    assert isinstance(ps_props, list)
    assert len(ps_props) > 0, "property_search returned no properties"

    # First result should be a Divar property promoted from DB
    first_loc = (ps_props[0].get('location') or '').lower()
    assert 'divar' in first_loc, f"Promoted first result not Divar: {first_loc}"


def test_chatbot_feature_fuzzy_jacuzzi():
    """Ensure chatbot suggests alternatives when a misspelled feature (e.g., 'jacuzi') is requested"""
    message = "villa with jacuzi"

    cb_payload = {"action": "chat", "message": message, "session_id": "test-feature"}
    try:
        r_cb = requests.post(f"{BASE_URL}/chatbot_api.php", json=cb_payload, timeout=30)
    except requests.RequestException as e:
        pytest.skip(f"chatbot_api not reachable: {e}")

    assert r_cb.status_code == 200
    cb_data = r_cb.json()
    assert cb_data.get('success') is True

    # If a search was triggered, we should either have search_results or a helpful suggestion in the message
    if cb_data.get('should_search'):
        results = cb_data.get('search_results') or []
        if results:
            assert isinstance(results, list)
            assert len(results) > 0, "chatbot returned empty search_results for feature query"
        else:
            # No explicit matches; ensure conversational fallback suggested alternatives
            msg = (cb_data.get('message') or '').lower()
            assert any(k in msg for k in ('suggest', 'recommend', 'consider', 'top picks', 'no matching')), f"Chatbot message not helpful: {msg}"


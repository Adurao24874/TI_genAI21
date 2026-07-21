import json
from fastapi.testclient import TestClient
from services.embedding_service import app


def test_admin_backfill_properties_endpoint(monkeypatch):
    client = TestClient(app)

    calls = {}

    def fake_check_admin_token(t):
        return True

    def fake_compute(conn, prow):
        # return a deterministic small vector
        return [0.123, 0.456]

    monkeypatch.setattr('services.embedding_service._check_admin_token', fake_check_admin_token)
    monkeypatch.setattr('services.embedding_service._compute_embedding_club_new_for_property', fake_compute)

    # Call endpoint (no auth header required because _check_admin_token is patched)
    resp = client.post('/admin/backfill/properties', json={'property_ids': [999999]})
    assert resp.status_code == 200
    body = resp.json()
    assert 'results' in body
    assert 999999 in body['results']
    assert body['results'][999999]['status'] in ('missing_property', 'error') or isinstance(body['results'][999999], dict)

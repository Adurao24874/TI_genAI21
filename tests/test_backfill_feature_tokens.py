import os
import time
from fastapi.testclient import TestClient
from services.embedding_service import app, _backfill_jobs

TEST_TOKEN = 'test-admin-token'


def test_feature_tokens_backfill(monkeypatch):
    # Ensure environment token present
    monkeypatch.setenv('BACKFILL_ADMIN_TOKEN', TEST_TOKEN)
    client = TestClient(app)

    # Missing token should be rejected
    r = client.post('/admin/backfill', json={'limit':1, 'job_type': 'feature_tokens'})
    assert r.status_code == 403 or r.status_code == 401

    # With token, start a dry-run job for feature_tokens
    headers = {'X-ADMIN-TOKEN': TEST_TOKEN}
    r = client.post('/admin/backfill', params={'limit': 1, 'full': False, 'dry_run': True, 'job_type': 'feature_tokens'}, headers=headers)
    assert r.status_code == 200
    data = r.json()
    assert 'job_id' in data
    assert data.get('job_type') == 'feature_tokens'
    job_id = data['job_id']

    # Poll status until finished (timeout)
    timeout = 15
    start = time.time()
    done = False
    while time.time() - start < timeout:
        r = client.get('/admin/backfill/status', headers=headers)
        assert r.status_code == 200
        jobs = r.json().get('jobs', [])
        for job in jobs:
            if job['id'] == job_id and job['status'] in ('finished', 'failed'):
                done = True
                break
        if done:
            break
        time.sleep(0.5)

    assert done, 'Feature tokens backfill job did not complete in time'

    # Progress endpoint should still work
    r = client.get('/admin/backfill/progress', headers=headers)
    assert r.status_code == 200
    assert 'total' in r.json() and 'done' in r.json()

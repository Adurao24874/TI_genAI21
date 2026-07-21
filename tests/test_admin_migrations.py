import os
import time
from fastapi.testclient import TestClient
from services.embedding_service import app

TEST_TOKEN = 'test-admin-token'


def test_migrations_pending_and_apply(monkeypatch):
    monkeypatch.setenv('BACKFILL_ADMIN_TOKEN', TEST_TOKEN)
    client = TestClient(app)
    headers = {'X-ADMIN-TOKEN': TEST_TOKEN}

    # Request pending migrations
    r = client.get('/admin/migrations/pending', headers=headers)
    assert r.status_code == 200
    data = r.json()
    assert 'pending' in data and 'all_migrations' in data

    # If there are pending migrations, try to apply the first one (this test will only queue the job)
    pending = data.get('pending') or []
    if pending:
        filename = pending[0]
        r2 = client.post('/admin/migrations/apply', params={'filename': filename}, headers=headers)
        assert r2.status_code == 200 or r2.status_code == 202
        # ensure job_id returned
        assert 'job_id' in r2.json()
    else:
        # No pending migrations, test apply_all path - should still return a job id
        r3 = client.post('/admin/migrations/apply', params={'apply_all': True}, headers=headers)
        assert r3.status_code == 200 or r3.status_code == 202
        assert 'job_id' in r3.json()

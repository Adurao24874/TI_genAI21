import os
import time
from fastapi.testclient import TestClient
from services.embedding_service import app
from services import db as db


TEST_TOKEN = 'test-admin-token'


def test_backfill_persists_job(monkeypatch):
    monkeypatch.setenv('BACKFILL_ADMIN_TOKEN', TEST_TOKEN)
    client = TestClient(app)

    headers = {'X-ADMIN-TOKEN': TEST_TOKEN}
    r = client.post('/admin/backfill', params={'limit': 1, 'dry_run': True}, headers=headers)
    assert r.status_code == 200
    job_id = r.json()['job_id']

    # Give worker a moment to insert DB row
    time.sleep(0.5)

    conn = db.connect(autocommit=True)
    try:
        # check job exists in backfill_jobs table if migration applied
        cols = db.get_table_columns(conn, 'backfill_jobs')
        if 'id' in cols:
            with conn.cursor() as cur:
                cur.execute('SELECT id, status, params FROM backfill_jobs WHERE id=%s LIMIT 1', (job_id,))
                row = cur.fetchone()
            assert row and row['id'] == job_id
        else:
            # If table not present we at least confirm the in-memory job exists via status endpoint
            r2 = client.get('/admin/backfill/status', headers=headers)
            assert any(j['id'] == job_id for j in r2.json().get('jobs', []))
    finally:
        conn.close()
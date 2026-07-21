import os
import sys
import time

# Ensure project root is on sys.path
sys.path.insert(0, os.path.dirname(os.path.dirname(__file__)))

from services import embedding_service

# start a full backfill job (not dry-run) for feature_tokens
job_id = embedding_service._start_backfill_job(limit=None, full=True, force=False, dry_run=False, job_type='feature_tokens')
print('started', job_id)

# Poll job status with a reasonable timeout (10 minutes)
for i in range(60 * 10):
    s = embedding_service._backfill_jobs.get(job_id, {})
    print(i, 'status:', s.get('status'))
    if s.get('status') in ('finished', 'failed'):
        print('result:', s.get('result'))
        break
    time.sleep(10)
else:
    print('timed out waiting for job')

import os
import sys
import time
# Ensure project root is on sys.path so 'services' package can be imported
sys.path.insert(0, os.path.dirname(os.path.dirname(__file__)))
from services import embedding_service

job_id = embedding_service._start_backfill_job(limit=10, full=False, force=False, dry_run=True, job_type='feature_tokens')
print('started', job_id)
for i in range(120):
    s = embedding_service._backfill_jobs.get(job_id, {})
    print(i, 'status:', s.get('status'))
    if s.get('status') in ('finished', 'failed'):
        print('result:', s.get('result'))
        break
    time.sleep(1)
else:
    print('timed out waiting for job')

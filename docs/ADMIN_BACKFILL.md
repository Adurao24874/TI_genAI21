# Admin Backfill - Embedding Club New

This document describes the admin endpoints added to the embedding service to manage the `embedding_club_new` backfill.

## Endpoints

- POST `/admin/backfill`
  - Headers: `X-ADMIN-TOKEN: <token>` where `<token>` matches the `BACKFILL_ADMIN_TOKEN` environment variable.
  - Query params: `limit` (int), `full` (bool, default false), `force` (bool), `dry_run` (bool).
  - Response: `{job_id, status}` where `job_id` is the background job identifier.

- GET `/admin/backfill/status`
  - Headers: `X-ADMIN-TOKEN: <token>`
  - Response: `{jobs: [ {id, status, started_at, finished_at, result, params} ]}`

- GET `/admin/backfill/progress`
  - Headers: `X-ADMIN-TOKEN: <token>`
  - Response: `{total, done, percent_complete}`

## Usage
1. Configure a secure token in `start_embedding_service.bat` (or environment):
   ```bat
   set "BACKFILL_ADMIN_TOKEN=your_secure_token_here"
   ```

2. Start the embedding service.

3. Trigger a test (dry-run):
   ```bash
   curl -X POST "http://127.0.0.1:8810/admin/backfill?limit=10&dry_run=true" -H "X-ADMIN-TOKEN: your_secure_token_here"
   ```

4. Check status:
   ```bash
   curl -H "X-ADMIN-TOKEN: your_secure_token_here" "http://127.0.0.1:8810/admin/backfill/status"
   ```

5. Check progress:
   ```bash
   curl -H "X-ADMIN-TOKEN: your_secure_token_here" "http://127.0.0.1:8810/admin/backfill/progress"
   ```

## Notes
- Admin endpoints require `BACKFILL_ADMIN_TOKEN` to be set; the service rejects admin requests if token is not configured.
- Jobs run in background threads; results and basic job state are stored in-memory (ephemeral). For production, consider persisting job state to a DB or file for durability.

#!/usr/bin/env python3
"""Background worker that keeps `embedding_club_new` up to date for newly added properties.

What it does
- Repeatedly scans `property_inspection_speech_clubbed` for active rows that are missing
  `embedding_club_new` (NULL or '').
- Builds the embedding text from *property table fields + PSC fields* via
  `_build_embedding_club_new_text` (imported by `scripts/regenerate_embedding_club_new.py`).
- Computes and stores embeddings by calling `regen.process_rows(...)`.

Why
- This makes embedding generation happen automatically in the background when new
  properties/PSC rows are created, without needing to manually trigger /admin/backfill.

Config (env vars)
- EMBEDDING_WORKER_BATCH_SIZE (default 50)
- EMBEDDING_WORKER_IDLE_SLEEP_SECONDS (default 30)
- EMBEDDING_WORKER_ACTIVE_SLEEP_SECONDS (default 2)
- EMBEDDING_WORKER_FORCE (default 0)  -> keep as 0 for "new-only" behavior

Run
- python scripts/embedding_club_new_worker.py
"""

import os
import sys
import time
import logging

# Ensure project root is on sys.path when running from scripts/
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)

from services import db as db
import scripts.regenerate_embedding_club_new as regen


logging.basicConfig(level=logging.INFO, format='[%(levelname)s] %(message)s')


def _get_int_env(name: str, default: int) -> int:
    try:
        v = int(str(os.environ.get(name, default)).strip())
        return v
    except Exception:
        return default


def _get_bool_env(name: str, default: bool = False) -> bool:
    v = str(os.environ.get(name, '1' if default else '0')).strip().lower()
    return v in ('1', 'true', 'yes', 'y', 'on')


def main() -> int:
    batch_size = _get_int_env('EMBEDDING_WORKER_BATCH_SIZE', 50)
    idle_sleep = _get_int_env('EMBEDDING_WORKER_IDLE_SLEEP_SECONDS', 30)
    active_sleep = _get_int_env('EMBEDDING_WORKER_ACTIVE_SLEEP_SECONDS', 2)
    force = _get_bool_env('EMBEDDING_WORKER_FORCE', False)

    logging.info('Starting embedding_club_new background worker')
    logging.info(f'Config: batch_size={batch_size} idle_sleep={idle_sleep}s active_sleep={active_sleep}s force={int(force)}')

    while True:
        conn = None
        try:
            conn = db.connect(autocommit=True)
            regen.ensure_column(conn)

            updated, skipped, failed = regen.process_rows(conn, force=force, limit=batch_size)
            logging.info(f'Worker tick: updated={updated}, skipped={skipped}, failed={failed}')

            if updated == 0 and failed == 0:
                time.sleep(idle_sleep)
            else:
                time.sleep(active_sleep)

        except KeyboardInterrupt:
            logging.info('Worker stopped (Ctrl+C)')
            return 0
        except Exception as e:
            logging.exception(f'Worker error: {e}')
            time.sleep(max(idle_sleep, 10))
        finally:
            try:
                if conn is not None:
                    conn.close()
            except Exception:
                pass


if __name__ == '__main__':
    raise SystemExit(main())

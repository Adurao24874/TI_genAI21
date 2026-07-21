#!/usr/bin/env python3
"""Backfill `feature_tokens` using `regenerate_feature_tokens` module.

Usage similar to other backfill scripts:
    python scripts/backfill_feature_tokens.py --test
    python scripts/backfill_feature_tokens.py --full
    python scripts/backfill_feature_tokens.py --limit 100
"""

import argparse
import logging
import time
import os
import sys
from typing import Optional

# Ensure project root is on sys.path when running from scripts/
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)

logging.basicConfig(level=logging.INFO, format='[%(levelname)s] %(message)s')

from services import db as db
import scripts.regenerate_feature_tokens as regen


def run_once(conn, force: bool, limit: Optional[int], dry_run: bool = False):
    if dry_run:
        logging.info("Dry-run mode: computing tokens but not writing to DB")
    updated, skipped, failed = regen.process_rows(conn, force=force, limit=limit)
    return updated, skipped, failed


def run_full(conn, force: bool, batch_size: int, dry_run: bool = False):
    if force:
        logging.info("Force mode: running a single full-table pass")
        updated, skipped, failed = run_once(conn, force=True, limit=None, dry_run=dry_run)
        logging.info(f"Force full-table pass results: updated={updated}, skipped={skipped}, failed={failed}")
        return updated, skipped, failed

    total_updated = 0
    total_skipped = 0
    total_failed = 0
    pass_num = 1
    consecutive_no_progress = 0
    MAX_CONSECUTIVE_NO_PROGRESS = 3
    while True:
        logging.info(f"Full backfill pass #{pass_num}: processing up to {batch_size} rows")
        updated, skipped, failed = run_once(conn, force=force, limit=batch_size, dry_run=dry_run)
        total_updated += updated
        total_skipped += skipped
        total_failed += failed
        logging.info(f"Pass #{pass_num} results: updated={updated}, skipped={skipped}, failed={failed}")

        if updated == 0:
            consecutive_no_progress += 1
        else:
            consecutive_no_progress = 0

        if updated == 0 and failed == 0:
            logging.info("No more rows to process; full backfill complete")
            break

        if consecutive_no_progress >= MAX_CONSECUTIVE_NO_PROGRESS:
            logging.warning(f"Aborting full backfill after {consecutive_no_progress} passes with no progress")
            break

        pass_num += 1
        time.sleep(0.5)
    logging.info(f"Full backfill summary: updated={total_updated}, skipped={total_skipped}, failed={total_failed}")
    return total_updated, total_skipped, total_failed


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--test', action='store_true', help='Run a short test (default limit 10)')
    parser.add_argument('--full', action='store_true', help='Run until no remaining rows (in batches)')
    parser.add_argument('--batch-size', type=int, default=200, help='Batch size for full run')
    parser.add_argument('--limit', type=int, help='Process only N rows (overrides --test default)')
    parser.add_argument('--force', action='store_true', help='Recompute even if feature_tokens exists')
    parser.add_argument('--dry-run', action='store_true', help='Do not write to DB; only compute and report')
    args = parser.parse_args()

    conn = db.connect(autocommit=True)
    try:
        regen.ensure_column(conn)
        if args.test and not args.full and args.limit is None:
            limit = 10
            logging.info(f"Running test pass with limit={limit}")
            run_once(conn, force=args.force, limit=limit, dry_run=args.dry_run)
            logging.info("Test pass complete. Inspect logs and DB samples before running full.")
            return

        if args.limit is not None and not args.full:
            logging.info(f"Running one-off pass with limit={args.limit}")
            run_once(conn, force=args.force, limit=args.limit, dry_run=args.dry_run)
            logging.info("One-off pass complete")
            return

        if args.full:
            run_full(conn, force=args.force, batch_size=args.batch_size, dry_run=args.dry_run)
            return

        logging.info("No flags provided — running a short test pass (limit=10)")
        run_once(conn, force=args.force, limit=10, dry_run=args.dry_run)
        logging.info("Test pass complete. To run full backfill, re-run with --full")

    finally:
        conn.close()


if __name__ == '__main__':
    main()

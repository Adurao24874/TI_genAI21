#!/usr/bin/env python3
"""Apply SQL files from `migrations/` in filename order and record applied migrations.

Usage:
    python scripts/apply_migrations.py

This script will:
- Create table `schema_migrations` (if not exists) with columns (filename, applied_at)
- For each .sql file in migrations/ sorted by name, apply it if not already applied
- Record applied migration filenames in schema_migrations

Be careful: run on a backup or in maintenance window for production.
"""

import os
import glob
import logging
from datetime import datetime
from services import db as db

logging.basicConfig(level=logging.INFO, format='[%(levelname)s] %(message)s')

MIGRATIONS_DIR = os.path.join(os.path.dirname(__file__), '..', 'migrations')


def ensure_migrations_table(conn):
    with conn.cursor() as cur:
        cur.execute(
            """
            CREATE TABLE IF NOT EXISTS schema_migrations (
                filename VARCHAR(255) PRIMARY KEY,
                applied_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            """
        )


def get_applied(conn):
    applied = set()
    with conn.cursor() as cur:
        cur.execute("SELECT filename FROM schema_migrations")
        for r in cur.fetchall() or []:
            applied.add(r['filename'])
    return applied


def apply_sql(conn, filename):
    logging.info(f'Applying migration: {filename}')
    with open(filename, 'r', encoding='utf-8') as f:
        sql = f.read()
    with conn.cursor() as cur:
        cur.execute(sql)
    with conn.cursor() as cur:
        cur.execute("INSERT INTO schema_migrations (filename, applied_at) VALUES (%s, NOW())", (os.path.basename(filename),))


def main():
    conn = db.connect(autocommit=True)
    try:
        ensure_migrations_table(conn)
        applied = get_applied(conn)
        files = sorted(glob.glob(os.path.join(MIGRATIONS_DIR, '*.sql')))
        for f in files:
            name = os.path.basename(f)
            if name in applied:
                logging.info(f'Skipping already applied migration: {name}')
                continue
            try:
                apply_sql(conn, f)
                logging.info(f'Applied: {name}')
            except Exception as e:
                logging.error(f'Failed to apply {name}: {e}')
                raise
        logging.info('Migrations complete')
    finally:
        conn.close()


if __name__ == '__main__':
    main()

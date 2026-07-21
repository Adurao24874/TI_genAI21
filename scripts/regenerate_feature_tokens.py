#!/usr/bin/env python3
"""Regenerate `feature_tokens` column from existing feature text fields.

Logic:
- Adds column `feature_tokens` (TEXT) to `property_inspection_speech_clubbed` if missing.
- For each active row, extract normalized tokens from fields (psc.feature_summary, psc.visual_features, property.vOverview, property.vTags, property.vName) and store as a space-separated lowercased token string in `feature_tokens`.

Usage:
    python scripts/regenerate_feature_tokens.py [--force] [--limit N]

--force: recompute even if `feature_tokens` is present
--limit N: process only N rows (for testing)
"""

import os
import sys
import logging
import argparse
import re
from typing import Optional

# Ensure project root is on sys.path when running from scripts/
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)

logging.basicConfig(level=logging.INFO, format='[%(levelname)s] %(message)s')

from services import db as db

STOPWORDS = set(["the","and","or","a","an","of","in","on","with","for","to","at","by","is","are","from","that","this","it","be"])
TOKEN_RE = re.compile(r"[a-z0-9]+(?:'[a-z0-9]+)?", flags=re.I)


def ensure_column(conn):
    cols = db.get_table_columns(conn, 'property_inspection_speech_clubbed')
    if 'feature_tokens' in cols:
        logging.info('Column feature_tokens already exists')
        return True
    logging.info('Adding column feature_tokens (TEXT)')
    with conn.cursor() as cur:
        cur.execute("ALTER TABLE property_inspection_speech_clubbed ADD COLUMN feature_tokens LONGTEXT NULL")
    return True


def _tokenize_text(t: Optional[str]):
    if not t:
        return set()
    # normalize
    s = str(t or '').lower()
    # replace punctuation with spaces and extract tokens
    toks = TOKEN_RE.findall(s)
    toks = [tok for tok in toks if len(tok) > 1 and tok not in STOPWORDS]
    # also include bigrams to capture phrases like 'modern kitchen'
    out = set(toks)
    for i in range(len(toks) - 1):
        out.add(f"{toks[i]} {toks[i+1]}")
    return out


def process_rows(conn, force: bool = False, limit: Optional[int] = None):
    """Process up to `limit` rows and populate feature_tokens. Returns (updated, skipped, failed)."""
    # Ensure the target column exists (idempotent)
    try:
        ensure_column(conn)
    except Exception:
        # Non-fatal: we'll attempt to continue, and the update will fail/fall back if ALTER isn't possible
        logging.warning('Could not ensure feature_tokens column; proceeding defensively')

    with conn.cursor() as cur:
        # Be defensive: some deployments may not have all optional columns (e.g., visual_features)
        cols = db.get_table_columns(conn, 'property_inspection_speech_clubbed')
        select_fields = ['iClubID', 'iPropertyID']
        for f in ['feature_summary', 'visual_features', 'feature_tokens']:
            if f in cols:
                select_fields.append(f)

        sql = "SELECT " + ", ".join(select_fields) + " FROM property_inspection_speech_clubbed WHERE cStatus='A'"
        # Only filter on feature_tokens if the column exists
        if not force and 'feature_tokens' in cols:
            sql += " AND (feature_tokens IS NULL OR feature_tokens='')"
        sql += " ORDER BY iClubID ASC"
        if limit is not None:
            sql += f" LIMIT {int(limit)}"
        cur.execute(sql)
        rows = cur.fetchall() or []

    updated = 0
    skipped = 0
    failed = 0

    for row in rows:
        try:
            club_id = int(row['iClubID'])
            pid = int(row['iPropertyID'])
            existing = row.get('feature_tokens') or ''
            if existing and not force:
                skipped += 1
                continue

            # Pull property row to include property fields (defensive: don't assume columns exist)
            prow = None
            try:
                prop_cols = db.get_table_columns(conn, 'property')
                prop_select = [c for c in ['vOverview', 'vTags', 'vName'] if c in prop_cols]
                if prop_select:
                    sqlp = "SELECT " + ", ".join(prop_select) + " FROM property WHERE iPropertyID=%s LIMIT 1"
                    with conn.cursor() as curp:
                        curp.execute(sqlp, (pid,))
                        prow = curp.fetchone()
                else:
                    logging.info(f"Property table missing expected text columns; skipping property text for property_id={pid}")
            except Exception as e:
                logging.warning(f'Failed to read property fields for club_id={club_id} property_id={pid}: {e}')
                prow = None

            tokens = set()
            # from psc fields
            tokens.update(_tokenize_text(row.get('feature_summary')))
            tokens.update(_tokenize_text(row.get('visual_features')))
            # from property fields
            if prow:
                tokens.update(_tokenize_text(prow.get('vOverview')))
                tokens.update(_tokenize_text(prow.get('vTags')))
                tokens.update(_tokenize_text(prow.get('vName')))

            # Pragmatic filter: remove extremely short tokens and duplicates
            tokens = {t for t in tokens if len(t) > 1}

            if not tokens:
                # store empty string to avoid repeated processing unless forced
                tok_val = ''
            else:
                tok_val = ' '.join(sorted(tokens))

            if tok_val or tok_val == '':
                if not (tok_val == '' and not force):
                    with conn.cursor() as curu:
                        curu.execute("UPDATE property_inspection_speech_clubbed SET feature_tokens=%s WHERE iClubID=%s", (tok_val, club_id))
                    updated += 1
                else:
                    skipped += 1
            else:
                skipped += 1
        except Exception as e:
            logging.exception(f'Row processing failed: {e}')
            failed += 1

    logging.info(f'Processed: updated={updated}, skipped={skipped}, failed={failed}')
    return updated, skipped, failed


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--force', action='store_true', help='Recompute even if feature_tokens exists')
    parser.add_argument('--limit', type=int, help='Process only N rows (useful for testing)')
    args = parser.parse_args()

    conn = db.connect(autocommit=True)
    try:
        ensure_column(conn)
        process_rows(conn, force=args.force, limit=args.limit)
    finally:
        conn.close()


if __name__ == '__main__':
    main()

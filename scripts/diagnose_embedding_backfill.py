#!/usr/bin/env python3
"""Diagnostic utility for embedding_club_new backfill failures.

Checks up to N PSC rows missing embedding_club_new and reports reasons:
 - valid_vKeywordEmbedding (512-d)
 - has_text (vKeywordText or feature_summary present)
 - no_source_text
Also attempts to compute embedding via compute_embedding_from_text for a small subset to detect encoder errors.
"""

import argparse
import json
import logging
import os
import sys
from collections import Counter

# Ensure project root is on sys.path so imports like `services` work when running from `scripts/`
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)

logging.basicConfig(level=logging.INFO, format='[%(levelname)s] %(message)s')

from services import db as db
from scripts.regenerate_embedding_club_new import try_parse_embedding_field, compute_embedding_from_text, _ann_dim


def inspect_rows(conn, limit=200, sample_encode=5):
    with conn.cursor() as cur:
        # print available columns for inspection
        cols = db.get_table_columns(conn, 'property_inspection_speech_clubbed')
        logging.info(f"PSC columns: {cols}")
        cur.execute("SELECT iClubID, iPropertyID, vKeywordText, vKeywordEmbedding, feature_summary FROM property_inspection_speech_clubbed WHERE cStatus='A' AND (embedding_club_new IS NULL OR embedding_club_new='') LIMIT %s", (limit,))
        rows = cur.fetchall() or []

    reasons = Counter()
    details = []
    encode_attempts = 0

    for i, r in enumerate(rows):
        club = r.get('iClubID')
        pid = r.get('iPropertyID')
        vke = r.get('vKeywordEmbedding')
        vkt = (r.get('vKeywordText') or '').strip()
        fs = (r.get('feature_summary') or '').strip()

        parsed = try_parse_embedding_field(vke)
        if parsed is not None and isinstance(parsed, list) and len(parsed) == _ann_dim:
            reason = 'valid_embedding'
        else:
            if vkt or fs:
                reason = 'has_text'
            else:
                reason = 'no_source_text'
        reasons[reason] += 1
        details.append({'iClubID': club, 'iPropertyID': pid, 'reason': reason, 'vKeywordText_present': bool(vkt), 'feature_summary_present': bool(fs), 'vKeywordEmbedding_present': bool(vke)})

    logging.info(f"Sampled rows: {len(rows)}; reason counts: {dict(reasons)}")

    # Attempt to compute embeddings for a few rows that had text
    test_results = []
    cnt = 0
    for r in details:
        if r['reason'] == 'has_text' and cnt < sample_encode:
            with conn.cursor() as cur:
                cur.execute("SELECT vKeywordText, feature_summary FROM property_inspection_speech_clubbed WHERE iClubID=%s LIMIT 1", (r['iClubID'],))
                rr = cur.fetchone()
            txt_parts = []
            if rr and rr.get('vKeywordText'):
                txt_parts.append(str(rr.get('vKeywordText')))
            if rr and rr.get('feature_summary'):
                txt_parts.append(str(rr.get('feature_summary')))
            text_blob = ' \n '.join(txt_parts).strip()
            try:
                emb = compute_embedding_from_text(text_blob)
                ok = emb is not None and len(emb) == _ann_dim
                test_results.append({'iClubID': r['iClubID'], 'iPropertyID': r['iPropertyID'], 'computed_ok': ok})
            except Exception as e:
                test_results.append({'iClubID': r['iClubID'], 'iPropertyID': r['iPropertyID'], 'error': str(e)})
            cnt += 1

    # Print a brief sample of the details
    print('\n--- Sample details (first 50) ---')
    for d in details[:50]:
        print(json.dumps(d))

    print('\n--- Encoder test results ---')
    for t in test_results:
        print(json.dumps(t))

    # Aggregate counts across entire table for reference
    with conn.cursor() as cur:
        cur.execute("SELECT COUNT(*) as total FROM property_inspection_speech_clubbed WHERE cStatus='A'")
        total = int(cur.fetchone().get('total') or 0)

        cur.execute("SELECT COUNT(*) as has_valid_vke FROM property_inspection_speech_clubbed WHERE cStatus='A' AND vKeywordEmbedding IS NOT NULL")
        cnt_vke = int(cur.fetchone().get('has_valid_vke') or 0)

        cur.execute("SELECT COUNT(*) as has_any_text FROM property_inspection_speech_clubbed WHERE cStatus='A' AND (COALESCE(TRIM(vKeywordText),'')<>'' OR COALESCE(TRIM(feature_summary),'')<>'')")
        cnt_text = int(cur.fetchone().get('has_any_text') or 0)

    print('\n--- Table summary ---')
    print(f'total_active_rows={total}')
    print(f'rows_with_vKeywordEmbedding_nonnull={cnt_vke}')
    print(f'rows_with_any_text={cnt_text} (may overlap)')


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--limit', type=int, default=200, help='How many rows to sample')
    args = parser.parse_args()

    conn = db.connect(autocommit=True)
    try:
        inspect_rows(conn, limit=args.limit)
    finally:
        conn.close()

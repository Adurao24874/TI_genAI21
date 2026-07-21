"""CLI helper: backfill embedding_club_new for specified properties.

Usage:
  python scripts/backfill_properties.py --property-ids 294 295 --run
"""
import argparse
import json
import sys

if __name__ == '__main__':
    parser = argparse.ArgumentParser(description='Backfill embedding_club_new for property IDs')
    parser.add_argument('--property-ids', nargs='+', type=int, required=True)
    parser.add_argument('--run', action='store_true', help='Perform the backfill (dry-run by default)')
    args = parser.parse_args()

    if not args.run:
        print('DRY-RUN mode. To apply changes, pass --run')

    # Import heavy modules lazily so dry-run is cheap
    from services import embedding_service

    results = {}
    for pid in args.property_ids:
        try:
            print(f"Processing property {pid}...")
            # load property row
            conn = embedding_service._db_connect(autocommit=False)
            try:
                with conn.cursor() as cur:
                    cur.execute("SELECT * FROM property WHERE iPropertyID=%s AND cStatus IN ('A','I') LIMIT 1", (pid,))
                    prow = cur.fetchone()
                    if not prow:
                        results[pid] = {'status': 'missing_property'}
                        continue
                    text = embedding_service._build_embedding_club_new_text(prow, {})
                    print('\n[embedding_club_new input text]\n')
                    print(text[:400] + ('...' if len(text) > 400 else ''))

                    if args.run:
                        new_emb = embedding_service._compute_embedding_club_new_for_property(conn, prow)
                        club_json = json.dumps(new_emb)
                        cur.execute("SELECT iClubID FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
                        ex = cur.fetchone()
                        if ex and ex.get('iClubID'):
                            cur.execute("UPDATE property_inspection_speech_clubbed SET embedding_club_new=%s, last_embedding_update=NOW() WHERE iPropertyID=%s AND cStatus='A'", (club_json, pid))
                        else:
                            cur.execute("INSERT INTO property_inspection_speech_clubbed (iPropertyID, embedding_club_new, last_embedding_update, cStatus) VALUES (%s, %s, NOW(), 'A')", (pid, club_json))
                        conn.commit()
                        results[pid] = {'status': 'ok', 'emb_len': len(club_json)}
                    else:
                        results[pid] = {'status': 'dry-run', 'sample_text_len': len(text)}
            finally:
                try:
                    conn.close()
                except Exception:
                    pass
        except Exception as e:
            results[pid] = {'status': 'error', 'error': str(e)}

    print('\nRESULTS:\n')
    print(json.dumps(results, indent=2))
    if any(r.get('status') == 'error' for r in results.values()):
        sys.exit(2)
    sys.exit(0)

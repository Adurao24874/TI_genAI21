import json
import os
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)

from services import db


def main():
    conn = db.connect(autocommit=True)
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT COUNT(*) AS cnt
                  FROM property_inspection_speech_clubbed
                 WHERE cStatus='A'
                   AND (embedding_club_new IS NULL OR embedding_club_new='')
                """
            )
            print("missing_cnt", int(cur.fetchone()["cnt"] or 0))

            cur.execute(
                """
                SELECT iClubID,
                       iPropertyID,
                       COALESCE(LENGTH(embedding_club_new),0) AS len_new,
                       COALESCE(LENGTH(feature_summary),0) AS len_fs,
                       COALESCE(LENGTH(vKeywordText),0) AS len_kwt,
                       COALESCE(LENGTH(vKeywordEmbedding),0) AS len_kwe,
                       COALESCE(LENGTH(embedding_club),0) AS len_old,
                       embedding_club
                  FROM property_inspection_speech_clubbed
                 WHERE cStatus='A'
                   AND (embedding_club_new IS NULL OR embedding_club_new='')
                 ORDER BY iClubID ASC
                 LIMIT 50
                """
            )
            rows = cur.fetchall() or []

        for r in rows:
            # make sure everything is JSON serializable for printing
            emb_old = r.get('embedding_club')
            preview = (emb_old[:200] + '...') if isinstance(emb_old, str) and len(emb_old) > 200 else emb_old
            r['embedding_club_preview'] = preview
            # Try parsing legacy embedding with a couple strategies
            parsed_len = None
            parse_err = None
            if emb_old:
                try:
                    arr = json.loads(emb_old) if isinstance(emb_old, str) else emb_old
                    parsed_len = len(arr) if isinstance(arr, list) else None
                except Exception as e:
                    try:
                        import ast

                        arr = ast.literal_eval(emb_old) if isinstance(emb_old, str) else emb_old
                        parsed_len = len(arr) if isinstance(arr, list) else None
                    except Exception as e2:
                        parse_err = f"json.loads: {e}; literal_eval: {e2}"
            r['embedding_club_parsed_len'] = parsed_len
            r['embedding_club_parse_error'] = parse_err
            r.pop('embedding_club', None)
            print(json.dumps(r, default=str))
    finally:
        conn.close()


if __name__ == "__main__":
    main()

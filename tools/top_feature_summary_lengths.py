from pathlib import Path
import sys

REPO_ROOT = Path(__file__).resolve().parents[1]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))

from services import db


def main() -> int:
    conn = db.connect(autocommit=True)
    try:
        with conn.cursor() as cur:
            cur.execute(
                "SELECT iPropertyID, CHAR_LENGTH(feature_summary) AS len "
                "FROM property_inspection_speech_clubbed "
                "WHERE cStatus=%s AND feature_summary IS NOT NULL "
                "ORDER BY len DESC LIMIT 10",
                ("A",),
            )
            rows = cur.fetchall() or []
        for r in rows:
            print(f"iPropertyID={r.get('iPropertyID')} len={r.get('len')}")
        return 0
    finally:
        try:
            conn.close()
        except Exception:
            pass


if __name__ == "__main__":
    raise SystemExit(main())

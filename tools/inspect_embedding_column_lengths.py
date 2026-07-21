from __future__ import annotations

import json
from pathlib import Path
import sys

REPO_ROOT = Path(__file__).resolve().parents[1]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))

from services import db


def _dims(val) -> int | None:
    if not val:
        return None
    try:
        obj = json.loads(val)
        if isinstance(obj, list):
            return len(obj)
    except Exception:
        return None
    return None


def main() -> int:
    conn = db.connect(autocommit=True)
    try:
        with conn.cursor() as cur:
            # Find the longest old embedding_club strings
            cur.execute(
                "SELECT iPropertyID, iClubID, CHAR_LENGTH(embedding_club) AS len "
                "FROM property_inspection_speech_clubbed "
                "WHERE cStatus=%s AND embedding_club IS NOT NULL AND embedding_club<>'' "
                "ORDER BY len DESC LIMIT 10",
                ("A",),
            )
            rows = cur.fetchall() or []

        print("Top 10 by embedding_club CHAR_LENGTH:")
        for r in rows:
            pid = r.get("iPropertyID")
            club_id = r.get("iClubID")
            ln = r.get("len")
            print(f"iPropertyID={pid} iClubID={club_id} len={ln}")

        # For those rows, compute JSON dims for old/new embeddings
        if rows:
            print("\nDims check for same rows:")
            conn2 = db.connect(autocommit=True)
            try:
                with conn2.cursor() as cur2:
                    for r in rows:
                        club_id = r.get("iClubID")
                        cur2.execute(
                            "SELECT embedding_club, embedding_club_new FROM property_inspection_speech_clubbed WHERE iClubID=%s",
                            (club_id,),
                        )
                        row = cur2.fetchone() or {}
                        d_old = _dims(row.get("embedding_club"))
                        d_new = _dims(row.get("embedding_club_new"))
                        l_old = len(row.get("embedding_club") or "")
                        l_new = len(row.get("embedding_club_new") or "")
                        print(
                            f"iClubID={club_id} old_dims={d_old} old_len={l_old} | new_dims={d_new} new_len={l_new}"
                        )
            finally:
                conn2.close()

        return 0
    finally:
        try:
            conn.close()
        except Exception:
            pass


if __name__ == "__main__":
    raise SystemExit(main())

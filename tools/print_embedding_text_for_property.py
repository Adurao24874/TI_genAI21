import json
import sys
from pathlib import Path
from typing import Any, Dict, Optional

# Allow running this script directly from repo root or elsewhere.
REPO_ROOT = Path(__file__).resolve().parents[1]
if str(REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(REPO_ROOT))

from services import db
from services.embedding_service import _build_embedding_club_new_text


def _fetch_one(cur, sql: str, params=()):
    cur.execute(sql, params)
    return cur.fetchone()


def main() -> int:
    if len(sys.argv) < 2:
        print("Usage: python tools/print_embedding_text_for_property.py <iPropertyID>")
        return 2

    try:
        property_id = int(sys.argv[1])
    except Exception:
        print("iPropertyID must be an integer")
        return 2

    conn = db.connect(autocommit=True)
    try:
        with conn.cursor() as cur:
            prop: Optional[Dict[str, Any]] = _fetch_one(
                cur,
                "SELECT * FROM property WHERE iPropertyID=%s",
                (property_id,),
            )
            if not prop:
                print(f"No property found for iPropertyID={property_id}")
                return 1

            psc: Optional[Dict[str, Any]] = _fetch_one(
                cur,
                "SELECT * FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' ORDER BY iClubID DESC LIMIT 1",
                (property_id,),
            )

        # Build the embedding input text
        text = _build_embedding_club_new_text(prop, psc or {})

        raw_fs = None
        if psc and psc.get('feature_summary'):
            raw_fs = psc.get('feature_summary')
        elif prop.get('feature_summary'):
            raw_fs = prop.get('feature_summary')

        print("=" * 80)
        print(f"iPropertyID={property_id}")
        print("=" * 80)
        if raw_fs is not None:
            try:
                print(f"raw feature_summary length={len(str(raw_fs))}")
            except Exception:
                pass
        try:
            print(f"embedding input text length={len(text)}")
        except Exception:
            pass
        print("\n[embedding_club_new input text]\n")
        print(text if text else "(empty)")

        # Also show what is currently stored (length only) to sanity-check
        stored = None
        if psc and psc.get("embedding_club_new"):
            stored = psc.get("embedding_club_new")
        elif psc and psc.get("embedding_club"):
            stored = psc.get("embedding_club")

        if stored:
            try:
                vec = json.loads(stored)
                if isinstance(vec, list):
                    print("\n[stored embedding vector]\n")
                    try:
                        print(f"stored JSON length={len(str(stored))}")
                    except Exception:
                        pass
                    print(f"dims={len(vec)}")
                else:
                    print("\n[stored embedding vector]\n")
                    print("stored value is not a JSON list")
            except Exception:
                print("\n[stored embedding vector]\n")
                print("stored value is not valid JSON")
        else:
            print("\n[stored embedding vector]\n")
            print("(no embedding_club_new / embedding_club stored on active PSC row)")

        return 0
    finally:
        try:
            conn.close()
        except Exception:
            pass


if __name__ == "__main__":
    raise SystemExit(main())

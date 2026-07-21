import sys, os, json, pymysql
from typing import Optional

# Ensure project root is on sys.path for module imports
ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), os.pardir))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)

# Import service internals
from services import embedding_service as svc

# Wrap text encoder to avoid CLIP 77-token limit crashes by truncating input
_orig_encode = svc._encode_text_cached
def _encode_truncated(text: str):
    if not text:
        return []
    # crude token-safe truncation: keep first ~50 words to stay under CLIP's 77 token cap
    words = text.split()
    safe = " ".join(words[:50])
    return _orig_encode(safe)
svc._encode_text_cached = _encode_truncated  # type: ignore[attr-defined]


def rebuild(property_id: int, append: bool = True) -> dict:
    conn = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor, autocommit=True)
    try:
        cols = svc._ensure_psc_schema(conn)
        if 'embedding_club' not in cols:
            return {"status": "error", "message": "embedding_club column missing"}
        with conn.cursor() as cur:
            cur.execute("SELECT * FROM property WHERE iPropertyID=%s", (property_id,))
            prow = cur.fetchone()
        if not prow:
            return {"status": "not_found", "iPropertyID": property_id}
        model = svc.get_model()
        emb = svc._compute_property_embedding(model, prow, conn)
        if not emb:
            return {"status": "empty", "iPropertyID": property_id}
        emb_to_store = emb
        updated = False
        appended = False
        with conn.cursor() as curu:
            curu.execute("SELECT iClubID, embedding_club FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (property_id,))
            ex = curu.fetchone()
            if ex:
                if append and ex.get('embedding_club'):
                    try:
                        old = json.loads(ex['embedding_club'])
                        if isinstance(old, list) and len(old) == svc._ann_dim and len(emb) == svc._ann_dim:
                            emb_to_store = svc._combine_vectors([old, emb])
                            appended = True
                    except Exception:
                        pass
                emb_json = json.dumps(emb_to_store)
                curu.execute("UPDATE property_inspection_speech_clubbed SET embedding_club=%s, last_embedding_update=NOW() WHERE iClubID=%s", (emb_json, ex['iClubID']))
                updated = True
            else:
                emb_json = json.dumps(emb_to_store)
                curu.execute("INSERT INTO property_inspection_speech_clubbed (iPropertyID, embedding_club, cStatus, last_embedding_update) VALUES (%s,%s,'A',NOW())", (property_id, emb_json))
                updated = True
        return {"status": "ok", "updated": int(updated), "appended": int(appended), "dim": len(emb_to_store)}
    finally:
        conn.close()


def main():
    pid = int(sys.argv[1]) if len(sys.argv) > 1 else 65
    append = True
    if len(sys.argv) > 2:
        ap = sys.argv[2].strip().lower()
        append = ap in ("1", "true", "yes", "y")
    res = rebuild(pid, append=append)
    print(res)


if __name__ == "__main__":
    main()

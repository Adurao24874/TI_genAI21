import os, sys, json, math
from typing import List, Dict, Any, Tuple
import pymysql
import numpy as np

# Ensure project root on sys.path
ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), os.pardir))
if ROOT not in sys.path:
    sys.path.insert(0, ROOT)

from services import embedding_service as svc


def _cos(a: List[float], b: List[float]) -> float:
    if not a or not b or len(a) != len(b):
        return 0.0
    an = np.array(a, dtype=np.float32)
    bn = np.array(b, dtype=np.float32)
    da = float(np.dot(an, bn))
    na = float(np.linalg.norm(an))
    nb = float(np.linalg.norm(bn))
    if na == 0.0 or nb == 0.0:
        return 0.0
    return da / (na * nb)


def _norm(v: List[float]) -> List[float]:
    ar = np.array(v, dtype=np.float32)
    n = float(np.linalg.norm(ar))
    return (ar / n).tolist() if n > 0 else ar.tolist()


def load_property(pid: int):
    conn = pymysql.connect(host='localhost', user='root', password='', database='pmg', cursorclass=pymysql.cursors.DictCursor)
    try:
        with conn.cursor() as cur:
            cur.execute("SELECT * FROM property WHERE iPropertyID=%s", (pid,))
            prow = cur.fetchone()
        with conn.cursor() as cur:
            cur.execute("SELECT iClubID, embedding_club, feature_summary, vKeywordEmbedding FROM property_inspection_speech_clubbed WHERE iPropertyID=%s AND cStatus='A' LIMIT 1", (pid,))
            psc = cur.fetchone()
        return conn, prow, psc
    except Exception:
        conn.close()
        raise


def decode_embedding(psc: Dict[str, Any]) -> List[float]:
    raw = (psc or {}).get('embedding_club')
    if not raw:
        return []
    try:
        e = json.loads(raw)
    except Exception:
        return []
    if isinstance(e, list) and e and isinstance(e[0], list):
        e = e[0]
    if not isinstance(e, list):
        return []
    return [float(x) for x in e]


def field_contributions(model, club: List[float], prow: Dict[str, Any], psc: Dict[str, Any]) -> List[Tuple[str, float]]:
    fields = [
        ("location", prow.get('vLocation')),
        ("layout", prow.get('vLayout')),
        ("overview", prow.get('vOverview')),
        ("amenities", prow.get('vAmenities')),
        ("complex", prow.get('vComplexName')),
        ("tags", prow.get('vTags')),
        ("notes", prow.get('vNotes')),
        ("feature_summary", (psc or {}).get('feature_summary')),
        ("visual_keywords", (psc or {}).get('vKeywordEmbedding')),
    ]
    sims = []
    for name, text in fields:
        t = (text or '').strip()
        if not t:
            continue
        # use service encoder (with built-in truncation now)
        tvec = svc._encode_text_cached(t)
        if tvec:
            sims.append((name, _cos(club, tvec)))
    sims.sort(key=lambda x: x[1], reverse=True)
    return sims


def probe_labels(model, club: List[float]) -> Dict[str, List[Tuple[str, float]]]:
    probes = {
        'type': ['villa', 'apartment', 'penthouse', 'plot', 'office', 'shop', 'warehouse', 'industrial', 'farmhouse'],
        'style': ['luxury', 'modern', 'contemporary', 'heritage', 'spacious', 'compact'],
        'amenity': ['pool', 'gym', 'garden', 'terrace', 'balcony', 'parking', 'lift', 'security', 'clubhouse', 'sea view', 'city view'],
        'budget': ['under 2 cr', '2 to 3 cr', '3 to 5 cr', '5 to 8 cr', '8 to 12 cr', 'above 12 cr'],
        'condition': ['ready to move', 'under construction'],
    }
    out: Dict[str, List[Tuple[str, float]]] = {}
    for group, labels in probes.items():
        scores: List[Tuple[str, float]] = []
        for lab in labels:
            vec = svc._encode_text_cached(lab)
            if vec:
                scores.append((lab, _cos(club, vec)))
        scores.sort(key=lambda x: x[1], reverse=True)
        out[group] = scores[:5]
    return out


def nearest_neighbors(conn, club: List[float], pid: int, limit_rows: int = 2000, topk: int = 10) -> List[Tuple[int, float]]:
    sims: List[Tuple[int, float]] = []
    with conn.cursor() as cur:
        cur.execute("SELECT iPropertyID, embedding_club FROM property_inspection_speech_clubbed WHERE cStatus='A' AND embedding_club IS NOT NULL AND iPropertyID<>%s ORDER BY iPropertyID DESC LIMIT %s", (pid, limit_rows))
        for row in cur.fetchall():
            try:
                emb = json.loads(row['embedding_club'])
                if isinstance(emb, list) and emb and isinstance(emb[0], list):
                    emb = emb[0]
                if isinstance(emb, list) and len(emb) == len(club):
                    sims.append((int(row['iPropertyID']), _cos(club, emb)))
            except Exception:
                continue
    sims.sort(key=lambda x: x[1], reverse=True)
    return sims[:topk]


def main():
    pid = int(sys.argv[1]) if len(sys.argv) > 1 else 64
    conn, prow, psc = load_property(pid)
    try:
        if not prow or not psc:
            print({"status": "not_found_or_no_psc", "iPropertyID": pid})
            return
        club = decode_embedding(psc)
        if not club:
            print({"status": "no_embedding", "iPropertyID": pid})
            return
        model = svc.get_model()
        # Normalize
        club = _norm(club)

        # Field-level contributions
        contribs = field_contributions(model, club, prow, psc)
        print("FIELD_CONTRIBUTIONS_TOP5:")
        for name, sc in contribs[:5]:
            print(f"  {name:18s}  {sc:.4f}")

        # Label probes
        labels = probe_labels(model, club)
        print("\nLABEL_PROBES:")
        for grp, items in labels.items():
            top = ", ".join([f"{lab} ({s:.3f})" for lab, s in items])
            print(f"  {grp:10s}: {top}")

        # Nearest neighbors
        nn = nearest_neighbors(conn, club, pid)
        print("\nNEAREST_PROPERTIES:")
        for nb_pid, sc in nn:
            print(f"  {nb_pid}: {sc:.4f}")

        print("\nDONE")
    finally:
        conn.close()


if __name__ == '__main__':
    main()

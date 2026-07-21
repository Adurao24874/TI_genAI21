import os
import json
import logging
from typing import List, Dict, Any, Optional
import numpy as np
# Compatibility shim for third-party imports that reference `np.object`
if not hasattr(np, 'object'):
    try:
        if hasattr(np, 'object_'):
            np.object = np.object_
        else:
            np.object = object
    except Exception:
        np.object = object

try:
    from sentence_transformers import CrossEncoder
except Exception:
    CrossEncoder = None

try:
    import openai
except Exception:
    openai = None

logging.basicConfig(level=logging.INFO)

_ann_dim = 512


def _cosine(a: List[float], b: List[float]) -> float:
    try:
        va = np.array(a, dtype=np.float32)
        vb = np.array(b, dtype=np.float32)
        na = np.linalg.norm(va)
        nb = np.linalg.norm(vb)
        if na == 0 or nb == 0:
            return 0.0
        return float(np.dot(va, vb) / (na * nb))
    except Exception:
        return 0.0


def _club_similarity(qvec: List[float], club_emb: Any) -> float:
    """Compute similarity between query vector and a club embedding.

    Supports both formats:
    - single vector: [512 floats]
    - multi vector: [[512 floats], [512 floats], ...]

    For multi-vector, returns max cosine across chunk vectors.
    """
    if not qvec or len(qvec) != _ann_dim or not club_emb:
        return 0.0

    if isinstance(club_emb, list):
        # Single-vector case
        if len(club_emb) == _ann_dim and (not club_emb or isinstance(club_emb[0], (int, float))):
            return _cosine(qvec, club_emb)

        # Multi-vector case
        best = 0.0
        for v in club_emb[:32]:
            if isinstance(v, list) and len(v) == _ann_dim:
                best = max(best, _cosine(qvec, v))
        return float(best)

    return 0.0


def _is_missing_value(val: Any) -> bool:
    """Return True if a value should be considered missing. Treats None, empty strings, and
    common placeholders like 'not available', 'not specified', 'n/a', 'na', 'not provided', 'unknown' as missing.
    """
    if val is None:
        return True
    s = str(val).strip().lower()
    if not s:
        return True
    import re
    s2 = re.sub(r'[^a-z0-9/ ]', '', s)
    placeholders = (
        'not available', 'not specified', 'n/a', 'na', 'not provided', 'unknown',
        'not disclosed', 'price not available', 'location not specified', 'not known', 'none'
    )
    for p in placeholders:
        if p in s2:
            return True
    return False


def retrieve_candidates_by_club(conn, qvec: List[float], top_k: int = 200) -> List[Dict[str, Any]]:
    """Retrieve candidate properties by comparing query vector to clubbed embeddings (DB scan).
    Returns list of dicts with keys: property_id, similarity, and available property columns.
    This is intentionally simple (DB scan) to avoid coupling to ANN implementation.
    """
    if not qvec:
        return []
    out: List[Dict[str, Any]] = []
    try:
        cur = conn.cursor()
        cur.execute(
            """
            SELECT p.iPropertyID, p.cCode as property_code, p.vLocation, p.iPrice, p.iPriceListed,
                   p.vOverview, p.vAmenities, p.vLayout, p.vComplexName, p.feature_summary,
                   COALESCE(psc.embedding_club_new, psc.embedding_club) AS embedding_club,
                   psc.embedding_club AS embedding_club_legacy,
                   (SELECT COUNT(*) FROM inspection_pics ip2 WHERE ip2.iPropertyID = p.iPropertyID AND ip2.bImage_embedding IS NOT NULL) as embedding_count
              FROM property p
              JOIN property_inspection_speech_clubbed psc ON psc.iPropertyID = p.iPropertyID AND psc.cStatus='A'
             WHERE p.cStatus IN ('A','I') AND (psc.embedding_club_new IS NOT NULL OR psc.embedding_club IS NOT NULL)
            """
        )
        rows = cur.fetchall() or []
        for r in rows:
            try:
                best = 0.0
                for k in ("embedding_club", "embedding_club_legacy"):
                    if not r.get(k):
                        continue
                    try:
                        emb = json.loads(r[k])
                        best = max(best, _club_similarity(qvec, emb))
                    except Exception:
                        continue
                if best <= 0.0:
                    continue
                
                # Ensure both location and price are present; skip otherwise (treat placeholders as missing)
                location = r.get('vLocation')
                # Prefer explicit price, fall back to listed price
                price_val = r.get('iPrice') if r.get('iPrice') is not None else r.get('iPriceListed')
                has_location = not _is_missing_value(location)
                # For price, numeric values (including 0) are treated as present; strings are checked for placeholders
                if price_val is None:
                    has_price = False
                elif isinstance(price_val, str):
                    has_price = not _is_missing_value(price_val)
                else:
                    has_price = True
                # If either is missing, skip this property
                if not (has_location and has_price):
                    continue

                has_overview = bool(r.get('vOverview') and str(r.get('vOverview')).strip())
                has_feature_summary = bool(r.get('feature_summary') and str(r.get('feature_summary')).strip())
                has_content = has_location or has_overview or has_feature_summary

                out.append({
                    'property_id': int(r['iPropertyID']),
                    'similarity': float(best),
                    'property_code': r.get('property_code'),
                    'location': location,
                    'price': r.get('iPrice'),
                    'price_listed': r.get('iPriceListed'),
                    'overview': r.get('vOverview'),
                    'amenities': r.get('vAmenities'),
                    'layout': r.get('vLayout'),
                    'complex_name': r.get('vComplexName'),
                    'feature_summary': r.get('feature_summary'),
                    'embedding_count': r.get('embedding_count') or 0,
                    'has_content': has_content,  # Track whether property has meaningful text
                })
            except Exception:
                continue
    except Exception as e:
        logging.exception("RAG retrieval error")
        raise
    finally:
        try:
            cur.close()
        except Exception:
            pass

    # Sort by: 1) has_content (True first), 2) similarity (descending)
    # This ensures properties with actual descriptions rank above empty ones
    out.sort(key=lambda x: (not x.get('has_content', False), -x.get('similarity', 0.0)))
    return out[:top_k]


def find_property_ids_by_location(conn, locations: List[str]) -> List[int]:
    """Return list of property ids whose vLocation matches any of the provided location phrases (case-insensitive LIKE).
    Used as a quick prefilter when users specify a location in the query.
    """
    out = []
    if not locations:
        return out
    try:
        cur = conn.cursor()
        clauses = []
        params = []
        for loc in locations:
            loc_clean = str(loc).strip()
            if not loc_clean:
                continue
            clauses.append("LOWER(vLocation) LIKE %s")
            params.append('%' + loc_clean.lower() + '%')
        if clauses:
            q = "SELECT DISTINCT iPropertyID FROM property WHERE (" + " OR ".join(clauses) + ") AND cStatus IN ('I','A')"
            cur.execute(q, params)
            rows = cur.fetchall() or []
            out = [int(r['iPropertyID']) for r in rows]
    except Exception as e:
        logging.exception("Location prefilter failed")
        raise
    finally:
        try:
            cur.close()
        except Exception:
            pass
    return out


def retrieve_candidates_by_child_embeddings(conn, qvec: List[float], top_k_children: int = 500, top_k_parents: int = 100, per_parent_top: int = 3, allowed_parent_ids: Optional[set] = None) -> List[Dict[str, Any]]:
    """Parent-Child retrieval: compare query vector against child image embeddings (property_embeddings table or inspection_pics),
    pick top child matches, aggregate by parent property, and return parent candidates with matched child metadata.

    If allowed_parent_ids is provided (set of ints), only children belonging to those parent properties are considered. This enables a location-first prefilter.

    Returns list of dicts with keys: property_id, combined_score, matched_images (list of {child_id,image_name,similarity,caption}), and basic property fields if available.
    """
    if not qvec:
        return []
    children: List[Dict[str, Any]] = []
    try:
        cur = conn.cursor()
        # Try property_embeddings first (child-level embeddings table)
        try:
            cur.execute("SELECT * FROM property_embeddings WHERE vEmbedding IS NOT NULL")
            rows = cur.fetchall() or []
            for r in rows:
                try:
                    pid = int(r.get('iPropertyID'))
                    if allowed_parent_ids is not None and pid not in allowed_parent_ids:
                        continue
                    emb = json.loads(r.get('vEmbedding') or r.get('embedding') or 'null')
                    if not emb or not isinstance(emb, list) or len(emb) != _ann_dim:
                        continue
                    sim = _cosine(qvec, emb)
                    children.append({
                        'property_id': pid,
                        'child_id': r.get('iID') or r.get('id') or None,
                        'image_name': r.get('vName') or r.get('filename') or None,
                        'caption': r.get('vCaption') or r.get('description') or None,
                        'similarity': float(sim),
                    })
                except Exception:
                    continue
        except Exception:
            # fallback to inspection_pics if property_embeddings not present or query fails
            logging.exception("property_embeddings query failed; falling back to inspection_pics")
            try:
                cur.execute("SELECT iPropertyID, iInspectionPicID as child_id, vName as image_name, bImage_embedding as vEmbedding, vCaption as caption FROM inspection_pics WHERE bImage_embedding IS NOT NULL")
                rows2 = cur.fetchall() or []
                for r in rows2:
                    try:
                        pid = int(r.get('iPropertyID'))
                        if allowed_parent_ids is not None and pid not in allowed_parent_ids:
                            continue
                        emb = json.loads(r.get('vEmbedding') or r.get('bImage_embedding') or 'null')
                        if not emb or not isinstance(emb, list) or len(emb) != _ann_dim:
                            continue
                        sim = _cosine(qvec, emb)
                        children.append({
                            'property_id': pid,
                            'child_id': r.get('child_id'),
                            'image_name': r.get('image_name'),
                            'caption': r.get('caption'),
                            'similarity': float(sim),
                        })
                    except Exception:
                        continue
            except Exception:
                logging.exception("inspection_pics query failed")
    except Exception as e:
        logging.warning(f"Child retrieval error: {e}")
    finally:
        try:
            cur.close()
        except Exception:
            pass

    if not children:
        return []

    # sort children by similarity and keep top_k_children
    children.sort(key=lambda x: x.get('similarity', 0.0), reverse=True)
    top_children = children[:top_k_children]

    # aggregate by parent property: collect top children per parent
    parents: Dict[int, Dict[str, Any]] = {}
    for c in top_children:
        pid = int(c['property_id'])
        if pid not in parents:
            parents[pid] = {'property_id': pid, 'matched_images': [], 'child_sims': []}
        if len(parents[pid]['matched_images']) < per_parent_top:
            parents[pid]['matched_images'].append({
                'child_id': c.get('child_id'),
                'image_name': c.get('image_name'),
                'caption': c.get('caption'),
                'similarity': c.get('similarity'),
            })
        parents[pid]['child_sims'].append(c.get('similarity'))

    # compute parent combined score (e.g., average of top child sims)
    out: List[Dict[str, Any]] = []
    for pid, info in parents.items():
        sims = sorted(info['child_sims'], reverse=True)[:per_parent_top]
        if sims:
            combined = float(sum(sims) / len(sims))
        else:
            combined = 0.0
        out.append({
            'property_id': pid,
            'combined_score': combined,
            'matched_images': info['matched_images'],
        })

    # sort parents and truncate
    out.sort(key=lambda x: x.get('combined_score', 0.0), reverse=True)
    parents_top = out[:top_k_parents]

    # enrich with some property fields (best-effort)
    prop_ids = [p['property_id'] for p in parents_top]
    if prop_ids:
        try:
            placeholders = ','.join(['%s'] * len(prop_ids))
            q = f"SELECT iPropertyID, cCode as property_code, vLocation, iPrice, iPriceListed, vOverview, vAmenities, vComplexName, vLayout, feature_summary FROM property WHERE iPropertyID IN ({placeholders})"
            cur = conn.cursor()
            try:
                cur.execute(q, prop_ids)
            except Exception:
                logging.exception(f"Failed to execute enrichment query: {q} with params: {prop_ids}")
                raise
            prow = {r['iPropertyID']: r for r in cur.fetchall() or []}
            for p in parents_top:
                r = prow.get(p['property_id'])
                if r:
                    p['property_code'] = r.get('property_code')
                    p['location'] = r.get('vLocation')
                    p['price'] = r.get('iPrice')
                    p['price_listed'] = r.get('iPriceListed')
                    p['overview'] = r.get('vOverview')
                    p['feature_summary'] = r.get('feature_summary')

        except Exception:
            logging.exception("Parent enrichment query failed")
            raise
        finally:
            try:
                cur.close()
            except Exception:
                pass

    # Filter out parent properties that are missing either location or price (respect placeholder values)
    def _has_price_and_location(item):
        loc = item.get('location')
        price_val = item.get('price') if item.get('price') is not None else item.get('price_listed')
        has_loc = not _is_missing_value(loc)
        if price_val is None:
            has_price = False
        elif isinstance(price_val, str):
            has_price = not _is_missing_value(price_val)
        else:
            has_price = True
        return has_loc and has_price

    parents_top = [p for p in parents_top if _has_price_and_location(p)]

    return parents_top


def _load_reranker() -> Optional[Any]:
    """Load the CrossEncoder reranker.
    Use env var `RERANKER_DEVICE` to control where to load it: 'auto' (default), 'cpu', or 'cuda'.
    'auto' prefers CUDA when available but will fall back to CPU. Setting to 'cpu' avoids
    moving meta tensors to GPU and prevents the "Cannot copy out of meta tensor" warning.
    """
    if CrossEncoder is None:
        logging.info("CrossEncoder not available")
        return None

    device_pref = os.environ.get('RERANKER_DEVICE', 'auto').lower()
    try:
        # Determine candidate devices based on preference
        if device_pref == 'cpu':
            candidate_devices = ['cpu']
        elif device_pref == 'cuda':
            candidate_devices = ['cuda', 'cpu']
        else:  # auto
            try:
                import torch as _torch
                candidate_devices = ['cuda', 'cpu'] if _torch.cuda.is_available() else ['cpu']
            except Exception:
                candidate_devices = ['cpu']

        last_err = None
        for device in candidate_devices:
            try:
                rer = CrossEncoder('cross-encoder/ms-marco-MiniLM-L-6-v2', device=device)
                logging.info(f"Loaded CrossEncoder on {device}")
                return rer
            except Exception as e:
                logging.warning(f"CrossEncoder load on {device} failed: {e}; trying next device")
                last_err = e
                continue

        logging.warning(f"Failed to load CrossEncoder on devices {candidate_devices}: {last_err}")
        return None
    except Exception as e:
        logging.warning(f"Failed to load CrossEncoder: {e}")
        return None


def rerank_cross_encoder(query: str, candidates: List[Dict[str, Any]], top_k: int = 20) -> List[Dict[str, Any]]:
    if not candidates:
        return []
    rer = _load_reranker()
    if rer is None:
        return candidates[:top_k]
    pairs = []
    empty_text_indices = set()  # Track candidates with no meaningful text
    for idx, c in enumerate(candidates):
        loc = str(c.get('location') or '').strip()
        overview = str(c.get('overview') or '').strip()
        feature_summary = str(c.get('feature_summary') or '').strip()
        text = ' '.join([loc, overview, feature_summary]).strip()
        # Mark candidates with essentially empty text for penalty
        if not text or len(text) < 5:
            empty_text_indices.add(idx)
            text = 'no description available'  # Provide minimal text so cross-encoder doesn't fail
        pairs.append((query, text))
    try:
        scores = rer.predict(pairs)
        # normalize scores
        smin = float(min(scores))
        smax = float(max(scores))
        norm = []
        for s in scores:
            if smax - smin > 1e-6:
                norm.append((s - smin) / (smax - smin))
            else:
                norm.append(0.0)
        out = []
        EMPTY_TEXT_PENALTY = float(os.environ.get('EMPTY_TEXT_PENALTY', 0.1))  # Harsh penalty (90% reduction) for empty descriptions
        for idx, (c, sc_norm) in enumerate(zip(candidates, norm)):
            # Use reranker score as the primary ranking signal but allow a stronger retrieval signal
            # to surface items that are strong matches in embedding space but may be under-ranked by the cross-encoder.
            # Adjust weights here if you want retrieval to have more influence.
            retrieval_sim = float(c.get('similarity', 0.0))
            RERANK_WEIGHT = float(os.environ.get('RERANK_WEIGHT', 0.7))  # default 0.7
            RETRIEVAL_WEIGHT = 1.0 - RERANK_WEIGHT
            combined = (RERANK_WEIGHT * float(sc_norm)) + (RETRIEVAL_WEIGHT * retrieval_sim)
            
            # Apply penalty to properties with empty/null text fields
            if idx in empty_text_indices:
                combined = combined * EMPTY_TEXT_PENALTY
            
            c2 = dict(c)
            c2['combined_score'] = combined
            c2['rerank_score'] = float(sc_norm)
            c2['has_description'] = idx not in empty_text_indices  # Mark for downstream use
            out.append(c2)
        out.sort(key=lambda x: x.get('combined_score', 0.0), reverse=True)
        return out[:top_k]
    except Exception as e:
        logging.warning(f"RAG rerank error: {e}")
        return candidates[:top_k]


def llm_rerank_explain(query: str, candidates: List[Dict[str, Any]], top_k: int = 10, provider: str = 'openai') -> List[Dict[str, Any]]:
    """Use an LLM to rerank and optionally generate short explanations.
    Falls back to cross-encoder if OpenAI not configured.
    Returns list with optional 'explanation' field for each candidate.
    """
    if not candidates:
        return []
    if provider == 'openai' and openai is not None and os.environ.get('OPENAI_API_KEY'):
        try:
            openai.api_key = os.environ.get('OPENAI_API_KEY')
            top_docs = candidates[:top_k]
            prompt_parts = [
                "You are a helpful assistant that ranks real-estate properties given a user query.",
                f"User query: {query}",
                "Properties:",
            ]
            for d in top_docs:
                prompt_parts.append(json.dumps({
                    'id': d['property_id'],
                    'location': d.get('location'),
                    'price': d.get('price'),
                    'overview': d.get('overview'),
                    'feature_summary': d.get('feature_summary')
                }, ensure_ascii=False))
            prompt_parts.append("\nReturn a JSON array of objects: [{\"id\": id, \"score\": float, \"explanation\": \"short\"}, ...] sorted by descending score. Keep explanations short (<=25 words).")
            prompt = "\n\n".join(prompt_parts)
            # Use ChatCompletion or completion based on availability
            try:
                resp = openai.ChatCompletion.create(
                    model=os.environ.get('OPENAI_CHAT_MODEL', 'gpt-4o-mini'),
                    messages=[{'role': 'user', 'content': prompt}],
                    temperature=0.0,
                    max_tokens=512,
                )
                reply = resp['choices'][0]['message']['content']
            except Exception:
                # fallback to completions endpoint
                resp = openai.Completion.create(
                    model=os.environ.get('OPENAI_COMPLETION_MODEL', 'text-davinci-003'),
                    prompt=prompt,
                    temperature=0.0,
                    max_tokens=512,
                )
                reply = resp['choices'][0]['text']
            # attempt to find JSON in reply
            import re
            jmatch = re.search(r"\[\s*\{.*\}\s*\]", reply, flags=re.S)
            if not jmatch:
                # If we couldn't parse, fallback to cross-encoder rerank
                logging.warning("LLM reply did not contain JSON; falling back to cross-encoder")
                return rerank_cross_encoder(query, candidates, top_k=top_k)
            parsed = json.loads(jmatch.group(0))
            id_to_info = {d['property_id']: d for d in candidates}
            out = []
            for item in parsed:
                pid = int(item['id'])
                base = id_to_info.get(pid)
                if not base:
                    continue
                new = dict(base)
                new['explanation'] = item.get('explanation')
                new['llm_score'] = float(item.get('score', 0.0))
                out.append(new)
            return out
        except Exception as e:
            logging.warning(f"LLM rerank failed: {e}")
            return rerank_cross_encoder(query, candidates, top_k=top_k)
    else:
        # fallback
        return rerank_cross_encoder(query, candidates, top_k=top_k)

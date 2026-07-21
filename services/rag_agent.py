import os
import json
import logging
import re
from typing import List, Dict, Any, Optional, TYPE_CHECKING

logging.basicConfig(level=logging.INFO)

# Optional import for local LLM agent (install `llama-cpp-python` in your venv to enable).
# To avoid Pylance complaining during editing when the package isn't installed, we
# import under TYPE_CHECKING for static typing and use a runtime try/except with
# a type-ignore to silence missing-import diagnostics.
if TYPE_CHECKING:
    from llama_cpp import Llama  # type: ignore

try:
    from llama_cpp import Llama  # type: ignore[reportMissingImports]
except Exception:
    Llama = None


def _extract_json(text: str) -> Optional[Any]:
    # Try to find a JSON object/array in the text and parse it safely
    jmatch = re.search(r"\{.*\}|\[\s*\{.*\}\s*\]", text, flags=re.S)
    if not jmatch:
        return None
    s = jmatch.group(0)
    # cleanup common issues: trailing commas in objects/arrays
    s = re.sub(r",\s*}\s*", "}", s)
    s = re.sub(r",\s*\]\s*", "]", s)
    try:
        return json.loads(s)
    except Exception:
        return None


def agent_rerank_and_explain(query: str, candidates: List[Dict[str, Any]], top_k: int = 10) -> List[Dict[str, Any]]:
    """Local agentic reranker: if llama-cpp is configured try using it, otherwise heuristic fallback.
    Returns list of candidates with optional 'explanation' and 'llm_score'.
    """
    if not candidates:
        return []

    # Llama-based path (best-effort)
    try:
        if Llama is not None and os.environ.get('RAG_LOCAL_MODEL_PATH'):
            model_path = os.environ.get('RAG_LOCAL_MODEL_PATH')
            try:
                ll = Llama(model_path=model_path)
                docs = []
                for d in candidates[:top_k]:
                    docs.append(json.dumps({'id': d['property_id'], 'location': d.get('location'), 'price': d.get('price'), 'overview': d.get('overview'), 'feature_summary': d.get('feature_summary')}))
                # Improved prompt: include the user's query, clear scoring instructions, and a strict JSON-only example.
                prompt = (
                    f"You are a helpful assistant. The user query is: \"{query}\".\n"
                    "For each property below, score how well it matches the user's query on a scale from 0.0 (no match) to 1.0 (perfect match).\n"
                    "Provide a short one-sentence explanation for the score.\n"
                    "Return ONLY a JSON array of objects in this exact format: [{\"id\": <id>, \"score\": <float 0-1>, \"explanation\": \"short text\"}, ...] and nothing else.\n\n"
                    "Properties:\n" + "\n".join(docs) + "\n\n"
                    "Example output (valid JSON):\n"
                    "[{\"id\": 123, \"score\": 0.9, \"explanation\": \"Has a pool and matches the location\"}, {\"id\": 124, \"score\": 0.1, \"explanation\": \"Different location\"}]")
                logging.info(f"RAG agent prompt (truncated): {prompt[:400]}...")
                resp = ll(prompt, max_tokens=512, temperature=0.0)
                # llama-cpp returns an object-like response; try to get text if present
                text_resp = resp.get('choices', [{}])[0].get('text') if isinstance(resp, dict) else str(resp)
                parsed = _extract_json(text_resp)
                if isinstance(parsed, list):
                    id_to = {d['property_id']: d for d in candidates}
                    out = []
                    for item in parsed:
                        try:
                            pid = int(item.get('id'))
                        except Exception:
                            continue
                        base = id_to.get(pid)
                        if not base:
                            continue
                        new = dict(base)
                        new['explanation'] = item.get('explanation')
                        try:
                            new['llm_score'] = float(item.get('score', 0.0))
                        except Exception:
                            new['llm_score'] = None
                        out.append(new)
                    return out
            except Exception:
                pass
    except Exception:
        pass

    # Heuristic fallback
    out = []
    for d in sorted(candidates, key=lambda x: x.get('similarity', 0.0), reverse=True)[:top_k]:
        explanation = ('Matches on: ' + str(d.get('feature_summary'))) if d.get('feature_summary') else 'Matches on property features'
        new = dict(d)
        new['explanation'] = explanation
        new['llm_score'] = float(d.get('similarity', 0.0))
        out.append(new)
    return out
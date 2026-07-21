import pytest
from fastapi.testclient import TestClient
from services import embedding_service as es
from services import rag as rag_module

client = TestClient(es.app)

class DummyModel:
    def encode(self, text, convert_to_numpy=True, show_progress_bar=False):
        import numpy as np
        return np.zeros(512, dtype='float32')

@pytest.fixture(autouse=True)
def enable_rag_env(monkeypatch):
    monkeypatch.setenv('RAG_ENABLED', '1')
    monkeypatch.setenv('RAG_LOCAL_ENABLED', '0')

def test_rag_boosts_location_and_pool(monkeypatch):
    monkeypatch.setattr(es, 'get_model', lambda: DummyModel())

    def _mock_retrieve(conn, qvec, top_k=200):
        return [
            {'property_id': 401, 'similarity': 0.5, 'property_code': 'P401', 'location': 'Sangolda', 'feature_summary': 'Large garden and pool', 'embedding_count':1},
            {'property_id': 402, 'similarity': 0.8, 'property_code': 'P402', 'location': 'Panaji', 'feature_summary': 'No pool', 'embedding_count':1},
            {'property_id': 403, 'similarity': 0.6, 'property_code': 'P403', 'location': 'Sangolda', 'feature_summary': 'Nice house', 'embedding_count':1},
        ]
    monkeypatch.setattr(rag_module, 'retrieve_candidates_by_club', _mock_retrieve)

    # Reranker: simulate cross-encoder scoring using semantic match on location + feature_summary
    def _mock_rerank(query, candidates, top_k=20):
        q = (query or '').lower()
        out = []
        for c in candidates:
            text = ' '.join([str(c.get('location') or ''), str(c.get('overview') or ''), str(c.get('feature_summary') or '')]).lower()
            score = 0.0
            # strong boost when location matches
            if 'sangolda' in q and 'sangolda' in text:
                score += 1.0
            # boost when pool mentioned in both query and text, but avoid negatives
            if 'pool' in q and 'pool' in text and not ('no pool' in text):
                score += 1.0
            # small tiebreaker from retrieval sim
            score += float(c.get('similarity', 0.0)) * 0.01
            out.append({**c, 'combined_score': score, 'rerank_score': score})
        out.sort(key=lambda x: x['combined_score'], reverse=True)
        return out[:top_k]
    monkeypatch.setattr(rag_module, 'rerank_cross_encoder', _mock_rerank)

    resp = client.post('/search', json={'query': 'villas in Sangolda with swimming pool', 'search_type': 'rag', 'rag_mode': 'rerank', 'rag_include_explanations': False, 'limit':3})
    assert resp.status_code == 200, resp.text
    data = resp.json()
    # Expect property 401 (Sangolda + pool) to be top despite lower base similarity than 402
    top_id = data['properties'][0]['property_id']
    assert top_id == 401, f"Expected 401 as top result, got {top_id}"
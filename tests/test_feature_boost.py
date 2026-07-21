import os
import time
from fastapi.testclient import TestClient
from services import embedding_service
from services.embedding_service import SearchRequest


class DummyModel:
    def encode(self, text, convert_to_numpy=True, show_progress_bar=False):
        import numpy as np
        return np.array([0.0] * 512, dtype=np.float32)


def test_rag_feature_boost(monkeypatch):
    monkeypatch.setenv('RAG_ENABLED', '1')
    monkeypatch.setattr(embedding_service, 'get_model', lambda: DummyModel())

    # Retrieval returns two candidates with similar scores
    candidates = [
        {'property_id': 1, 'similarity': 0.8, 'combined_score': 0.8, 'feature_summary': None, 'embedding_count': 0},
        {'property_id': 2, 'similarity': 0.75, 'combined_score': 0.75, 'feature_summary': 'Has granite countertops', 'embedding_count': 0},
    ]
    monkeypatch.setattr(embedding_service._get_rag_module(), 'retrieve_candidates_by_club', lambda conn, qvec, top_k=200: candidates)

    # Reranker returns identity preserving combined_score
    monkeypatch.setattr(embedding_service._get_rag_module(), 'rerank_cross_encoder', lambda query, candidates, top_k=20: [dict(c, combined_score=c.get('combined_score', c.get('similarity', 0.0))) for c in candidates][:top_k])

    # Force feature matching to include property 2 when features include 'granite'
    monkeypatch.setattr(embedding_service, '_compute_feature_matched_ids', lambda conn, q: {2} if 'granite' in (q or '') else set())

    client = TestClient(embedding_service.app)
    headers = {}
    resp = client.post('/search', json={'query': 'modern kitchen with granite countertops', 'search_type': 'rag', 'rag_mode': 'rerank', 'rag_include_explanations': False})
    assert resp.status_code == 200, resp.text
    data = resp.json()
    # Expect property 2 (feature-matched) to be ranked above property 1 after boost
    assert data['properties'][0]['property_id'] == 2


def test_rag_feature_boost_gated(monkeypatch):
    monkeypatch.setenv('RAG_ENABLED', '1')
    monkeypatch.setattr(embedding_service, 'get_model', lambda: DummyModel())

    candidates = [
        {'property_id': 3, 'similarity': 0.6, 'combined_score': 0.6, 'feature_summary': 'Gated community', 'embedding_count': 0},
        {'property_id': 4, 'similarity': 0.7, 'combined_score': 0.7, 'feature_summary': None, 'embedding_count': 0},
    ]
    monkeypatch.setattr(embedding_service._get_rag_module(), 'retrieve_candidates_by_club', lambda conn, qvec, top_k=200: candidates)
    monkeypatch.setattr(embedding_service._get_rag_module(), 'rerank_cross_encoder', lambda query, candidates, top_k=20: [dict(c, combined_score=c.get('combined_score', c.get('similarity', 0.0))) for c in candidates][:top_k])
    monkeypatch.setattr(embedding_service, '_compute_feature_matched_ids', lambda conn, q: {3} if 'gated' in (q or '').lower() or 'gated community' in (q or '').lower() else set())

    client = TestClient(embedding_service.app)
    resp = client.post('/search', json={'query': 'gated community', 'search_type': 'rag', 'rag_mode': 'rerank'})
    assert resp.status_code == 200, resp.text
    data = resp.json()
    assert data['properties'][0]['property_id'] == 3

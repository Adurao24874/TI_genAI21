import os
import json
import pytest
from fastapi.testclient import TestClient
from services import embedding_service as es
from services import rag as rag_module

client = TestClient(es.app)

@pytest.fixture(autouse=True)
def enable_rag_env(monkeypatch):
    monkeypatch.setenv('RAG_ENABLED', '1')

class DummyModel:
    def encode(self, text, convert_to_numpy=True, show_progress_bar=False):
        import numpy as np
        return np.zeros(512, dtype='float32')


def test_embedding_service_filters_candidates_missing_price_or_location(monkeypatch):
    monkeypatch.setattr(es, 'get_model', lambda: DummyModel())

    # Mock retrieval to return a candidate that later the reranker returns but lacks price/location
    def _mock_retrieve(conn, qvec, top_k=200):
        return [
            {'property_id': 5000, 'similarity': 0.95, 'property_code': 'P5000', 'location': None, 'feature_summary': 'nice', 'price': None, 'embedding_count': 0}
        ]
    monkeypatch.setattr(rag_module, 'retrieve_candidates_by_club', _mock_retrieve)

    def _mock_rerank(query, candidates, top_k=20):
        # Reranker returns the candidate but without location/price
        return [{'property_id': 5000, 'combined_score': 0.95, 'location': None, 'price': None, 'feature_summary': 'nice', 'embedding_count': 0}]
    monkeypatch.setattr(rag_module, 'rerank_cross_encoder', _mock_rerank)

    resp = client.post('/search', json={'query': 'test', 'search_type': 'rag', 'rag_mode': 'rerank', 'limit': 5})
    assert resp.status_code == 200, resp.text
    data = resp.json()
    # The candidate should have been filtered out and no properties should be returned
    assert data['total_results'] == 0
    assert data['properties'] == []

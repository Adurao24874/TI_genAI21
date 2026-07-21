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
    # default: no local agent
    monkeypatch.setenv('RAG_LOCAL_ENABLED', '0')

class DummyModel:
    def encode(self, text, convert_to_numpy=True, show_progress_bar=False):
        # return a fixed vector of length 512
        import numpy as np
        return np.zeros(512, dtype='float32')

def test_rag_rerank_returns_properties(monkeypatch):
    # Monkeypatch model
    monkeypatch.setattr(es, 'get_model', lambda: DummyModel())

    # Mock retrieval to return 3 candidates
    def _mock_retrieve(conn, qvec, top_k=200):
        return [
            {'property_id': 101, 'similarity': 0.7, 'property_code': 'P101', 'location': 'X', 'feature_summary': 'nice', 'embedding_count': 1},
            {'property_id': 102, 'similarity': 0.5, 'property_code': 'P102', 'location': 'Y', 'feature_summary': 'good', 'embedding_count': 0},
            {'property_id': 103, 'similarity': 0.4, 'property_code': 'P103', 'location': 'Z', 'feature_summary': 'ok', 'embedding_count': 1},
        ]
    monkeypatch.setattr(rag_module, 'retrieve_candidates_by_club', _mock_retrieve)

    # Mock reranker to return candidates with combined_score set
    def _mock_rerank(query, candidates, top_k=20):
        out = []
        for i, c in enumerate(candidates):
            nc = dict(c)
            nc['combined_score'] = c['similarity'] + (0.1 * i)
            out.append(nc)
        return out[:top_k]
    monkeypatch.setattr(rag_module, 'rerank_cross_encoder', _mock_rerank)

    resp = client.post('/search', json={'query': 'test', 'search_type': 'rag', 'rag_mode': 'rerank', 'rag_top_k_retrieval':200, 'rag_top_k_rerank':2, 'limit':2})
    assert resp.status_code == 200, resp.text
    data = resp.json()
    assert 'properties' in data
    assert len(data['properties']) == 2
    # check that properties contain expected keys
    p0 = data['properties'][0]
    assert p0['property_id'] in (101,102,103)
    assert 'similarity_percentage' in p0

def test_rag_llm_explanations(monkeypatch):
    # enable local agent for this test
    monkeypatch.setenv('RAG_LOCAL_ENABLED', '1')
    monkeypatch.setattr(es, 'get_model', lambda: DummyModel())

    def _mock_retrieve(conn, qvec, top_k=200):
        return [
            {'property_id': 201, 'similarity': 0.6, 'property_code': 'P201', 'location': 'A', 'feature_summary': 'feat', 'embedding_count':1},
        ]
    monkeypatch.setattr(rag_module, 'retrieve_candidates_by_club', _mock_retrieve)

    # Mock agent
    def _mock_agent(query, candidates, top_k=10):
        return [{
            'property_id': candidates[0]['property_id'],
            'combined_score': 0.85,
            'explanation': 'Suitable due to location and features',
            'llm_score': 0.85,
            'feature_summary': candidates[0].get('feature_summary'),
            'embedding_count': candidates[0].get('embedding_count')
        }]
    monkeypatch.setattr('services.rag_agent.agent_rerank_and_explain', _mock_agent)

    resp = client.post('/search', json={'query': 'beach villa', 'search_type': 'rag', 'rag_mode': 'llm', 'rag_include_explanations': True})
    assert resp.status_code == 200, resp.text
    data = resp.json()
    assert len(data['properties']) == 1
    p = data['properties'][0]
    assert 'explanation' in p and p['explanation'] == 'Suitable due to location and features'
    assert 'llm_score' in p

def test_rag_llm_explanations_hidden_when_not_requested(monkeypatch):
    # enable local agent
    monkeypatch.setenv('RAG_LOCAL_ENABLED', '1')
    monkeypatch.setattr(es, 'get_model', lambda: DummyModel())

    # retrieval
    monkeypatch.setattr(rag_module, 'retrieve_candidates_by_club', lambda conn, qvec, top_k=200: [{'property_id': 301, 'similarity':0.5, 'embedding_count':1}])
    # agent returns explanation
    monkeypatch.setattr('services.rag_agent.agent_rerank_and_explain', lambda query, candidates, top_k=10: [{'property_id':301, 'combined_score':0.5, 'explanation':'explain me', 'llm_score':0.5}])

    resp = client.post('/search', json={'query': 'something', 'search_type': 'rag', 'rag_mode': 'llm', 'rag_include_explanations': False})
    assert resp.status_code == 200, resp.text
    data = resp.json()
    p = data['properties'][0]
    # When rag_include_explanations=False the explanation field is present but None in the response model
    assert p.get('explanation') is None
    # llm_score still included if present (we include if present regardless); adjust if behavior should differ
    # assert 'llm_score' not in p

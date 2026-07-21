import os
from services import embedding_service
from services import rag as rag_module
from services.embedding_service import SearchRequest

import numpy as np

class DummyModel:
    def encode(self, text, convert_to_numpy=True, show_progress_bar=False):
        # return a fixed numpy vector of zeros with astype available
        return np.array([0.0] * 512, dtype=np.float32)

class FakeConn:
    def close(self):
        pass


def test_deprioritize_empty_preferences(monkeypatch, tmp_path):
    # Ensure RAG is enabled for the test
    monkeypatch.setenv('RAG_ENABLED', '1')
    # Replace model with dummy to avoid heavy loads
    monkeypatch.setattr(embedding_service, 'get_model', lambda: DummyModel())

    # Two candidates: one without metadata (below threshold), one with feature_summary
    candidates = [
        {'property_id': 1, 'similarity': 0.65, 'combined_score': 0.65, 'feature_summary': None, 'embedding_count': 0},
        {'property_id': 2, 'similarity': 0.75, 'combined_score': 0.75, 'feature_summary': 'Spacious apartment', 'embedding_count': 0},
    ]

    monkeypatch.setattr(rag_module, 'retrieve_candidates_by_club', lambda conn, qvec, top_k=200: candidates)
    # Prevent loading/using heavy cross-encoder in tests; make reranker a simple identity that preserves combined_score
    monkeypatch.setattr(rag_module, 'rerank_cross_encoder', lambda query, candidates, top_k=20: [dict(c, combined_score=c.get('combined_score', c.get('similarity', 0.0))) for c in candidates][:top_k]
)
    # Patch _db_connect to return a lightweight fake conn that has close()
    monkeypatch.setattr(embedding_service, '_db_connect', lambda autocommit=True: FakeConn())

    # Set penalty to 20% (default) to make effect visible
    monkeypatch.setenv('DEPRIORITIZE_PENALTY', '0.2')

    req = SearchRequest(query='test', search_type='rag', limit=10)
    resp = embedding_service.search(req)

    # Expect property 2 (has feature_summary) to be ranked above property 1
    assert resp.properties[0].property_id == 2
    assert resp.properties[1].property_id == 1


def test_hard_filter_empty_preferences(monkeypatch):
    monkeypatch.setenv('RAG_ENABLED', '1')
    monkeypatch.setattr(embedding_service, 'get_model', lambda: DummyModel())

    candidates = [
        {'property_id': 1, 'similarity': 0.65, 'combined_score': 0.65, 'feature_summary': None, 'embedding_count': 0},
        {'property_id': 2, 'similarity': 0.75, 'combined_score': 0.75, 'feature_summary': 'Spacious apartment', 'embedding_count': 0},
    ]
    monkeypatch.setattr(rag_module, 'retrieve_candidates_by_club', lambda conn, qvec, top_k=200: candidates)
    monkeypatch.setattr(rag_module, 'rerank_cross_encoder', lambda query, candidates, top_k=20: [dict(c, combined_score=c.get('combined_score', c.get('similarity', 0.0))) for c in candidates][:top_k]
)
    monkeypatch.setattr(embedding_service, '_db_connect', lambda autocommit=True: FakeConn())

    # Request with hard_filter_empty should remove candidate with no metadata
    req = SearchRequest(query='test', search_type='rag', limit=10, hard_filter_empty=True)
    resp = embedding_service.search(req)
    # Only property 2 should remain
    assert len(resp.properties) == 1
    assert resp.properties[0].property_id == 2


def test_high_retrieval_preserved(monkeypatch):
    monkeypatch.setenv('RAG_ENABLED', '1')
    monkeypatch.setattr(embedding_service, 'get_model', lambda: DummyModel())

    # Candidate 1 has high retrieval similarity but no metadata; Candidate 2 has metadata but lower sim
    candidates = [
        {'property_id': 1, 'similarity': 0.75, 'combined_score': 0.75, 'feature_summary': None, 'embedding_count': 0},
        {'property_id': 2, 'similarity': 0.5, 'combined_score': 0.5, 'feature_summary': 'Nice place', 'embedding_count': 0},
    ]
    monkeypatch.setattr(rag_module, 'retrieve_candidates_by_club', lambda conn, qvec, top_k=200: candidates)
    monkeypatch.setattr(rag_module, 'rerank_cross_encoder', lambda query, candidates, top_k=20: [dict(c, combined_score=c.get('combined_score', c.get('similarity', 0.0))) for c in candidates][:top_k]
)
    monkeypatch.setattr(embedding_service, '_db_connect', lambda autocommit=True: FakeConn())

    # Ensure default HIGH_RETRIEVAL_THRESHOLD keeps high sim candidate
    req = SearchRequest(query='test', search_type='rag', limit=10)
    resp = embedding_service.search(req)
    assert resp.properties[0].property_id == 1
    assert resp.properties[1].property_id == 2

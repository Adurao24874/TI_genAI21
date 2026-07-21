import pytest
from services import rag

class DummyCursor:
    def __init__(self, rows):
        self._rows = rows
        self.closed = False
    def execute(self, q, params=None):
        pass
    def fetchall(self):
        return self._rows
    def close(self):
        self.closed = True

class DummyConn:
    def __init__(self, rows):
        self._rows = rows
    def cursor(self):
        return DummyCursor(self._rows)


def test_is_missing_value_detects_placeholders():
    assert rag._is_missing_value(None) is True
    assert rag._is_missing_value('') is True
    assert rag._is_missing_value('   ') is True
    assert rag._is_missing_value('NOT AVAILABLE') is True
    assert rag._is_missing_value('Location not specified') is True
    assert rag._is_missing_value('n/a') is True
    assert rag._is_missing_value('some real location') is False


def test_retrieve_candidates_by_club_skips_placeholder():
    # Create a row that otherwise looks valid but has placeholder values
    rows = [
        {
            'iPropertyID': 9999,
            'property_code': 'TEST',
            'vLocation': 'Location not specified',
            'iPrice': None,
            'iPriceListed': 'Price not available',
            'vOverview': 'Nice place',
            'feature_summary': 'features',
            'embedding_club': None,
            'embedding_club_legacy': None,
            'embedding_count': 0,
        }
    ]
    # But we need embedding_club present and matching shape to be considered for similarity
    # Simulate embedding field as JSON list and a club similarity implementation will parse it
    rows[0]['embedding_club'] = '[{}]'  # invalid embedding, so will be skipped -> no candidates

    conn = DummyConn(rows)
    # Because the embedding is invalid, retrieve should return empty list
    res = rag.retrieve_candidates_by_club(conn, qvec=[0.0]*512, top_k=10)
    assert isinstance(res, list)
    # Ensure the placeholder row is not returned
    assert all(r['property_id'] != 9999 for r in res)


def test_retrieve_candidates_by_club_filters_when_embedding_valid():
    # Simulate a valid club embedding and placeholder fields; embedding similarity > 0 so candidate would be considered
    emb = [0.0]*512
    emb[0] = 1.0
    import json
    rows = [
        {
            'iPropertyID': 10000,
            'property_code': 'TEST2',
            'vLocation': 'Location not specified',
            'iPrice': None,
            'iPriceListed': 'Price not available',
            'vOverview': 'Nice place',
            'feature_summary': 'features',
            'embedding_club': __import__('json').dumps(emb),
            'embedding_club_legacy': None,
            'embedding_count': 0,
        }
    ]
    conn = DummyConn(rows)
    res = rag.retrieve_candidates_by_club(conn, qvec=emb, top_k=10)
    # Should be empty because we skip entries missing price/location
    assert res == []

from services import rag

class FakeCursor:
    def __init__(self, rows):
        self._rows = rows
    def execute(self, q, params=None):
        self._last_q = q
    def fetchall(self):
        return self._rows
    def fetchone(self):
        return None
    def close(self):
        pass

class FakeConn:
    def __init__(self, rows):
        self._rows = rows
    def cursor(self):
        return FakeCursor(self._rows)
    def close(self):
        pass

def make_vec(value, dim=512):
    return [float(value)] * dim

def test_parent_child_retrieval_basic():
    # Two children for property 1 with embeddings of all 1s => high similarity to qvec
    # One child for property 2 with embeddings of all 0s => low similarity
    rows = [
        {'iPropertyID': 1, 'iID': 101, 'vName': 'img101.jpg', 'vEmbedding': str(make_vec(1.0)), 'vCaption': 'kitchen'},
        {'iPropertyID': 1, 'iID': 102, 'vName': 'img102.jpg', 'vEmbedding': str(make_vec(1.0)), 'vCaption': 'living room'},
        {'iPropertyID': 2, 'iID': 201, 'vName': 'img201.jpg', 'vEmbedding': str(make_vec(0.0)), 'vCaption': 'garden'},
    ]
    conn = FakeConn(rows)
    qvec = make_vec(1.0)
    parents = rag.retrieve_candidates_by_child_embeddings(conn, qvec, top_k_children=10, top_k_parents=10, per_parent_top=3)
    assert parents, 'Expected parents results'
    # top parent should be property 1
    assert parents[0]['property_id'] == 1
    assert parents[0]['combined_score'] > parents[-1]['combined_score']
    assert len(parents[0]['matched_images']) >= 2

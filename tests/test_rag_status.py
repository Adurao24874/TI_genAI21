from fastapi.testclient import TestClient
from services import embedding_service as es

client = TestClient(es.app)

def test_rag_status_endpoint():
    resp = client.get('/rag/status')
    assert resp.status_code == 200
    data = resp.json()
    assert 'enabled' in data and 'local_enabled' in data

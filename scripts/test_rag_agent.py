import os
import json
from services import rag_agent

# Quick manual test script for local agent
# Set environment: RAG_LOCAL_ENABLED=1 and RAG_LOCAL_MODEL_PATH to a ggml model

if __name__ == '__main__':
    os.environ.setdefault('RAG_LOCAL_ENABLED', '0')
    model_path = os.environ.get('RAG_LOCAL_MODEL_PATH')
    print('RAG_LOCAL_ENABLED=', os.environ.get('RAG_LOCAL_ENABLED'))
    print('RAG_LOCAL_MODEL_PATH=', model_path)

    sample = [
        {'property_id': 101, 'location': 'Dona Paula', 'price': 3.5, 'overview': 'Modern kitchen with white cabinets', 'feature_summary': 'White cabinets, island, modern fixtures'},
        {'property_id': 102, 'location': 'Miramar', 'price': 2.0, 'overview': 'Spacious living room with large windows', 'feature_summary': 'Large windows, bright'},
        {'property_id': 103, 'location': 'Panaji', 'price': 1.5, 'overview': 'Cozy bedroom with natural light', 'feature_summary': 'Bright bedroom'},
    ]

    out = rag_agent.agent_rerank_and_explain('modern kitchen with white cabinets', sample, top_k=3)
    print(json.dumps(out, indent=2, ensure_ascii=False))

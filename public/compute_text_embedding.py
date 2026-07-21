#!/usr/bin/env python3
import sys
import json
from typing import List

def main():
    # Read input file path or text from stdin
    if len(sys.argv) > 1:
        path = sys.argv[1]
        with open(path, 'r', encoding='utf-8') as f:
            text = f.read()
    else:
        text = sys.stdin.read()

    text = text.strip()
    if not text:
        print(json.dumps({'error':'empty_text'}))
        return

    try:
        from sentence_transformers import SentenceTransformer
    except Exception as e:
        print(json.dumps({'error': 'model_import_failure', 'detail': str(e)}))
        return

    try:
        model = SentenceTransformer('all-MiniLM-L6-v2')
    except Exception as e:
        print(json.dumps({'error':'model_load_failure','detail':str(e)}))
        return

    try:
        emb = model.encode(text)
        # convert to list of floats
        emb_list = emb.tolist() if hasattr(emb, 'tolist') else [float(x) for x in emb]
        print(json.dumps({'embedding': emb_list}))
    except Exception as e:
        print(json.dumps({'error':'encode_failed','detail':str(e)}))

if __name__ == '__main__':
    main()

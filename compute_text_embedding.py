#!/usr/bin/env python3
"""
Local embedding helper using sentence-transformers.
Reads text from stdin and writes JSON {"embedding": [...]} to stdout.
Requires: pip install sentence-transformers
"""
import sys
import json

def main():
    try:
        txt = sys.stdin.read()
        if not txt:
            print(json.dumps({"error":"no input"}))
            sys.exit(1)
        try:
            from sentence_transformers import SentenceTransformer
        except Exception as e:
            print(json.dumps({"error":"sentence-transformers not available: %s"%str(e)}))
            sys.exit(2)

        # choose a small, fast model
        try:
            model = SentenceTransformer('all-MiniLM-L6-v2')
        except Exception:
            # fallback to another model name if needed
            model = SentenceTransformer('all-MiniLM-L12-v2')

        emb = model.encode(txt, show_progress_bar=False)
        # convert to plain python floats
        emb_list = [float(x) for x in emb.tolist()]
        print(json.dumps({"embedding": emb_list}))
    except Exception as e:
        print(json.dumps({"error": str(e)}))
        sys.exit(3)

if __name__ == '__main__':
    main()

#!/usr/bin/env python3
"""
compute_clip_text_embedding.py
Helper: read text from stdin (image description), compute a CLIP text embedding using
sentence-transformers `clip-ViT-B-32` and print JSON {"embedding": [...]} to stdout.

Install: pip install -U sentence-transformers

Usage:
  echo "a photo of a pool and patio" | python compute_clip_text_embedding.py

This script returns JSON on stdout for the PHP process to parse.
"""
import sys
import json

def main():
    txt = sys.stdin.read()
    if not txt or not txt.strip():
        print(json.dumps({"error":"no input"}))
        sys.exit(1)
    try:
        from sentence_transformers import SentenceTransformer
    except Exception as e:
        print(json.dumps({"error": "sentence-transformers not available: %s" % str(e)}))
        sys.exit(2)

    model_name = 'clip-ViT-B-32'
    try:
        model = SentenceTransformer(model_name)
    except Exception as e:
        # fallback to a small text model if clip isn't available
        try:
            model = SentenceTransformer('all-MiniLM-L6-v2')
        except Exception as e2:
            print(json.dumps({"error": "failed to load models: %s / %s" % (str(e), str(e2))}))
            sys.exit(3)

    try:
        emb = model.encode(txt, convert_to_numpy=True, show_progress_bar=False)
        emb_list = [float(x) for x in emb.tolist()]
        print(json.dumps({"embedding": emb_list}))
    except Exception as e:
        print(json.dumps({"error": str(e)}))
        sys.exit(4)

if __name__ == '__main__':
    main()

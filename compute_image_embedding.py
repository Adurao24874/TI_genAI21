#!/usr/bin/env python3
"""
compute_image_embedding.py
Simple helper: given an image file path on stdin (or as first arg), compute an image embedding
using sentence-transformers CLIP model and print JSON {"embedding": [...]} to stdout.

Install: pip install -U sentence-transformers pillow

Usage:
  echo "C:/path/to/img.jpg" | python compute_image_embedding.py
  python compute_image_embedding.py "C:/path/to/img.jpg"

Outputs JSON to stdout.
"""
import sys
import json
from pathlib import Path

try:
    from sentence_transformers import SentenceTransformer
    from PIL import Image
except Exception as e:
    sys.stderr.write("Missing dependency: install with `pip install sentence-transformers pillow`\n")
    sys.exit(2)

MODEL_NAME = 'clip-ViT-B-32'  # small, fast; change if you prefer

def load_model():
    return SentenceTransformer(MODEL_NAME)

def compute_embedding(model, img_path):
    img = Image.open(img_path).convert('RGB')
    emb = model.encode(img, convert_to_numpy=True, show_progress_bar=False)
    return emb.tolist()

def main():
    if len(sys.argv) > 1:
        p = sys.argv[1]
    else:
        p = sys.stdin.read().strip()
    if not p:
        sys.stderr.write('No image path provided\n')
        sys.exit(1)
    img_path = Path(p)
    if not img_path.exists():
        sys.stderr.write(f'File not found: {img_path}\n')
        sys.exit(1)
    model = load_model()
    emb = compute_embedding(model, img_path)
    print(json.dumps({'embedding': emb}))

if __name__ == '__main__':
    main()

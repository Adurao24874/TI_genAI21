#!/usr/bin/env python3
"""
generate_feature_embeddings.py

- Connects to local MySQL `pmg` DB
- Reads `inspection_pics.tImage_features` JSON
- For rows with `normalized_text` present and no `normalized_text_embedding` (or when --force), computes text embeddings using sentence-transformers
- Stores embedding as a multiline numeric block matching your format under key `normalized_text_embedding` inside `tImage_features` JSON
- Dry-run by default; use --run to write changes.

Usage:
  python generate_feature_embeddings.py --help
  python generate_feature_embeddings.py         # dry-run
  python generate_feature_embeddings.py --run   # apply changes

Note: This uses sentence-transformers `all-MiniLM-L6-v2` by default (small, 384-d). Change model via --model.
"""

import argparse
import json
import math
import os
import sys
from typing import List

import mysql.connector

# We'll lazily import the embedding model when needed

def get_model(model_name: str):
    from sentence_transformers import SentenceTransformer
    return SentenceTransformer(model_name)


def format_embedding_multiline(emb: List[float]) -> str:
    # produce the exact format: each value with full precision, comma at end, with indentation
    lines = []
    for v in emb:
        lines.append(f"{v:.17g},")
    # join with newlines and a tab indentation for readability like your sample
    return "\n            ".join(lines)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--run', action='store_true', help='Apply updates to DB')
    parser.add_argument('--model', default='all-MiniLM-L6-v2', help='SentenceTransformers model name')
    parser.add_argument('--batch', type=int, default=200, help='DB batch size')
    parser.add_argument('--force', action='store_true', help='Recompute embeddings even if already present')
    parser.add_argument('--host', default='localhost')
    parser.add_argument('--user', default='root')
    parser.add_argument('--password', default='')
    parser.add_argument('--database', default='pmg')
    args = parser.parse_args()

    # Connect to DB
    conn = mysql.connector.connect(host=args.host, user=args.user, password=args.password, database=args.database)
    cursor = conn.cursor(dictionary=True)

    # Count rows to process
    cursor.execute("SELECT COUNT(*) as c FROM inspection_pics WHERE tImage_features IS NOT NULL")
    total = cursor.fetchone()['c']
    print(f"Found {total} rows with tImage_features")

    model = None
    processed = 0
    updated = 0
    offset = 0

    while True:
        cursor.execute("SELECT iPicID, tImage_features FROM inspection_pics WHERE tImage_features IS NOT NULL LIMIT %s OFFSET %s", (args.batch, offset))
        rows = cursor.fetchall()
        if not rows:
            break

        for row in rows:
            processed += 1
            iPicID = row['iPicID']
            raw = row['tImage_features']
            try:
                parsed = json.loads(raw)
            except Exception as e:
                print(f"iPicID {iPicID}: tImage_features not JSON: {e}")
                continue

            normalized = parsed.get('normalized_text')
            existing = parsed.get('normalized_text_embedding')
            if not normalized:
                # nothing to embed
                continue
            if existing and not args.force:
                # skip
                continue

            # lazy model load
            if model is None:
                print(f"Loading model {args.model}...")
                model = get_model(args.model)

            # compute embedding
            emb = model.encode(normalized, show_progress_bar=False)
            # convert to python floats
            emb_f = [float(x) for x in emb.tolist()] if hasattr(emb, 'tolist') else [float(x) for x in emb]

            # format as multiline numeric block
            emb_text = format_embedding_multiline(emb_f)
            # store under normalized_text_embedding together with model metadata
            parsed['normalized_text_embedding'] = {
                'model': args.model,
                'dim': len(emb_f),
                'values': emb_text
            }

            if args.run:
                # write back
                new_json = json.dumps(parsed, ensure_ascii=False)
                cursor2 = conn.cursor()
                cursor2.execute("UPDATE inspection_pics SET tImage_features = %s WHERE iPicID = %s", (new_json, iPicID))
                conn.commit()
                cursor2.close()
                updated += 1
                print(f"iPicID {iPicID}: updated embedding dim={len(emb_f)}")
            else:
                print(f"iPicID {iPicID}: would compute embedding dim={len(emb_f)}")

        offset += args.batch

    print(f"Processed={processed} Updated={updated}")
    cursor.close()
    conn.close()


if __name__ == '__main__':
    main()

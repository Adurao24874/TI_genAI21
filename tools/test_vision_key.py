#!/usr/bin/env python3
"""tools/test_vision_key.py

Quick smoke test to verify the configured Google API key (or GEMINI API key) can call
Cloud Vision's annotate endpoint with a local image file.

Usage:
  .venv\Scripts\python tools/test_vision_key.py /path/to/image.jpg
  or
  python tools/test_vision_key.py /path/to/image.jpg

This script reads the key from the environment (GEMINI_API_KEY or GEMINI_API_KEY_IMG preferred
for this project) or a credentials.env file in the project root.
"""
from __future__ import annotations
import sys
import os
import json
import base64
import requests


def gather_key():
    k = os.getenv('GOOGLE_API_KEY') or os.getenv('GEMINI_API_KEY') or os.getenv('GEMINI_API_KEY_IMG')
    if k:
        return k, 'env'
    # Try credentials.env in repo root
    cred_path = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', 'credentials.env'))
    if os.path.isfile(cred_path):
        with open(cred_path, 'r', encoding='utf-8') as f:
            for ln in f:
                ln = ln.strip()
                if not ln or ln.startswith('#') or '=' not in ln:
                    continue
                kname, v = map(str.strip, ln.split('=', 1))
                v = v.strip('"\'')
                if kname in ('GOOGLE_API_KEY','GEMINI_API_KEY','GEMINI_API_KEY_IMG') and v:
                    return v, 'credentials.env:' + kname
    return None, None


def run_test(img_path: str):
    key, src = gather_key()
    if not key:
        print('No API key found in environment or credentials.env. Set GEMINI_API_KEY or GOOGLE_API_KEY.')
        return 2

    print(f'Using key from: {src} (key redacted)')

    with open(img_path, 'rb') as f:
        b = base64.b64encode(f.read()).decode('utf-8')

    url = f'https://vision.googleapis.com/v1/images:annotate?key={key}'
    payload = {
        'requests': [
            {
                'image': {'content': b},
                'features': [
                    {'type': 'LABEL_DETECTION', 'maxResults': 5},
                    {'type': 'TEXT_DETECTION', 'maxResults': 1}
                ]
            }
        ]
    }

    try:
        r = requests.post(url, json=payload, timeout=20)
    except Exception as e:
        print('Request error:', e)
        return 2

    print('HTTP status:', r.status_code)
    try:
        j = r.json()
        print(json.dumps(j, indent=2, ensure_ascii=False))
        if r.status_code == 200:
            print('\nVision call appears successful.')
            return 0
        else:
            print('\nVision call failed. Check permissions, service enablement, and key restrictions.')
            return 1
    except Exception:
        print('Non-JSON response:', r.text[:200])
        return 1


if __name__ == '__main__':
    if len(sys.argv) < 2:
        print('Usage: tools/test_vision_key.py /path/to/image.jpg')
        sys.exit(2)
    img = sys.argv[1]
    if not os.path.isfile(img):
        print('Image file not found:', img)
        sys.exit(2)
    code = run_test(img)
    sys.exit(code)

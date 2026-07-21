#!/usr/bin/env python3
"""tools/gemini_test.py

Minimal test script to check the Generative Language (Gemini) API.
- Sends a small POST to the generateContent endpoint
- Supports API key (env GGL_API_KEY or --api-key) or OAuth token (env GGL_ACCESS_TOKEN or --access-token)
- Appends a timestamped entry to `debug_api_calls.log` at the repository root

Usage examples:
  GGL_API_KEY=your_key python tools/gemini_test.py --text "Hello, this is a test."
  python tools/gemini_test.py --text "Hi" --api-key YOUR_KEY
  python tools/gemini_test.py --text "Hi" --access-token YOUR_OAUTH_TOKEN

Note: do not commit or share your API key or access token.
"""

from __future__ import annotations
import argparse
import json
import os
import sys
from datetime import datetime
import requests

# Default values
DEFAULT_MODEL = "gemini-1.5-flash"
DEFAULT_LOG = os.path.join(os.path.dirname(__file__), "..", "debug_api_calls.log")
DEFAULT_LOG = os.path.abspath(DEFAULT_LOG)


def gather_auth(args):
    # Prefer explicit flags, then environment variables
    # Accept GEMINI_API_KEY as well as older env var names
    api_key = args.api_key or os.getenv("GEMINI_API_KEY") 
    access_token = args.access_token or os.getenv("GEMINI_ACCESS_TOKEN") or os.getenv("GGL_ACCESS_TOKEN") or os.getenv("ACCESS_TOKEN")
    return api_key, access_token


def build_request(url_base: str, model: str, api_key: str | None):
    if api_key:
        url = f"{url_base}/v1beta/models/{model}:generateContent?key={api_key}"
        headers = {"Content-Type": "application/json"}
    else:
        url = f"{url_base}/v1beta/models/{model}:generateContent"
        headers = {"Content-Type": "application/json"}
    return url, headers


def redact_key(text: str, key: str | None) -> str:
    if not key:
        return text
    return text.replace(key, "<REDACTED_KEY>")


def append_log(log_path: str, entry: dict):
    try:
        with open(log_path, "a", encoding="utf-8") as f:
            f.write(json.dumps(entry, ensure_ascii=False) + "\n")
    except Exception as exc:
        print(f"Warning: could not write to log {log_path}: {exc}")


def main():
    p = argparse.ArgumentParser(description="Minimal Gemini API test that logs responses.")
    p.add_argument("--text", default="Hello, this is a test.", help="Text to send to the model")
    p.add_argument("--model", default=DEFAULT_MODEL, help="Model name (default: gemini-1.5-flash)")
    p.add_argument("--api-key", help="API key to use (not recommended on shared shells)")
    p.add_argument("--access-token", help="OAuth access token for Bearer auth")
    p.add_argument("--log-file", default=DEFAULT_LOG, help="Path to debug log file")
    p.add_argument("--base-url", default="https://generativelanguage.googleapis.com", help="Base API URL")
    p.add_argument("--timeout", type=float, default=30.0, help="Request timeout in seconds")
    args = p.parse_args()

    api_key, access_token = gather_auth(args)

    if not api_key and not access_token:
        print("Error: no API key or access token found. Set GGL_API_KEY or GGL_ACCESS_TOKEN, or pass --api-key/--access-token.")
        sys.exit(2)

    url, headers = build_request(args.base_url, args.model, api_key)

    if access_token and not api_key:
        headers["Authorization"] = f"Bearer {access_token}"

    payload = {"contents": [{"parts": [{"text": args.text}]}]}

    print(f"POST {url}")
    try:
        resp = requests.post(url, headers=headers, json=payload, timeout=args.timeout)
    except Exception as exc:
        print(f"Request failed: {exc}")
        log_entry = {
            "time": datetime.utcnow().isoformat() + "Z",
            "model": args.model,
            "error": str(exc),
            "request": {"text": args.text},
        }
        append_log(args.log_file, log_entry)
        sys.exit(1)

    # Try to parse JSON body, otherwise capture text
    try:
        body = resp.json()
    except Exception:
        body = resp.text

    # Print compact summary
    print(f"Status: {resp.status_code}")
    print("Response body:")
    print(json.dumps(body, indent=2, ensure_ascii=False) if isinstance(body, dict) else body)

    # Append a safe log entry (never store raw key/token)
    log_entry = {
        "time": datetime.utcnow().isoformat() + "Z",
        "model": args.model,
        "status": resp.status_code,
        "request": {"text": args.text},
        "response": body,
    }

    # If URL contains an API key (query param), redact it
    if api_key:
        log_entry["request_url"] = redact_key(url, api_key)
    else:
        log_entry["request_url"] = url

    append_log(args.log_file, log_entry)

    if resp.status_code >= 400:
        sys.exit(3)


if __name__ == "__main__":
    main()

#!/usr/bin/env python3
"""tools/gemini_smoke_test.py

Simple smoke test that queries Gemini with a few sample prompts and prints/logs responses.
- Tries the `google.genai` SDK first (if installed) using `GEMINI_API_KEY`.
- Falls back to direct REST POST to Generative Language API using `GEMINI_API_KEY` or `GEMINI_ACCESS_TOKEN`.
- Sends a small set of prompts and prints compact responses so you can compare terminal vs chatbot runs.

Usage examples:
  GEMINI_API_KEY=... python tools/gemini_smoke_test.py
  python tools/gemini_smoke_test.py --api-key YOUR_KEY --model gemini-2.5-flash-lite

This writes safe entries to `debug_api_calls.log` in the repo root.
"""
from __future__ import annotations
import argparse
import json
import os
import sys
from datetime import datetime
from typing import List, Optional

DEFAULT_MODEL = "gemini-2.5-flash-lite"
DEFAULT_LOG = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "debug_api_calls.log"))

SAMPLE_PROMPTS = [
    "Hello, can you say hi and state the current year in one sentence?",
    "What is 2 + 2? Give the numeric answer only.",
    "Summarize the idea of an AI-powered property search in one concise sentence.",
    "Return a short JSON object with keys 'name' and 'summary' describing a 2-bedroom flat."
]


def append_log(entry: dict, path: str = DEFAULT_LOG) -> None:
    try:
        with open(path, "a", encoding="utf-8") as f:
            f.write(json.dumps(entry, ensure_ascii=False) + "\n")
    except Exception as exc:
        print(f"Warning: could not write to log {path}: {exc}")


# Prefer google.genai if available
try:
    from google import genai  # type: ignore
    HAVE_GENAI = True
except Exception:
    HAVE_GENAI = False

import requests


def call_via_sdk(model: str, prompt: str, api_key: str, timeout: float = 30.0) -> Optional[str]:
    try:
        if hasattr(genai, "configure"):
            genai.configure(api_key=api_key)
    except Exception:
        pass
    client = genai.Client()
    contents = [{"parts": [{"text": prompt}]}]
    resp = client.models.generate_content(model=model, contents=contents)
    # Try to extract text
    if hasattr(resp, "text") and resp.text:
        return resp.text
    # Some SDK versions include response.response or outputs
    if hasattr(resp, "response"):
        try:
            return json.dumps(resp.response)
        except Exception:
            return str(resp.response)
    return str(resp)


def call_via_rest(model: str, prompt: str, api_key: Optional[str], access_token: Optional[str], base_url: str = "https://generativelanguage.googleapis.com", timeout: float = 30.0) -> Optional[str]:
    url = f"{base_url}/v1beta/models/{model}:generateContent"
    headers = {"Content-Type": "application/json"}
    if access_token and not api_key:
        headers["Authorization"] = f"Bearer {access_token}"
        request_url = url
    elif api_key:
        request_url = f"{url}?key={api_key}"
    else:
        raise RuntimeError("No credentials provided for REST call")

    payload = {"contents": [{"parts": [{"text": prompt}]}]}

    resp = requests.post(request_url, headers=headers, json=payload, timeout=timeout)
    try:
        body = resp.json()
    except Exception:
        body = resp.text
    if isinstance(body, dict):
        # Try to find a textual output
        # Known response structure contains 'candidates' or 'output' or similar
        # Fall back to stringified JSON
        for k in ("candidates", "output", "outputs", "response", "candidates"):
            if k in body:
                return json.dumps(body[k], indent=2, ensure_ascii=False)
        # Otherwise return full body
        return json.dumps(body, indent=2, ensure_ascii=False)
    return str(body)


def main():
    p = argparse.ArgumentParser(description="Gemini smoke test: send a few prompts and print results")
    p.add_argument("--model", default=DEFAULT_MODEL, help="Gemini model to use")
    p.add_argument("--api-key", help="Gemini API key (preferred)")
    p.add_argument("--access-token", help="OAuth access token (Bearer auth) if using that method")
    p.add_argument("--base-url", default="https://generativelanguage.googleapis.com", help="Base Gemini API URL")
    p.add_argument("--timeout", type=float, default=30.0, help="Request timeout seconds")
    args = p.parse_args()

    api_key = args.api_key or os.getenv("GEMINI_API_KEY") or os.getenv("GGL_API_KEY") or os.getenv("GOOGLE_API_KEY")
    access_token = args.access_token or os.getenv("GEMINI_ACCESS_TOKEN") or os.getenv("GGL_ACCESS_TOKEN")

    if not api_key and not access_token:
        print("Error: no GEMINI credentials found. Set GEMINI_API_KEY or GEMINI_ACCESS_TOKEN (or pass --api-key).")
        sys.exit(2)

    print(f"Using model: {args.model}")
    print(f"SDK available: {HAVE_GENAI}")

    for i, prompt in enumerate(SAMPLE_PROMPTS, start=1):
        print("\n--- Prompt {}/{} ---".format(i, len(SAMPLE_PROMPTS)))
        print(prompt)
        entry = {"time": datetime.utcnow().isoformat() + "Z", "model": args.model, "prompt": prompt}
        try:
            output = None
            if HAVE_GENAI and api_key:
                try:
                    output = call_via_sdk(args.model, prompt, api_key, timeout=args.timeout)
                except Exception as exc:
                    print(f"SDK call failed: {exc}")
                    entry["sdk_error"] = str(exc)
            if output is None:
                # Fall back to REST
                try:
                    output = call_via_rest(args.model, prompt, api_key, access_token, base_url=args.base_url, timeout=args.timeout)
                except Exception as exc:
                    print(f"REST call failed: {exc}")
                    entry["rest_error"] = str(exc)
                    output = None

            print("--- Response ---")
            print(output)
            entry["response_preview"] = output
            # Redact key from request_url if present
            entry["request_url"] = "<hidden>"
            append_log(entry)
        except Exception as exc:
            print(f"Unexpected error: {exc}")
            entry["error"] = str(exc)
            append_log(entry)


if __name__ == "__main__":
    main()

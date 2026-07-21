#!/usr/bin/env python3
"""tools/run_genai_snippet.py

Minimal wrapper to call Gemini via the `google-genai` SDK.
- Uses `from google import genai` and `genai.Client()` as requested
- Reads API key from `GEMINI_API_KEY` (or GGL_API_KEY/GOOGLE_API_KEY)
- Calls the specified model (default: `gemini-2.5-flash-lite`) and prints `response.text` if available
- Logs a safe entry to `debug_api_calls.log` (no raw API key saved)

Usage:
  GEMINI_API_KEY=... python tools/run_genai_snippet.py --text "Hello" --model gemini-2.5-flash-lite

Note: set `GEMINI_API_KEY` or pass `--api-key` (avoid committing keys)
"""
from __future__ import annotations
import argparse
import json
import os
import sys
from datetime import datetime

DEFAULT_LOG = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "debug_api_calls.log"))


def gather_api_key(explicit: str | None) -> str | None:
    return explicit or os.getenv("GEMINI_API_KEY") or os.getenv("GGL_API_KEY") or os.getenv("GOOGLE_API_KEY")


def append_log(log_path: str, entry: dict) -> None:
    try:
        with open(log_path, "a", encoding="utf-8") as f:
            f.write(json.dumps(entry, ensure_ascii=False) + "\n")
    except Exception as exc:
        print(f"Warning: could not write to log {log_path}: {exc}")


try:
    from google import genai
except Exception as exc:  # pragma: no cover - environment dependent
    print("Error importing Google GenAI SDK: please install `google-genai` (pip install google-genai) or `google-generativeai`.")
    print("Import error:", exc)
    sys.exit(2)


def main():
    p = argparse.ArgumentParser(description="Call Gemini model via google.genai.Client and log the result")
    p.add_argument("--text", default="Explain how AI works in a few words", help="Prompt text")
    p.add_argument("--model", default="gemini-2.5-flash-lite", help="Model name (default: gemini-2.5-flash-lite)")
    p.add_argument("--api-key", help="API key (not recommended on shared shells)")
    p.add_argument("--log-file", default=DEFAULT_LOG, help="Path to append debug logs")
    p.add_argument("--timeout", type=float, default=30.0, help="Request timeout in seconds")
    args = p.parse_args()

    api_key = gather_api_key(args.api_key)
    if not api_key:
        print("Error: no API key found. Set GEMINI_API_KEY or pass --api-key")
        sys.exit(2)

    # Configure SDK if supported (some SDK versions use genai.configure)
    try:
        if hasattr(genai, "configure"):
            genai.configure(api_key=api_key)
    except Exception:
        # not fatal; SDK may accept client-level credentials
        pass

    try:
        client = genai.Client()
    except Exception as exc:
        print("Error creating genai.Client():", exc)
        sys.exit(2)

    prompt = args.text

    # Build contents in the robust format the API expects
    contents = [{"parts": [{"text": prompt}]}]

    entry = {
        "time": datetime.utcnow().isoformat() + "Z",
        "model": args.model,
        "request": {"text": prompt},
    }

    try:
        resp = client.models.generate_content(model=args.model, contents=contents)
    except Exception as exc:
        print("Request failed:", exc)
        entry["error"] = str(exc)
        append_log(args.log_file, entry)
        sys.exit(1)

    # Attempt to print response.text if available, otherwise print repr
    output = None
    if hasattr(resp, "text"):
        output = resp.text
    else:
        # Some SDK objects provide a .response or .outputs structure
        try:
            # Try to access a JSON-like structure
            if hasattr(resp, "response"):
                output = resp.response
            else:
                output = repr(resp)
        except Exception:
            output = repr(resp)

    print("--- Response output ---")
    if isinstance(output, (dict, list)):
        print(json.dumps(output, indent=2, ensure_ascii=False))
    else:
        print(output)

    # Log a safe copy of the response (not storing the key)
    entry["response_preview"] = output if isinstance(output, (dict, list, str)) else str(output)
    # Redact key from any URLs if present
    entry["request_url"] = "<hidden>"
    append_log(args.log_file, entry)


if __name__ == "__main__":
    main()

#!/usr/bin/env python3
"""tools/gemini_list_models.py

List available Generative Language models for the project.
- Tries v1 first, falls back to v1beta if needed
- Supports API key (env GEMINI_API_KEY, GGL_API_KEY, GOOGLE_API_KEY or --api-key)
  or OAuth access token (env GEMINI_ACCESS_TOKEN or --access-token)
- Appends a timestamped log line to `debug_api_calls.log`

Usage:
  GEMINI_API_KEY=your_key python tools/gemini_list_models.py
  python tools/gemini_list_models.py --api-key YOUR_KEY
"""

from __future__ import annotations
import argparse
import json
import os
import sys
from datetime import datetime
import requests

DEFAULT_LOG = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "debug_api_calls.log"))


def gather_auth(args):
    api_key = args.api_key or os.getenv("GEMINI_API_KEY") or os.getenv("GGL_API_KEY") or os.getenv("GOOGLE_API_KEY")
    access_token = args.access_token or os.getenv("GEMINI_ACCESS_TOKEN") or os.getenv("GGL_ACCESS_TOKEN") or os.getenv("ACCESS_TOKEN")
    return api_key, access_token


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


def try_list_models(base_url: str, api_key: str | None, access_token: str | None, timeout: float, path_prefix: str):
    # path_prefix should be '/v1' or '/v1beta'
    url = f"{base_url}{path_prefix}/models"
    headers = {"Content-Type": "application/json"}
    params = None
    if api_key:
        params = {"key": api_key}
    else:
        if access_token:
            headers["Authorization"] = f"Bearer {access_token}"

    try:
        resp = requests.get(url, headers=headers, params=params, timeout=timeout)
    except Exception as exc:
        return None, str(exc), url

    try:
        body = resp.json()
    except Exception:
        body = resp.text

    return resp, body, url


def main():
    p = argparse.ArgumentParser(description="List available Gemini/Generative Language models.")
    p.add_argument("--api-key", help="API key to use")
    p.add_argument("--access-token", help="OAuth access token to use")
    p.add_argument("--base-url", default="https://generativelanguage.googleapis.com", help="Base API URL")
    p.add_argument("--timeout", type=float, default=20.0, help="Request timeout in seconds")
    p.add_argument("--log-file", default=DEFAULT_LOG, help="Path to debug log file")
    args = p.parse_args()

    api_key, access_token = gather_auth(args)

    if not api_key and not access_token:
        print("Error: no API key or access token found. Set GEMINI_API_KEY or GEMINI_ACCESS_TOKEN, or pass --api-key/--access-token.")
        sys.exit(2)

    # Try v1 then v1beta
    for prefix in ("/v1", "/v1beta"):
        resp, body, url = try_list_models(args.base_url, api_key, access_token, args.timeout, prefix)
        if resp is None:
            print(f"Request failed for {prefix}: {body}")
            continue

        print(f"Attempt {prefix}: Status {resp.status_code}")
        if isinstance(body, dict) and resp.status_code == 200:
            models = body.get("models") or body.get("model") or body
            print("Models:")
            if isinstance(models, list):
                for m in models:
                    # model may be a dict with 'name' and 'displayName'
                    if isinstance(m, dict):
                        name = m.get("name")
                        dn = m.get("displayName") or m.get("id")
                        print(f"- {name} ({dn})")
                    else:
                        print(f"- {m}")
            else:
                print(json.dumps(models, indent=2, ensure_ascii=False))

            log_entry = {
                "time": datetime.utcnow().isoformat() + "Z",
                "endpoint": url,
                "status": resp.status_code,
                "models": models,
            }

            if api_key:
                log_entry["request_url"] = redact_key(url + ("?key=" + api_key), api_key)
            else:
                log_entry["request_url"] = url

            append_log(args.log_file, log_entry)
            return
        else:
            # print error and continue to next prefix
            print("Response body:")
            print(json.dumps(body, indent=2, ensure_ascii=False) if isinstance(body, dict) else body)
            log_entry = {
                "time": datetime.utcnow().isoformat() + "Z",
                "endpoint": url,
                "status": resp.status_code,
                "response": body,
            }
            if api_key:
                log_entry["request_url"] = redact_key(url + ("?key=" + api_key), api_key)
            else:
                log_entry["request_url"] = url

            append_log(args.log_file, log_entry)
            # if the prefix returned 404 try next
            continue

    print("Could not retrieve models from v1 or v1beta endpoints.")
    sys.exit(1)


if __name__ == "__main__":
    main()

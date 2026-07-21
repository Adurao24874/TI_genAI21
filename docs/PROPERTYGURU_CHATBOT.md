# PropertyGuru - AI Property Consultant Chatbot

## Overview

PropertyGuru is a conversational chatbot that helps buyers find properties in Goa using natural language and RAG-powered search. Highlights include:

- **LangChain** + prompts for structured requirement extraction
- **Azure OpenAI** (or configured LLM) for conversational responses
- **RAG (CLIP embeddings + reranking)** for contextual property retrieval

## Key Features

- ✅ Natural conversation and progressive requirement gathering
- ✅ Intent extraction (property_type, location, budget, features)
- ✅ RAG-first property search (prefers CLIP + rerank when available)
- ✅ DB fallback search when RAG / embedding service unavailable
- ✅ In-chat property details (modal) and inline top-result summary
- ✅ Backfill tool for populating location aliases from property data
- ✅ Integration tests to validate Chatbot vs Search parity

## Architecture (high level)

```
Frontend (chat UI) -> PHP API (chatbot_api.php) -> property_search.php ->
  1) Python embedding/RAG service (/search, /parse_query)
  2) DB fallback search (SQL-based)

Supporting services:
- services/embedding_service.py (FastAPI) - CLIP embeddings, /health, /search, /parse_query
- scripts/backfill_location_aliases.php - creates/updates gen_location / gen_location_aliases
- scripts/kill_port.ps1 / kill_port.bat - helpers to release a port on Windows
```

## Notable Files & New Additions

- `public/ai_property_chatbot.html` — Chat UI (now opens an **in-page modal** when user clicks "View Details" instead of redirecting to admin). The **Dream Builder** is also accessible directly from the chat input (star icon next to send) for faster discovery and mobile-friendly access.
- `public/api/get_property.php` — New endpoint returning structured property JSON used by the modal.
- `public/api/chatbot_api.php` — Main chatbot API (intent extraction, location resolution, calls `property_search.php`).
- `public/api/property_search.php` — RAG/CLIP-backed search proxy (calls local embedding service and falls back to SQL search).
- `services/embedding_service.py` — Embedding/RAG microservice. Now auto-selects an available port (8810..8909) when EMBEDDING_PORT is not set and prints clearer errors on bind failure.
- `scripts/backfill_location_aliases.php` — Backfill tool (supports `--dry-run`, `--limit`, and fallback `gen_location_aliases` table if `vAliases` column missing).
- `scripts/kill_port.ps1`, `scripts/kill_port.bat` — Helpers to find and terminate processes listening on a port (PowerShell script now fixes variable interpolation issues).
- `tests/test_chatbot_integration.py` — Integration test asserting `chatbot_api.php` and `property_search.php` produce overlapping top results for sample queries.
- `debug_api_calls.log` and `logs/location_suggestions.log` — Useful logs for monitoring API calls and unmatched location suggestions.

## Operational Process (Runbook) 🔧

### 1) Create a DB backup (recommended before backfill)

```powershell
mkdir backups; & 'C:\xampp\mysql\bin\mysqldump.exe' -h localhost -u root pmg > .\backups\pmg_backup_$(Get-Date -Format yyyy-MM-dd).sql
```

### 2) Start services

```batch
start_all_services.bat
```

Notes:
- The embedding service auto-selects a free port in 8810..8909 unless `EMBEDDING_PORT` is set in the environment.
- If you see bind errors, use `scripts/kill_port.ps1 -Port 8810` or set `EMBEDDING_PORT` and restart.

### 3) Backfill location aliases (safe workflow)

- Dry run first:

```bash
php scripts/backfill_location_aliases.php --dry-run --limit=50
```

- If satisfied, run full backfill (no dry-run):

```bash
php scripts/backfill_location_aliases.php --limit=0
```

Notes:
- The script will use `gen_location.vAliases` if present; otherwise creates/uses `gen_location_aliases` table.
- The script handles `iLocID` allocation robustly (computes next id when AUTO_INCREMENT is not present).

### 4) Run integration test

Use the project's venv Python to run the test:

```powershell
.venv\Scripts\python.exe -m pytest -q tests/test_chatbot_integration.py::test_chatbot_search_matches_property_search -q
```

This test verifies that a representative query (e.g., "property in Dona Paula") yields overlapping top results between `property_search.php` and `chatbot_api.php`.

### 5) Monitoring & Logs

- `debug_api_calls.log` — Search API requests forwarded to Python and DB fallback traces (good first place to check when results differ).
- `logs/location_suggestions.log` — Records free-text location tokens that didn't resolve to known locations.
- Check Python service logs (if running via uvicorn) for stack traces when `/search` returns HTTP 500.

## Behavior Notes

- RAG-first: `chatbot_api.php` tries `property_search.php` (RAG/CLIP) first and falls back to SQL if RAG is unavailable.
- Location resolution: Free-text tokens are resolved against `gen_location` and `gen_location_aliases` and `property.vLocation`.
- UX: Bot appends a short deterministic summary of top matches when search results are available so the user sees explicit property codes and locations.

## Troubleshooting Checklist ⚠️

- Embedding service returns error/timeout:
  - Check `http://127.0.0.1:8810/health`
  - If not healthy, inspect uvicorn output or restart via `start_embedding_service.bat`.
- `property_search.php` returns HTTP 500:
  - Inspect `debug_api_calls.log` and Python logs for the forwarded `/search` payload and trace.
- No search results but UI Search returns results:
  - Ensure `chatbot_api.php` is triggering search (it now treats "property in <location>" as an explicit search).
- Backfill errors (duplicate id):
  - Script now computes `nextId` if `iLocID` lacks AUTO_INCREMENT; if you see unexpected duplicates, investigate the `gen_location` primary key values.

## Development & Testing Tips

- Keep temporary debug logging (`debug_api_calls.log` writes) enabled only for short investigation windows — remove or reduce verbosity before shipping.
- Add more integration cases to `tests/test_chatbot_integration.py` for different locations and property types.
- For local reproduction of issues, call `/parse_query` and `/search` directly on the embedding service to compare parsed tokens and RAG outputs.

---

If you'd like, I can:
- Remove the temporary debug lines from `public/api/chatbot_api.php` and keep the new integration test only (cleaner), or
- Leave debug logging enabled for a short monitoring window (helpful to catch regressions).

Choose: A) Remove debug logs now, or B) Keep them for a short period. 

---

_Last updated: January 1, 2026 (includes backfill, port-auto-selection, test, and UX enhancements)_

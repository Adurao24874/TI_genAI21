
# AI Property Search System

An advanced, AI-powered property search platform that enables users to find properties using natural language queries and state-of-the-art CLIP embeddings for semantic image-text matching.

---

## 🚀 Features

- **Natural Language Search:** Find properties by describing them in your own words.
- **Dream Builder (Iterative Wizard):** A step-by-step wizard to help users narrow down and weight their dream home requirements before running the search.
- **Gemini (required):** This deployment uses Google Gemini as the single supported LLM. Set `GEMINI_API_KEY` (and optionally `GEMINI_MODEL`) in `credentials.env`. Legacy GitHub/Covo integrations have been removed.
- **Automatic CLIP Embedding Generation:** Image embeddings are created automatically on upload.
- **Cosine Similarity Scoring:** Accurate, ranked results based on semantic similarity.
- **Modern Web Interface:** Responsive, user-friendly UI built with Bootstrap 5.
- **API Access:** RESTful endpoints for integration and automation.
- **Scalable & Extensible:** Ready for more properties, images, and new AI features.

---


## 📂 Project Structure

- `public/ai_property_search.html` — Main web interface for property search
- `public/api/property_search.php` — API endpoint for semantic property search
- `public/api/image_ai.php` — Handles image analysis and embedding
- `public/migrate_embeddings_to_binary.php` — Migrates image embeddings from JSON/base64 to binary format in the database
- `public/normalize_timage_features.php` — Normalizes and summarizes image feature JSON in the database
- `compute_text_embedding.py`, `compute_image_embedding.py`, `compute_clip_text_embedding.py` — Python scripts for embedding computation
- `Dockerfile` — Containerized PHP/Apache environment
- `credentials.env` — Environment variables (see setup)
---


## 🗃️ Data Migration & Normalization Scripts

### Migrate Embeddings to Binary

**File:** `public/migrate_embeddings_to_binary.php`

Converts existing `bImage_embedding` values in the `inspection_pics` table from JSON or base64(JSON) to packed float32 binary format for efficient storage and retrieval.

- **Dry-run by default:**
	- **Web:** Visit `/public/migrate_embeddings_to_binary.php?run=1` to apply changes.
	- **CLI:** Run `php public/migrate_embeddings_to_binary.php run` to apply changes.
- Skips rows already in binary format.

### Normalize tImage Features

**File:** `public/normalize_timage_features.php`

Normalizes the `tImage_features` JSON in the `inspection_pics` table and adds a `normalized_text` key containing a human-readable, multiline summary of detected features.

- **Dry-run by default:**
	- **CLI only:** Run `php public/normalize_timage_features.php run` to apply changes.
- Processes all rows with non-null `tImage_features`.

### Generate Feature Embeddings

**File:** `public/generate_feature_embeddings.py`

Reads the `normalized_text` field in the `tImage_features` JSON of the `inspection_pics` table and generates a text embedding using a sentence-transformers model (default: `all-MiniLM-L6-v2`). The embedding is stored under the `normalized_text_embedding` key in the same JSON.

- **Dry-run by default:**
	- Run `python public/generate_feature_embeddings.py` for a dry-run.
	- Run `python public/generate_feature_embeddings.py --run` to apply changes to the database.
- Supports custom model selection via `--model` argument.
- Only processes rows with `normalized_text` present and no `normalized_text_embedding` (unless `--force` is used).

---

---

## ⚡ Quick Start

1. **Clone the repository:**
	```sh
	git clone <repo-url>
	cd pmg_crm_stage
	```
2. **Set up environment variables:**
	- Copy `credentials.env.example` to `credentials.env` and update values as needed.
3. **(Optional) Configure AWS S3:**
	- Edit `public/includes/config.inc.php` to enable S3 object storage if required.
4. **Build & run with Docker:**
	```sh
	docker build -t ai-property-search .
	docker run -p 8080:80 --env-file credentials.env ai-property-search
	```
5. **Access the app:**
	- Web: [http://localhost:8080/ai_property_search.html](http://localhost:8080/ai_property_search.html)
	- API: [http://localhost:8080/api/property_search.php](http://localhost:8080/api/property_search.php)

---

## 🛠️ API Usage

**POST** `/api/property_search.php`

**Request Body:**
```json
{
  "query": "modern kitchen with white cabinets",
  "limit": 10
}
```

**Response:**
```json
{
  "properties": [ ... ],
  "total_results": 10,
  "query": "modern kitchen with white cabinets"
}
```

---

## 🧠 How It Works

1. **Image Upload:** Generates CLIP embeddings for each property image.
2. **User Search:** Converts natural language queries into CLIP text embeddings.
3. **Similarity Calculation:** Compares query embedding with all property image embeddings using cosine similarity.
4. **Result Ranking:** Returns top matches, grouped by property, with similarity scores.
5. **Web UI:** Displays results as beautiful, interactive property cards.- **Maps & POIs:** The property modal pins nearby points-of-interest and highlights the top-rated picks (top-5 by Google rating); the top pick is opened automatically on the map.
---

## 📝 Setup Notes

- **Do not overwrite** `public/includes/config.inc.php` unless you know what you're doing.
- To enable AWS S3, uncomment and configure the relevant lines in `public/includes/config.inc.php`.
- Python and PHP must be available in your environment for embedding scripts and backend logic.

### Property chat cleanup (TTL / scheduled)

Property-scoped chat drafts are stored temporarily in `cache/property_chats/` and are auto-purged after 1 hour to avoid stale drafts building up. A CLI helper is available:

- `scripts/cleanup_property_chats.php` — deletes drafts older than 3600s (accepts an optional TTL argument in seconds).

Scheduling options:
- Linux: run via cron hourly, e.g. `0 * * * * /usr/bin/php /path/to/pmg_crm_stage/scripts/cleanup_property_chats.php >> /var/log/pmg_cleanup.log 2>&1`.
- Windows: use `scripts/schedule_cleanup_task.ps1` (run as Administrator) to register an hourly Task Scheduler job.

See `docs/PROPERTY_CHAT_CLEANUP.md` for full details and examples.

---

## 🤝 Contributing

Pull requests and suggestions are welcome! Please open an issue to discuss your ideas or report bugs.

---

## 📄 License

This project is for internal use. Contact the maintainers for licensing details.
Let me point you to the places where you can run searches and how to enable RAG if you want it; next I'll show quick UI and API steps.## Where to run searches ✅

### 1) Web UI (recommended, interactive) 🖥️
- Open the search page in your browser:
  - http://localhost/internship/pmg_crm_stage/public/ai_property_search.html  
  - or http://127.0.0.1/internship/pmg_crm_stage/public/ai_property_search.html
- Use the **Search** box and press the search button (or Enter).
- To enable RAG for the current session, toggle **Use RAG** (top-right of the RAG panel) — the UI will show the server status (enabled/disabled/unknown).

### 2) Programmatic / API (automated) 🔧
- Frontend endpoint (PHP): POST to
  - `/internship/pmg_crm_stage/public/api/property_search.php`
  - JSON body should include `query` and `search_type` (`rag` or other).
- Direct RAG backend (service): POST to
  - `http://127.0.0.1:8810/search` (used by tests/scripts)

### 3) Check RAG server support / status 🧭
- Via embedding service:
  - `GET http://127.0.0.1:8810/rag/status` → returns JSON `{ enabled, local_enabled, note }`
- Via PHP proxy:
  - `/internship/pmg_crm_stage/public/api/admin_proxy.php?endpoint=rag_status`

---

## How to enable RAG (if needed) ⚙️
1. Set the env var (dev): `RAG_ENABLED=1` (or add to credentials.env / your environment).  
2. Restart the embedding service:
   - `.venv\Scripts\python.exe -m uvicorn services.embedding_service:app --host 127.0.0.1 --port 8810`
3. Confirm with `/rag/status` or check the **RAG server** text in the web UI.
Troubleshooting: If you see warnings like `Cannot copy out of meta tensor; no data!` when the reranker loads (this typically happens when the cross-encoder model tries to move meta tensors to CUDA), either:
- Set `RERANKER_DEVICE=cpu` in `start_embedding_service.bat` or your environment to force CPU-only loading, or
- Disable the reranker by setting `ENABLE_RERANKER=0` (default) in `start_embedding_service.bat`.

These steps avoid meta-tensor device move issues and silence the repeated warnings.
---

## Useful files to look at 🗂️
- UI: ai_property_search.html 🔍  
- PHP endpoint: property_search.php 🔁  
- RAG backend: embedding_service.py and rag.py 🤖

Let me point you to the places where you can run searches and how to enable RAG if you want it; next I'll show quick UI and API steps.## Where to run searches ✅

### 1) Web UI (recommended, interactive) 🖥️
- Open the search page in your browser:
  - http://localhost/internship/pmg_crm_stage/public/ai_property_search.html  
  - or http://127.0.0.1/internship/pmg_crm_stage/public/ai_property_search.html
- Use the **Search** box and press the search button (or Enter).
- To enable RAG for the current session, toggle **Use RAG** (top-right of the RAG panel) — the UI will show the server status (enabled/disabled/unknown).

### 2) Programmatic / API (automated) 🔧
- Frontend endpoint (PHP): POST to
  - `/internship/pmg_crm_stage/public/api/property_search.php`
  - JSON body should include `query` and `search_type` (`rag` or other).
- Direct RAG backend (service): POST to
  - `http://127.0.0.1:8810/search` (used by tests/scripts)

### 3) Check RAG server support / status 🧭
- Via embedding service:
  - `GET http://127.0.0.1:8810/rag/status` → returns JSON `{ enabled, local_enabled, note }`
- Via PHP proxy:
  - `/internship/pmg_crm_stage/public/api/admin_proxy.php?endpoint=rag_status`

---

## How to enable RAG (if needed) ⚙️
1. Set the env var (dev): `RAG_ENABLED=1` (or add to credentials.env / your environment).  
2. Restart the embedding service:
   - `.venv\Scripts\python.exe -m uvicorn services.embedding_service:app --host 127.0.0.1 --port 8810`
3. Confirm with `/rag/status` or check the **RAG server** text in the web UI.

---

## Useful files to look at 🗂️
- UI: ai_property_search.html 🔍  
- PHP endpoint: property_search.php 🔁  
- RAG backend: embedding_service.py and rag.py 🤖

If you want, I can: run an example search for you, enable RAG on the running server, or show a sample POST body to test the API — which would you prefer?
http://localhost/internship/pmg_crm_stage/public/ai_property_search.html
.\start_embedding_service.bat        
.\start_clip_embedding_worker.bat
+96t96

---

**Testing note:** For automated tests you can mock RAG responses by POSTing a `test_rag_properties` array in the JSON body to `/api/property_search.php`. When present, the endpoint will return those properties as the Python `/search` response (test-only hook). This is intended for tests only and should not be used in production systems. A convenience test script demonstrating the Dream Builder confirm+search flow is available at `scripts/test_dream_builder.php`.

---

## 💬 Gemini / Generative Language (testing & chatbot)

A set of small helper scripts are included to help verify your **Google Generative Language (Gemini)** setup and to enable the chatbot to use Gemini as a backend. These tools live under `tools/` and write safe, redacted entries to `debug_api_calls.log` in the project root.

### 🔧 Quick checklist
- Add your key to `credentials.env` as:
  - `GEMINI_API_KEY="YOUR_KEY_HERE"`
- Optionally set the model to use: `GEMINI_MODEL="gemini-2.5-flash-lite"` (default)
- Configure caps (optional):
  - `GEMINI_RPD_LIMIT` — requests per day (default: 19). Set to `0` to disable the daily cap (development only).
  - `GEMINI_RPM_LIMIT` — requests per minute (default: 9). Set to `0` to disable the per-minute cap (development only).
  
  **Warning:** setting either limit to `0` disables the related quota enforcement and should only be used for local development or debugging — do **not** disable in production or CI where API usage is billed.
- Install the SDK in your venv: `pip install google-genai`

> **Security:** Never commit API keys. `credentials.env` is for local development only.

### 🧪 Included test scripts
- `tools/run_genai_snippet.py` — Call a specified Gemini model (default `gemini-2.5-flash-lite`) and log the response.
- `tools/gemini_list_models.py` — Attempts to list available models (`/v1` then `/v1beta`) and logs results.
- `tools/gemini_test.py` — Minimal REST test using the HTTP endpoint and logs responses.
- `tools/test_chatbot_gemini.py` — Quick Python test that instantiates the chatbot agent with Gemini and sends a sample message.

### ▶️ Example commands
- PowerShell (recommended for Windows dev):
```powershell
# Load key (do not echo it) and run snippet
$env:GEMINI_API_KEY = "YOUR_REAL_KEY"
$env:GEMINI_MODEL = "gemini-2.5-flash-lite"
.venv\Scripts\python.exe tools/run_genai_snippet.py --text "Explain how AI works in a few words"

# List models
.venv\Scripts\python.exe tools/gemini_list_models.py

# Quick chatbot exercise
.venv\Scripts\python.exe tools/test_chatbot_gemini.py
```

- Bash:
```bash
export GEMINI_API_KEY="YOUR_REAL_KEY"
export GEMINI_MODEL="gemini-2.5-flash-lite"
.venv/bin/python tools/run_genai_snippet.py --text "Explain how AI works in a few words"
```

### ✅ Chatbot integration
- The PHP chatbot endpoint (`public/api/chatbot_api.php`) and the Python agent (`services/chatbot_agent.py`) now support Gemini as a backend. Set either:
  - `GEMINI_API_KEY` in `credentials.env` and/or
  - `USE_GEMINI=1` to force the Python agent to call Gemini
- The default chatbot model used is `gemini-2.5-flash-lite` (configurable via `GEMINI_MODEL`).

### 🔍 Troubleshooting
- 400 / INVALID_ARGUMENT: invalid key — check the key and ensure the Generative Language API is enabled in Google Cloud and billing is active.
- 403: check project permissions / model access (preview models may need access).
- 429: quota or rate limits — check Console quotas and reduce request rate.

If you want, I can add a short GitHub Action that runs a smoke test using a repository secret (`GEMINI_API_KEY`) and reports status on the Actions tab. Let me know if you want that added.

#   T I _ g e n A I 2 1  
 
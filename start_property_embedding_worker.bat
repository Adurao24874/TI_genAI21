@echo off
echo Starting Property+FeatureSummary Embedding Worker...
echo - Watches for PSC rows missing embedding_club_new
echo - Computes embeddings from property fields + feature_summary
echo Press Ctrl+C to stop
echo.

cd /d "c:\xampp\htdocs\internship\pmg_crm_stage"

if not exist ".venv\Scripts\python.exe" (
  echo ERROR: .venv not found. Start the service once to create it.
  exit /b 1
)

REM Defaults (override by setting env vars before running this .bat)
if "%EMBEDDING_WORKER_BATCH_SIZE%"=="" set "EMBEDDING_WORKER_BATCH_SIZE=50"
if "%EMBEDDING_WORKER_IDLE_SLEEP_SECONDS%"=="" set "EMBEDDING_WORKER_IDLE_SLEEP_SECONDS=30"
if "%EMBEDDING_WORKER_ACTIVE_SLEEP_SECONDS%"=="" set "EMBEDDING_WORKER_ACTIVE_SLEEP_SECONDS=2"
if "%EMBEDDING_WORKER_FORCE%"=="" set "EMBEDDING_WORKER_FORCE=0"

.venv\Scripts\python.exe scripts\embedding_club_new_worker.py

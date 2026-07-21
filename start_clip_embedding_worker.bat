@echo off
echo ====================================
echo CLIP Image Embedding Worker
echo ====================================
echo.
echo This worker processes CLIP image embedding jobs:
echo - Watches tools/clip_embed_queue for new job files
echo - Generates CLIP embeddings for images
echo - Updates bImage_embedding in inspection_pics
echo - Syncs embedding_club_new in property_inspection_speech_clubbed
echo.
echo Press Ctrl+C to stop the worker.
echo ====================================
echo.

cd /d "%~dp0"

if not exist .venv\Scripts\python.exe (
    echo ERROR: Virtual environment not found at .venv
    echo Please run: python -m venv .venv
    pause
    exit /b 1
)

.venv\Scripts\python.exe scripts\clip_embedding_worker.py

@echo off
echo ====================================
echo AI Property Search - Start All Services
echo ====================================
echo.
echo Starting the following services:
echo   1. Embedding Service (default port 8810; will auto-select an available port if 8810 is in use)
echo      - Property search API
echo      - RAG intelligent search
echo      - PropertyGuru Chatbot API
echo   2. CLIP Embedding Worker
echo.
echo Press Ctrl+C in any window to stop that service.
echo ====================================
echo.

cd /d "%~dp0"

if not exist .venv\Scripts\python.exe (
    echo ERROR: Virtual environment not found at .venv
    echo Please run: python -m venv .venv
    pause
    exit /b 1
)

echo [1/2] Starting Embedding Service...
call "%~dp0start_embedding_service.bat" %EMBEDDING_PORT%

:: Wait a moment for the embedding service to initialize
timeout /t 3 /nobreak > nul

echo [2/2] Starting CLIP Embedding Worker...
start "CLIP Embedding Worker" cmd /k ".venv\Scripts\python.exe scripts\clip_embedding_worker.py"

echo.
echo ====================================
echo All services started!
echo.
echo   - Embedding Service: http://127.0.0.1:<selected port> (see Embedding Service window)
echo   - Property Search:   ai_property_search.html
echo   - PropertyGuru Chat: ai_property_chatbot.html
echo   - CLIP Worker: Processing jobs from tools/clip_embed_queue
echo.
echo To stop services, close the individual windows or press Ctrl+C in each.
echo ====================================
echo.
pause

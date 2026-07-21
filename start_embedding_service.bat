@echo off
setlocal EnableExtensions EnableDelayedExpansion

REM One-click launcher for the AI Embedding FastAPI service
REM - Creates a local venv if missing
REM - Installs/updates requirements
REM - Starts uvicorn on 127.0.0.1:8810

REM Resolve repo root (folder containing this script)
set "ROOT=%~dp0"
for %%I in ("%ROOT%.") do set "ROOT=%%~fI"
set "VENV=%ROOT%\.venv"
set "REQ=%ROOT%\requirements.txt"

REM Optional toggles (edit as needed)
set "EMBEDDING_PORT=8810"
set "USE_ANN=0"            REM set to 1 to enable Annoy ANN index (requires annoy installed)
set "ENABLE_RERANKER=0"    REM set to 1 to enable reranker (downloads model on first run)
REM Control reranker device: 'auto' (default), 'cpu', 'cuda'. Set to 'cpu' if you see "meta tensor" warnings when loading on GPU.
set "RERANKER_DEVICE=auto"
set "RAG_ENABLED=1"          REM set to 1 to enable RAG mode (adds cross-encoder and LLM optional support)
set "RAG_PROVIDER=openai"   REM default LLM provider when RAG_MODE=llm
REM default rag_mode: rerank|llm
set "RAG_MODE=rerank"
set "RAG_LOCAL_ENABLED=0"    REM set to 1 to enable local agentic RAG (requires a local model)
set "RAG_LOCAL_PROVIDER=llama_cpp" REM local provider: llama_cpp or transformers
set "RAG_LOCAL_MODEL_PATH="  REM path to local GGML model (.bin) or model identifier
set "USE_LANGCHAIN_SPLITTER=1" REM set to 1 to enable LangChain text splitter for long text embedding (requires langchain-text-splitters)
set "BACKFILL_ADMIN_TOKEN=changeme"  REM set a secure token for admin backfill operations (change for production)
set "APPLY_MIGRATIONS_ON_STARTUP=1"  REM set to 1 to auto-apply migrations on service startup (careful in production)
set "EMBEDDING_MODEL=clip-ViT-B-32"
set "PYTHONIOENCODING=utf-8"

REM Prefer py launcher if available, else fall back to python
where py >NUL 2>&1
if %errorlevel%==0 (
	set "PYBOOT=py -3"
	set "PIPBOOT=py -3 -m pip"
) else (
	set "PYBOOT=python"
	set "PIPBOOT=python -m pip"
)

REM Create venv if missing
if not exist "%VENV%\Scripts\python.exe" (
	echo [+] Creating virtual environment at "%VENV%"...
	%PYBOOT% -m venv "%VENV%"
	if errorlevel 1 (
		echo [!] Failed to create virtual environment. Ensure Python 3 is installed and on PATH.
		exit /b 1
	)
)

REM Upgrade pip and install requirements
if exist "%REQ%" (
	echo [+] Installing/updating Python dependencies...
	"%VENV%\Scripts\python.exe" -m pip install --upgrade pip >NUL 2>&1
	"%VENV%\Scripts\python.exe" -m pip install -r "%REQ%"
	if errorlevel 1 (
		echo [!] Dependency install failed. Check the output above.
		exit /b 1
	)
) else (
	echo [!] requirements.txt not found at "%REQ%". Proceeding without dependency install.
)

REM Launch the FastAPI service
pushd "%ROOT%"
set "PYTHONPATH=%ROOT%"

REM If a port argument is provided, use it; else if EMBEDDING_PORT env var is set, use that; otherwise auto-select a free port starting at 8810
set "DEFAULT_PORT=8810"
set "SELECTED_PORT="
if not "%~1"=="" set "SELECTED_PORT=%~1"
if "%SELECTED_PORT%"=="" if defined EMBEDDING_PORT set "SELECTED_PORT=%EMBEDDING_PORT%"

if "%SELECTED_PORT%"=="" (
    REM auto-select first available port in range
    for /L %%p in (%DEFAULT_PORT%,1,%DEFAULT_PORT%+99) do (
        rem check if port %%p is in use
        netstat -ano | findstr ":%%p" >nul
        if errorlevel 1 (
            set "SELECTED_PORT=%%p"
            goto :FOUND_PORT
        )
    )
    echo [!] ERROR: No available ports in the range %DEFAULT_PORT%-%DEFAULT_PORT%+99 found on localhost.
    popd
    endlocal
    exit /b 1
)
:FOUND_PORT

REM If the selected port was explicitly provided (argument or env var), ensure it's not in use
if not "%~1"=="" (set "EXPLICIT=1")
if defined EMBEDDING_PORT (set "EXPLICIT=1")

if defined EXPLICIT (
    netstat -ano | findstr ":%SELECTED_PORT%" >nul
    if not errorlevel 1 (
        echo [!] ERROR: Specified port %SELECTED_PORT% is already in use. Use scripts\kill_port.ps1 to terminate or supply a different port as the first argument.
        popd
        endlocal
        exit /b 1
    )
)

REM Export selected port so child processes can see it
set "EMBEDDING_PORT=%SELECTED_PORT%"

echo [+] Starting Embedding Service on http://127.0.0.1:%EMBEDDING_PORT% (selected)

REM Launch uvicorn in a new window and return immediately
start "EmbeddingService (%EMBEDDING_PORT%)" "%VENV%\Scripts\python.exe" -m uvicorn services.embedding_service:app --host 127.0.0.1 --port %EMBEDDING_PORT%
set EXITCODE=0
popd

endlocal
exit /b %EXITCODE%

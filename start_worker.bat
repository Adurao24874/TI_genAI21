@echo off
REM Auto-start script for CLIP embedding worker
REM Run this script to ensure the embedding worker is running

cd /d "c:\xampp\htdocs\internship\pmg_crm_stage"

REM Check if worker is already running
tasklist /FI "IMAGENAME eq php.exe" | find "php.exe" >nul
if %errorlevel% == 0 (
    echo PHP process found - checking if it's our worker...
    if exist "tools\worker.lock" (
        echo Embedding worker is already running
        exit /b 0
    )
)

echo Starting embedding worker...
start /B php "tools\embed_queue_worker_managed.php"
echo Embedding worker started in background

REM Wait a moment and verify it started
timeout /t 3 /nobreak >nul
if exist "tools\worker.lock" (
    echo Worker successfully started
) else (
    echo Warning: Worker may not have started properly
)

@echo off
echo Starting CLIP Embedding Queue Worker...
echo Worker will process jobs from tools/embed_queue/
echo Press Ctrl+C to stop
echo.

cd /d "c:\xampp\htdocs\internship\pmg_crm_stage"
php tools/embed_queue_worker.php

pause

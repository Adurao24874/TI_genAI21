@echo off
REM Usage: kill_port.bat 8810
setlocal
set PORT=%1
if "%PORT%"=="" set PORT=8810

echo Looking for processes listening on port %PORT%...
for /f "tokens=5" %%a in ('netstat -ano ^| findstr :%PORT% ^| findstr LISTENING') do (
    echo Found PID %%a
    echo Terminating PID %%a...
    taskkill /PID %%a /F
)

echo Done.
endlocal
# Quick control script for the embedding service
param(
    [Parameter(Position=0)]
    [ValidateSet('start', 'stop', 'restart', 'status', 'logs')]
    [string]$Action = 'status'
)

$taskName = "PMG_Embedding_Service"
$servicePath = "C:\xampp\htdocs\internship\pmg_crm_stage"
$pythonPath = "$servicePath\.venv\Scripts\python.exe"

function Get-ServiceStatus {
    $task = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
    $pythonProc = Get-Process python -ErrorAction SilentlyContinue | Where-Object { $_.CommandLine -like '*embedding_service*' }
    
    if ($pythonProc) {
        Write-Host "✓ Embedding Service is RUNNING (PID: $($pythonProc.Id))" -ForegroundColor Green
        # Test if it's responding
        try {
            $null = Invoke-RestMethod -Uri "http://127.0.0.1:8810/health" -Method GET -TimeoutSec 5 -ErrorAction SilentlyContinue
            Write-Host "  API responding at http://127.0.0.1:8810" -ForegroundColor Cyan
        } catch {
            Write-Host "  API not responding yet (may still be loading models)" -ForegroundColor Yellow
        }
    } else {
        Write-Host "✗ Embedding Service is NOT RUNNING" -ForegroundColor Red
    }
    
    if ($task) {
        Write-Host "  Scheduled Task: $($task.State)" -ForegroundColor Gray
    } else {
        Write-Host "  Scheduled Task: Not installed (run install_embedding_service.ps1)" -ForegroundColor Yellow
    }
}

function Start-Service {
    $pythonProc = Get-Process python -ErrorAction SilentlyContinue | Where-Object { $_.CommandLine -like '*embedding_service*' }
    if ($pythonProc) {
        Write-Host "Service is already running (PID: $($pythonProc.Id))" -ForegroundColor Yellow
        return
    }
    
    Write-Host "Starting embedding service..." -ForegroundColor Cyan
    $task = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
    if ($task) {
        Start-ScheduledTask -TaskName $taskName
    } else {
        # Start directly if task not installed
        Start-Process -FilePath $pythonPath -ArgumentList "-m uvicorn services.embedding_service:app --host 127.0.0.1 --port 8810" -WorkingDirectory $servicePath -WindowStyle Hidden
    }
    
    Write-Host "Waiting for service to start..." -ForegroundColor Gray
    Start-Sleep 5
    Get-ServiceStatus
}

function Stop-Service {
    Write-Host "Stopping embedding service..." -ForegroundColor Yellow
    
    $task = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
    if ($task -and $task.State -eq 'Running') {
        Stop-ScheduledTask -TaskName $taskName
    }
    
    $pythonProc = Get-Process python -ErrorAction SilentlyContinue | Where-Object { $_.CommandLine -like '*embedding_service*' }
    if ($pythonProc) {
        $pythonProc | Stop-Process -Force
    }
    
    # Also try taskkill as fallback
    taskkill /F /IM python.exe 2>$null
    
    Write-Host "✓ Service stopped" -ForegroundColor Green
}

switch ($Action) {
    'start' { Start-Service }
    'stop' { Stop-Service }
    'restart' { 
        Stop-Service
        Start-Sleep 2
        Start-Service
    }
    'status' { Get-ServiceStatus }
    'logs' {
        Write-Host "Opening Task Scheduler to view logs..." -ForegroundColor Cyan
        taskschd.msc
    }
}

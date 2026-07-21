# Uninstall Embedding Service from Windows Scheduled Tasks
# Run this script as Administrator

$taskName = "PMG_Embedding_Service"

$existingTask = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue

if ($existingTask) {
    # Stop the task if running
    if ($existingTask.State -eq 'Running') {
        Write-Host "Stopping running task..." -ForegroundColor Yellow
        Stop-ScheduledTask -TaskName $taskName
        Start-Sleep 2
    }
    
    # Remove the task
    Unregister-ScheduledTask -TaskName $taskName -Confirm:$false
    Write-Host "✓ Task '$taskName' has been removed." -ForegroundColor Green
} else {
    Write-Host "Task '$taskName' does not exist." -ForegroundColor Yellow
}

# Also kill any running python processes for the embedding service
$pythonProcs = Get-Process python -ErrorAction SilentlyContinue | Where-Object { $_.CommandLine -like '*embedding_service*' }
if ($pythonProcs) {
    Write-Host "Stopping embedding service processes..." -ForegroundColor Yellow
    $pythonProcs | Stop-Process -Force
    Write-Host "✓ Processes stopped." -ForegroundColor Green
}

# Install Embedding Service as a Windows Scheduled Task (runs at system startup)
# Run this script as Administrator

$taskName = "PMG_Embedding_Service"
$servicePath = "C:\xampp\htdocs\internship\pmg_crm_stage"
$pythonPath = "$servicePath\.venv\Scripts\python.exe"
$arguments = "-m uvicorn services.embedding_service:app --host 127.0.0.1 --port 8810"

# Check if task already exists
$existingTask = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue

if ($existingTask) {
    Write-Host "Task '$taskName' already exists. Removing old task..." -ForegroundColor Yellow
    Unregister-ScheduledTask -TaskName $taskName -Confirm:$false
}

# Create the action
$action = New-ScheduledTaskAction -Execute $pythonPath -Argument $arguments -WorkingDirectory $servicePath

# Create the trigger (at system startup)
$trigger = New-ScheduledTaskTrigger -AtStartup

# Create settings
$settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1)

# Get current user for running the task
$principal = New-ScheduledTaskPrincipal -UserId $env:USERNAME -LogonType S4U -RunLevel Highest

# Register the task
try {
    Register-ScheduledTask -TaskName $taskName -Action $action -Trigger $trigger -Settings $settings -Principal $principal -Description "PMG CRM Embedding Service - AI Property Search"
    Write-Host "`n✓ Task '$taskName' created successfully!" -ForegroundColor Green
    Write-Host "`nThe embedding service will now start automatically when Windows starts." -ForegroundColor Cyan
    Write-Host "`nTo manage the service:" -ForegroundColor White
    Write-Host "  - Start:   Start-ScheduledTask -TaskName '$taskName'" -ForegroundColor Gray
    Write-Host "  - Stop:    Stop-ScheduledTask -TaskName '$taskName'" -ForegroundColor Gray
    Write-Host "  - Status:  Get-ScheduledTask -TaskName '$taskName' | Select-Object State" -ForegroundColor Gray
    Write-Host "  - Remove:  Unregister-ScheduledTask -TaskName '$taskName'" -ForegroundColor Gray
    
    # Ask if user wants to start now
    $startNow = Read-Host "`nDo you want to start the service now? (Y/N)"
    if ($startNow -eq 'Y' -or $startNow -eq 'y') {
        Start-ScheduledTask -TaskName $taskName
        Write-Host "✓ Service started!" -ForegroundColor Green
    }
} catch {
    Write-Host "✗ Failed to create task: $_" -ForegroundColor Red
    Write-Host "`nTry running this script as Administrator." -ForegroundColor Yellow
}

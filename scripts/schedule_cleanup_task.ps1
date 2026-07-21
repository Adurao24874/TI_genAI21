# PowerShell helper: schedule_cleanup_task.ps1
# Registers a Windows Scheduled Task to run the cleanup script hourly.
# Usage (Run as Administrator):
#   Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
#   .\schedule_cleanup_task.ps1

$taskName = 'PMG_Purge_Property_Chat_Drafts'
$phpExe = 'php' # If php is not in PATH, set full path here e.g. 'C:\xampp\php\php.exe'
$scriptPath = Join-Path $PSScriptRoot 'cleanup_property_chats.php'
$action = New-ScheduledTaskAction -Execute $phpExe -Argument "`"$scriptPath`""
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 60) -RepetitionDuration ([TimeSpan]::MaxValue)
$principal = New-ScheduledTaskPrincipal -UserId "NT AUTHORITY\SYSTEM" -RunLevel Highest

try {
    Register-ScheduledTask -TaskName $taskName -Action $action -Trigger $trigger -Principal $principal -Description "Hourly cleanup of property chat drafts (1 hour TTL)" -Force
    Write-Host "Scheduled Task '$taskName' registered to run hourly."
} catch {
    Write-Error "Failed to register scheduled task: $_"
}

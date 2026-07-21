$logPath = "c:\xampp\htdocs\internship\pmg_crm_stage\debug_api_calls.log"
function Log($m) {
  $ts = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
  Add-Content -Path $logPath -Value "[$ts] KILLER: $m"
}

$procs = Get-CimInstance Win32_Process -Filter "Name='powershell.exe'" | Where-Object { $_.CommandLine -match 'run_embed_batches.ps1' }
if ($procs) {
  foreach ($p in $procs) {
    Log ("Stopping PID " + $p.ProcessId + " cmd: " + ($p.CommandLine -replace "`r|`n"," "))
    try { Stop-Process -Id $p.ProcessId -Force -ErrorAction SilentlyContinue } catch { Log ("Stop-Process error: " + $_.Exception.Message) }
  }
} else {
  Log "No matching run_embed_batches.ps1 processes found."
}

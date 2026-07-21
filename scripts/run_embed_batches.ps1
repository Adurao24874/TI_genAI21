Param(
  [int]$Limit = 300,
  [int]$BatchDelaySec = 2
)

$ErrorActionPreference = 'Stop'
$base = "http://127.0.0.1:8810/build_embeddings_club"
$max = $null
$logPath = "c:\xampp\htdocs\internship\pmg_crm_stage\debug_api_calls.log"

function Write-Log([string]$msg) {
  $ts = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
  Add-Content -Path $logPath -Value "[$ts] $msg"
}

while ($true) {
  $uri = "${base}?limit=${Limit}&append=1"
  if ($null -ne $max) { $uri += "&max_id=$max" }
  try {
    Write-Log "CALL $uri"
    $resp = Invoke-RestMethod -Uri $uri -Method Post -TimeoutSec 600
    $json = $resp | ConvertTo-Json -Depth 4
    Add-Content -Path $logPath -Value $json
  Write-Log "OK processed=$($resp.processed) updated=$($resp.updated) appended=$($resp.appended) next_max_id=$($resp.next_max_id) append_mode=$($resp.append_mode)"
  if (($null -eq $resp.next_max_id) -or ($resp.processed -eq 0)) { Write-Log "Completed paging loop."; break }
    $max = $resp.next_max_id
    Start-Sleep -Seconds $BatchDelaySec
  } catch {
    Write-Log ("ERROR calling $uri -> " + $_.Exception.Message)
    break
  }
}

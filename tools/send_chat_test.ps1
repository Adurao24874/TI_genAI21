# Send a chat request to the local chatbot API
$body = @{ action='chat'; message='send villa in porvorim near river'; session_id='test-session-1' } | ConvertTo-Json
try {
  $r = Invoke-RestMethod -Uri 'http://127.0.0.1/internship/pmg_crm_stage/public/api/chatbot_api.php' -Method Post -Body $body -ContentType 'application/json' -TimeoutSec 60
  Write-Output 'SUCCESS'
  $r | ConvertTo-Json -Depth 6 | Select-String -Pattern '.{1,400}' | ForEach-Object { Write-Output $_ }
} catch {
  Write-Output 'REQUEST_FAILED'
  if ($_.Exception.Response) {
    try { $status = $_.Exception.Response.StatusCode.Value__; Write-Output "HTTP_STATUS: $status" } catch {}
    try { $resp = $_.Exception.Response.Content; Write-Output "BODY: $resp" } catch { Write-Output $_.Exception.Message }
  } else { Write-Output $_.Exception.Message }
}

$tokenLine = (Select-String -Path 'credentials.env' -Pattern '^\s*GITHUB_TOKEN\s*=').Line
if (-not $tokenLine) { Write-Output 'GITHUB_TOKEN not found in credentials.env'; exit 2 }
$token = $tokenLine -replace '^GITHUB_TOKEN=', ''
$body = @{
  messages = @(
    @{ role = 'system'; content = 'You are a helpful assistant.' },
    @{ role = 'user'; content = 'Say hi and state the current year in one sentence.' }
  );
  model = 'openai/gpt-4.1-nano';
  temperature = 0.0
} | ConvertTo-Json -Depth 6
try {
  $r = Invoke-RestMethod -Uri 'https://models.github.ai/inference/chat/completions' -Method Post -Headers @{ Authorization = "Bearer $token"; 'Content-Type'='application/json' } -Body $body -TimeoutSec 30
  Write-Output 'SUCCESS'
  $r | ConvertTo-Json -Depth 6 | Select-String -Pattern '.{1,400}' | ForEach-Object { Write-Output $_ }
} catch {
  Write-Output 'REQUEST_FAILED'
  if ($_.Exception.Response) {
    try { $status = $_.Exception.Response.StatusCode.Value__; Write-Output "HTTP_STATUS: $status" } catch {}
    try { $resp = $_.Exception.Response.Content | ConvertTo-Json -Depth 6; Write-Output "BODY: $resp" } catch { Write-Output $_.Exception.Message }
  } else { Write-Output $_.Exception.Message }
  exit 3
}

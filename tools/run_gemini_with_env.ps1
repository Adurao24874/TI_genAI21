# Run Gemini smoke test using GEMINI_API_KEY from credentials.env
$key = (Get-Content credentials.env | Where-Object { $_ -match '^\s*GEMINI_API_KEY\s*=' } | ForEach-Object { $_ -replace '^\s*GEMINI_API_KEY\s*=\s*','' -replace '"','' } | Select-Object -First 1).Trim()
if (-not $key) {
  Write-Error 'GEMINI_API_KEY not found in credentials.env'
  exit 2
}
Write-Output 'Using GEMINI key from credentials.env (not shown). Starting test...'
python .\tools\gemini_smoke_test.py --api-key $key --model gemini-2.5-flash-lite --timeout 60

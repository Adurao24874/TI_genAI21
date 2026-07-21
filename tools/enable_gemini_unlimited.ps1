# Backup credentials.env and set GEMINI_RPD_LIMIT=0 / GEMINI_RPM_LIMIT=0 (dev only)
param(
    [string]$CredentialsPath = "$PSScriptRoot\..\credentials.env",
    [switch]$RestartServices
)
if (-not (Test-Path $CredentialsPath)) { Write-Error "credentials.env not found at $CredentialsPath"; exit 1 }
$backup = "$CredentialsPath.bak-$(Get-Date -Format yyyyMMddHHmmss)"
Copy-Item -Path $CredentialsPath -Destination $backup -Force
Write-Output "Backed up credentials.env -> $backup"

# Read, replace or append keys
$content = Get-Content $CredentialsPath -Raw
if ($content -notmatch 'GEMINI_RPD_LIMIT') { $content += "`n# Dev: disable Gemini caps (0 = unlimited)`nGEMINI_RPD_LIMIT=0`nGEMINI_RPM_LIMIT=0`n" }
else {
    $content = [Regex]::Replace($content, '^GEMINI_RPD_LIMIT=.*$', 'GEMINI_RPD_LIMIT=0', 'Multiline')
    $content = [Regex]::Replace($content, '^GEMINI_RPM_LIMIT=.*$', 'GEMINI_RPM_LIMIT=0', 'Multiline')
}
Set-Content -Path $CredentialsPath -Value $content -NoNewline
Write-Output "Updated $CredentialsPath (GEMINI_RPD_LIMIT=0, GEMINI_RPM_LIMIT=0)"

if ($RestartServices) {
    Write-Output "Restarting local services..."
    & "$PSScriptRoot\..\start_all_services.bat"
}
Write-Output "Done. Reminder: disabling caps is for development only. Revert before pushing to CI/production."
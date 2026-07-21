param(
    [int]$Port = 8810,
    [switch]$Force
)

# Find PID(s) listening on the port
try {
    $conns = Get-NetTCPConnection -LocalPort $Port -ErrorAction Stop | Where-Object { $_.State -eq 'Listen' }
} catch {
    Write-Host "No active TCP listeners on port $Port found via Get-NetTCPConnection. Trying netstat..."
    $pattern = ':' + $Port
    $lines = (netstat -ano | findstr $pattern) -split "\r?\n"
    $conns = @()
    foreach ($line in $lines) {
        if ($line -match '\s+LISTENING\s+(\d+)$') {
            $foundPid = [int]$matches[1]
            $conns += @{ OwningProcess = $foundPid }
        }
    }
}

if (-not $conns -or $conns.Count -eq 0) {
    Write-Host "No process is listening on port $Port."
    exit 0
}

$pids = $conns | Select-Object -ExpandProperty OwningProcess -Unique
# Avoid putting ':' immediately before a variable expansion to satisfy some linters
Write-Host "Found process ID(s) listening on port ${Port}:" ($pids -join ', ')

if (-not $Force) {
    $answer = Read-Host "Do you want to terminate these process(es)? (y/N)"
    if ($answer -ne 'y' -and $answer -ne 'Y') {
        Write-Host "Aborting. Use -Force to skip confirmation."
        exit 1
    }
}

foreach ($procId in $pids) {
    try {
        Stop-Process -Id $procId -Force
        Write-Host "Stopped process $procId"
    } catch {
        Write-Host "Failed to stop process ${procId}: $_"
    }
}

Write-Host "Done."
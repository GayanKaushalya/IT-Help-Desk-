# Starts the Indra Help Desk API (Laravel :8000) and UI (Vite :5173).
# Run from anywhere:  powershell -File D:\IT-Helpdesk\scripts\start-helpdesk.ps1

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$backend = Join-Path $root 'backend'
$frontend = Join-Path $root 'frontend'

function Test-Port([int]$Port) {
    $conn = Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue
    return $null -ne $conn
}

if (-not (Test-Port 8000)) {
    Write-Host 'Starting API on http://0.0.0.0:8000 ...'
    Start-Process -FilePath 'php' -ArgumentList 'artisan','serve','--host=0.0.0.0','--port=8000' -WorkingDirectory $backend -WindowStyle Minimized
} else {
    Write-Host 'API already listening on port 8000.'
}

if (-not (Test-Port 5173)) {
    Write-Host 'Starting UI on http://0.0.0.0:5173 ...'
    Start-Process -FilePath 'npm' -ArgumentList 'run','dev','--','--host','0.0.0.0','--port','5173' -WorkingDirectory $frontend -WindowStyle Minimized
} else {
    Write-Host 'UI already listening on port 5173.'
}

Write-Host ''
Write-Host 'Open: http://192.168.20.3:5173/  (or http://localhost:5173/)'
Write-Host 'Both processes must stay running for sign-in to work.'

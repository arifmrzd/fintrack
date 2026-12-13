<#
    Start FinTrack on this Windows PC and publish it through Tailscale Funnel.
    Safe to run again: anything already running is left alone.

    powershell -ExecutionPolicy Bypass -File scripts\windows\start-fintrack.ps1
    powershell -ExecutionPolicy Bypass -File scripts\windows\start-fintrack.ps1 -MariaDbStart "C:\tools\mariadb\start-mariadb.ps1"
    powershell -ExecutionPolicy Bypass -File scripts\windows\start-fintrack.ps1 -NoFunnel   # local only
#>
param(
    [int]$Port = 8000,
    [string]$MariaDbStart = '',
    [switch]$NoFunnel
)

$ErrorActionPreference = 'Stop'
$app = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path

function Test-Listening([int]$p) {
    [bool](Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue)
}

function Wait-Listening([int]$p, [string]$what) {
    for ($i = 0; $i -lt 30 -and -not (Test-Listening $p); $i++) { Start-Sleep -Milliseconds 500 }
    if (-not (Test-Listening $p)) { throw "$what did not start on port $p." }
}

# 1. Database
if ($MariaDbStart -and -not (Test-Listening 3306)) {
    & $MariaDbStart
    Wait-Listening 3306 'MariaDB'
}

# 2. FinTrack, bound to this PC only; Funnel is the one door in from outside.
if (-not (Test-Listening $Port)) {
    $logs = Join-Path $app 'storage\logs'
    Start-Process -FilePath 'php' -ArgumentList 'artisan', 'serve', '--host=127.0.0.1', "--port=$Port" `
        -WorkingDirectory $app -WindowStyle Hidden `
        -RedirectStandardOutput (Join-Path $logs 'serve.log') -RedirectStandardError (Join-Path $logs 'serve-error.log')
    Wait-Listening $Port 'FinTrack'
}

# 3. Public HTTPS address via Tailscale Funnel (the setting is remembered across restarts).
if (-not $NoFunnel) {
    $tailscale = Get-Command tailscale -ErrorAction SilentlyContinue
    $exe = if ($tailscale) { $tailscale.Source } else { 'C:\Program Files\Tailscale\tailscale.exe' }
    if (-not (Test-Path $exe)) { throw 'Tailscale is not installed. See docs/tailscale-funnel-apk.md, step 2.' }
    & $exe funnel --bg $Port
}

Write-Output "FinTrack is running on http://127.0.0.1:$Port"

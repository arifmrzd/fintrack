<#
    Dump FinTrack's database to a dated .sql file and keep the last 14 days.
    Reads the database name and login from the project's .env.

    powershell -ExecutionPolicy Bypass -File scripts\windows\backup-db.ps1 -MariaDbBin "C:\tools\mariadb\bin" -Target "D:\FinTrack-backup"
#>
param(
    [Parameter(Mandatory)] [string]$MariaDbBin,
    [Parameter(Mandatory)] [string]$Target,
    [int]$KeepDays = 14
)

$ErrorActionPreference = 'Stop'
$app = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path

$env_ = @{}
Get-Content (Join-Path $app '.env') | Where-Object { $_ -match '^\s*([A-Z_]+)\s*=\s*(.*)$' } | ForEach-Object {
    $env_[$Matches[1]] = $Matches[2].Trim().Trim('"')
}

New-Item -ItemType Directory -Force -Path $Target | Out-Null
$file = Join-Path $Target ("fintrack-{0:yyyy-MM-dd}.sql" -f (Get-Date))

$env:MYSQL_PWD = $env_['DB_PASSWORD'] # keeps the password off the command line
try {
    & (Join-Path $MariaDbBin 'mariadb-dump.exe') --single-transaction --routines `
        -h $env_['DB_HOST'] -P $env_['DB_PORT'] -u $env_['DB_USERNAME'] $env_['DB_DATABASE'] --result-file=$file
    if ($LASTEXITCODE -ne 0) { throw "mariadb-dump failed with exit code $LASTEXITCODE" }
} finally {
    Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
}

Get-ChildItem $Target -Filter 'fintrack-*.sql' | Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$KeepDays) } | Remove-Item
Write-Output "Backup saved: $file"

param(
    [int]$Port = 8000
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$php = $null
$command = Get-Command php -ErrorAction SilentlyContinue
if ($command) {
    $php = $command.Source
} elseif (Test-Path 'C:\php\php.exe') {
    $php = 'C:\php\php.exe'
}

if (-not $php) {
    Write-Host 'PHP was not found. Install standalone PHP 8.2+ and add php.exe to PATH, or place it at C:\php\php.exe.' -ForegroundColor Red
    exit 1
}

if (-not (Test-Path (Join-Path $root 'config\config.local.php'))) {
    Write-Host 'config/config.local.php is missing. Run: php bin\setup.php' -ForegroundColor Yellow
    exit 1
}

Write-Host ''
Write-Host '  NEXORA - Machine Maintenance Control' -ForegroundColor Cyan
Write-Host "  Local server: http://127.0.0.1:$Port" -ForegroundColor White
Write-Host '  Press Ctrl+C to stop.' -ForegroundColor DarkGray
Write-Host ''

& $php -S "127.0.0.1:$Port" -t public public/router.php

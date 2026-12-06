param(
    [string]$TaskName = 'NEXORA Generate Maintenance Alerts',
    [string]$Time = '06:00'
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php -and (Test-Path 'C:\php\php.exe')) {
    $php = 'C:\php\php.exe'
}
if (-not $php) {
    throw 'PHP not found. Install standalone PHP or add php.exe to PATH.'
}

$script = Join-Path $root 'bin\generate_alerts.php'
if (-not (Test-Path $script)) {
    throw "Alert generator not found: $script"
}

$action = New-ScheduledTaskAction `
    -Execute $php `
    -Argument ('"' + $script + '"') `
    -WorkingDirectory $root

$trigger = New-ScheduledTaskTrigger -Daily -At $Time

Write-Host "Registering scheduled task '$TaskName' at $Time..." -ForegroundColor Cyan
Register-ScheduledTask `
    -TaskName $TaskName `
    -Action $action `
    -Trigger $trigger `
    -Description 'Generate upcoming, due and overdue machine maintenance alerts (NEXORA).' `
    -Force | Out-Null

Write-Host 'Task registered. Test it from Task Scheduler or run:' -ForegroundColor Green
Write-Host "  `"$php`" `"$script`" --dry-run --verbose" -ForegroundColor DarkGray

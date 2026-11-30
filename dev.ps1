# Starts the infrastructure and the apps in one terminal (task 1349). Ctrl+C stops the apps; the containers keep running.
# Run from the repository root: .\dev.ps1   or   .\dev.ps1 -Only gateway,identity
param([string[]]$Only)

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

$apps = [ordered]@{
    gateway      = @{ Path = 'gateway';               Color = '#f472b6'; Containers = @('redis') }
    identity     = @{ Path = 'services/identity';     Color = '#93c5fd'; Containers = @('identity-db', 'redis', 'rabbitmq') }
    catalog      = @{ Path = 'services/catalog';      Color = '#fdba74'; Containers = @('catalog-db', 'redis', 'rabbitmq') }
    engagement   = @{ Path = 'services/engagement';   Color = '#86efac'; Containers = @('engagement-db', 'redis', 'rabbitmq') }
    social       = @{ Path = 'services/social';       Color = '#c4b5fd'; Containers = @('social-db', 'redis', 'rabbitmq') }
    intelligence = @{ Path = 'services/intelligence'; Color = '#fde047'; Containers = @('intelligence-db', 'redis', 'rabbitmq') }
    notification = @{ Path = 'services/notification'; Color = '#5eead4'; Containers = @('notification-db', 'redis', 'rabbitmq') }
}

$names = if ($Only) {
    @($Only -split ',' | ForEach-Object { $_.Trim().ToLower() } | Where-Object { $_ } | Select-Object -Unique)
} else {
    @($apps.Keys)
}

$unknown = @($names | Where-Object { -not $apps.Contains($_) })
if ($unknown.Count -gt 0) {
    throw "Unknown app: $($unknown -join ', '). Choose from: $($apps.Keys -join ', ')."
}

$containers = @($names | ForEach-Object { $apps[$_].Containers } | Select-Object -Unique)
Write-Host "== Starting $($containers -join ', ') and waiting until they are healthy" -ForegroundColor Cyan
docker compose up -d --wait @containers
if ($LASTEXITCODE -ne 0) {
    throw 'docker compose up failed. Is Docker Desktop running, and are ports 5433-5438, 6379, 5672 and 15672 free (another project using them)?'
}

$commands = @($names | ForEach-Object { "composer --working-dir=$($apps[$_].Path) run dev" })
$colors = ($names | ForEach-Object { $apps[$_].Color }) -join ','

Write-Host "== Starting $($names -join ', '). Ctrl+C stops them all; the containers keep running." -ForegroundColor Cyan
npx --yes concurrently@9 --names ($names -join ',') --prefix-colors $colors @commands

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$container = 'connected-tests-' + [Guid]::NewGuid().ToString('N').Substring(0, 8)
$testPassword = 'T-' + [Guid]::NewGuid().ToString('N')
$containerStarted = $false

Push-Location $root
try {
    php tests/php-unit.php
    if ($LASTEXITCODE -ne 0) { throw 'Les tests PHP unitaires ont échoué.' }
    node tests/cart.test.js
    if ($LASTEXITCODE -ne 0) { throw 'Les tests JavaScript ont échoué.' }

    docker run --name $container -e MYSQL_ROOT_PASSWORD=$testPassword -e MYSQL_DATABASE=connected_test -e MYSQL_USER=connected_test_user -e MYSQL_PASSWORD=$testPassword -p 127.0.0.1::3306 -d mysql:8.0 | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'Could not start MySQL. Check that Docker Desktop is running in Linux container mode.' }
    $containerStarted = $true
    $port = docker port $container 3306/tcp
    $hostPort = ($port -split ':')[-1]
    Write-Host "Attente de MySQL de test sur le port $hostPort..."
    $ready = $false
    for ($attempt = 0; $attempt -lt 30; $attempt++) {
        docker exec -e MYSQL_PWD=$testPassword $container mysqladmin ping -h 127.0.0.1 -uconnected_test_user --silent 2>$null
        if ($LASTEXITCODE -eq 0) { $ready = $true; break }
        Start-Sleep -Seconds 2
    }
    if (-not $ready) { throw 'MySQL de test ne répond pas.' }

    Get-Content -Raw database/schema.sql | docker exec -e MYSQL_PWD=$testPassword -i $container mysql -uroot connected_test
    if ($LASTEXITCODE -ne 0) { throw 'Initialisation du schéma de test impossible.' }
    $env:DB_HOST = '127.0.0.1'; $env:DB_PORT = $hostPort; $env:DB_NAME = 'connected_test'
    $env:DB_USER = 'connected_test_user'; $env:DB_PASSWORD = $testPassword
    php tests/check-db.php
    if ($LASTEXITCODE -ne 0) { throw 'The test schema is not available.' }
    php tests/php-integration.php
    if ($LASTEXITCODE -ne 0) { throw 'Les tests MySQL ont échoué.' }
    Write-Host 'Tous les tests ont réussi.' -ForegroundColor Green
}
finally {
    Remove-Item Env:DB_PASSWORD -ErrorAction SilentlyContinue
    try {
        if ($containerStarted) { docker rm -f $container | Out-Null }
    }
    finally {
        Pop-Location
    }
}

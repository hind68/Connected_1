param([ValidateRange(1, 65535)][int]$Port = 3306)

$ErrorActionPreference = 'Stop'

function Read-PlainSecret([string]$Prompt) {
    $secure = Read-Host $Prompt -AsSecureString
    $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try { return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer) }
}

function Escape-MySqlString([string]$Value) {
    return $Value.Replace('\', '\\').Replace("'", "\'")
}

if (-not (Get-Command mysql -ErrorAction SilentlyContinue)) {
    throw 'mysql.exe est introuvable. Ajoutez le dossier bin de MySQL au PATH.'
}
if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    throw 'php.exe est introuvable. Ajoutez PHP au PATH.'
}

$rootPassword = Read-PlainSecret 'Mot de passe administrateur MySQL (root)'
$applicationPassword = Read-PlainSecret 'Choose a password for connected_portfolio'
$confirmation = Read-PlainSecret 'Confirm the password for connected_portfolio'
if ($applicationPassword.Length -lt 12 -or $applicationPassword -match '[\x00-\x1F\x7F]') {
    throw 'Use at least 12 characters without control characters.'
}
if ($applicationPassword -cne $confirmation) { throw 'The connected_portfolio passwords do not match.' }

$escapedPassword = Escape-MySqlString $applicationPassword
$adminSql = @"
SET SESSION sql_mode = '';
CREATE DATABASE connected_portfolio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'connected_portfolio'@'localhost' IDENTIFIED BY '$escapedPassword';
GRANT SELECT, INSERT, UPDATE, DELETE ON connected_portfolio.* TO 'connected_portfolio'@'localhost';
"@

Push-Location $PSScriptRoot
try {
    $env:MYSQL_PWD = $rootPassword
    $OutputEncoding = [System.Text.UTF8Encoding]::new($false)
    $adminSql | mysql --no-defaults --default-character-set=utf8mb4 --host=127.0.0.1 "--port=$Port" --user=root
    if ($LASTEXITCODE -ne 0) { throw 'Fresh setup stopped. Check root access and whether connected_portfolio already exists. Do not rerun over existing data.' }
    Get-Content -Raw database\schema.sql | mysql --no-defaults --host=127.0.0.1 "--port=$Port" --user=root connected_portfolio
    if ($LASTEXITCODE -ne 0) { throw 'Création des tables impossible.' }

    $env:DB_HOST = '127.0.0.1'; $env:DB_PORT = [string]$Port; $env:DB_NAME = 'connected_portfolio'
    $env:DB_USER = 'connected_portfolio'; $env:DB_PASSWORD = $applicationPassword
    php tests\check-db.php
    if ($LASTEXITCODE -ne 0) { throw 'Le compte applicatif ne peut pas accéder à la base.' }

    Write-Host ''
    Write-Host 'Connected est configuré correctement.' -ForegroundColor Green
    Write-Host 'Keep the connected_portfolio password for the launcher.'
}
finally {
    Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
    Remove-Item Env:DB_PASSWORD -ErrorAction SilentlyContinue
    $rootPassword = $null; $applicationPassword = $null; $confirmation = $null; $escapedPassword = $null
    Pop-Location
}

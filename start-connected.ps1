$ErrorActionPreference = 'Stop'

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    throw 'PHP est introuvable. Installez PHP ou ajoutez php.exe au PATH.'
}

if (-not $env:DB_HOST) { $env:DB_HOST = '127.0.0.1' }
if (-not $env:DB_PORT) { $env:DB_PORT = '3306' }
if (-not $env:DB_NAME) { $env:DB_NAME = 'connected_portfolio' }
if (-not $env:DB_USER) { $env:DB_USER = 'connected_portfolio' }

if (-not $env:DB_PASSWORD) {
    $secureDbPassword = Read-Host "MySQL password for $($env:DB_USER)" -AsSecureString
    $passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureDbPassword)
    try {
        $env:DB_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
    }
    finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    }
}

Write-Host 'Vérification de la connexion MySQL...'
php (Join-Path $PSScriptRoot 'tests/check-db.php')
if ($LASTEXITCODE -ne 0) {
    Write-Host ''
    Write-Host 'MySQL est inaccessible. Vérifiez le service actif, le port, la base, le compte et son mot de passe.' -ForegroundColor Red
    Write-Host 'See the local installation instructions in README.md.'
    exit 1
}

Write-Host 'Connected est disponible sur http://127.0.0.1:8000/'
Write-Host 'Utilisez Ctrl+C dans cette fenêtre pour arrêter le serveur.'
Push-Location $PSScriptRoot
try {
    php -S 127.0.0.1:8000 router.php
}
finally {
    Pop-Location
}

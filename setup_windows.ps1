# Jalankan PowerShell dari folder hasil ekstraksi ZIP (folder berisi README.md dan source/).
$ErrorActionPreference = 'Stop'
$Base = Split-Path -Parent $MyInvocation.MyCommand.Path
$Project = Join-Path $Base 'flipplay-api'
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    throw 'Composer tidak ditemukan. Install Composer dan PHP >= 8.2 sebelum setup.'
}
if (Test-Path $Project) {
    throw 'Folder flipplay-api sudah ada. Gunakan folder baru atau salin source secara manual agar data tidak tertimpa.'
}
Push-Location $Base
try {
    composer create-project laravel/laravel flipplay-api '^12.0'
    if ($LASTEXITCODE -ne 0) { throw 'Gagal membuat project Laravel 12.' }

    Push-Location $Project
    try {
        php artisan install:api --no-interaction
        if ($LASTEXITCODE -ne 0) { throw 'Gagal mengaktifkan API Laravel.' }
    } finally { Pop-Location }

    Copy-Item -Path (Join-Path $Base 'source\*') -Destination $Project -Recurse -Force

    Push-Location $Project
    try {
        composer require php-open-source-saver/jwt-auth
        if ($LASTEXITCODE -ne 0) { throw 'Gagal memasang package JWT.' }

        php artisan vendor:publish --provider="PHPOpenSourceSaver\JWTAuth\Providers\LaravelServiceProvider" --no-interaction
        if ($LASTEXITCODE -ne 0) { throw 'Gagal mem-publish konfigurasi JWT.' }

        php artisan jwt:secret
        if ($LASTEXITCODE -ne 0) { throw 'Gagal membuat JWT_SECRET.' }
    } finally { Pop-Location }

    Write-Host 'Source FlipPlay Modul 5 dan package JWT selesai disiapkan.' -ForegroundColor Green
    Write-Host 'Langkah berikutnya:'
    Write-Host '  1. Buat database MySQL flipplay_db dan atur .env.'
    Write-Host '  2. Tambahkan guard api (driver jwt, provider users) ke config/auth.php sesuai README.md.'
    Write-Host '  3. Jalankan:'
    Write-Host '     cd flipplay-api'
    Write-Host '     php artisan config:clear'
    Write-Host '     php artisan migrate --seed'
    Write-Host '     php artisan storage:link'
    Write-Host '     php artisan route:list --path=api'
    Write-Host '     php artisan serve'
} finally { Pop-Location }

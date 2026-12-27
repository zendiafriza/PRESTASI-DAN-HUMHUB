$ErrorActionPreference = "Stop"
$php = "C:\xampp\php\php.exe"
$env:APP_MODE = "prestasi"
$env:SESSION_COOKIE = "prestasi_session"
Set-Location $PSScriptRoot
Write-Host "Menjalankan website PRESTASI (LMS v5 + Gamifikasi) di http://127.0.0.1:8001 ..." -ForegroundColor Cyan
& $php artisan serve --host=127.0.0.1 --port=8001

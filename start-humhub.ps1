$ErrorActionPreference = "Stop"
$php = "C:\xampp\php\php.exe"
$env:APP_MODE = "humhub"
$env:SESSION_COOKIE = "humhub_session"
Set-Location $PSScriptRoot
Write-Host "Menjalankan website HumHub (Humanitarian Hub v15) di http://127.0.0.1:8002 ..." -ForegroundColor Green
& $php artisan serve --host=127.0.0.1 --port=8002

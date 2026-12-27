$ErrorActionPreference = "Stop"
$root = $PSScriptRoot
if (-not (Get-Process -Name "mysqld" -ErrorAction SilentlyContinue)) {
  Write-Host "Memulai MySQL (XAMPP)..." -ForegroundColor Yellow
  Start-Process -FilePath "C:\xampp\mysql\bin\mysqld.exe" -ArgumentList "--defaults-file=C:\xampp\mysql\bin\my.ini --console" -WindowStyle Minimized
  Start-Sleep -Seconds 3
}
Start-Process powershell -ArgumentList "-NoExit", "-ExecutionPolicy", "Bypass", "-File", (Join-Path $root "start-prestasi.ps1")
Start-Process powershell -ArgumentList "-NoExit", "-ExecutionPolicy", "Bypass", "-File", (Join-Path $root "start-humhub.ps1")
Write-Host "Kedua website sedang dijalankan:" -ForegroundColor Green
Write-Host "  - PRESTASI (LMS + Gamifikasi): http://127.0.0.1:8001/" -ForegroundColor Cyan
Write-Host "  - HumHub (Humanitarian Hub):   http://127.0.0.1:8002/" -ForegroundColor Green

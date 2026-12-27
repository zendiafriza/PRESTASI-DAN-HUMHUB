Write-Host "Starting XAMPP MySQL..." -ForegroundColor Cyan
$mysqlProc = Get-Process mysqld -ErrorAction SilentlyContinue
if (-not $mysqlProc) {
  Start-Process -FilePath "C:\xampp\mysql\bin\mysqld.exe" -ArgumentList "--defaults-file=C:\xampp\mysql\bin\my.ini" -WindowStyle Hidden
  Start-Sleep -Seconds 3
}
Write-Host "Starting Laravel server at http://127.0.0.1:8000 ..." -ForegroundColor Green
& "C:\xampp\php\php.exe" "$PSScriptRoot\artisan" serve --host=127.0.0.1 --port=8000

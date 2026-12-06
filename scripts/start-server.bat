@echo off
setlocal
cd /d "%~dp0.."
if exist "C:\php\php.exe" (
  "C:\php\php.exe" -S 127.0.0.1:8000 -t public public/router.php
) else (
  php -S 127.0.0.1:8000 -t public public/router.php
)
endlocal

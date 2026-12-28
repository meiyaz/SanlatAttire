@echo off
rem Runs the shop and CRM on this PC only.
cd /d "%~dp0"
set "PHP="
where php >nul 2>nul && set "PHP=php"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP (
  echo PHP was not found. Install XAMPP from https://www.apachefriends.org and run this again.
  pause
  exit /b 1
)
echo Shop: http://localhost:8000
echo CRM:  http://localhost:8000/admin
echo Close this window to stop.
start "" http://localhost:8000
"%PHP%" -S localhost:8000 router.php
pause

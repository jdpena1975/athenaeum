@echo off
setlocal
cd /d "%~dp0"

set "PORT=8001"
if not "%~1"=="" set "PORT=%~1"

set "PHP_BIN="
if exist "%~dp0php\php.exe" (
    set "PHP_BIN=%~dp0php\php.exe"
) else (
    where php.exe >nul 2>nul
    if %errorlevel%==0 set "PHP_BIN=php.exe"
)

if "%PHP_BIN%"=="" (
    echo.
    echo [Athenaeum] PHP 8.2+ was not found.
    echo.
    echo To run Athenaeum portably on Windows without Docker:
    echo   1. Download the PHP 8.2+ "VS16 x64 Thread Safe" ZIP from https://windows.php.net/download/
    echo   2. Extract it into a folder named "php" next to this script ^(so php\php.exe exists^)
    echo   3. In php\php.ini, enable: extension=pdo_sqlite, extension=sqlite3, extension=fileinfo, extension=mbstring
    echo   4. Double-click start-server.bat again.
    echo.
    pause
    exit /b 1
)

echo.
echo ============================================================
echo  Athenaeum Archive Research Portal (Local Portable Server)
echo  URL: http://127.0.0.1:%PORT%
echo  Note: Built-in PHP server is single-threaded ^(best for 1-2
echo  local users or evaluation^). Use Docker or Linux Nginx/Apache
echo  for multi-staff production reading rooms.
echo  Press Ctrl+C to stop.
echo ============================================================
echo.

"%PHP_BIN%" -S 127.0.0.1:%PORT% -t public public\router.php
pause

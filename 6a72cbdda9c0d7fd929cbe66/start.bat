@echo off
chcp 65001 >nul
title Agent Workshop - Start

echo ============================================
echo   Agent Workshop v1.2.9 - Starting...
echo ============================================
echo.

cd /d "%~dp0"

REM Set PHPRC so PHP loads our project php.ini (bypasses system config)
set PHPRC=%~dp0

REM Find PHP
set PHP_CMD=
where php >nul 2>&1
if %errorlevel%==0 set PHP_CMD=php
if "%PHP_CMD%"=="" if exist "D:\PHP\php.exe" set PHP_CMD=D:\PHP\php.exe
if "%PHP_CMD%"=="" (
    echo [ERROR] PHP not found. Please install PHP 8.2+ and add to PATH.
    echo         Download: https://windows.php.net/download/
    echo.
    pause
    exit /b 1
)

echo [OK] PHP: %PHP_CMD%
%PHP_CMD% -v
echo.

echo [OK] Using project config: %PHPRC%php.ini
echo.

REM Verify extensions
echo [CHECK] Extension status:
%PHP_CMD% -r "echo '  pdo_sqlite: ' . (extension_loaded('pdo_sqlite') ? 'OK' : 'NOT LOADED') . PHP_EOL;"
%PHP_CMD% -r "echo '  sqlite3:     ' . (extension_loaded('sqlite3') ? 'OK' : 'NOT LOADED') . PHP_EOL;"
echo.

REM Create directories
if not exist "data" mkdir data
if not exist "data\sessions" mkdir data\sessions
if not exist "data\cache" mkdir data\cache
if not exist "data\logs" mkdir data\logs

echo [OK] Directories ready
echo.

echo ============================================
echo   Starting server...
echo   Frontend:  http://localhost:8000/
echo   Admin:     http://localhost:8000/admin/
echo   Login:     admin / admin123
echo ============================================
echo.
echo Press Ctrl+C to stop
echo.

%PHP_CMD% -S localhost:8000 router.php
pause

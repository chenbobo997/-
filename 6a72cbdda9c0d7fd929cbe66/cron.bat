@echo off
title Agent Workshop - Cron Tasks

echo ============================================
echo   Agent Workshop - Running Cron Tasks
echo ============================================
echo.

set PHP_CMD=
where php >nul 2>&1
if %errorlevel%==0 set PHP_CMD=php
if not "%PHP_CMD%"=="" goto :found
if exist "C:\php\php.exe" (set PHP_CMD=C:\php\php.exe& goto :found)
if exist "C:\xampp\php\php.exe" (set PHP_CMD=C:\xampp\php\php.exe& goto :found)

echo [ERROR] PHP not found.
pause
exit /b 1

:found
cd /d "%~dp0"
set PHPRC=%~dp0

echo [%date% %time%] RSS Fetch...
%PHP_CMD% cron/rss_fetch.php
echo.

echo [%date% %time%] Weather Sync...
%PHP_CMD% cron/weather_sync.php
echo.

echo [%date% %time%] Tarot Draw...
%PHP_CMD% cron/tarot_draw.php
echo.

echo [%date% %time%] All tasks done.
echo.
pause

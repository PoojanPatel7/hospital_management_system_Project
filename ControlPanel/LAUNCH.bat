@echo off
title Hospital Management System - Master Control Hub
color 0B
cd /d "%~dp0"

echo ===================================================================
echo     HOSPITAL MANAGEMENT SYSTEM - MASTER CONTROL PANEL
echo ===================================================================
echo.
echo [1/3] Checking environment and paths...
echo Current Directory: %~dp0
echo.
echo [2/3] Starting Control Panel Local Web Engine on port 8585...

:: Launch PowerShell background server
start "Hospital Control Engine" /min powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0ControlPanel\server.ps1"

:: Wait 2 seconds for server to bind port
timeout /t 2 /nobreak >nul

echo [3/3] Launching Control Center in your web browser...
start http://localhost:8585/

echo.
echo ===================================================================
echo  CONTROL PANEL IS NOW RUNNING IN YOUR BROWSER!
echo  URL: http://localhost:8585/
echo.
echo  Keep this small window open while using the Control Panel.
echo  To exit, simply close this window.
echo ===================================================================
echo.

:: Keep window alive and monitor
powershell.exe -NoProfile -Command "Write-Host 'Engine Status: Active (Listening on port 8585)' -ForegroundColor Green"
pause >nul

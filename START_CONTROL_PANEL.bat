@echo off
title Hospital Management System - Master Control Hub
color 0B
cd /d "%~dp0"

echo ===================================================================
echo     HOSPITAL MANAGEMENT SYSTEM - MASTER CONTROL PANEL
echo ===================================================================
echo.
echo [1/3] Detecting Control Panel Server script...

set "SERVER_PS1="
if exist "%~dp0ControlPanel\server.ps1" set "SERVER_PS1=%~dp0ControlPanel\server.ps1"
if not defined SERVER_PS1 if exist "%~dp0..\..\ControlPanel\server.ps1" set "SERVER_PS1=%~dp0..\..\ControlPanel\server.ps1"

if not defined SERVER_PS1 (
    echo [ERROR] ControlPanel\server.ps1 could not be located!
    pause
    exit /b
)

echo Found Server at: %SERVER_PS1%
echo.
echo [2/3] Starting Control Panel Local Web Engine on port 8585...

:: Launch PowerShell background server
start "Hospital Control Engine" /min powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%SERVER_PS1%"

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

powershell.exe -NoProfile -Command "Write-Host 'Engine Status: Active (Listening on port 8585)' -ForegroundColor Green"
pause >nul

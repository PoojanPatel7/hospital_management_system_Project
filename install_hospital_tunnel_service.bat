@echo off
echo ========================================================
echo   Hospital Management System - Permanent Tunnel Setup
echo ========================================================
echo.

:: Elevate to Administrator if not already elevated
net session >nul 2>&1
if %errorlevel% neq 0 (
    echo Requesting Administrator privileges to install Windows Service...
    powershell -Command "Start-Process cmd -ArgumentList '/c \"%~fn0\"' -Verb RunAs"
    exit /b
)

echo [1/2] Installing Ngrok as an auto-starting Windows Service...
ngrok service install --config="C:\Users\poojan\AppData\Local\ngrok\ngrok.yml"

echo [2/2] Starting the Ngrok Service...
ngrok service start

echo.
echo ========================================================
echo SUCCESS! 
echo Your tunnel is now permanently installed as a Windows Service!
echo It will auto-start with Windows and survive reboots/Wi-Fi drops.
echo.
echo Your Permanent Link:
echo https://underling-refurnish-clothing.ngrok-free.dev/Hospital%%20Management%%20System/dashboard.php
echo ========================================================
pause

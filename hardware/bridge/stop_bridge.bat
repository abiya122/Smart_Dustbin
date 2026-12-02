@echo off
rem Stops the Smart Dustbin USB bridge so the Arduino IDE can use the USB port (upload).
rem After uploading, double-click start_bridge_hidden.vbs to reconnect the dashboard.
title Stop Smart Dustbin USB bridge
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0stop_bridge.ps1"
pause

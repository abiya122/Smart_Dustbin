@echo off
rem Smart Dustbin USB bridge — keeps the Arduino connected to the dashboard.
rem Double-click to start. Close the Arduino IDE first (only one program can use the port).
title Smart Dustbin USB bridge
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0smart_dustbin_bridge.ps1"
pause

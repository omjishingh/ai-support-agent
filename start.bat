@echo off
title Gemma Chat - OpenRouter AI
echo.
echo  Starting AI Chat Server...
echo  Browser mein kholo: http://localhost:8080
echo.
echo  Band karne ke liye Ctrl+C dabao
echo.
"C:\xampp\php\php.exe" -S localhost:8080 -t "%~dp0"
pause

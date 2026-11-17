@echo off
setlocal
cd /d "%~dp0"
title BigSeller - Stop Server

set "PIDFILE=storage\serve.pid"

echo Menghentikan server BigSeller...

if not exist "%PIDFILE%" goto kill_port
set /p SERVER_PID=<"%PIDFILE%"
if "%SERVER_PID%"=="" goto kill_port
taskkill /PID %SERVER_PID% /T /F >nul 2>&1
del "%PIDFILE%" >nul 2>&1

:kill_port
for /f "tokens=5" %%P in ('netstat -ano ^| findstr /R /C:":8123 .*LISTENING"') do (
    taskkill /PID %%P /T /F >nul 2>&1
)

"%SystemRoot%\System32\ping.exe" -n 2 127.0.0.1 >nul
netstat -ano | findstr /R /C:":8123 .*LISTENING" >nul
if errorlevel 1 (
    echo Server berhasil dihentikan.
) else (
    echo [ERROR] Server masih berjalan. Coba jalankan CMD sebagai Administrator.
)

"%SystemRoot%\System32\ping.exe" -n 4 127.0.0.1 >nul
exit /b 0

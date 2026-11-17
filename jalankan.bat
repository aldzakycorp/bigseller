@echo off
setlocal
cd /d "%~dp0"
title BigSeller Launcher

if not exist artisan (
    echo [ERROR] File artisan tidak ditemukan.
    echo Pastikan file .bat ini berada di folder BigSeller.
    pause
    exit /b 1
)

where php >nul 2>nul
if errorlevel 1 (
    echo [ERROR] PHP tidak ditemukan di PATH.
    echo Jalankan melalui terminal Laragon atau tambahkan PHP ke PATH.
    pause
    exit /b 1
)

netstat -ano | findstr /R /C:":8123 .*LISTENING" >nul
if not errorlevel 1 (
    echo Server sudah berjalan di http://localhost:8123
    if /i not "%BIGSELLER_NO_BROWSER%"=="1" start "" http://localhost:8123
    "%SystemRoot%\System32\ping.exe" -n 4 127.0.0.1 >nul
    exit /b 0
)

if not exist "storage\logs" mkdir "storage\logs"
set "PIDFILE=storage\serve.pid"
set "OUTLOG=storage\logs\serve.out.log"
set "ERRLOG=storage\logs\serve.err.log"

echo Memulai BigSeller di latar belakang...
powershell -NoProfile -WindowStyle Hidden -Command "$php = (Get-Command php).Source; $p = Start-Process -FilePath $php -ArgumentList 'artisan','serve','--host=127.0.0.1','--port=8123' -WorkingDirectory '%CD%' -WindowStyle Hidden -RedirectStandardOutput '%OUTLOG%' -RedirectStandardError '%ERRLOG%' -PassThru; $p.Id | Set-Content '%PIDFILE%'"

set /a TRIES=0
:wait_server
netstat -ano | findstr /R /C:":8123 .*LISTENING" >nul
if not errorlevel 1 goto server_ready
set /a TRIES+=1
if %TRIES% GEQ 20 goto server_failed
"%SystemRoot%\System32\ping.exe" -n 2 127.0.0.1 >nul
goto wait_server

:server_ready
echo Server berjalan di latar belakang: http://localhost:8123
if /i not "%BIGSELLER_NO_BROWSER%"=="1" start "" http://localhost:8123
echo Hentikan dengan menjalankan hentikan.bat
"%SystemRoot%\System32\ping.exe" -n 5 127.0.0.1 >nul
exit /b 0

:server_failed
echo [ERROR] Server gagal berjalan. Periksa log berikut:
echo %ERRLOG%
if exist "%PIDFILE%" del "%PIDFILE%" >nul 2>&1
pause
exit /b 1

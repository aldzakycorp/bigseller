@echo off
setlocal
cd /d "%~dp0"

set PORT=8000
if not "%~1"=="" set PORT=%~1

echo ==========================================
echo  BigSeller - Akses Jaringan LAN
echo ==========================================
echo.
echo IP LAN PC ini (pakai yang 1 jaringan):
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /R /C:"IPv4"') do echo   -%%a
echo.
echo Akses dari perangkat lain (1 jaringan):
echo   http://IP-PC-INI:%PORT%
echo Contoh:
echo   http://10.20.30.100:%PORT%
echo.
echo Menjalankan server Laravel di 0.0.0.0:%PORT% ...
echo (Tekan Ctrl+C untuk berhenti)
echo.

php artisan serve --host=0.0.0.0 --port=%PORT%

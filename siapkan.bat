@echo off
setlocal EnableExtensions
cd /d "%~dp0"
title BigSeller - Siapkan dan Jalankan

echo ==========================================
echo   BigSeller - Persiapan Awal (Setup)
echo ==========================================
echo.

if not exist artisan (
    echo [ERROR] File artisan tidak ditemukan.
    echo Pastikan siapkan.bat berada di folder BigSeller.
    pause
    exit /b 1
)

rem ---------- Cari PHP ----------
set "PHP_EXE="
for /f "delims=" %%I in ('where php 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%I"
if not defined PHP_EXE (
    for /d %%D in ("C:\laragon\bin\php\*") do (
        if exist "%%D\php.exe" set "PHP_EXE=%%D\php.exe"
    )
)
if not defined PHP_EXE (
    echo [ERROR] PHP tidak ditemukan.
    echo Install Laragon terlebih dahulu, atau tambahkan PHP ke PATH.
    pause
    exit /b 1
)
for %%I in ("%PHP_EXE%") do set "PHP_DIR=%%~dpI"
if defined PHP_DIR set "PATH=%PHP_DIR%;%PATH%"
echo [OK] PHP   : %PHP_EXE%

rem ---------- Cari MySQL ----------
set "MYSQL_EXE="
for /f "delims=" %%I in ('where mysql 2^>nul') do if not defined MYSQL_EXE set "MYSQL_EXE=%%I"
if not defined MYSQL_EXE (
    for /d %%D in ("C:\laragon\bin\mysql\*") do (
        if exist "%%D\bin\mysql.exe" set "MYSQL_EXE=%%D\bin\mysql.exe"
    )
)
if not defined MYSQL_EXE (
    echo [ERROR] MySQL tidak ditemukan.
    echo Install/start Laragon terlebih dahulu, atau install MySQL.
    pause
    exit /b 1
)
for %%I in ("%MYSQL_EXE%") do set "MYSQL_BIN=%%~dpI"
for %%I in ("%MYSQL_BIN%..") do set "MYSQL_HOME=%%~fI"
set "MYSQLD_EXE=%MYSQL_BIN%mysqld.exe"
if defined MYSQL_BIN set "PATH=%MYSQL_BIN%;%PATH%"
echo [OK] MySQL : %MYSQL_EXE%

rem ---------- Buat .env jika belum ada ----------
if not exist ".env" (
    echo [..] .env belum ada, menyalin dari .env.example...
    copy /y ".env.example" ".env" >nul
    "%PHP_EXE%" artisan key:generate --ansi
)

rem ---------- Baca konfigurasi database dari .env ----------
set "DB_NAME=bigseller"
set "DB_USER=root"
set "DB_PASS="
if exist ".env" (
    for /f "usebackq tokens=1,* delims==" %%A in (`findstr /L /B /C:"DB_DATABASE=" /C:"DB_USERNAME=" /C:"DB_PASSWORD=" .env`) do (
        if /i "%%A"=="DB_DATABASE" set "DB_NAME=%%~B"
        if /i "%%A"=="DB_USERNAME" set "DB_USER=%%~B"
        if /i "%%A"=="DB_PASSWORD" set "DB_PASS=%%~B"
    )
)
if "%DB_NAME%"=="" set "DB_NAME=bigseller"
if "%DB_USER%"=="" set "DB_USER=root"

set "PASSARG="
if not "%DB_PASS%"=="" set "PASSARG=-p%DB_PASS%"
set "MYSQL_CLI="%MYSQL_EXE%" -h 127.0.0.1 -u%DB_USER% %PASSARG%"

rem ---------- Pastikan MySQL berjalan ----------
%MYSQL_CLI% -e "SELECT 1" >nul 2>&1
if not errorlevel 1 goto mysql_ready

echo [..] MySQL belum berjalan, mencoba menyalakan...
if exist "%MYSQLD_EXE%" (
    if exist "%MYSQL_HOME%\my.ini" (
        start "BigSeller MySQL" /min "%MYSQLD_EXE%" --defaults-file="%MYSQL_HOME%\my.ini"
    ) else (
        echo [WARN] my.ini tidak ditemukan. Silakan start MySQL lewat Laragon.
    )
) else (
    echo [WARN] mysqld.exe tidak ditemukan. Silakan start MySQL lewat Laragon.
)

set /a TRIES=0
:wait_mysql
%MYSQL_CLI% -e "SELECT 1" >nul 2>&1
if not errorlevel 1 goto mysql_ready
set /a TRIES+=1
if %TRIES% GEQ 30 goto mysql_failed
"%SystemRoot%\System32\ping.exe" -n 2 127.0.0.1 >nul
goto wait_mysql

:mysql_failed
echo.
echo [ERROR] Tidak bisa terhubung ke MySQL.
echo   1. Buka Laragon lalu klik "Start All" / "MySQL" -^> Start.
echo   2. Pastikan DB_USERNAME / DB_PASSWORD di .env sesuai.
echo   3. Jalankan ulang siapkan.bat.
echo.
pause
exit /b 1

:mysql_ready
echo [OK] MySQL berjalan.

rem ---------- Buat database jika belum ada ----------
%MYSQL_CLI% -e "CREATE DATABASE IF NOT EXISTS `%DB_NAME%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Gagal membuat database "%DB_NAME%".
    echo Periksa hak akses user MySQL "%DB_USER%" di .env.
    pause
    exit /b 1
)
echo [OK] Database "%DB_NAME%" siap.

rem ---------- Cek apakah sudah ada tabel ----------
set "TABLE_COUNT="
for /f "usebackq delims=" %%C in (`mysql -h 127.0.0.1 -u%DB_USER% %PASSARG% -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='%DB_NAME%'" 2^>nul`) do set "TABLE_COUNT=%%C"
if "%TABLE_COUNT%"=="" set "TABLE_COUNT=0"

if not "%TABLE_COUNT%"=="0" (
    echo [OK] Database sudah berisi %TABLE_COUNT% tabel, melewati import/seed.
    "%PHP_EXE%" artisan migrate --force
    goto start_app
)

rem ---------- Database kosong: import dump bila ada, lalu seed ----------
if exist "bigseller.sql" (
    echo [..] Mengimpor bigseller.sql ke database "%DB_NAME%"...
    %MYSQL_CLI% "%DB_NAME%" < "bigseller.sql"
    if errorlevel 1 (
        echo [ERROR] Import bigseller.sql gagal.
        pause
        exit /b 1
    )
    echo [OK] Import selesai.
)

echo [..] Menjalankan migrasi ^& seed data awal...
"%PHP_EXE%" artisan migrate --seed --force
if errorlevel 1 (
    echo [ERROR] Migrasi/seed gagal. Periksa pesan di atas.
    pause
    exit /b 1
)
echo [OK] Migrasi ^& seed selesai.

:start_app
echo.
echo ==========================================
echo   Setup selesai. Menjalankan aplikasi...
echo ==========================================
echo.
if exist "jalankan.bat" (
    call "jalankan.bat"
    exit /b 0
)

echo [..] jalankan.bat tidak ada, menyalakan server langsung di port 8123...
start "BigSeller Server" /min "%PHP_EXE%" artisan serve --host=127.0.0.1 --port=8123
"%SystemRoot%\System32\ping.exe" -n 4 127.0.0.1 >nul
start "" http://localhost:8123
pause
exit /b 0

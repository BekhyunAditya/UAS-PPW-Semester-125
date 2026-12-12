@echo off
cd /d "%~dp0"
where php >nul 2>nul
if %errorlevel%==0 (
    echo Menjalankan Kleanly di http://localhost:8000 ...
    php -S localhost:8000 -t public
) else if exist "C:\xampp\php\php.exe" (
    echo Menjalankan Kleanly di http://localhost:8000 ...
    "C:\xampp\php\php.exe" -S localhost:8000 -t public
) else (
    echo PHP tidak ditemukan. Pastikan PHP ada di PATH atau install XAMPP.
    pause
)

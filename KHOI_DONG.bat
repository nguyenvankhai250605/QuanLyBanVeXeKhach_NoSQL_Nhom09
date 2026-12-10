@echo off
cd /d "%~dp0"
where php >nul 2>nul
if errorlevel 1 (
 echo Khong tim thay PHP. Hay mo Terminal cua Laragon va chay php artisan serve.
 pause
 exit /b 1
)
if not exist .env (
 echo Chua co .env. Hay lam theo huong dan cai dat trong cuoc tro chuyen.
 pause
 exit /b 1
)
if not exist vendor\autoload.php (
 echo Chua co vendor. Chay composer install truoc.
 pause
 exit /b 1
)
start "Don giu ghe het han" php artisan schedule:work
php artisan serve
pause

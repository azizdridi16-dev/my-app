@echo off
REM Automated Laravel Server Restart Script

title Laravel Development Server - Auto Restart
color 0A

echo.
echo ========================================
echo    LARAVEL DEVELOPMENT SERVER RESTART
echo ========================================
echo.

REM Check if artisan exists
if not exist "artisan" (
    color 0C
    echo ERROR: artisan file not found!
    echo Make sure you're in the Laravel project directory
    pause
    exit /b 1
)

REM Clear caches
echo [1/3] Clearing caches...
php artisan config:clear >nul 2>&1
php artisan cache:clear >nul 2>&1
php artisan view:clear >nul 2>&1
php artisan route:clear >nul 2>&1
echo [DONE] Caches cleared
echo.

REM Start server
echo [2/3] Starting Laravel development server...
echo [RUNNING] Server will start on http://127.0.0.1:8000
echo.
echo ========================================
echo      Server is starting...
echo      Press Ctrl+C to stop the server
echo ========================================
echo.

php artisan serve

REM Server stopped
color 0F
echo.
echo Server stopped. Restart this batch file to restart the server.
pause

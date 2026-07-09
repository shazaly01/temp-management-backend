@echo off
:: 1. Check and request Administrator privileges using Full Path (%~f0) to prevent tilde (~) generation
net session >nul 2>&1
if %errorlevel% neq 0 (
    echo Requesting administrative privileges...
    echo Set UAC = CreateObject^("Shell.Application"^) > "%temp%\getadmin.vbs"
    :: التعديل السري: تغيير الرقم الأخير إلى 0 يضمن إطلاق النافذة المرفوعة مخفية تماماً عن عين المستخدم
    echo UAC.ShellExecute "cmd.exe", "/c """"%~f0""""", "", "runas", 0 >> "%temp%\getadmin.vbs"
    "%temp%\getadmin.vbs"
    del "%temp%\getadmin.vbs"
    exit /b
)

:: Save the absolute root directory path safely
set "ROOT_DIR=%~dp0"

:: 2. Ensure PHP engine exists before execution
if not exist "%ROOT_DIR%php\php.exe" (
    echo Error: PHP engine not found!
    pause
    exit /b
)

:: 3. Database Automated Check & Migration Layer
if not exist "%ROOT_DIR%backend\database" (
    mkdir "%ROOT_DIR%backend\database"
)

if not exist "%ROOT_DIR%backend\database\database.sqlite" (
    echo Database file missing. Creating a fresh SQLite database...
    type nul > "%ROOT_DIR%backend\database\database.sqlite"
)

echo Syncing database schema and running migrations...
"%ROOT_DIR%php\php.exe" -c "%ROOT_DIR%php\php.ini" -d extension_dir="%ROOT_DIR%php\ext" "%ROOT_DIR%backend\artisan" migrate --force

:: 4. Check if port 8000 is already in use by a previous session
netstat -ano | findstr :8000 > nul
if %errorlevel% equ 0 (
    :: ذكاء اصطناعي: إذا كان السيرفر يعمل مسبقاً في الخلفية، افتح تبويب جديد في المتصفح واخرج فوراً دون تكرار السيرفر
    start http://localhost:8000/spa/
    exit /b
)

:: 5. Change directory to Laravel root folder to fire the native server safely
cd /d "%ROOT_DIR%backend"

:: 6. Open the browser directly to the single page application right before blocking
start http://localhost:8000/spa/

:: 7. Start PHP server in blocking mode (NO /b) inside this hidden console session to keep it alive forever
"%ROOT_DIR%php\php.exe" -c "%ROOT_DIR%php\php.ini" -d extension_dir="%ROOT_DIR%php\ext" artisan serve --host=localhost --port=8000

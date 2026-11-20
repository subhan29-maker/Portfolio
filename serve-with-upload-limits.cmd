@echo off
setlocal
set "PROJECT_DIR=%~dp0"
set "ROUTER=%PROJECT_DIR%vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"

if not exist "%ROUTER%" (
    echo Laravel server router not found. Run this file from the project root after Composer dependencies are installed.
    exit /b 1
)

pushd "%PROJECT_DIR%public"
php -d upload_max_filesize=20M -d post_max_size=25M -d memory_limit=256M -d max_execution_time=120 -d max_input_time=120 -S 127.0.0.1:8000 "%ROUTER%"
set "SERVER_EXIT_CODE=%ERRORLEVEL%"
popd
exit /b %SERVER_EXIT_CODE%

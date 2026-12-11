@echo off
setlocal EnableExtensions

set "PROJECT_DIR=%~dp0"
set "AI_DIR=%PROJECT_DIR%ai-service"
set "MYSQL_EXE=C:\xampp\mysql\bin\mysqld.exe"
set "MYSQL_INI=C:\xampp\mysql\bin\my.ini"
set "APACHE_EXE=C:\xampp\apache\bin\httpd.exe"
set "APACHE_DIR=C:\xampp"
set "PY_EXE=L:\python311\python.exe"
set "NO_BROWSER=0"

if /I "%~1"=="--no-browser" set "NO_BROWSER=1"

echo ============================================================
echo   StudyMate AI - Localhost Launcher [XAMPP + FastAPI]
echo ============================================================
echo Project: %PROJECT_DIR%
echo.

if not exist "%MYSQL_EXE%" (
    echo [ERROR] MariaDB not found at "%MYSQL_EXE%".
    goto :fail
)
if not exist "%MYSQL_INI%" (
    echo [ERROR] MariaDB config not found at "%MYSQL_INI%".
    goto :fail
)
if not exist "%APACHE_EXE%" (
    echo [ERROR] Apache not found at "%APACHE_EXE%".
    goto :fail
)
if not exist "%PY_EXE%" (
    set "PY_EXE=python"
)

echo [1/4] Checking MariaDB / MySQL on port 3306...
netstat -ano -p TCP | findstr /R /C:":3306 .*LISTENING" >nul 2>&1
if errorlevel 1 (
    echo       Starting MariaDB...
    start "StudyMate MariaDB 3306" /min "%MYSQL_EXE%" --defaults-file="%MYSQL_INI%" --standalone
) else (
    echo       MariaDB is already running on port 3306.
)

call :wait_port 3306 15
if errorlevel 1 (
    echo [ERROR] MariaDB did not start on port 3306 within 15 seconds.
    goto :fail
)
echo       [OK] Port 3306 is listening.

echo [2/4] Checking Apache HTTP Server on port 80...
netstat -ano -p TCP | findstr /R /C:":80 .*LISTENING" >nul 2>&1
if errorlevel 1 (
    echo       Starting Apache...
    start "StudyMate Apache 80" /min /D "%APACHE_DIR%" "%APACHE_EXE%"
) else (
    echo       Apache is already running on port 80.
)

call :wait_port 80 15
if errorlevel 1 (
    echo [ERROR] Apache did not start on port 80 within 15 seconds.
    echo         Check C:\xampp\apache\logs\error.log for details.
    goto :fail
)
echo       [OK] Port 80 is listening.

echo [3/4] Checking Python AI Service / FastAPI on port 8000...
netstat -ano -p TCP | findstr /R /C:":8000 .*LISTENING" >nul 2>&1
if errorlevel 1 (
    echo       Starting FastAPI uvicorn...
    start "StudyMate AI 8000" /min /D "%AI_DIR%" "%PY_EXE%" -m uvicorn main:app --host 127.0.0.1 --port 8000
) else (
    echo       FastAPI AI Service is already running on port 8000.
)

call :wait_port 8000 20
if errorlevel 1 (
    echo [WARN] FastAPI did not listen on port 8000 yet - Web and MySQL can still run.
) else (
    echo       [OK] Port 8000 is listening.
)

echo [4/4] Verifying health endpoints...
powershell -NoProfile -ExecutionPolicy Bypass -Command "try { $h = Invoke-RestMethod -Uri 'http://localhost/health' -TimeoutSec 5; $d = $h.data; Write-Host ('      /health        -> ' + $d.status + ' [db=' + $d.database.connected + ', ai=' + $d.ai_service.connected + ']') } catch { Write-Host ('      /health        -> ERROR: ' + $_.Exception.Message); exit 1 }"
if errorlevel 1 goto :fail

powershell -NoProfile -ExecutionPolicy Bypass -Command "try { $a = Invoke-RestMethod -Uri 'http://localhost/api/ai/health' -TimeoutSec 5; $d = $a.data; Write-Host ('      /api/ai/health -> ' + $d.status + ' [provider=' + $d.provider + ']') } catch { Write-Host ('      /api/ai/health -> WARN: ' + $_.Exception.Message) }"

echo.
echo ============================================================
echo   StudyMate AI is ready!
echo   Web URL      : http://localhost/
echo   API Health   : http://localhost/health
echo   AI Health    : http://localhost/api/ai/health
echo   AI Swagger   : http://127.0.0.1:8000/docs
echo   Stop Services: stop-localhost.bat
echo ============================================================

if "%NO_BROWSER%"=="0" (
    echo Opening browser at http://localhost/ ...
    start "" "http://localhost/"
    echo.
    echo Services keep running in minimized windows.
    echo Press any key to close this launcher window...
    pause >nul
)

exit /b 0

:wait_port
set "_PORT=%~1"
set "_MAX=%~2"
set /a _TRY=0
:wait_loop
netstat -ano -p TCP | findstr /R /C:":%_PORT% .*LISTENING" >nul 2>&1
if not errorlevel 1 exit /b 0
set /a _TRY+=1
if %_TRY% GEQ %_MAX% exit /b 1
ping -n 2 127.0.0.1 >nul
goto :wait_loop

:fail
echo.
echo Startup failed. Check XAMPP/Python logs and try again.
if "%NO_BROWSER%"=="0" pause
exit /b 1

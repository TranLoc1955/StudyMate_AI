@echo off
setlocal EnableExtensions

set "MYSQLADMIN_EXE=C:\xampp\mysql\bin\mysqladmin.exe"
set "NO_PAUSE=0"
if /I "%~1"=="--no-pause" set "NO_PAUSE=1"

echo ============================================================
echo   StudyMate AI - Stop Localhost Services
echo ============================================================
echo.

echo [1/3] Stopping Python AI Service on port 8000...
set "_AI_STOPPED=0"
for /f "tokens=5" %%P in ('netstat -ano -p TCP ^| findstr /R /C:":8000 .*LISTENING"') do (
    if not "%%P"=="0" (
        echo       Killing PID %%P on port 8000...
        taskkill /F /PID %%P >nul 2>&1
        set "_AI_STOPPED=1"
    )
)
if "%_AI_STOPPED%"=="0" (
    echo       Port 8000 was not listening.
) else (
    echo       [OK] Stopped Python AI Service.
)

echo [2/3] Stopping Apache HTTP Server on port 80...
tasklist /FI "IMAGENAME eq httpd.exe" 2>nul | find /I "httpd.exe" >nul
if not errorlevel 1 (
    taskkill /IM httpd.exe /T /F >nul 2>&1
    echo       [OK] Stopped Apache httpd.exe.
) else (
    echo       Apache httpd.exe was not running.
)

echo [3/3] Stopping MariaDB / MySQL on port 3306...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if not errorlevel 1 (
    if exist "%MYSQLADMIN_EXE%" (
        "%MYSQLADMIN_EXE%" -u root shutdown >nul 2>&1
        ping -n 3 127.0.0.1 >nul
    )
    tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
    if not errorlevel 1 (
        taskkill /IM mysqld.exe /T /F >nul 2>&1
    )
    echo       [OK] Stopped MariaDB mysqld.exe.
) else (
    echo       MariaDB mysqld.exe was not running.
)

echo.
echo All StudyMate AI localhost services have been stopped.
if "%NO_PAUSE%"=="0" pause
exit /b 0

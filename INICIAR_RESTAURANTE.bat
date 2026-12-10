@echo off
chcp 65001 >nul
title Restaurante Comidas XYZ - Servidor Local

echo ========================================================
echo   RESTAURANTE COMIDAS XYZ - INICIALIZADOR DE SERVICIO
echo ========================================================
echo.

:: 1. Posicionarse en el directorio del script
cd /d "%~dp0"

:: 2. Prioridad 1: Detectar PHP Portable incluido en el paquete
if exist "%~dp0php\php.exe" (
    set "PHP_CMD=%~dp0php\php.exe"
    echo [OK] Motor PHP Portable 8.4 detectado - Zero Install.
    goto :php_listo
)

:: 3. Prioridad 2: Buscar PHP en el PATH de Windows
where php >nul 2>nul
if %ERRORLEVEL% equ 0 (
    set "PHP_CMD=php"
    echo [OK] PHP detectado en las variables de entorno - PATH.
    goto :php_listo
)

:: 4. Prioridad 3: Buscar en instalaciones locales de Laragon o XAMPP
echo [INFO] PHP no esta en el PATH. Buscando en instalaciones locales...

for /d %%D in ("C:\laragon\bin\php\php-*" "D:\laragon\bin\php\php-*") do (
    if exist "%%D\php.exe" (
        set "PHP_CMD=%%D\php.exe"
        echo [OK] PHP encontrado en Laragon.
        goto :php_listo
    )
)

if exist "C:\xampp\php\php.exe" (
    set "PHP_CMD=C:\xampp\php\php.exe"
    echo [OK] PHP encontrado en C:\xampp
    goto :php_listo
)
if exist "D:\xampp\php\php.exe" (
    set "PHP_CMD=D:\xampp\php\php.exe"
    echo [OK] PHP encontrado en D:\xampp
    goto :php_listo
)
if exist "C:\Program Files\PHP\php.exe" (
    set "PHP_CMD=C:\Program Files\PHP\php.exe"
    echo [OK] PHP encontrado en Program Files.
    goto :php_listo
)

echo.
echo [ERROR] No se pudo encontrar PHP en este equipo.
echo Por favor, coloque una carpeta 'php' con PHP 8.2+ o instale Laragon/XAMPP.
echo.
pause
exit /b 1

:php_listo

:: 5. Verificar o generar archivo .env
if not exist ".env" (
    if exist ".env.example" (
        echo [INFO] Creando archivo .env a partir de .env.example...
        copy ".env.example" ".env" >nul
        echo [OK] Archivo .env preparado.
    )
)

:: 6. Comprobar disponibilidad de MySQL en puerto 3306
netstat -ano -p tcp | findstr /R ":3306 .*LISTENING" >nul 2>nul
if %ERRORLEVEL% equ 0 (
    echo [OK] Servicio MySQL activo en puerto 3306.
) else (
    echo [AVISO] No se detecto un servidor MySQL local en el puerto 3306.
    echo         Si su base de datos esta en otro equipo, configure la IP en .env.
    echo         Si usa Laragon o XAMPP en este equipo, recuerde iniciar MySQL.
)

:: 7. Gestion de puerto web disponible (8000, 8080 o 8888)
set "HOST=127.0.0.1"
set "PORT=8000"

netstat -ano -p tcp | findstr /R ":8000 .*LISTENING" >nul 2>nul
if %ERRORLEVEL% equ 0 (
    echo [AVISO] Puerto 8000 ocupado. Usando puerto alternativo 8080...
    set "PORT=8080"
)

netstat -ano -p tcp | findstr /R ":8080 .*LISTENING" >nul 2>nul
if %ERRORLEVEL% equ 0 (
    if "%PORT%"=="8080" (
        echo [AVISO] Puerto 8080 ocupado. Usando puerto alternativo 8888...
        set "PORT=8888"
    )
)

set "URL=http://%HOST%:%PORT%"

echo.
echo ========================================================
echo   Servidor de Comidas XYZ INICIADO con exito
echo   Direccion Web: %URL%
echo   Abriendo el sistema en su navegador web...
echo.
echo   Presione [Ctrl + C] en esta consola para detenerlo.
echo ========================================================
echo.

:: 8. Abrir el navegador tras 2 segundos en segundo plano
start "" /b cmd /c "timeout /t 2 /nobreak >nul && start %URL%/login"

:: 9. Arrancar el servidor web
"%PHP_CMD%" -S %HOST%:%PORT% -t public router.php

pause

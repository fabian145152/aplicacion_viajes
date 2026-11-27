@echo off
title Servidor de Chat - Despacho
color 0A

:: 🔥 CREAMOS UN BUCLE INFINITO QUE MANTENDRÁ LA VENTANA ABIERTA
:inicio

echo ===================================================
echo   INICIANDO SERVIDOR WEBSOCKET PARA EL CHAT
echo ===================================================
echo.

:: Nos movemos a la carpeta del proyecto
cd /d "C:\xampp\htdocs\aplicacion_viajes\app_viajes"

:: Ejecutamos PHP. 
:: El "start /wait" hace que el .bat espere a que el servidor termine, 
:: pero al estar en un bucle, si el servidor se cae, el .bat vuelve a arrancar.
C:\xampp\php\php.exe chat-server.php

:: Si el servidor se detiene (por error o Ctrl+C), avisamos y reiniciamos
echo.
echo ⚠️ El servidor se ha detenido. Reiniciando en 5 segundos...
timeout /t 5
goto inicio
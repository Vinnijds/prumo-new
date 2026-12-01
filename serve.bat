@echo off
echo ============================================
echo   Sistema Solar - Iniciando Servicos
echo ============================================
echo.
echo   [ADMIN]  http://localhost:8000
echo   [SITE e APP] http://localhost:8001
echo   [VITE]   http://localhost:5173
echo.
echo ============================================

:: Inicia o servidor Admin na porta 8000
start "Admin :8000" cmd /k "php artisan serve --port=8000"

:: Inicia o servidor App na porta 8001
start "App :8001" cmd /k "php artisan serve --port=8001"

:: Inicia o Vite dev server (compila assets)
start "Vite" cmd /k "npm run dev"

echo Todos os servicos foram iniciados!
echo Feche as janelas do terminal para parar.

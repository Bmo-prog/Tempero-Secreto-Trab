@echo off
echo 🚀 Iniciando Tempero Secreto com Docker...

REM Verificar se Docker está instalado
docker --version >nul 2>&1
if errorlevel 1 (
    echo ❌ Docker não está instalado. Por favor, instale o Docker primeiro.
    pause
    exit /b 1
)

REM Verificar se Docker Compose está instalado
docker-compose --version >nul 2>&1
if errorlevel 1 (
    echo ❌ Docker Compose não está instalado. Por favor, instale o Docker Compose primeiro.
    pause
    exit /b 1
)

REM Parar containers existentes
echo 🛑 Parando containers existentes...
docker-compose down

REM Construir e iniciar containers
echo 🔨 Construindo e iniciando containers...
docker-compose up -d --build

REM Aguardar containers iniciarem
echo ⏳ Aguardando containers iniciarem...
timeout /t 10 /nobreak >nul

REM Verificar status dos containers
echo 📊 Status dos containers:
docker-compose ps

echo.
echo ✅ Tempero Secreto está rodando!
echo 🌐 Aplicação: http://localhost:8080
echo 🗄️  phpMyAdmin: http://localhost:8081
echo.
echo 📝 Comandos úteis:
echo    Ver logs: docker-compose logs
echo    Parar: docker-compose down
echo    Reconstruir: docker-compose up -d --build
echo.
pause















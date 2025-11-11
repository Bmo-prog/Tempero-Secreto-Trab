# Tempero Secreto

Sistema de gerenciamento de receitas com moderação de conteúdo.

## 🐳 Executando com Docker (Recomendado)

### Pré-requisitos
- Docker
- Docker Compose

### Instalação e Execução

1. Clone o repositório:
```bash
git clone https://github.com/seu-usuario/tempero-secreto.git
cd tempero-secreto
```

2. Execute o projeto com Docker:

**Opção 1 - Script automático (Recomendado):**
```bash
# Linux/Mac
chmod +x start.sh
./start.sh

# Windows
start.bat
```

**Opção 2 - Comandos manuais:**
```bash
# Construir e iniciar os containers
docker-compose up -d --build

# Verificar se os containers estão rodando
docker-compose ps
```

3. Acesse a aplicação:
- **Aplicação**: http://localhost:8080
- **phpMyAdmin**: http://localhost:8081
- **Banco de dados**: localhost:3306

### Comandos Docker Úteis

```bash
# Parar os containers
docker-compose down

# Parar e remover volumes (CUIDADO: apaga dados do banco)
docker-compose down -v

# Ver logs da aplicação
docker-compose logs app

# Ver logs do banco de dados
docker-compose logs db

# Acessar o container da aplicação
docker-compose exec app bash

# Acessar o banco de dados
docker-compose exec db mysql -u tempero_user -p tempero_secreto

# Reconstruir apenas a aplicação
docker-compose up -d --build app
```

## 📁 Estrutura do Projeto

```
tempero-secreto/
├── assets/                 # CSS, JS, imagens e fontes
│   ├── css/
│   ├── js/
│   ├── img/
│   └── fonts/
├── config/                 # Arquivos de configuração
├── database/              # Scripts SQL e migrações
├── docker/                # Configurações Docker
├── includes/              # Arquivos PHP de sistema
├── pages/                 # Páginas da aplicação
├── public/                # Arquivos HTML estáticos
├── scripts/               # Scripts utilitários
├── uploads/               # Arquivos enviados pelos usuários
├── docker-compose.yml     # Configuração Docker Compose
├── Dockerfile            # Configuração da imagem Docker
└── index.php             # Ponto de entrada da aplicação
```

## 🔧 Configuração Manual (Alternativa)

### Requisitos
- PHP 8.1 ou superior
- MySQL 8.0 ou superior
- Servidor web (Apache/Nginx)
- Extensões PHP:
  - PDO
  - PDO_MySQL
  - GD (para manipulação de imagens)

### Instalação Manual

1. Configure o banco de dados:
- Crie um banco de dados MySQL
- Importe o arquivo `database/database.sql`
- Configure as credenciais em `config.php`

2. Configure o servidor web:
- Aponte o DocumentRoot para o diretório do projeto
- Certifique-se que o mod_rewrite está habilitado (Apache)
- Configure as permissões corretas para o diretório `uploads/`

3. Configure o arquivo `config.php`:
- Ajuste a URL do site
- Configure as credenciais de e-mail (opcional)

## 📧 Configuração do 2FA (Autenticação de Dois Fatores)

O sistema inclui autenticação de dois fatores por e-mail. Para configurar:

### 1. Configurar SMTP no docker.env

Edite o arquivo `docker.env` e configure suas credenciais SMTP:

```env
# Configurações SMTP para 2FA
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=seu_email@gmail.com
SMTP_PASS=sua_senha_app
SMTP_FROM=noreply@temperosecreto.com
SMTP_FROM_NAME=Tempero Secreto
SMTP_SECURE=tls
```

### 2. Exemplos de Configuração

**Gmail:**
```env
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=seu_email@gmail.com
SMTP_PASS=sua_senha_de_app  # Use senha de app, não a senha normal
SMTP_SECURE=tls
```

**Outlook/Hotmail:**
```env
SMTP_HOST=smtp-mail.outlook.com
SMTP_PORT=587
SMTP_USER=seu_email@outlook.com
SMTP_PASS=sua_senha
SMTP_SECURE=tls
```

**Mailtrap (para testes):**
```env
SMTP_HOST=sandbox.smtp.mailtrap.io
SMTP_PORT=2525
SMTP_USER=seu_username_mailtrap
SMTP_PASS=sua_senha_mailtrap
SMTP_SECURE=tls
```

### 3. Reiniciar Containers

Após configurar o SMTP, reinicie os containers:

```bash
docker-compose down
docker-compose up -d
```

### 4. Como Funciona o 2FA

1. **Login**: Usuário digita usuário/senha
2. **Verificação**: Sistema valida credenciais
3. **Código**: Sistema gera código de 6 dígitos e envia por e-mail
4. **Validação**: Usuário digita o código recebido
5. **Acesso**: Após código válido, usuário é autenticado

### 5. Recursos do 2FA

- ✅ Códigos de 6 dígitos numéricos
- ✅ Expiração automática em 10 minutos
- ✅ Reenvio de códigos
- ✅ Interface responsiva e intuitiva
- ✅ Auto-submit quando 6 dígitos são digitados
- ✅ Limpeza automática de códigos expirados

## 🚀 Funcionalidades

- Sistema de autenticação (usuário/admin)
- **Autenticação de dois fatores (2FA) por e-mail**
- CRUD de receitas
- Moderação de receitas e comentários
- Categorias de receitas
- Upload de imagens
- Interface responsiva
- Sistema de curtidas e visualizações
- Painel administrativo completo

## 🔒 Segurança

O **Tempero Secreto** implementa múltiplas camadas de segurança para proteger os dados dos usuários e prevenir ataques comuns. Todas as medidas listadas abaixo estão ativas e funcionais.

### ✅ Medidas de Segurança Implementadas

#### 1. **Proteção contra SQL Injection**
- ✅ Uso de **Prepared Statements** com PDO em todas as queries
- ✅ Desabilitação de emulação de prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`)
- ✅ Validação estrita de tipos de dados
- ✅ Sanitização de inputs antes de inserção no banco

#### 2. **Proteção contra XSS (Cross-Site Scripting)**
- ✅ Sanitização de outputs com `htmlspecialchars()` e `ENT_QUOTES`
- ✅ Remoção de tags HTML perigosas com `strip_tags()`
- ✅ Validação de inputs em tempo real
- ✅ Content Security Policy (CSP) configurado

#### 3. **Proteção CSRF (Cross-Site Request Forgery)**
- ✅ Tokens CSRF únicos por sessão
- ✅ Geração de tokens com `random_bytes(32)`
- ✅ Validação de tokens em formulários críticos
- ✅ Uso de `hash_equals()` para comparação segura

#### 4. **Autenticação e Autorização**
- ✅ Senhas criptografadas com `password_hash()` usando algoritmo Argon2ID
- ✅ Verificação de senhas com `password_verify()`
- ✅ Autenticação de dois fatores (2FA) por e-mail
- ✅ Expiração automática de sessões (1 minuto de inatividade)
- ✅ Verificação de tokens 2FA com expiração de 10 minutos
- ✅ Sessões seguras com cookies HttpOnly

#### 5. **Rate Limiting e Proteção contra Brute Force**
- ✅ Limite de 5 tentativas de login em 15 minutos
- ✅ Bloqueio automático após limite excedido
- ✅ Rate limiting por IP e identificador
- ✅ Limpeza automática de registros antigos
- ✅ Mensagens informativas sobre tentativas restantes

#### 6. **Headers de Segurança HTTP**
- ✅ **Content-Security-Policy**: Restringe fontes de recursos
- ✅ **X-Frame-Options**: Previne clickjacking (DENY)
- ✅ **X-Content-Type-Options**: Previne MIME sniffing (nosniff)
- ✅ **X-XSS-Protection**: Proteção XSS adicional
- ✅ **Referrer-Policy**: Controla informações de referência
- ✅ **Permissions-Policy**: Restringe APIs sensíveis
- ✅ **Strict-Transport-Security**: Enforça HTTPS (quando ativo)
- ✅ Remoção de headers que expõem informações do servidor

#### 7. **Validação e Sanitização de Dados**
- ✅ Validação de email com `filter_var()`
- ✅ Validação de força de senha (8+ caracteres, maiúsculas, minúsculas, números, especiais)
- ✅ Sanitização de strings com múltiplas camadas
- ✅ Validação de tipos de dados (int, float, string)
- ✅ Validação de URLs
- ✅ Remoção de caracteres de controle

#### 8. **Upload de Arquivos Seguro**
- ✅ Validação de tipo MIME real
- ✅ Verificação de extensão de arquivo
- ✅ Validação de magic bytes (assinatura de arquivo)
- ✅ Limite de tamanho de arquivo (5MB)
- ✅ Verificação de dimensões de imagem
- ✅ Nomes de arquivo seguros e únicos
- ✅ Permissões restritas de arquivo (644)
- ✅ Limpeza automática de arquivos antigos

#### 9. **Auditoria e Logging**
- ✅ Registro de todas as tentativas de login
- ✅ Log de atividades suspeitas
- ✅ Registro de alterações de senha
- ✅ Log de acessos não autorizados
- ✅ Log de tentativas de rate limit excedido
- ✅ Armazenamento de IP e User-Agent
- ✅ Classificação de severidade (info, warning, error, critical)
- ✅ Logs críticos também em arquivo

#### 10. **Sessões Seguras**
- ✅ Cookies HttpOnly (proteção contra XSS)
- ✅ Cookies Only (prevenção de acesso via JavaScript)
- ✅ Regeneração de ID de sessão após login
- ✅ Armazenamento de timestamp de última atividade
- ✅ Timeout de sessão por inatividade
- ✅ Limpeza automática de sessões expiradas

#### 11. **Gerenciamento de Senhas**
- ✅ Hash de senha com Argon2ID (algoritmo mais seguro)
- ✅ Parâmetros otimizados para segurança:
  - Memory cost: 65536 KiB
  - Time cost: 4 iterações
  - Threads: 3
- ✅ Validação de força de senha no cadastro
- ✅ Verificação de senha antiga ao alterar
- ✅ Confirmação de senha obrigatória

#### 12. **Segurança de Banco de Dados**
- ✅ Conexão PDO com charset utf8mb4
- ✅ Mode de erro EXCEPTION
- ✅ Usuário de banco com privilégios limitados
- ✅ Foreign keys com CASCADE para integridade
- ✅ Índices otimizados para performance
- ✅ Prevenção de SQL injection com prepared statements

#### 13. **Sanitização de Inputs**
- ✅ Classe `Security` com métodos de sanitização
- ✅ Sanitização de arrays recursiva
- ✅ Remoção de caracteres de controle
- ✅ Escapamento de HTML
- ✅ Trim de espaços em branco
- ✅ Validação de tipos específicos

#### 14. **Prevenção de Ataques Comuns**
- ✅ **SQL Injection**: Prepared statements
- ✅ **XSS**: Sanitização de outputs
- ✅ **CSRF**: Tokens de validação
- ✅ **Brute Force**: Rate limiting
- ✅ **Clickjacking**: X-Frame-Options
- ✅ **MIME Sniffing**: X-Content-Type-Options
- ✅ **Session Hijacking**: Cookies seguros
- ✅ **File Upload Attacks**: Validação múltipla

### 🔐 Configurações de Segurança Recomendadas para Produção

Para produção, ajuste as seguintes configurações:

1. **HTTPS**: Configure certificado SSL e ajuste `session.cookie_secure` para `1`
2. **Debug**: Desabilite `display_errors` em `config.php`
3. **CSP**: Ajuste Content-Security-Policy conforme necessário
4. **Email**: Configure SMTP real para produção
5. **Backup**: Configure backups automáticos do banco de dados
6. **Firewall**: Configure firewall para limitar acesso
7. **Logs**: Configure rotação de logs
8. **Monitoring**: Configure monitoramento de segurança

### 📊 Tabelas de Segurança Criadas Automaticamente

O sistema cria automaticamente as seguintes tabelas para segurança:

- `rate_limits`: Armazena tentativas de rate limiting
- `audit_logs`: Registra atividades e eventos de segurança
- `two_factor_tokens`: Armazena tokens 2FA temporários

### 🛡️ Checklist de Segurança

- [x] SQL Injection protegido
- [x] XSS protegido
- [x] CSRF protegido
- [x] Brute Force protegido
- [x] Session Hijacking protegido
- [x] File Upload protegido
- [x] Password Security implementado
- [x] Rate Limiting ativo
- [x] Audit Logging ativo
- [x] Security Headers configurados
- [x] Input Validation ativo
- [x] Output Sanitization ativo

## 🛠️ Troubleshooting

### Problemas Comuns

**Container não inicia:**
```bash
# Verificar logs
docker-compose logs app

# Reconstruir containers
docker-compose down
docker-compose up -d --build
```

**Erro de conexão com banco:**
```bash
# Verificar se o banco está rodando
docker-compose ps

# Verificar logs do banco
docker-compose logs db
```

**Problemas de permissão:**
```bash
# Ajustar permissões do diretório uploads
docker-compose exec app chmod -R 777 /var/www/html/uploads
```

**Resetar banco de dados:**
```bash
# CUIDADO: Isso apaga todos os dados
docker-compose down -v
docker-compose up -d
```

## 👥 Contribuição

1. Faça um fork do projeto
2. Crie uma branch para sua feature (`git checkout -b feature/nova-feature`)
3. Commit suas mudanças (`git commit -am 'Adiciona nova feature'`)
4. Push para a branch (`git push origin feature/nova-feature`)
5. Crie um Pull Request

## 📄 Licença

Este projeto está sob a licença MIT. Veja o arquivo [LICENSE](LICENSE) para mais detalhes. 
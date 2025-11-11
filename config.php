<?php
// Configurações do site
define('SITE_NAME', 'Tempero Secreto');
define('SITE_URL', $_ENV['SITE_URL'] ?? 'http://localhost:8080');

// Configurações do banco de dados
define('DB_HOST', $_ENV['DB_HOST'] ?? 'db');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'tempero_secreto');
define('DB_USER', $_ENV['DB_USER'] ?? 'tempero_user');
define('DB_PASS', $_ENV['DB_PASS'] ?? 'tempero_password');

// Configurações SMTP para 2FA
define('SMTP_HOST', $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com');
define('SMTP_PORT', $_ENV['SMTP_PORT'] ?? 587);
define('SMTP_USER', $_ENV['SMTP_USER'] ?? '');
define('SMTP_PASS', $_ENV['SMTP_PASS'] ?? '');
define('SMTP_FROM', $_ENV['SMTP_FROM'] ?? 'noreply@temperosecreto.com');
define('SMTP_FROM_NAME', $_ENV['SMTP_FROM_NAME'] ?? 'Tempero Secreto');
define('SMTP_SECURE', $_ENV['SMTP_SECURE'] ?? 'tls');

// Configurações de upload
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
const ALLOWED_IMAGE_TYPES = [
    'image/jpeg',
    'image/jpg',
    'image/png',
    'image/gif'
];

// Configurações de timezone
date_default_timezone_set('America/Sao_Paulo');

// Configurações de paginação
define('ITEMS_PER_PAGE', 12); // Número de itens por página

// Configurações de sessão
define('SESSION_LIFETIME', 300); // 5 minutos em segundos

// Configurações de erro (remova em produção)
// Para APIs, não exibir erros na saída
if (!defined('API_REQUEST')) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}

// Diretórios do sistema
define('ROOT_DIR', __DIR__);
define('INCLUDES_DIR', ROOT_DIR . '/includes');
define('PAGES_DIR', ROOT_DIR . '/pages');
define('ASSETS_DIR', ROOT_DIR . '/assets');

// Criar diretórios necessários se não existirem (apenas se não for uma requisição de API)
if (!defined('API_REQUEST')) {
    $directories = [
        UPLOAD_DIR,
        UPLOAD_DIR . '/recipes',
        UPLOAD_DIR . '/users',
        ASSETS_DIR . '/css',
        ASSETS_DIR . '/js',
        ASSETS_DIR . '/img'
    ];

    foreach ($directories as $dir) {
        if (!file_exists($dir)) {
            @mkdir($dir, 0777, true);
        }
    }
}

// Configurações de debug
if (!defined('DEBUG')) {
    define('DEBUG', true);
}

// Configurações de sessão
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Mude para 1 em produção com HTTPS 
<?php
// Script de verificação de saúde do sistema
header('Content-Type: application/json');

$health = [
    'status' => 'ok',
    'timestamp' => date('Y-m-d H:i:s'),
    'checks' => []
];

// Verificar configuração
try {
    require_once __DIR__ . '/../config.php';
    $health['checks']['config'] = 'ok';
} catch (Exception $e) {
    $health['checks']['config'] = 'error: ' . $e->getMessage();
    $health['status'] = 'error';
}

// Verificar conexão com banco
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $health['checks']['database'] = 'ok';
} catch (Exception $e) {
    $health['checks']['database'] = 'error: ' . $e->getMessage();
    $health['status'] = 'error';
}

// Verificar diretórios
$directories = [
    'uploads' => UPLOAD_DIR,
    'assets' => ASSETS_DIR,
    'includes' => INCLUDES_DIR,
    'pages' => PAGES_DIR
];

foreach ($directories as $name => $path) {
    if (is_dir($path) && is_writable($path)) {
        $health['checks']['directory_' . $name] = 'ok';
    } else {
        $health['checks']['directory_' . $name] = 'error: not writable';
        $health['status'] = 'error';
    }
}

// Verificar extensões PHP
$required_extensions = ['pdo', 'pdo_mysql', 'gd'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        $health['checks']['extension_' . $ext] = 'ok';
    } else {
        $health['checks']['extension_' . $ext] = 'error: not loaded';
        $health['status'] = 'error';
    }
}

echo json_encode($health, JSON_PRETTY_PRINT);
?>















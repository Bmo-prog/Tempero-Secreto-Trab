<?php
// Verificar expiração de sessão
function checkSessionExpiration() {
    if (!isset($_SESSION['last_activity'])) {
        return false;
    }
    
    $lifetime = defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 60; // 1 minuto padrão
    
    if (time() - $_SESSION['last_activity'] > $lifetime) {
        // Sessão expirada
        logout();
        return false;
    }
    
    // Atualizar última atividade
    $_SESSION['last_activity'] = time();
    return true;
}

// Verificar se o usuário está logado
function isLoggedIn() {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // Verificar se a sessão expirou
    return checkSessionExpiration();
}

// Verificar se o usuário é admin
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

// Fazer login
function login($email, $password) {
    global $pdo, $auditLog, $rateLimiter;
    
    try {
        // Verificar rate limiting
        $limitCheck = $rateLimiter->checkLimit('login', $email, 5, 900); // 5 tentativas em 15 minutos
        
        if (!$limitCheck['allowed']) {
            $auditLog->logRateLimitExceeded('login', $email);
            return ['error' => 'Muitas tentativas. Tente novamente em ' . round(($limitCheck['reset'] - time()) / 60) . ' minutos.'];
        }
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Limpar tentativas após sucesso
            $rateLimiter->clearAttempts('login', $email);
            
            // Registrar login bem-sucedido
            $auditLog->logSuccessfulLogin($user['id'], $email);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['is_admin'] = $user['is_admin'] == 1;
            $_SESSION['last_activity'] = time(); // Armazenar timestamp da última atividade
            return true;
        }
        
        // Registrar tentativa falha
        $auditLog->logFailedLogin($email);
        
        return ['error' => 'Credenciais inválidas. Tentativas restantes: ' . $limitCheck['remaining']];
    } catch (PDOException $e) {
        return false;
    }
}

// Fazer logout
function logout() {
    session_destroy();
    session_start();
}

// Registrar novo usuário
function register($data) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO users (full_name, email, password, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        
        return $stmt->execute([
            $data['full_name'],
            $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT)
        ]);
    } catch (PDOException $e) {
        return false;
    }
}

// Verificar se o email já está em uso
function emailExists($email) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return (bool) $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
} 
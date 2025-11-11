<?php
/**
 * Sistema de Auditoria e Logging
 * Registra atividades suspeitas e ações importantes
 */

class AuditLog {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Registra um evento de auditoria
     * @param string $action Tipo de ação
     * @param string $details Detalhes do evento
     * @param int|null $userId ID do usuário
     * @param string $severity Severidade (info, warning, error, critical)
     */
    public function log($action, $details, $userId = null, $severity = 'info') {
        // Criar tabela se não existir
        $this->createTableIfNotExists();
        
        $ip = $this->getClientIP();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent, severity, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([$userId, $action, $details, $ip, $userAgent, $severity]);
            
            // Se for crítico, também logar em arquivo
            if ($severity === 'critical') {
                error_log("CRITICAL: $action - $details - User: $userId - IP: $ip");
            }
            
        } catch (PDOException $e) {
            error_log("Erro ao registrar log de auditoria: " . $e->getMessage());
        }
    }
    
    /**
     * Registra tentativa de login falha
     */
    public function logFailedLogin($email, $reason = 'Credenciais inválidas') {
        $this->log(
            'login_failed',
            "Tentativa de login falhou: $reason",
            null,
            'warning'
        );
    }
    
    /**
     * Registra login bem-sucedido
     */
    public function logSuccessfulLogin($userId, $email) {
        $this->log(
            'login_success',
            "Login realizado com sucesso",
            $userId,
            'info'
        );
    }
    
    /**
     * Registra tentativa de acesso não autorizado
     */
    public function logUnauthorizedAccess($userId, $resource) {
        $this->log(
            'unauthorized_access',
            "Tentativa de acesso não autorizado: $resource",
            $userId,
            'error'
        );
    }
    
    /**
     * Registra alteração de senha
     */
    public function logPasswordChange($userId) {
        $this->log(
            'password_change',
            "Senha alterada",
            $userId,
            'warning'
        );
    }
    
    /**
     * Registra atividade suspeita
     */
    public function logSuspiciousActivity($description, $userId = null) {
        $this->log(
            'suspicious_activity',
            $description,
            $userId,
            'critical'
        );
    }
    
    /**
     * Registra rate limit atingido
     */
    public function logRateLimitExceeded($action, $identifier) {
        $this->log(
            'rate_limit_exceeded',
            "Rate limit excedido para ação: $action - Identificador: $identifier",
            null,
            'warning'
        );
    }
    
    /**
     * Obtém o IP do cliente
     */
    private function getClientIP() {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = explode(',', $ip)[0];
                }
                return trim($ip);
            }
        }
        
        return '0.0.0.0';
    }
    
    /**
     * Cria a tabela se não existir
     */
    private function createTableIfNotExists() {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS audit_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NULL,
                action VARCHAR(100) NOT NULL,
                details TEXT,
                ip_address VARCHAR(45) NOT NULL,
                user_agent VARCHAR(255),
                severity ENUM('info', 'warning', 'error', 'critical') DEFAULT 'info',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id),
                INDEX idx_action (action),
                INDEX idx_severity (severity),
                INDEX idx_created_at (created_at),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    /**
     * Busca logs com filtros
     */
    public function getLogs($filters = []) {
        $where = [];
        $params = [];
        
        if (!empty($filters['user_id'])) {
            $where[] = "user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        if (!empty($filters['action'])) {
            $where[] = "action = ?";
            $params[] = $filters['action'];
        }
        
        if (!empty($filters['severity'])) {
            $where[] = "severity = ?";
            $params[] = $filters['severity'];
        }
        
        if (!empty($filters['start_date'])) {
            $where[] = "created_at >= ?";
            $params[] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $where[] = "created_at <= ?";
            $params[] = $filters['end_date'];
        }
        
        $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
        
        $stmt = $this->pdo->prepare("
            SELECT * FROM audit_logs 
            $whereClause
            ORDER BY created_at DESC 
            LIMIT 1000
        ");
        
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}



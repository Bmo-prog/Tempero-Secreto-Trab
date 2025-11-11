<?php
/**
 * Sistema de Rate Limiting
 * Previne ataques de força bruta e abuse de API
 */

class RateLimiter {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Verifica e incrementa tentativas de uma ação
     * @param string $action Tipo de ação (login, register, api, etc)
     * @param string $identifier Identificador único (IP, email, etc)
     * @param int $maxAttempts Número máximo de tentativas
     * @param int $timeWindow Janela de tempo em segundos
     * @return array ['allowed' => bool, 'remaining' => int, 'reset' => int]
     */
    public function checkLimit($action, $identifier, $maxAttempts = 5, $timeWindow = 900) {
        // Limpar registros antigos
        $this->cleanOldRecords($timeWindow);
        
        $ip = $this->getClientIP();
        $key = $action . ':' . $identifier . ':' . $ip;
        
        // Criar tabela se não existir
        $this->createTableIfNotExists();
        
        // Buscar tentativas atuais
        $stmt = $this->pdo->prepare("
            SELECT attempts, created_at 
            FROM rate_limits 
            WHERE action_key = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        
        $stmt->execute([$key, $timeWindow]);
        $record = $stmt->fetch();
        
        if ($record) {
            $attempts = $record['attempts'] + 1;
            
            // Atualizar tentativas
            $updateStmt = $this->pdo->prepare("
                UPDATE rate_limits 
                SET attempts = ?, last_attempt = NOW() 
                WHERE action_key = ?
            ");
            $updateStmt->execute([$attempts, $key]);
            
            $remaining = max(0, $maxAttempts - $attempts);
            $allowed = $attempts <= $maxAttempts;
            
            // Calcular tempo de reset
            $resetTime = strtotime($record['created_at']) + $timeWindow;
            
            return [
                'allowed' => $allowed,
                'remaining' => $remaining,
                'reset' => $resetTime,
                'blocked' => !$allowed
            ];
        } else {
            // Primeira tentativa
            $insertStmt = $this->pdo->prepare("
                INSERT INTO rate_limits (action_key, attempts, created_at, last_attempt) 
                VALUES (?, 1, NOW(), NOW())
            ");
            $insertStmt->execute([$key]);
            
            return [
                'allowed' => true,
                'remaining' => $maxAttempts - 1,
                'reset' => time() + $timeWindow,
                'blocked' => false
            ];
        }
    }
    
    /**
     * Remove tentativas após sucesso
     */
    public function clearAttempts($action, $identifier) {
        $ip = $this->getClientIP();
        $key = $action . ':' . $identifier . ':' . $ip;
        
        $stmt = $this->pdo->prepare("DELETE FROM rate_limits WHERE action_key = ?");
        $stmt->execute([$key]);
    }
    
    /**
     * Obtém o IP do cliente
     */
    private function getClientIP() {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                // Limpar IPs múltiplos
                if (strpos($ip, ',') !== false) {
                    $ip = explode(',', $ip)[0];
                }
                return trim($ip);
            }
        }
        
        return '0.0.0.0';
    }
    
    /**
     * Limpa registros antigos
     */
    private function cleanOldRecords($timeWindow) {
        $stmt = $this->pdo->prepare("
            DELETE FROM rate_limits 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        $stmt->execute([$timeWindow]);
    }
    
    /**
     * Cria a tabela se não existir
     */
    private function createTableIfNotExists() {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS rate_limits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                action_key VARCHAR(255) NOT NULL,
                attempts INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_action_key (action_key),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    /**
     * Retorna status de bloqueio
     */
    public function isBlocked($action, $identifier, $maxAttempts = 5) {
        $limit = $this->checkLimit($action, $identifier, $maxAttempts);
        return $limit['blocked'];
    }
}



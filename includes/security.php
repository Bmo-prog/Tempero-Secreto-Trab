<?php
/**
 * Classe de Segurança para validação e sanitização de dados
 */
class Security {
    
    /**
     * Sanitiza uma string removendo caracteres perigosos
     * @param string $input
     * @return string
     */
    public static function sanitizeString($input) {
        if (is_string($input)) {
            // Remove caracteres de controle
            $input = preg_replace('/[\x00-\x1F\x7F]/', '', $input);
            // Remove tags HTML
            $input = strip_tags($input);
            // Converte caracteres especiais
            $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
            // Remove espaços extras
            $input = trim($input);
        }
        return $input;
    }
    
    /**
     * Valida e sanitiza email
     * @param string $email
     * @return string|false
     */
    public static function validateEmail($email) {
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }
        return false;
    }
    
    /**
     * Valida e sanitiza URL
     * @param string $url
     * @return string|false
     */
    public static function validateUrl($url) {
        $url = filter_var($url, FILTER_SANITIZE_URL);
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        return false;
    }
    
    /**
     * Valida e sanitiza número inteiro
     * @param mixed $input
     * @param int $min
     * @param int $max
     * @return int|false
     */
    public static function validateInt($input, $min = null, $max = null) {
        $int = filter_var($input, FILTER_VALIDATE_INT);
        if ($int !== false) {
            if ($min !== null && $int < $min) return false;
            if ($max !== null && $int > $max) return false;
            return $int;
        }
        return false;
    }
    
    /**
     * Valida e sanitiza número float
     * @param mixed $input
     * @param float $min
     * @param float $max
     * @return float|false
     */
    public static function validateFloat($input, $min = null, $max = null) {
        $float = filter_var($input, FILTER_VALIDATE_FLOAT);
        if ($float !== false) {
            if ($min !== null && $float < $min) return false;
            if ($max !== null && $float > $max) return false;
            return $float;
        }
        return false;
    }
    
    /**
     * Valida força da senha
     * @param string $password
     * @return array ['valid' => bool, 'errors' => array]
     */
    public static function validatePassword($password) {
        $errors = [];
        
        if (strlen($password) < 8) {
            $errors[] = "A senha deve ter pelo menos 8 caracteres";
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "A senha deve conter pelo menos uma letra maiúscula";
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "A senha deve conter pelo menos uma letra minúscula";
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "A senha deve conter pelo menos um número";
        }
        
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = "A senha deve conter pelo menos um caractere especial";
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Sanitiza array de dados
     * @param array $data
     * @return array
     */
    public static function sanitizeArray($data) {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = self::sanitizeArray($value);
            } else {
                $sanitized[$key] = self::sanitizeString($value);
            }
        }
        return $sanitized;
    }
    
    /**
     * Gera token CSRF
     * @return string
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Valida token CSRF
     * @param string $token
     * @return bool
     */
    public static function validateCSRFToken($token) {
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Valida tipo de arquivo
     * @param string $filename
     * @param array $allowedTypes
     * @return bool
     */
    public static function validateFileType($filename, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif']) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, $allowedTypes);
    }
    
    /**
     * Valida tamanho de arquivo
     * @param int $filesize
     * @param int $maxSize
     * @return bool
     */
    public static function validateFileSize($filesize, $maxSize = 5242880) { // 5MB default
        return $filesize <= $maxSize;
    }
    
    /**
     * Gera hash seguro para senha
     * @param string $password
     * @return string
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
    
    /**
     * Verifica senha
     * @param string $password
     * @param string $hash
     * @return bool
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Gera token seguro para 2FA
     * @return string
     */
    public static function generate2FAToken() {
        return bin2hex(random_bytes(16));
    }
    
    /**
     * Gera código TOTP para 2FA
     * @param string $secret
     * @return string
     */
    public static function generateTOTP($secret) {
        $timeSlice = floor(time() / 30);
        $hash = hash_hmac('sha1', $timeSlice, $secret, true);
        $offset = ord($hash[19]) & 0xf;
        $code = (
            ((ord($hash[$offset]) & 0x7f) << 24) |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8) |
            (ord($hash[$offset + 3]) & 0xff)
        ) % 1000000;
        return str_pad($code, 6, '0', STR_PAD_LEFT);
    }
} 
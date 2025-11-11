<?php
/**
 * Configuração de Headers de Segurança HTTP
 */

class SecurityHeaders {
    
    /**
     * Configura todos os headers de segurança
     */
    public static function configure() {
        self::setContentSecurityPolicy();
        self::setXFrameOptions();
        self::setXContentTypeOptions();
        self::setXSSProtection();
        self::setReferrerPolicy();
        self::setPermissionsPolicy();
        self::setStrictTransportSecurity();
    }
    
    /**
     * Content Security Policy
     */
    private static function setContentSecurityPolicy() {
        $csp = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com",
            "font-src 'self' data: https://cdnjs.cloudflare.com https://fonts.gstatic.com",
            "img-src 'self' data: https: blob:",
            "connect-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'"
        ];
        
        header("Content-Security-Policy: " . implode('; ', $csp));
    }
    
    /**
     * X-Frame-Options
     */
    private static function setXFrameOptions() {
        header("X-Frame-Options: DENY");
    }
    
    /**
     * X-Content-Type-Options
     */
    private static function setXContentTypeOptions() {
        header("X-Content-Type-Options: nosniff");
    }
    
    /**
     * X-XSS-Protection
     */
    private static function setXSSProtection() {
        header("X-XSS-Protection: 1; mode=block");
    }
    
    /**
     * Referrer-Policy
     */
    private static function setReferrerPolicy() {
        header("Referrer-Policy: strict-origin-when-cross-origin");
    }
    
    /**
     * Permissions-Policy
     */
    private static function setPermissionsPolicy() {
        $permissions = [
            "geolocation=()",
            "microphone=()",
            "camera=()",
            "payment=()",
            "usb=()"
        ];
        
        header("Permissions-Policy: " . implode(', ', $permissions));
    }
    
    /**
     * Strict-Transport-Security (HTTPS only)
     */
    private static function setStrictTransportSecurity() {
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
        }
    }
    
    /**
     * Remove headers que expõem informações do servidor
     */
    public static function hideServerInfo() {
        header_remove("X-Powered-By");
        
        // Configurar via ini_set se possível
        @ini_set('expose_php', '0');
    }
}



<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class TwoFactorAuth {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Gera um código 2FA de 6 dígitos
     */
    public function generateCode() {
        return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
    
    /**
     * Cria um token 2FA para o usuário
     */
    public function createToken($userId) {
        // Remove tokens antigos não utilizados
        $this->cleanExpiredTokens($userId);
        
        $code = $this->generateCode();
        
        // Usar o horário do banco de dados para evitar problemas de timezone
        $stmt = $this->pdo->prepare("
            INSERT INTO two_factor_tokens (user_id, code, expires_at) 
            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))
        ");
        
        if ($stmt->execute([$userId, $code])) {
            return $code;
        }
        
        return false;
    }
    
    /**
     * Verifica se o código 2FA é válido
     */
    public function verifyCode($userId, $code) {
        $stmt = $this->pdo->prepare("
            SELECT id FROM two_factor_tokens 
            WHERE user_id = ? AND code = ? AND expires_at > NOW() AND used = FALSE
        ");
        
        $stmt->execute([$userId, $code]);
        $token = $stmt->fetch();
        
        if ($token) {
            // Marca o token como usado
            $updateStmt = $this->pdo->prepare("
                UPDATE two_factor_tokens SET used = TRUE WHERE id = ?
            ");
            $updateStmt->execute([$token['id']]);
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Remove tokens expirados
     */
    private function cleanExpiredTokens($userId) {
        $stmt = $this->pdo->prepare("
            DELETE FROM two_factor_tokens 
            WHERE user_id = ? AND (expires_at < NOW() OR used = TRUE)
        ");
        $stmt->execute([$userId]);
    }
    
    /**
     * Envia o código 2FA por e-mail
     */
    public function sendCodeByEmail($userEmail, $userName, $code) {
        $mail = new PHPMailer(true);
        
        try {
            // Configurações do servidor
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port = SMTP_PORT;
            $mail->CharSet = 'UTF-8';
            
            // Remetente
            $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
            
            // Destinatário
            $mail->addAddress($userEmail, $userName);
            
            // Conteúdo
            $mail->isHTML(true);
            $mail->Subject = 'Código de Verificação - Tempero Secreto';
            
            $htmlBody = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
                    <div style='text-align: center; margin-bottom: 30px;'>
                        <h1 style='color: #2c5530; margin: 0;'>🍽️ Tempero Secreto</h1>
                        <p style='color: #666; margin: 5px 0;'>Seu código de verificação</p>
                    </div>
                    
                    <div style='background: #f8f9fa; padding: 30px; border-radius: 10px; text-align: center; margin: 20px 0;'>
                        <h2 style='color: #2c5530; margin: 0 0 20px 0;'>Código de Verificação</h2>
                        <div style='font-size: 32px; font-weight: bold; color: #2c5530; letter-spacing: 5px; padding: 15px; background: white; border-radius: 8px; display: inline-block; margin: 10px 0;'>
                            {$code}
                        </div>
                        <p style='color: #666; margin: 15px 0 0 0;'>
                            Este código expira em <strong>10 minutos</strong>
                        </p>
                    </div>
                    
                    <div style='text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;'>
                        <p style='color: #999; font-size: 12px; margin: 0;'>
                            Se você não solicitou este código, ignore este e-mail.
                        </p>
                        <p style='color: #999; font-size: 12px; margin: 5px 0 0 0;'>
                            © 2024 Tempero Secreto - Todos os direitos reservados
                        </p>
                    </div>
                </div>
            ";
            
            $mail->Body = $htmlBody;
            
            // Versão texto simples
            $textBody = "Código de Verificação - Tempero Secreto\n\n";
            $textBody .= "Olá {$userName},\n\n";
            $textBody .= "Seu código de verificação é: {$code}\n\n";
            $textBody .= "Este código expira em 10 minutos.\n\n";
            $textBody .= "Se você não solicitou este código, ignore este e-mail.\n\n";
            $textBody .= "© 2024 Tempero Secreto";
            
            $mail->AltBody = $textBody;
            
            $mail->send();
            return true;
            
        } catch (Exception $e) {
            error_log("Erro ao enviar e-mail 2FA: " . $mail->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Verifica se o usuário tem 2FA habilitado
     */
    public function isEnabled($userId) {
        // Todos os usuários têm 2FA habilitado por padrão
        return true;
    }
}

<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/two_factor.php';

// Verifica se há um usuário pendente de 2FA na sessão
if (!isset($_SESSION['pending_2fa_user'])) {
    header('Location: ' . SITE_URL . '/login');
    exit;
}

$userId = $_SESSION['pending_2fa_user']['id'];
$userEmail = $_SESSION['pending_2fa_user']['email'];
$userName = $_SESSION['pending_2fa_user']['full_name'];

$error = '';
$success = '';

// Processa o formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'verify') {
            // Verificar código
            $code = trim($_POST['code'] ?? '');
            
            if (empty($code)) {
                $error = 'Por favor, digite o código de verificação.';
            } elseif (strlen($code) !== 6 || !ctype_digit($code)) {
                $error = 'O código deve ter exatamente 6 dígitos numéricos.';
            } else {
                $twoFactor = new TwoFactorAuth($pdo);
                
                if ($twoFactor->verifyCode($userId, $code)) {
                    // Código válido - fazer login
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['user_name'] = $userName;
                    $_SESSION['user_email'] = $userEmail;
                    $_SESSION['last_activity'] = time(); // Armazenar timestamp da última atividade
                    
                    // Remove dados pendentes de 2FA
                    unset($_SESSION['pending_2fa_user']);
                    
                    // Redireciona para a página inicial
                    header('Location: ' . SITE_URL . '/');
                    exit;
                } else {
                    $error = 'Código inválido ou expirado. Tente novamente.';
                }
            }
        } elseif ($_POST['action'] === 'resend') {
            // Reenviar código
            $twoFactor = new TwoFactorAuth($pdo);
            $newCode = $twoFactor->createToken($userId);
            
            if ($newCode && $twoFactor->sendCodeByEmail($userEmail, $userName, $newCode)) {
                $success = 'Novo código enviado para seu e-mail!';
            } else {
                $error = 'Erro ao enviar o código. Tente novamente.';
            }
        }
    }
}

$pageTitle = 'Verificação em Duas Etapas';
include __DIR__ . '/../includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <div class="mb-3">
                            <i class="fas fa-shield-alt fa-3x text-primary"></i>
                        </div>
                        <h2 class="card-title">Verificação em Duas Etapas</h2>
                        <p class="text-muted">
                            Digite o código de 6 dígitos enviado para<br>
                            <strong><?php echo htmlspecialchars($userEmail); ?></strong>
                        </p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="mb-4">
                        <input type="hidden" name="action" value="verify">
                        
                        <div class="mb-3">
                            <label for="code" class="form-label">Código de Verificação</label>
                            <input type="text" 
                                   class="form-control form-control-lg text-center" 
                                   id="code" 
                                   name="code" 
                                   maxlength="6" 
                                   pattern="[0-9]{6}"
                                   placeholder="000000"
                                   autocomplete="one-time-code"
                                   required>
                            <div class="form-text">
                                Digite o código de 6 dígitos recebido por e-mail
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                            <i class="fas fa-check me-2"></i>
                            Verificar Código
                        </button>
                    </form>

                    <div class="text-center">
                        <p class="text-muted mb-3">Não recebeu o código?</p>
                        
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="resend">
                            <button type="submit" class="btn btn-outline-secondary">
                                <i class="fas fa-paper-plane me-2"></i>
                                Reenviar Código
                            </button>
                        </form>
                    </div>

                    <hr class="my-4">

                    <div class="text-center">
                        <a href="<?php echo SITE_URL; ?>/login" class="btn btn-link text-muted">
                            <i class="fas fa-arrow-left me-2"></i>
                            Voltar ao Login
                        </a>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <div class="alert alert-info" role="alert">
                    <i class="fas fa-info-circle me-2"></i>
                    <small>
                        O código expira em <strong>10 minutos</strong> por segurança.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-focus no campo de código
document.getElementById('code').focus();

// Auto-submit quando 6 dígitos forem digitados
document.getElementById('code').addEventListener('input', function(e) {
    const value = e.target.value.replace(/\D/g, ''); // Remove caracteres não numéricos
    e.target.value = value;
    
    if (value.length === 6) {
        // Pequeno delay para melhor UX
        setTimeout(() => {
            e.target.form.submit();
        }, 500);
    }
});

// Formatação visual do código
document.getElementById('code').addEventListener('keypress', function(e) {
    // Permite apenas números
    if (!/[0-9]/.test(e.key) && !['Backspace', 'Delete', 'Tab', 'Enter'].includes(e.key)) {
        e.preventDefault();
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
// Se já estiver logado, redirecionar para a página inicial
if (isLoggedIn()) {
    redirect(SITE_URL);
}

// Processar o formulário de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    // Validações
    $errors = [];
    
    // Validação do username/email
    if (empty($username)) {
        $errors[] = 'O usuário ou email é obrigatório.';
    } elseif (strlen($username) > 100) {
        $errors[] = 'O usuário ou email não pode ter mais que 100 caracteres.';
    }
    
    // Validação da senha
    if (empty($password)) {
        $errors[] = 'A senha é obrigatória.';
    }
    
    if (empty($errors)) {
        // Validar credenciais
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Verificar se 2FA está habilitado
            require_once __DIR__ . '/../includes/two_factor.php';
            $twoFactor = new TwoFactorAuth($pdo);
            
            if ($twoFactor->isEnabled($user['id'])) {
                // Gerar e enviar código 2FA
                $code = $twoFactor->createToken($user['id']);
                
                if ($code && $twoFactor->sendCodeByEmail($user['email'], $user['full_name'], $code)) {
                    // Salvar dados do usuário na sessão para 2FA
                    $_SESSION['pending_2fa_user'] = [
                        'id' => $user['id'],
                        'email' => $user['email'],
                        'full_name' => $user['full_name'],
                        'username' => $user['username']
                    ];
                    
                    setMessage('success', 'Código de verificação enviado para seu e-mail!');
                    redirect(SITE_URL . '?route=two_factor');
                } else {
                    setMessage('danger', 'Erro ao enviar código de verificação. Tente novamente.');
                    redirect(SITE_URL . '?route=login');
                }
            } else {
                // Login direto sem 2FA
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['username'];
                
                setMessage('success', 'Login realizado com sucesso!');
                redirect(SITE_URL);
            }
        } else {
            setMessage('danger', 'Usuário ou senha incorretos.');
            redirect(SITE_URL . '?route=login');
        }
    } else {
        foreach ($errors as $error) {
            setMessage('danger', $error);
        }
    }
}

// Verificar se houve expiração de sessão
if (isset($_GET['session_expired'])) {
    setMessage('warning', 'Sua sessão expirou por inatividade. Por favor, faça login novamente.');
}

// Se chegou até aqui, mostrar o formulário de login
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #ff6b6b 0%, #ffa726 25%, #ffeb3b 50%, #66bb6a 75%, #42a5f5 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            padding: 2rem 0;
            position: relative;
            overflow: hidden;
        }
        
        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/><circle cx="10" cy="60" r="0.5" fill="white" opacity="0.1"/><circle cx="90" cy="40" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            pointer-events: none;
        }
        
        .floating-ingredients {
            position: absolute;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }
        
        .ingredient {
            position: absolute;
            font-size: 2rem;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
        }
        
        .ingredient:nth-child(1) { top: 10%; left: 10%; animation-delay: 0s; }
        .ingredient:nth-child(2) { top: 20%; right: 15%; animation-delay: 1s; }
        .ingredient:nth-child(3) { top: 60%; left: 5%; animation-delay: 2s; }
        .ingredient:nth-child(4) { top: 70%; right: 10%; animation-delay: 3s; }
        .ingredient:nth-child(5) { top: 40%; left: 20%; animation-delay: 4s; }
        .ingredient:nth-child(6) { top: 80%; left: 30%; animation-delay: 5s; }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: all 0.4s ease;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
            position: relative;
            z-index: 2;
        }
        
        .card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 30px 60px rgba(0,0,0,0.15);
        }
        
        .card-header {
            background: linear-gradient(135deg, #ff6b6b 0%, #ffa726 100%);
            padding: 2.5rem;
            text-align: center;
            border: none;
            position: relative;
            overflow: hidden;
        }
        
        .card-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: shimmer 3s ease-in-out infinite;
        }
        
        @keyframes shimmer {
            0%, 100% { transform: rotate(0deg); }
            50% { transform: rotate(180deg); }
        }
        
        .chef-icon {
            font-size: 4rem;
            color: white;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            animation: bounce 2s ease-in-out infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }
        
        .form-control {
            border-radius: 15px;
            padding: 1rem 1.2rem;
            border: 2px solid #e1e1e1;
            transition: all 0.3s ease;
            font-size: 1rem;
            background: rgba(255, 255, 255, 0.9);
        }
        
        .form-control:focus {
            border-color: #ff6b6b;
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.25);
            background: white;
            transform: scale(1.02);
        }
        
        .input-group-text {
            background: linear-gradient(135deg, #ff6b6b 0%, #ffa726 100%);
            border: 2px solid #ff6b6b;
            border-left: none;
            color: white;
            border-radius: 0 15px 15px 0;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #ff6b6b 0%, #ffa726 100%);
            border: none;
            border-radius: 15px;
            padding: 1rem 2rem;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }
        
        .btn-primary:hover::before {
            left: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 10px 25px rgba(255, 107, 107, 0.4);
        }
        
        .form-label {
            font-weight: 700;
            color: #333;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .welcome-text {
            color: white;
            font-size: 1.3rem;
            font-weight: 300;
            margin-bottom: 0.5rem;
        }
        
        .welcome-subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1rem;
            font-weight: 300;
        }
        
        .register-link {
            color: #ff6b6b;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .register-link:hover {
            color: #ffa726;
            text-decoration: underline;
        }
        
        .animate-up {
            animation: fadeInUp 0.8s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .form-check-input:checked {
            background-color: #ff6b6b;
            border-color: #ff6b6b;
        }
        
        .form-check-input:focus {
            border-color: #ff6b6b;
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.25);
        }
        
        .benefit-item {
            padding: 1rem;
            border-radius: 15px;
            background: linear-gradient(135deg, rgba(255, 107, 107, 0.1) 0%, rgba(255, 167, 38, 0.1) 100%);
            transition: all 0.3s ease;
        }
        
        .benefit-item:hover {
            transform: translateY(-5px);
            background: linear-gradient(135deg, rgba(255, 107, 107, 0.2) 0%, rgba(255, 167, 38, 0.2) 100%);
        }
        
        .benefit-item i {
            transition: all 0.3s ease;
        }
        
        .benefit-item:hover i {
            transform: scale(1.2);
        }
        .form-control {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            border: 2px solid #e1e1e1;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #764ba2;
            box-shadow: 0 0 0 0.2rem rgba(118,75,162,0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(118,75,162,0.4);
        }
        .animate-up {
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Ingredientes flutuantes animados -->
        <div class="floating-ingredients">
            <div class="ingredient">🥕</div>
            <div class="ingredient">🍅</div>
            <div class="ingredient">🧀</div>
            <div class="ingredient">🥩</div>
            <div class="ingredient">🌶️</div>
            <div class="ingredient">🥬</div>
        </div>
        
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6">
                    <div class="card animate-up">
                        <div class="card-header">
                            <div class="chef-icon">👨‍🍳</div>
                            <h2 class="welcome-text mb-2">Bem-vindo de volta!</h2>
                            <p class="welcome-subtitle mb-0">Entre para continuar sua jornada culinária</p>
                        </div>
                        <div class="card-body p-5">
                            <?php displayMessages(); ?>

                            <!-- Benefícios do login -->
                            <div class="row mb-4">
                                <div class="col-md-4 text-center mb-3">
                                    <div class="benefit-item">
                                        <i class="fas fa-utensils fa-2x text-warning mb-2"></i>
                                        <h6 class="mb-1">Crie</h6>
                                        <small class="text-muted">Suas receitas</small>
                                    </div>
                                </div>
                                <div class="col-md-4 text-center mb-3">
                                    <div class="benefit-item">
                                        <i class="fas fa-star fa-2x text-danger mb-2"></i>
                                        <h6 class="mb-1">Avalie</h6>
                                        <small class="text-muted">Receitas favoritas</small>
                                    </div>
                                </div>
                                <div class="col-md-4 text-center mb-3">
                                    <div class="benefit-item">
                                        <i class="fas fa-users fa-2x text-success mb-2"></i>
                                        <h6 class="mb-1">Conecte</h6>
                                        <small class="text-muted">Com a comunidade</small>
                                    </div>
                                </div>
                            </div>

                            <form method="POST" action="" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label for="username" class="form-label">Usuário ou E-mail</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="username" name="username" required>
                                        <span class="input-group-text">
                                            <i class="fas fa-user"></i>
                                        </span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Senha</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="password" name="password" required>
                                        <span class="input-group-text password-toggle" style="cursor: pointer;">
                                            <i class="fas fa-eye"></i>
                                        </span>
                                    </div>
                                </div>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">Lembrar de mim</label>
                                </div>
                                <div class="d-grid mb-4">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-sign-in-alt me-2"></i> Entrar
                                    </button>
                                </div>
                                <div class="text-center">
                                    <p class="mb-0">Novo na cozinha? 
                                        <a href="<?php echo SITE_URL; ?>?route=register" class="register-link fw-bold">Junte-se a nós</a>
                                    </p>
                                    <a href="<?php echo SITE_URL; ?>" class="text-muted mt-2 d-inline-block">
                                        <i class="fas fa-home"></i> Voltar para a página inicial
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        
        function validateUsername(input) {
            const username = input.value.trim();
            
            if (username.length === 0) {
                input.setCustomValidity('O usuário ou email é obrigatório.');
            } else if (username.length > 100) {
                input.setCustomValidity('O usuário ou email não pode ter mais que 100 caracteres.');
            } else {
                input.setCustomValidity('');
            }
        }

        function validatePassword(input) {
            const password = input.value;
            
            if (password.length === 0) {
                input.setCustomValidity('A senha é obrigatória.');
            } else {
                input.setCustomValidity('');
            }
        }

        // Adicionar validações em tempo real
        document.getElementById('username').addEventListener('input', function() {
            validateUsername(this);
            this.reportValidity();
        });

        document.getElementById('password').addEventListener('input', function() {
            validatePassword(this);
            this.reportValidity();
        });

        // Password visibility toggle
        document.querySelectorAll('.password-toggle').forEach(function(toggle) {
            toggle.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        });

        // Form validation
        form.addEventListener('submit', function(event) {
            const inputs = form.querySelectorAll('input[required]');
            let isValid = true;

            inputs.forEach(function(input) {
                switch(input.id) {
                    case 'username':
                        validateUsername(input);
                        break;
                    case 'password':
                        validatePassword(input);
                        break;
                }

                if (!input.validity.valid) {
                    isValid = false;
                    input.reportValidity();
                }
            });

            if (!isValid) {
                event.preventDefault();
                event.stopPropagation();
            }

            form.classList.add('was-validated');
        });

        // Animate form fields on focus
        document.querySelectorAll('.form-control').forEach(function(input) {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('animate__animated', 'animate__pulse');
            });
            input.addEventListener('blur', function() {
                this.parentElement.classList.remove('animate__animated', 'animate__pulse');
            });
        });
    });
    </script>
</body>
</html> 
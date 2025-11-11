<?php
// Se já estiver logado, redirecionar para a página inicial
if (isLoggedIn()) {
    redirect(SITE_URL);
}

// Processar o formulário de registro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitizar e validar dados usando a classe Security
    $name = Security::sanitizeString($_POST['name'] ?? '');
    $email = Security::validateEmail($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Criar username a partir do nome
    $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name));
    
    // Validações
    $errors = [];
    
    // Validação do nome
    if (empty($name)) {
        $errors[] = 'O nome é obrigatório.';
    } elseif (strlen($name) < 3) {
        $errors[] = 'O nome deve ter pelo menos 3 caracteres.';
    } elseif (strlen($name) > 100) {
        $errors[] = 'O nome não pode ter mais que 100 caracteres.';
    } elseif (!preg_match('/^[a-zA-ZÀ-ÿ\s]+$/', $name)) {
        $errors[] = 'O nome deve conter apenas letras e espaços.';
    }
    
    // Validação do email
    if (empty($email)) {
        $errors[] = 'O email é obrigatório.';
    } elseif ($email === false) {
        $errors[] = 'Email inválido.';
    } elseif (strlen($email) > 100) {
        $errors[] = 'O email não pode ter mais que 100 caracteres.';
    }
    
    // Validação da senha usando a classe Security
    if (empty($password)) {
        $errors[] = 'A senha é obrigatória.';
    } else {
        $passwordValidation = Security::validatePassword($password);
        if (!$passwordValidation['valid']) {
            $errors = array_merge($errors, $passwordValidation['errors']);
        }
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'As senhas não conferem.';
    }
    
    // Validação do username gerado
    if (strlen($username) < 3) {
        $errors[] = 'O nome fornecido não gera um nome de usuário válido (mínimo 3 caracteres).';
    }
    
    // Verificar se o email ou username já existem
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        $errors[] = 'Este email ou nome de usuário já está cadastrado.';
    }
    
    if (empty($errors)) {
        // Criar usuário com hash seguro
        $hashed_password = Security::hashPassword($password);
        
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password, full_name, is_admin, created_at, updated_at) 
            VALUES (?, ?, ?, ?, 0, NOW(), NOW())
        ");
        
        if ($stmt->execute([$username, $email, $hashed_password, $name])) {
            // Buscar o ID do usuário recém-criado
            $userId = $pdo->lastInsertId();
            
            // Enviar código 2FA para verificar o e-mail
            require_once __DIR__ . '/../includes/two_factor.php';
            $twoFactor = new TwoFactorAuth($pdo);
            
            $code = $twoFactor->createToken($userId);
            
            if ($code && $twoFactor->sendCodeByEmail($email, $name, $code)) {
                // Salvar dados do usuário na sessão para 2FA
                $_SESSION['pending_2fa_user'] = [
                    'id' => $userId,
                    'email' => $email,
                    'full_name' => $name,
                    'username' => $username
                ];
                
                setMessage('success', 'Cadastro realizado! Verifique seu e-mail e digite o código de confirmação.');
                redirect(SITE_URL . '?route=two_factor');
            } else {
                setMessage('danger', 'Erro ao enviar código de verificação. Tente novamente.');
            }
        } else {
            setMessage('danger', 'Erro ao criar conta. Tente novamente.');
        }
    } else {
        foreach ($errors as $error) {
            setMessage('danger', $error);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta - <?php echo SITE_NAME; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .register-container {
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
        
        .register-container::before {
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
        
        .password-strength {
            height: 8px;
            border-radius: 4px;
            margin-top: 8px;
            transition: all 0.3s ease;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .form-text {
            font-size: 0.9rem;
            color: #666;
            line-height: 1.4;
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
        
        .login-link {
            color: #ff6b6b;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .login-link:hover {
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
        
        .form-floating {
            position: relative;
        }
        
        .form-floating .form-control {
            padding-top: 1.625rem;
            padding-bottom: 0.625rem;
        }
        
        .form-floating label {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            padding: 1rem 0.75rem;
            pointer-events: none;
            border: 1px solid transparent;
            transform-origin: 0 0;
            transition: opacity .1s ease-in-out,transform .1s ease-in-out;
        }
        
        .form-floating .form-control:focus ~ label,
        .form-floating .form-control:not(:placeholder-shown) ~ label {
            opacity: .65;
            transform: scale(.85) translateY(-0.5rem) translateX(0.15rem);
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
        }
        .animate-down {
            animation: fadeInDown 0.6s ease-out;
        }
    </style>
</head>
<body>
    <div class="register-container">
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
                            <h2 class="welcome-text mb-2">Bem-vindo ao Tempero Secreto!</h2>
                            <p class="welcome-subtitle mb-0">Junte-se à nossa comunidade de chefs apaixonados</p>
                        </div>
                        <div class="card-body p-5">
                            <?php displayMessages(); ?>

                            <!-- Benefícios do cadastro -->
                            <div class="row mb-4">
                                <div class="col-md-4 text-center mb-3">
                                    <div class="benefit-item">
                                        <i class="fas fa-share-alt fa-2x text-warning mb-2"></i>
                                        <h6 class="mb-1">Compartilhe</h6>
                                        <small class="text-muted">Suas receitas favoritas</small>
                                    </div>
                                </div>
                                <div class="col-md-4 text-center mb-3">
                                    <div class="benefit-item">
                                        <i class="fas fa-heart fa-2x text-danger mb-2"></i>
                                        <h6 class="mb-1">Conecte</h6>
                                        <small class="text-muted">Com outros chefs</small>
                                    </div>
                                </div>
                                <div class="col-md-4 text-center mb-3">
                                    <div class="benefit-item">
                                        <i class="fas fa-trophy fa-2x text-success mb-2"></i>
                                        <h6 class="mb-1">Destaque</h6>
                                        <small class="text-muted">Suas criações</small>
                                    </div>
                                </div>
                            </div>

                            <form method="POST" action="" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label for="name" class="form-label">Nome completo</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="name" name="name"
                                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                                        <span class="input-group-text">
                                            <i class="fas fa-user"></i>
                                        </span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="email" class="form-label">E-mail</label>
                                    <div class="input-group">
                                        <input type="email" class="form-control" id="email" name="email"
                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                        <span class="input-group-text">
                                            <i class="fas fa-envelope"></i>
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
                                    <div class="password-strength" style="height: 4px; background-color: #e9ecef; border-radius: 2px; margin-top: 5px;"></div>
                                    <small class="form-text text-muted">A senha deve ter pelo menos 8 caracteres, incluindo maiúsculas, minúsculas, números e caracteres especiais.</small>
                                </div>
                                <div class="mb-4">
                                    <label for="confirm_password" class="form-label">Confirmar senha</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        <span class="input-group-text password-toggle" style="cursor: pointer;">
                                            <i class="fas fa-eye"></i>
                                        </span>
                                    </div>
                                </div>
                                <div class="d-grid mb-4">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-user-plus me-2"></i> Registrar
                                    </button>
                                </div>
                                <div class="text-center">
                                    <p class="mb-0">Já é um chef experiente? 
                                        <a href="<?php echo SITE_URL; ?>?route=login" class="login-link fw-bold">Faça login</a>
                                    </p>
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
        // Password strength indicator
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const strengthIndicator = document.querySelector('.password-strength');
        const form = document.querySelector('form');

        function validateName(input) {
            const name = input.value.trim();
            const nameRegex = /^[a-zA-ZÀ-ÿ\s]+$/;
            
            if (name.length < 3) {
                input.setCustomValidity('O nome deve ter pelo menos 3 caracteres.');
            } else if (name.length > 100) {
                input.setCustomValidity('O nome não pode ter mais que 100 caracteres.');
            } else if (!nameRegex.test(name)) {
                input.setCustomValidity('O nome deve conter apenas letras e espaços.');
            } else {
                input.setCustomValidity('');
            }
        }

        function validateEmail(input) {
            const email = input.value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!emailRegex.test(email)) {
                input.setCustomValidity('Por favor, insira um email válido.');
            } else if (email.length > 100) {
                input.setCustomValidity('O email não pode ter mais que 100 caracteres.');
            } else {
                input.setCustomValidity('');
            }
        }

        function validatePassword(input) {
            const password = input.value;
            let strength = 0;
            let message = [];
            let requirements = {
                length: false,
                uppercase: false,
                lowercase: false,
                number: false,
                special: false
            };
            
            // Verificar comprimento mínimo (8 caracteres)
            if (password.length >= 8) {
                requirements.length = true;
                strength += 20;
            } else {
                message.push('pelo menos 8 caracteres');
            }
            
            // Verificar letra maiúscula
            if (password.match(/[A-Z]/)) {
                requirements.uppercase = true;
                strength += 20;
            } else {
                message.push('uma letra maiúscula');
            }
            
            // Verificar letra minúscula
            if (password.match(/[a-z]/)) {
                requirements.lowercase = true;
                strength += 20;
            } else {
                message.push('uma letra minúscula');
            }
            
            // Verificar número
            if (password.match(/[0-9]/)) {
                requirements.number = true;
                strength += 20;
            } else {
                message.push('um número');
            }
            
            // Verificar caractere especial
            if (password.match(/[^A-Za-z0-9]/)) {
                requirements.special = true;
                strength += 20;
            } else {
                message.push('um caractere especial');
            }

            // Atualizar indicador visual
            strengthIndicator.style.width = strength + '%';
            
            if (strength <= 20) {
                strengthIndicator.style.backgroundColor = '#dc3545';
                strengthIndicator.className = 'password-strength bg-danger';
            } else if (strength <= 40) {
                strengthIndicator.style.backgroundColor = '#fd7e14';
                strengthIndicator.className = 'password-strength bg-warning';
            } else if (strength <= 60) {
                strengthIndicator.style.backgroundColor = '#ffc107';
                strengthIndicator.className = 'password-strength bg-warning';
            } else if (strength <= 80) {
                strengthIndicator.style.backgroundColor = '#0dcaf0';
                strengthIndicator.className = 'password-strength bg-info';
            } else {
                strengthIndicator.style.backgroundColor = '#198754';
                strengthIndicator.className = 'password-strength bg-success';
            }

            // Atualizar mensagem de ajuda
            const helpText = document.querySelector('.form-text');
            if (message.length > 0) {
                input.setCustomValidity('A senha deve conter: ' + message.join(', '));
                helpText.innerHTML = '<strong>Requisitos da senha:</strong><br>' + 
                    '<span class="' + (requirements.length ? 'text-success' : 'text-danger') + '">✓ Mínimo 8 caracteres</span><br>' +
                    '<span class="' + (requirements.uppercase ? 'text-success' : 'text-danger') + '">✓ Uma letra maiúscula</span><br>' +
                    '<span class="' + (requirements.lowercase ? 'text-success' : 'text-danger') + '">✓ Uma letra minúscula</span><br>' +
                    '<span class="' + (requirements.number ? 'text-success' : 'text-danger') + '">✓ Um número</span><br>' +
                    '<span class="' + (requirements.special ? 'text-success' : 'text-danger') + '">✓ Um caractere especial</span>';
            } else {
                input.setCustomValidity('');
                helpText.innerHTML = '<span class="text-success"><strong>✓ Senha forte!</strong></span>';
            }
        }

        function validateConfirmPassword(input) {
            const password = passwordInput.value;
            const confirmPassword = input.value;
            
            if (password !== confirmPassword) {
                input.setCustomValidity('As senhas não conferem.');
            } else {
                input.setCustomValidity('');
            }
        }

        // Adicionar validações em tempo real
        document.getElementById('name').addEventListener('input', function() {
            validateName(this);
            this.reportValidity();
        });

        document.getElementById('email').addEventListener('input', function() {
            validateEmail(this);
            this.reportValidity();
        });

        passwordInput.addEventListener('input', function() {
            validatePassword(this);
            this.reportValidity();
            if (confirmPasswordInput.value) {
                validateConfirmPassword(confirmPasswordInput);
                confirmPasswordInput.reportValidity();
            }
        });

        confirmPasswordInput.addEventListener('input', function() {
            validateConfirmPassword(this);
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
                    case 'name':
                        validateName(input);
                        break;
                    case 'email':
                        validateEmail(input);
                        break;
                    case 'password':
                        validatePassword(input);
                        break;
                    case 'confirm_password':
                        validateConfirmPassword(input);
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
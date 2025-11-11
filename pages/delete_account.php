<?php
// Verificar se o usuário está logado
if (!isLoggedIn()) {
    redirect(SITE_URL . '?route=login');
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;

// Buscar dados do usuário
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    redirect(SITE_URL . '?route=login');
}

// Processar o formulário de exclusão
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_delete = $_POST['confirm_delete'] ?? '';
    
    // Validações
    if (empty($password)) {
        $errors[] = 'A senha é obrigatória para confirmar a exclusão.';
    } elseif (!Security::verifyPassword($password, $user['password'])) {
        $errors[] = 'Senha incorreta.';
    }
    
    if ($confirm_delete !== 'DELETE') {
        $errors[] = 'Você deve digitar DELETE para confirmar a exclusão.';
    }
    
    if (empty($errors)) {
        try {
            // Iniciar transação
            $pdo->beginTransaction();
            
            // Deletar likes do usuário
            $stmt = $pdo->prepare("DELETE FROM likes WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // Deletar visualizações do usuário
            $stmt = $pdo->prepare("DELETE FROM views WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // Deletar comentários do usuário
            $stmt = $pdo->prepare("DELETE FROM comments WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // Deletar receitas do usuário (isso também deletará likes e comentários das receitas)
            $stmt = $pdo->prepare("DELETE FROM recipes WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // Finalmente, deletar o usuário
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            
            // Confirmar transação
            $pdo->commit();
            
            // Fazer logout
            session_destroy();
            
            // Redirecionar com mensagem
            setMessage('success', 'Sua conta foi excluída com sucesso. Todos os seus dados foram removidos permanentemente.');
            redirect(SITE_URL);
            
        } catch (Exception $e) {
            // Reverter transação em caso de erro
            $pdo->rollBack();
            $errors[] = 'Erro ao excluir conta. Tente novamente.';
        }
    }
}

// Buscar estatísticas do usuário
$stmt = $pdo->prepare("SELECT COUNT(*) as total_recipes FROM recipes WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_recipes = $stmt->fetch()['total_recipes'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total_comments FROM comments WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_comments = $stmt->fetch()['total_comments'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total_likes FROM likes WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_likes = $stmt->fetch()['total_likes'];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Excluir Conta - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .danger-zone {
            border: 2px solid #dc3545;
            border-radius: 10px;
            padding: 20px;
            background-color: #fff5f5;
        }
        .warning-icon {
            color: #dc3545;
            font-size: 3rem;
        }
    </style>
</head>
<body class="bg-light">
    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-danger text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Excluir Conta
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <div class="danger-zone text-center mb-4">
                            <i class="fas fa-exclamation-triangle warning-icon mb-3"></i>
                            <h5 class="text-danger">⚠️ ATENÇÃO: Esta ação é IRREVERSÍVEL!</h5>
                            <p class="text-muted">
                                Ao excluir sua conta, todos os seus dados serão removidos permanentemente, incluindo:
                            </p>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-utensils text-danger me-2"></i><?php echo $total_recipes; ?> receitas</li>
                                <li><i class="fas fa-comments text-danger me-2"></i><?php echo $total_comments; ?> comentários</li>
                                <li><i class="fas fa-heart text-danger me-2"></i><?php echo $total_likes; ?> curtidas</li>
                            </ul>
                        </div>

                        <form method="POST" id="deleteAccountForm">
                            <div class="mb-3">
                                <label for="password" class="form-label">Confirme sua senha</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <div class="form-text">Digite sua senha atual para confirmar a exclusão.</div>
                            </div>

                            <div class="mb-3">
                                <label for="confirm_delete" class="form-label">Digite DELETE para confirmar</label>
                                <input type="text" class="form-control" id="confirm_delete" name="confirm_delete" 
                                       placeholder="Digite DELETE" required>
                                <div class="form-text">Digite exatamente "DELETE" para confirmar que você entende que esta ação é irreversível.</div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-danger btn-lg" id="deleteBtn" disabled>
                                    <i class="fas fa-trash me-2"></i>Excluir Minha Conta Permanentemente
                                </button>
                                <a href="<?php echo SITE_URL; ?>?route=profile" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Cancelar
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const confirmInput = document.getElementById('confirm_delete');
            const deleteBtn = document.getElementById('deleteBtn');
            const passwordInput = document.getElementById('password');

            function validateForm() {
                const password = passwordInput.value.trim();
                const confirm = confirmInput.value.trim();
                
                if (password && confirm === 'DELETE') {
                    deleteBtn.disabled = false;
                    deleteBtn.classList.remove('btn-danger');
                    deleteBtn.classList.add('btn-danger');
                } else {
                    deleteBtn.disabled = true;
                }
            }

            confirmInput.addEventListener('input', validateForm);
            passwordInput.addEventListener('input', validateForm);

            // Confirmação adicional antes de enviar
            document.getElementById('deleteAccountForm').addEventListener('submit', function(e) {
                if (!confirm('Tem certeza absoluta que deseja excluir sua conta? Esta ação NÃO pode ser desfeita!')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html> 
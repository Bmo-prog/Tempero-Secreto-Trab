<?php
$page_title = 'Contato';

// Inicializar variáveis
$name = $email = $subject = $message = '';

// Processar formulário de contato
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'O nome é obrigatório.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Um e-mail válido é obrigatório.';
    }
    if (empty($subject)) {
        $errors[] = 'O assunto é obrigatório.';
    }
    if (empty($message)) {
        $errors[] = 'A mensagem é obrigatória.';
    }
    
    if (empty($errors)) {
        // Aqui você pode implementar o envio de e-mail
        // Por enquanto, apenas mostra uma mensagem de sucesso
        setMessage('success', 'Sua mensagem foi enviada com sucesso! Entraremos em contato em breve.');
        // Limpar campos após sucesso
        $name = $email = $subject = $message = '';
        // Redirecionar para evitar reenvio
        redirect(SITE_URL . '?route=contact');
    } else {
        foreach ($errors as $error) {
            setMessage('danger', $error);
        }
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body p-5">
                    <h1 class="display-4 mb-4 text-center">
                        <i class="fas fa-envelope text-primary me-3"></i>
                        Entre em Contato
                    </h1>
                    
                    <p class="lead text-center text-muted mb-5">
                        Tem alguma dúvida, sugestão ou feedback? Estamos aqui para ajudar!
                    </p>

                    <?php displayMessages(); ?>

                    <form method="POST" action="">
                        <div class="mb-4">
                            <label for="name" class="form-label">
                                <i class="fas fa-user me-2 text-primary"></i>
                                Nome Completo
                            </label>
                            <input type="text" class="form-control form-control-lg" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($name); ?>" 
                                   required>
                        </div>

                        <div class="mb-4">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope me-2 text-primary"></i>
                                E-mail
                            </label>
                            <input type="email" class="form-control form-control-lg" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($email); ?>" 
                                   required>
                        </div>

                        <div class="mb-4">
                            <label for="subject" class="form-label">
                                <i class="fas fa-tag me-2 text-primary"></i>
                                Assunto
                            </label>
                            <select class="form-select form-select-lg" id="subject" name="subject" required>
                                <option value="">Selecione um assunto</option>
                                <option value="Dúvida" <?php echo ($subject === 'Dúvida') ? 'selected' : ''; ?>>Dúvida</option>
                                <option value="Sugestão" <?php echo ($subject === 'Sugestão') ? 'selected' : ''; ?>>Sugestão</option>
                                <option value="Problema" <?php echo ($subject === 'Problema') ? 'selected' : ''; ?>>Reportar Problema</option>
                                <option value="Parceria" <?php echo ($subject === 'Parceria') ? 'selected' : ''; ?>>Parceria</option>
                                <option value="Outro" <?php echo ($subject === 'Outro') ? 'selected' : ''; ?>>Outro</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="message" class="form-label">
                                <i class="fas fa-comment me-2 text-primary"></i>
                                Mensagem
                            </label>
                            <textarea class="form-control" id="message" name="message" rows="6" 
                                      required><?php echo htmlspecialchars($message); ?></textarea>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane me-2"></i>
                                Enviar Mensagem
                            </button>
                        </div>
                    </form>

                    <hr class="my-5">

                    <div class="row text-center">
                        <div class="col-md-4 mb-4">
                            <div class="p-4 bg-light rounded">
                                <i class="fas fa-envelope fa-2x text-primary mb-3"></i>
                                <h5>E-mail</h5>
                                <p class="text-muted mb-0">
                                    <a href="mailto:contato@temperosecreto.com" class="text-decoration-none">
                                        contato@temperosecreto.com
                                    </a>
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="p-4 bg-light rounded">
                                <i class="fas fa-clock fa-2x text-primary mb-3"></i>
                                <h5>Horário de Atendimento</h5>
                                <p class="text-muted mb-0">
                                    Segunda a Sexta<br>
                                    9h às 18h
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="p-4 bg-light rounded">
                                <i class="fas fa-headset fa-2x text-primary mb-3"></i>
                                <h5>Suporte</h5>
                                <p class="text-muted mb-0">
                                    Respondemos em até<br>
                                    24 horas úteis
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


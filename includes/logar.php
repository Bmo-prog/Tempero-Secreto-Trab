<?php
// Iniciar a sessão
session_start();

// Incluir o arquivo de conexão
require_once 'conexao.php';

// Verificar se o formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Capturar os dados do formulário
    $email = trim($_POST['email']);
    $senha = trim($_POST['password']);

    // Validar os dados
    $erros = [];

    // Verificar o reCAPTCHA
    $recaptcha_secret = "SUA_CHAVE_SECRETA_AQUI"; // Substitua pela sua chave secreta do reCAPTCHA
    $recaptcha_response = $_POST['g-recaptcha-response'];
    $recaptcha_url = "https://www.google.com/recaptcha/api/siteverify";
    $recaptcha_data = [
        'secret' => $recaptcha_secret,
        'response' => $recaptcha_response,
        'remoteip' => $_SERVER['REMOTE_ADDR']
    ];
    $recaptcha_options = [
        'http' => [
            'method' => 'POST',
            'content' => http_build_query($recaptcha_data)
        ]
    ];
    $recaptcha_context = stream_context_create($recaptcha_options);
    $recaptcha_result = file_get_contents($recaptcha_url, false, $recaptcha_context);
    $recaptcha_json = json_decode($recaptcha_result, true);

    if (!$recaptcha_json['success']) {
        $erros[] = "Falha na verificação do reCAPTCHA.";
    }

    // Verificar se o email existe e a senha está correta
    if (empty($erros)) {
        $sql = "SELECT id, nome, senha, is_admin FROM usuarios WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $usuario = $result->fetch_assoc();
            // Verificar a senha
            if (password_verify($senha, $usuario['senha'])) {
                // Login bem-sucedido, salvar dados na sessão
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['is_admin'] = $usuario['is_admin'];

                // Redirecionar para a página inicial ou admin
                if ($usuario['is_admin'] == 1) {
                    header("Location: admin.html?success=Login realizado com sucesso!");
                } else {
                    header("Location: index.html?success=Login realizado com sucesso!");
                }
                exit();
            } else {
                $erros[] = "Senha incorreta.";
            }
        } else {
            $erros[] = "E-mail não encontrado.";
        }
        $stmt->close();
    }

    // Se houver erros, redirecionar de volta ao login com a mensagem de erro
    if (!empty($erros)) {
        $erro_msg = urlencode(implode(" | ", $erros));
        header("Location: login.html?error=$erro_msg");
        exit();
    }
}

$conn->close();
?>
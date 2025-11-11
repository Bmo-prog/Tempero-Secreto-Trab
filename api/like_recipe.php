<?php
// Desabilitar exibição de erros ANTES de qualquer coisa
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

// Limpar qualquer saída anterior
while (ob_get_level()) {
    ob_end_clean();
}

// Iniciar ou resumir a sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Definir header de content-type ANTES de qualquer saída
header('Content-Type: application/json; charset=utf-8');

// Prevenir cache
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');

// Definir flag para indicar que é uma requisição de API
define('API_REQUEST', true);

// Incluir arquivos necessários (desabilitar display_errors temporariamente)
$old_display_errors = ini_get('display_errors');
ini_set('display_errors', 0);

require_once '../config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Restaurar configuração original
ini_set('display_errors', $old_display_errors);

// Função para retornar resposta JSON
function sendJsonResponse($data, $statusCode = 200) {
    // Limpar qualquer saída anterior
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Limpar qualquer saída de buffer
    if (ob_get_contents()) {
        ob_clean();
    }
    
    http_response_code($statusCode);
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    
    // Verificar se o JSON é válido
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(500);
        $json = json_encode([
            'success' => false,
            'error' => 'Erro ao gerar resposta JSON',
            'message' => json_last_error_msg()
        ], JSON_UNESCAPED_UNICODE);
    }
    
    echo $json;
    exit;
}

// Log para debug
error_log("Requisição recebida em like_recipe.php");

// Verificar se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Método não permitido: " . $_SERVER['REQUEST_METHOD']);
    sendJsonResponse(['error' => 'Método não permitido'], 405);
}

// Verificar se o usuário está logado
if (!isLoggedIn()) {
    error_log("Usuário não autenticado");
    sendJsonResponse(['error' => 'Usuário não autenticado'], 401);
}

// Obter dados da requisição
$recipe_id = isset($_POST['recipe_id']) ? (int)$_POST['recipe_id'] : 0;
$user_id = $_SESSION['user_id'];

error_log("Dados recebidos - recipe_id: $recipe_id, user_id: $user_id");

if (!$recipe_id) {
    error_log("ID da receita não fornecido");
    sendJsonResponse(['error' => 'ID da receita não fornecido'], 400);
}

try {
    // Verificar se a receita existe
    $stmt = $pdo->prepare("SELECT id FROM recipes WHERE id = ?");
    $stmt->execute([$recipe_id]);
    if (!$stmt->fetch()) {
        error_log("Receita não encontrada: $recipe_id");
        sendJsonResponse(['error' => 'Receita não encontrada'], 404);
    }

    // Verificar se o usuário já curtiu esta receita
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND recipe_id = ?");
    $stmt->execute([$user_id, $recipe_id]);
    $existing_like = $stmt->fetch();

    error_log("Verificação de curtida existente: " . ($existing_like ? "Sim" : "Não"));

    if ($existing_like) {
        // Se já curtiu, remove a curtida
        $stmt = $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND recipe_id = ?");
        $stmt->execute([$user_id, $recipe_id]);
        $action = 'unliked';
        error_log("Curtida removida");
    } else {
        // Se não curtiu, adiciona a curtida
        $stmt = $pdo->prepare("INSERT INTO likes (user_id, recipe_id, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$user_id, $recipe_id]);
        $action = 'liked';
        error_log("Curtida adicionada");
    }

    // Buscar o novo número de curtidas
    $stmt = $pdo->prepare("SELECT COUNT(*) as likes_count FROM likes WHERE recipe_id = ?");
    $stmt->execute([$recipe_id]);
    $likes_count = $stmt->fetch()['likes_count'];

    error_log("Novo número de curtidas: $likes_count");

    // Retornar resposta
    $response = [
        'success' => true,
        'action' => $action,
        'likes_count' => (int)$likes_count // Garantir que seja número
    ];
    error_log("Resposta: " . json_encode($response));
    sendJsonResponse($response);

} catch (PDOException $e) {
    error_log("Erro no banco de dados: " . $e->getMessage());
    error_log("SQL State: " . $e->getCode());
    error_log("Trace: " . $e->getTraceAsString());
    
    sendJsonResponse([
        'success' => false,
        'error' => 'Erro ao processar curtida',
        'message' => 'Erro ao processar curtida: ' . $e->getMessage()
    ], 500);
}
?> 
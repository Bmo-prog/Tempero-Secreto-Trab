<?php
// Verificar se o usuário é admin
if (!isAdmin()) {
    redirect(SITE_URL . '?route=home');
}

// Processar ações de aprovação/rejeição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = $_POST['item_id'] ?? '';
    $item_type = $_POST['item_type'] ?? '';
    $action = $_POST['action'] ?? '';
    
    if ($item_id && $item_type && ($action === 'approve' || $action === 'reject')) {
        if ($item_type === 'recipe') {
            // Buscar informações da receita antes de atualizar
            $stmt = $pdo->prepare("
                SELECT r.title, r.user_id, c.name as category_name, u.full_name as author_name
                FROM recipes r 
                JOIN categories c ON r.category_id = c.id
                JOIN users u ON r.user_id = u.id
                WHERE r.id = ?
            ");
            $stmt->execute([$item_id]);
            $recipe_info = $stmt->fetch();

            // Atualizar status
            $stmt = $pdo->prepare("UPDATE recipes SET status = ? WHERE id = ?");
            $stmt->execute([$action === 'approve' ? 'approved' : 'rejected', $item_id]);

            if ($action === 'approve') {
                $message = 'A receita "' . $recipe_info['title'] . '" foi aprovada e adicionada à categoria ' . $recipe_info['category_name'] . '.';
                setMessage('success', $message);
                
                // Notificar o autor
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO notifications (user_id, message, type, created_at)
                        VALUES (?, ?, 'success', NOW())
                    ");
                    $stmt->execute([
                        $recipe_info['user_id'],
                        'Sua receita "' . $recipe_info['title'] . '" foi aprovada e está disponível na categoria ' . $recipe_info['category_name'] . '!'
                    ]);
                } catch (PDOException $e) {
                    // Ignora erro se a tabela ainda não existir
                }
            } else {
                $message = 'A receita "' . $recipe_info['title'] . '" foi rejeitada.';
                setMessage('warning', $message);
                
                // Notificar o autor
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO notifications (user_id, message, type, created_at)
                        VALUES (?, ?, 'warning', NOW())
                    ");
                    $stmt->execute([
                        $recipe_info['user_id'],
                        'Sua receita "' . $recipe_info['title'] . '" não foi aprovada. Por favor, revise o conteúdo e tente novamente.'
                    ]);
                } catch (PDOException $e) {
                    // Ignora erro se a tabela ainda não existir
                }
            }
        } else {
            // Atualizar status do comentário
            $stmt = $pdo->prepare("UPDATE comments SET status = ? WHERE id = ?");
            $stmt->execute([$action === 'approve' ? 'approved' : 'rejected', $item_id]);
            
            setMessage('success', 'Comentário ' . ($action === 'approve' ? 'aprovado' : 'rejeitado') . ' com sucesso!');
        }
        
        redirect(SITE_URL . '?route=manage_approvals');
    }
}

// Buscar receitas pendentes
$stmt = $pdo->prepare("
    SELECT r.*, u.full_name as author_name, c.name as category_name 
    FROM recipes r 
    JOIN users u ON r.user_id = u.id 
    JOIN categories c ON r.category_id = c.id 
    WHERE r.status = 'pending' 
    ORDER BY r.created_at DESC
");
$stmt->execute();
$pending_recipes = $stmt->fetchAll();

// Buscar comentários pendentes
$stmt = $pdo->prepare("
    SELECT c.*, u.full_name as author_name, r.title as recipe_title 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    JOIN recipes r ON c.recipe_id = r.id 
    WHERE c.status = 'pending' 
    ORDER BY c.created_at DESC
");
$stmt->execute();
$pending_comments = $stmt->fetchAll();
?>

<div class="container mt-4">
    <?php displayMessages(); ?>
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">
            <i class="fas fa-clipboard-check text-primary me-2"></i>
            Gerenciar Aprovações
        </h2>
        <span class="badge bg-primary fs-6">
            <?= count($pending_recipes) + count($pending_comments) ?> pendente(s)
        </span>
    </div>
    
    <!-- Receitas Pendentes -->
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">
                <i class="fas fa-utensils me-2"></i>
                Receitas Pendentes
                <?php if (!empty($pending_recipes)): ?>
                    <span class="badge bg-light text-primary ms-2"><?= count($pending_recipes) ?></span>
                <?php endif; ?>
            </h4>
        </div>
        <div class="card-body">
            <?php if (empty($pending_recipes)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
                    <p class="text-muted mt-3 mb-0">Não há receitas pendentes de aprovação.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Título</th>
                                <th>Autor</th>
                                <th>Categoria</th>
                                <th>Data</th>
                                <th class="text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_recipes as $recipe): ?>
                                <tr>
                                    <td>
                                        <a href="<?= SITE_URL ?>?route=view_recipe&id=<?= $recipe['id'] ?>" target="_blank" class="text-decoration-none fw-bold">
                                            <i class="fas fa-external-link-alt me-1 text-muted" style="font-size: 0.8rem;"></i>
                                            <?= htmlspecialchars($recipe['title']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <i class="fas fa-user text-muted me-1"></i>
                                        <?= htmlspecialchars($recipe['author_name']) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <i class="fas fa-tag me-1"></i>
                                            <?= htmlspecialchars($recipe['category_name']) ?>
                                        </span>
                                    </td>
                                    <td class="text-muted">
                                        <i class="far fa-clock me-1"></i>
                                        <?= date('d/m/Y H:i', strtotime($recipe['created_at'])) ?>
                                    </td>
                                    <td>
                                        <div class="d-inline-flex gap-2 justify-content-center w-100">
                                            <form method="POST" action="" class="d-inline m-0">
                                                <input type="hidden" name="item_id" value="<?= $recipe['id'] ?>">
                                                <input type="hidden" name="item_type" value="recipe">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="fas fa-check me-1"></i>
                                                    Aprovar
                                                </button>
                                            </form>
                                            <form method="POST" action="" class="d-inline m-0">
                                                <input type="hidden" name="item_id" value="<?= $recipe['id'] ?>">
                                                <input type="hidden" name="item_type" value="recipe">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-times me-1"></i>
                                                    Rejeitar
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Comentários Pendentes -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-warning text-dark">
            <h4 class="mb-0">
                <i class="fas fa-comments me-2"></i>
                Comentários Pendentes
                <?php if (!empty($pending_comments)): ?>
                    <span class="badge bg-dark ms-2"><?= count($pending_comments) ?></span>
                <?php endif; ?>
            </h4>
        </div>
        <div class="card-body">
            <?php if (empty($pending_comments)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
                    <p class="text-muted mt-3 mb-0">Não há comentários pendentes de aprovação.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Comentário</th>
                                <th>Autor</th>
                                <th>Receita</th>
                                <th>Data</th>
                                <th class="text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_comments as $comment): ?>
                                <tr>
                                    <td>
                                        <div class="text-truncate" style="max-width: 300px;" title="<?= htmlspecialchars($comment['content']) ?>">
                                            <?= htmlspecialchars($comment['content']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <i class="fas fa-user text-muted me-1"></i>
                                        <?= htmlspecialchars($comment['author_name']) ?>
                                    </td>
                                    <td>
                                        <a href="<?= SITE_URL ?>?route=view_recipe&id=<?= $comment['recipe_id'] ?>" target="_blank" class="text-decoration-none">
                                            <i class="fas fa-external-link-alt me-1 text-muted" style="font-size: 0.8rem;"></i>
                                            <?= htmlspecialchars($comment['recipe_title']) ?>
                                        </a>
                                    </td>
                                    <td class="text-muted">
                                        <i class="far fa-clock me-1"></i>
                                        <?= date('d/m/Y H:i', strtotime($comment['created_at'])) ?>
                                    </td>
                                    <td>
                                        <div class="d-inline-flex gap-2 justify-content-center w-100">
                                            <form method="POST" action="" class="d-inline m-0">
                                                <input type="hidden" name="item_id" value="<?= $comment['id'] ?>">
                                                <input type="hidden" name="item_type" value="comment">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="fas fa-check me-1"></i>
                                                    Aprovar
                                                </button>
                                            </form>
                                            <form method="POST" action="" class="d-inline m-0">
                                                <input type="hidden" name="item_id" value="<?= $comment['id'] ?>">
                                                <input type="hidden" name="item_type" value="comment">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-times me-1"></i>
                                                    Rejeitar
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div> 
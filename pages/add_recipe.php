<?php
// Verificar se o usuário está logado
if (!isLoggedIn()) {
    redirect(SITE_URL . '?route=login');
}

// Buscar categorias para o select
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        setMessage('danger', 'Erro de segurança. Tente novamente.');
        redirect(SITE_URL . '?route=add_recipe');
    }

    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $ingredients = sanitize($_POST['ingredients']);
    $instructions = sanitize($_POST['instructions']);
    $category_id = (int)$_POST['category_id'];
    
    $errors = [];

    // Validações
    if (empty($title)) {
        $errors[] = 'O título é obrigatório.';
    }
    if (empty($description)) {
        $errors[] = 'A descrição é obrigatória.';
    }
    if (empty($ingredients)) {
        $errors[] = 'Os ingredientes são obrigatórios.';
    }
    if (empty($instructions)) {
        $errors[] = 'O modo de preparo é obrigatório.';
    }
    if (empty($category_id)) {
        $errors[] = 'A categoria é obrigatória.';
    }

    // Processar upload da imagem usando SecureUpload
    $image_url = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        
        // Usar SecureUpload para validação completa
        $uploadDir = __DIR__ . '/../uploads/recipes';
        $result = SecureUpload::processUpload($file, $uploadDir, [
            'max_size' => MAX_FILE_SIZE,
            'allowed_types' => ALLOWED_IMAGE_TYPES,
            'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif']
        ]);

        if (!$result['success']) {
            $errors[] = $result['error'];
        } else {
            // Extrair apenas o nome do arquivo da pasta recipes
            $image_url = 'recipes/' . $result['filename'];
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO recipes (user_id, category_id, title, description, ingredients, instructions, image_url, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            
            if ($stmt->execute([
                $_SESSION['user_id'],
                $category_id,
                $title,
                $description,
                $ingredients,
                $instructions,
                $image_url
            ])) {
                setMessage('success', 'Sua receita foi cadastrada e está aguardando aprovação do administrador. Você pode acompanhar o status dela no seu perfil.');
                redirect(SITE_URL . '?route=profile');
            } else {
                $errors[] = 'Erro ao cadastrar receita. Tente novamente.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Erro ao cadastrar receita: ' . $e->getMessage();
        }
    }

    if (!empty($errors)) {
        foreach ($errors as $error) {
            setMessage('danger', $error);
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h2 class="mb-0">Nova Receita</h2>
            </div>
            <div class="card-body">
                <?php displayMessages(); ?>
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Título da Receita <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" 
                               required>
                        <div class="invalid-feedback" id="title-error"></div>
                    </div>

                    <div class="mb-3">
                        <label for="category_id" class="form-label">Categoria <span class="text-danger">*</span></label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">Selecione uma categoria</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"
                                    <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback" id="category-error"></div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Descrição <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="description" name="description" rows="3" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        <div class="invalid-feedback" id="description-error"></div>
                    </div>

                    <div class="mb-3">
                        <label for="ingredients" class="form-label">Ingredientes <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="ingredients" name="ingredients" rows="5" required><?php echo isset($_POST['ingredients']) ? htmlspecialchars($_POST['ingredients']) : ''; ?></textarea>
                        <div class="form-text">Liste os ingredientes, um por linha.</div>
                        <div class="invalid-feedback" id="ingredients-error"></div>
                    </div>

                    <div class="mb-3">
                        <label for="instructions" class="form-label">Modo de Preparo <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="8" required><?php echo isset($_POST['instructions']) ? htmlspecialchars($_POST['instructions']) : ''; ?></textarea>
                        <div class="invalid-feedback" id="instructions-error"></div>
                    </div>

                    <div class="mb-3">
                        <label for="image" class="form-label">Imagem da Receita</label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                        <div class="form-text">Formatos aceitos: JPG, PNG, GIF. Máximo: 5MB</div>
                        <div id="imagePreview" class="mt-2" style="display: none;">
                            <img src="" alt="Preview" class="img-thumbnail" style="max-height: 200px;">
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Cadastrar Receita</button>
                        <a href="<?php echo SITE_URL; ?>?route=home" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.form-label .text-danger {
    font-weight: bold;
}

.was-validated .form-control:invalid,
.was-validated .form-select:invalid {
    border-color: #dc3545;
}

.was-validated .form-control:valid,
.was-validated .form-select:valid {
    border-color: #28a745;
}

.invalid-feedback {
    display: block;
    width: 100%;
    margin-top: 0.25rem;
    font-size: 0.875em;
    color: #dc3545;
}

.field-error {
    border-color: #dc3545 !important;
}

.field-error:focus {
    border-color: #dc3545 !important;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
}

/* Toast de validação customizado */
.validation-toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    min-width: 350px;
    max-width: 500px;
}

.validation-toast {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    color: white;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(220, 53, 69, 0.4);
    border: none;
    padding: 1.25rem;
    animation: slideInRight 0.3s ease-out;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.validation-toast-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.75rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
}

.validation-toast-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    font-size: 1.1rem;
    margin: 0;
}

.validation-toast-body {
    font-size: 0.95rem;
    line-height: 1.5;
}

.validation-toast-close {
    background: none;
    border: none;
    color: white;
    font-size: 1.5rem;
    cursor: pointer;
    opacity: 0.8;
    padding: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.2s;
}

.validation-toast-close:hover {
    opacity: 1;
    background: rgba(255, 255, 255, 0.2);
}
</style>

<script>
// Função para mostrar mensagem de erro bonita
function showValidationError(message) {
    // Remover toast anterior se existir
    const existingToast = document.getElementById('validation-toast');
    if (existingToast) {
        existingToast.remove();
    }
    
    // Criar container se não existir
    let container = document.getElementById('validation-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'validation-toast-container';
        container.className = 'validation-toast-container';
        document.body.appendChild(container);
    }
    
    // Criar toast
    const toast = document.createElement('div');
    toast.id = 'validation-toast';
    toast.className = 'validation-toast';
    toast.innerHTML = `
        <div class="validation-toast-header">
            <h6 class="validation-toast-title">
                <i class="fas fa-exclamation-triangle"></i>
                Campos Obrigatórios
            </h6>
            <button type="button" class="validation-toast-close" onclick="this.closest('.validation-toast').remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="validation-toast-body">
            ${message}
        </div>
    `;
    
    container.appendChild(toast);
    
    // Auto-remover após 5 segundos
    setTimeout(function() {
        if (toast.parentNode) {
            toast.style.animation = 'slideInRight 0.3s ease-out reverse';
            setTimeout(function() {
                toast.remove();
            }, 300);
        }
    }, 5000);
}

// Preview da imagem
document.getElementById('image').addEventListener('change', function(e) {
    const preview = document.getElementById('imagePreview');
    const file = e.target.files[0];
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.querySelector('img').src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(file);
    } else {
        preview.style.display = 'none';
    }
});

// Validação de campos obrigatórios
document.querySelector('form').addEventListener('submit', function(e) {
    let isValid = true;
    const errors = [];
    
    // Limpar erros anteriores
    document.querySelectorAll('.field-error').forEach(el => {
        el.classList.remove('field-error');
    });
    document.querySelectorAll('.invalid-feedback').forEach(el => {
        el.textContent = '';
        el.style.display = 'none';
    });
    
    // Validar Título
    const title = document.getElementById('title');
    if (!title.value.trim()) {
        isValid = false;
        title.classList.add('field-error');
        document.getElementById('title-error').textContent = 'O título da receita é obrigatório.';
        document.getElementById('title-error').style.display = 'block';
        errors.push('Título da Receita');
    }
    
    // Validar Categoria
    const category = document.getElementById('category_id');
    if (!category.value) {
        isValid = false;
        category.classList.add('field-error');
        document.getElementById('category-error').textContent = 'Selecione uma categoria.';
        document.getElementById('category-error').style.display = 'block';
        errors.push('Categoria');
    }
    
    // Validar Descrição
    const description = document.getElementById('description');
    if (!description.value.trim()) {
        isValid = false;
        description.classList.add('field-error');
        document.getElementById('description-error').textContent = 'A descrição é obrigatória.';
        document.getElementById('description-error').style.display = 'block';
        errors.push('Descrição');
    }
    
    // Validar Ingredientes
    const ingredients = document.getElementById('ingredients');
    if (!ingredients.value.trim()) {
        isValid = false;
        ingredients.classList.add('field-error');
        document.getElementById('ingredients-error').textContent = 'Os ingredientes são obrigatórios.';
        document.getElementById('ingredients-error').style.display = 'block';
        errors.push('Ingredientes');
    }
    
    // Validar Modo de Preparo
    const instructions = document.getElementById('instructions');
    if (!instructions.value.trim()) {
        isValid = false;
        instructions.classList.add('field-error');
        document.getElementById('instructions-error').textContent = 'O modo de preparo é obrigatório.';
        document.getElementById('instructions-error').style.display = 'block';
        errors.push('Modo de Preparo');
    }
    
    if (!isValid) {
        e.preventDefault();
        
        // Scroll para o primeiro campo com erro
        const firstError = document.querySelector('.field-error');
        if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstError.focus();
        }
        
        // Mostrar mensagem bonita com toast
        showValidationError('Por favor, preencha todos os campos obrigatórios: ' + errors.join(', '));
        
        return false;
    }
});

// Remover erro quando o usuário começar a digitar
document.querySelectorAll('#title, #category_id, #description, #ingredients, #instructions').forEach(field => {
    field.addEventListener('input', function() {
        if (this.classList.contains('field-error') && this.value.trim()) {
            this.classList.remove('field-error');
            const errorId = this.id + '-error';
            const errorElement = document.getElementById(errorId);
            if (errorElement) {
                errorElement.textContent = '';
                errorElement.style.display = 'none';
            }
        }
    });
    
    // Para select
    if (field.tagName === 'SELECT') {
        field.addEventListener('change', function() {
            if (this.classList.contains('field-error') && this.value) {
                this.classList.remove('field-error');
                const errorId = this.id + '-error';
                const errorElement = document.getElementById(errorId);
                if (errorElement) {
                    errorElement.textContent = '';
                    errorElement.style.display = 'none';
                }
            }
        });
    }
});
</script> 
-- Script para apagar todas as receitas e dados relacionados
USE tempero_secreto;

-- Desabilitar verificação de chaves estrangeiras temporariamente
SET FOREIGN_KEY_CHECKS = 0;

-- Apagar todos os likes das receitas
DELETE FROM likes;

-- Apagar todos os comentários das receitas
DELETE FROM comments;

-- Apagar todas as visualizações das receitas (se a tabela existir)
-- DELETE FROM views WHERE recipe_id IS NOT NULL;

-- Apagar todas as notificações relacionadas a receitas (se a tabela existir)
-- UPDATE notifications SET recipe_id = NULL WHERE recipe_id IS NOT NULL;

-- Apagar todas as receitas
DELETE FROM recipes;

-- Reabilitar verificação de chaves estrangeiras
SET FOREIGN_KEY_CHECKS = 1;

-- Resetar o auto_increment para começar do 1 novamente
ALTER TABLE recipes AUTO_INCREMENT = 1;
ALTER TABLE likes AUTO_INCREMENT = 1;
ALTER TABLE comments AUTO_INCREMENT = 1;

SELECT 'Todas as receitas e dados relacionados foram apagados com sucesso!' as resultado;


USE tempero_secreto;

-- Deletar likes do usuário
DELETE FROM likes WHERE user_id = (SELECT id FROM users WHERE username = 'joanna');

-- Deletar visualizações do usuário
DELETE FROM views WHERE user_id = (SELECT id FROM users WHERE username = 'joanna');

-- Deletar comentários do usuário
DELETE FROM comments WHERE user_id = (SELECT id FROM users WHERE username = 'joanna');

-- Deletar receitas do usuário (isso também deletará likes e comentários das receitas automaticamente)
DELETE FROM recipes WHERE user_id = (SELECT id FROM users WHERE username = 'joanna');

-- Finalmente, deletar o usuário
DELETE FROM users WHERE username = 'joanna';

SELECT 'Usuário joanna e todos os dados relacionados deletados com sucesso!' as resultado; 
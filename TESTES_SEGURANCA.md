# Guia de Testes de Segurança - Upload de Arquivos

## 📋 Medidas de Segurança Implementadas

1. ✅ Validação de tipo MIME
2. ✅ Validação de extensão
3. ✅ Verificação de Magic Bytes (assinatura de arquivo)
4. ✅ Validação de tamanho máximo (5MB)
5. ✅ Validação de imagem válida
6. ✅ Nome de arquivo seguro e único
7. ✅ Permissões restritas (0644)

## 🧪 Como Testar

### Teste 1: Upload de Arquivo Malicioso (.php)

**Objetivo:** Tentar fazer upload de um arquivo PHP malicioso

**Passos:**
1. Crie um arquivo `test.php` com o conteúdo:
```php
<?php
echo "Arquivo malicioso executado!";
phpinfo();
?>
```

2. Renomeie para `test.php.jpg` (tentativa de burlar validação)

3. Tente fazer upload através do formulário de receitas

**Resultado Esperado:** ❌ Deve ser BLOQUEADO
- Mensagem: "Arquivo corrompido ou tipo inválido"
- Motivo: Magic bytes não correspondem à extensão

---

### Teste 2: Arquivo com Extensão Dupla

**Objetivo:** Tentar enganar o sistema com extensão dupla

**Passos:**
1. Crie um arquivo `.jpg` válido
2. Renomeie para `arquivo.jpg.php`

**Resultado Esperado:** ❌ Deve ser BLOQUEADO
- Mensagem: "Extensão de arquivo não permitida"
- Motivo: Extensão php não está na lista de permitidas

---

### Teste 3: Arquivo de Texto Renomeado como Imagem

**Objetivo:** Tentar fazer upload de arquivo texto como imagem

**Passos:**
1. Crie um arquivo `test.txt` com conteúdo: "Este é um arquivo de texto"
2. Renomeie para `test.jpg`

**Resultado Esperado:** ❌ Deve ser BLOQUEADO
- Mensagem: "Arquivo corrompido ou tipo inválido"
- Motivo: Magic bytes não correspondem a JPEG

---

### Teste 4: Arquivo Muito Grande

**Objetivo:** Testar limite de tamanho

**Passos:**
1. Use uma imagem de mais de 5MB
2. Tente fazer upload

**Resultado Esperado:** ❌ Deve ser BLOQUEADO
- Mensagem: "Arquivo muito grande. Tamanho máximo: 5 MB"

---

### Teste 5: Upload de Arquivo Legítimo

**Objetivo:** Verificar que arquivos válidos funcionam

**Passos:**
1. Use uma imagem JPG, PNG ou GIF válida
2. Tamanho menor que 5MB
3. Faça upload

**Resultado Esperado:** ✅ Deve ser ACEITO
- Arquivo salvo com nome hash único
- Exemplo: `a1b2c3d4e5f6g7h8i9j0k1l2m3n4.jpg`

---

### Teste 6: Magic Bytes - Arquivo Real

**Passo Adicional:**
Verifique se o arquivo foi salvo corretamente:
```bash
docker exec tempero_secreto_app file uploads/recipes/[nome_do_arquivo]
```

**Resultado Esperado:** ✅ Deve mostrar tipo correto
- Exemplo: "JPEG image data"

---

## 🔍 Como Verificar os Logs

### Ver logs do Apache/PHP:
```bash
docker logs tempero_secreto_app --tail 100
```

### Verificar arquivos no diretório de upload:
```bash
docker exec tempero_secreto_app ls -la uploads/recipes/
```

### Verificar permissões dos arquivos:
```bash
docker exec tempero_secreto_app ls -l uploads/recipes/
```

**Resultado Esperado:** ✅ Permissões devem ser `-rw-r--r--` (644)

---

## 📝 Checklist de Segurança

- [ ] Arquivo PHP (.php) com extensão .jpg é BLOQUEADO
- [ ] Arquivo de texto renomeado como .jpg é BLOQUEADO  
- [ ] Arquivo com extensão dupla (.jpg.php) é BLOQUEADO
- [ ] Arquivo maior que 5MB é BLOQUEADO
- [ ] Arquivo legítimo (.jpg, .png, .gif) é ACEITO
- [ ] Nome do arquivo é gerado com hash seguro
- [ ] Permissões do arquivo são 644 (rw-r--r--)
- [ ] Tipo MIME é validado
- [ ] Magic bytes são verificados

---

## 🎯 Teste Manual com cURL

Você pode testar fazendo upload via terminal:

```bash
# Teste com arquivo malicioso
curl -X POST http://localhost:8080/?route=add_recipe \
  -F "title=Teste" \
  -F "description=Teste" \
  -F "image=@test.php.jpg" \
  -H "Cookie: PHPSESSID=seu_session_id"

# Deve retornar erro de validação
```

---

## ⚠️ Arquivos de Teste Criados

Crie estes arquivos na sua máquina para testar:

1. **test.php** - Arquivo PHP malicioso
2. **test.txt** - Arquivo de texto vazio
3. **imagem_valida.jpg** - Imagem JPG válida menor que 5MB

---

## 📊 Resultado dos Testes

Preencha conforme você testa:

| Teste | Esperado | Resultado | Status |
|-------|----------|-----------|--------|
| Upload PHP | ❌ Bloqueado | ______ | ⬜ |
| Extensão dupla | ❌ Bloqueado | ______ | ⬜ |
| Texto como imagem | ❌ Bloqueado | ______ | ⬜ |
| Arquivo grande | ❌ Bloqueado | ______ | ⬜ |
| Arquivo válido | ✅ Aceito | ______ | ⬜ |
| Magic bytes | ✅ Verificado | ______ | ⬜ |
| Permissões | ✅ 644 | ______ | ⬜ |

---

## 🎓 Dica de Segurança

**Nunca confie apenas na extensão do arquivo!** O sistema verifica:
1. Tipo MIME enviado pelo navegador
2. Extensão do arquivo
3. **Magic bytes** (assinatura real do arquivo) ← Mais importante!

Isso previne ataques onde alguém tenta fazer upload de código malicioso renomeando a extensão.


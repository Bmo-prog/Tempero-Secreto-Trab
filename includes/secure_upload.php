<?php
/**
 * Validação Avançada de Uploads
 * Protege contra uploads maliciosos
 */

class SecureUpload {
    
    /**
     * Valida e processa upload de arquivo
     * @param array $file Arquivo $_FILES
     * @param string $uploadDir Diretório de destino
     * @param array $options Opções de validação
     * @return array ['success' => bool, 'path' => string|null, 'error' => string|null]
     */
    public static function processUpload($file, $uploadDir, $options = []) {
        // Configurações padrão
        $maxSize = $options['max_size'] ?? MAX_FILE_SIZE;
        $allowedTypes = $options['allowed_types'] ?? ALLOWED_IMAGE_TYPES;
        $allowedExtensions = $options['allowed_extensions'] ?? ['jpg', 'jpeg', 'png', 'gif'];
        
        // Verificar erro de upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [
                'success' => false,
                'error' => self::getUploadErrorMessage($file['error'])
            ];
        }
        
        // Verificar tamanho do arquivo
        if ($file['size'] > $maxSize) {
            return [
                'success' => false,
                'error' => 'Arquivo muito grande. Tamanho máximo: ' . self::formatBytes($maxSize)
            ];
        }
        
        // Validar tipo MIME
        if (!in_array($file['type'], $allowedTypes)) {
            return [
                'success' => false,
                'error' => 'Tipo de arquivo não permitido'
            ];
        }
        
        // Verificar extensão
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions)) {
            return [
                'success' => false,
                'error' => 'Extensão de arquivo não permitida'
            ];
        }
        
        // Verificar conteúdo real do arquivo (magic bytes)
        if (!self::validateFileContent($file['tmp_name'], $extension)) {
            return [
                'success' => false,
                'error' => 'Arquivo corrompido ou tipo inválido'
            ];
        }
        
        // Verificar se é imagem válida
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
            $imageInfo = @getimagesize($file['tmp_name']);
            if ($imageInfo === false) {
                return [
                    'success' => false,
                    'error' => 'Arquivo não é uma imagem válida'
                ];
            }
            
            // Verificar dimensões mínimas
            if (isset($options['min_width']) && $imageInfo[0] < $options['min_width']) {
                return [
                    'success' => false,
                    'error' => 'Imagem muito pequena'
                ];
            }
            
            // Verificar dimensões máximas
            if (isset($options['max_width']) && $imageInfo[0] > $options['max_width']) {
                return [
                    'success' => false,
                    'error' => 'Imagem muito grande'
                ];
            }
        }
        
        // Criar diretório se não existir
        if (!file_exists($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                return [
                    'success' => false,
                    'error' => 'Erro ao criar diretório de upload'
                ];
            }
        }
        
        // Gerar nome único e seguro
        $filename = self::generateSecureFilename($extension);
        $filepath = $uploadDir . '/' . $filename;
        
        // Mover arquivo
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Definir permissões seguras
            chmod($filepath, 0644);
            
            return [
                'success' => true,
                'path' => $filepath,
                'filename' => $filename,
                'size' => $file['size'],
                'type' => $file['type']
            ];
        }
        
        return [
            'success' => false,
            'error' => 'Erro ao salvar arquivo'
        ];
    }
    
    /**
     * Valida conteúdo do arquivo usando magic bytes
     */
    private static function validateFileContent($filepath, $extension) {
        if (!file_exists($filepath)) {
            return false;
        }
        
        $handle = fopen($filepath, 'rb');
        if (!$handle) {
            return false;
        }
        
        $firstBytes = fread($handle, 8);
        fclose($handle);
        
        // Verificar assinaturas de arquivo
        $signatures = [
            'jpg' => ["\xFF\xD8\xFF"],
            'jpeg' => ["\xFF\xD8\xFF"],
            'png' => ["\x89\x50\x4E\x47\x0D\x0A\x1A\x0A"],
            'gif' => ["\x47\x49\x46\x38\x37\x61", "\x47\x49\x46\x38\x39\x61"]
        ];
        
        if (isset($signatures[$extension])) {
            foreach ($signatures[$extension] as $signature) {
                if (substr($firstBytes, 0, strlen($signature)) === $signature) {
                    return true;
                }
            }
            return false;
        }
        
        return true;
    }
    
    /**
     * Gera nome de arquivo seguro e único
     */
    private static function generateSecureFilename($extension) {
        // Usar hash seguro
        $hash = bin2hex(random_bytes(16));
        return $hash . '.' . $extension;
    }
    
    /**
     * Retorna mensagem de erro de upload
     */
    private static function getUploadErrorMessage($errorCode) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'Arquivo muito grande (php.ini)',
            UPLOAD_ERR_FORM_SIZE => 'Arquivo muito grande (formulário)',
            UPLOAD_ERR_PARTIAL => 'Upload parcial',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo enviado',
            UPLOAD_ERR_NO_TMP_DIR => 'Diretório temporário não encontrado',
            UPLOAD_ERR_CANT_WRITE => 'Erro ao escrever arquivo',
            UPLOAD_ERR_EXTENSION => 'Upload bloqueado por extensão'
        ];
        
        return $messages[$errorCode] ?? 'Erro desconhecido no upload';
    }
    
    /**
     * Formata bytes para tamanho legível
     */
    private static function formatBytes($bytes) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
    
    /**
     * Remove arquivos antigos do diretório
     */
    public static function cleanOldFiles($directory, $maxAge = 86400) {
        if (!is_dir($directory)) {
            return false;
        }
        
        $files = glob($directory . '/*');
        $deleted = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                if (time() - filemtime($file) > $maxAge) {
                    if (unlink($file)) {
                        $deleted++;
                    }
                }
            }
        }
        
        return $deleted;
    }
}



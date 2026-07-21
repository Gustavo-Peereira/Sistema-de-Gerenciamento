<?php
class SecretariaUpload {
    private const ALLOWED_DOCUMENTS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    private const ALLOWED_IMAGES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    public static function saveChecklistFile(array $file): array {
        return self::save($file, 'arquivamentos', self::ALLOWED_DOCUMENTS, 8 * 1024 * 1024, false);
    }

    public static function saveNotaFoto(array $file): array {
        return self::save($file, 'notas_fiscais', self::ALLOWED_IMAGES, 10 * 1024 * 1024, true);
    }

    public static function saveContaPagarFoto(array $file): array {
        return self::save($file, 'contas_pagar', self::ALLOWED_IMAGES, 10 * 1024 * 1024, true);
    }

    public static function saveContaPagarPagamentoFoto(array $file): array {
        return self::save($file, 'contas_pagar_pagamentos', self::ALLOWED_IMAGES, 10 * 1024 * 1024, true);
    }

    private static function save(array $file, string $bucket, array $allowed, int $maxSize, bool $compressImage): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new Exception('Falha no envio do arquivo.');
        }
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxSize) {
            throw new Exception('Arquivo excede o tamanho permitido.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            throw new Exception('Tipo de arquivo não permitido.');
        }

        $year = date('Y');
        $month = date('m');
        $relativeDir = "uploads/{$bucket}/{$year}/{$month}";
        $absoluteDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true)) {
            throw new Exception('Não foi possível criar a pasta de upload.');
        }

        $extension = $allowed[$mime];
        $filename = $bucket . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $extension;
        $absolutePath = $absoluteDir . DIRECTORY_SEPARATOR . $filename;
        $relativePath = $relativeDir . '/' . $filename;

        if ($compressImage && strpos($mime, 'image/') === 0 && self::compressImage($file['tmp_name'], $absolutePath, $mime)) {
            // compressed by GD
        } elseif (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
            throw new Exception('Não foi possível salvar o arquivo.');
        }

        return [
            'nome_original' => $file['name'] ?? $filename,
            'caminho_arquivo' => $relativePath,
            'tipo_arquivo' => $mime,
            'tamanho' => filesize($absolutePath) ?: (int)$file['size']
        ];
    }

    private static function compressImage(string $source, string $target, string $mime): bool {
        if (!extension_loaded('gd')) {
            return false;
        }

        $image = null;
        if ($mime === 'image/jpeg') {
            $image = imagecreatefromjpeg($source);
        } elseif ($mime === 'image/png') {
            $image = imagecreatefrompng($source);
        } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $image = imagecreatefromwebp($source);
        }

        if (!$image) {
            return false;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $maxWidth = 1600;
        if ($width > $maxWidth) {
            $ratio = $maxWidth / $width;
            $newWidth = $maxWidth;
            $newHeight = (int)round($height * $ratio);
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        if ($mime === 'image/png') {
            $ok = imagepng($image, $target, 7);
        } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
            $ok = imagewebp($image, $target, 78);
        } else {
            $ok = imagejpeg($image, $target, 78);
        }
        imagedestroy($image);
        return $ok;
    }
}
?>

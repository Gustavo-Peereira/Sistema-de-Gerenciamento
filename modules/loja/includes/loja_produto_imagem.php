<?php
/**
 * Upload de imagem de produto (relativo a modules/loja/).
 */
function loja_produto_upload_dir(): string
{
    $base = dirname(__DIR__) . '/uploads/produtos';
    if (!is_dir($base)) {
        @mkdir($base, 0755, true);
    }
    return $base;
}

/**
 * @param array|null $file entrada $_FILES['imagem']
 * @return string|null caminho relativo tipo uploads/produtos/arquivo.ext
 */
function loja_produto_salvar_imagem(?array $file, int $produtoId): ?string
{
    if (!$file || !isset($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }
    $ext = $allowed[$mime] ?? null;
    if (!$ext) {
        return null;
    }
    $subdir = date('Y/m');
    $dir = loja_produto_upload_dir() . '/' . $subdir;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $name = 'p' . $produtoId . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $abs = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $abs)) {
        return null;
    }
    return 'uploads/produtos/' . $subdir . '/' . $name;
}

function loja_produto_remover_imagem(?string $relativePath): void
{
    if (!$relativePath || strpos($relativePath, '..') !== false) {
        return;
    }
    $abs = dirname(__DIR__) . '/' . str_replace('\\', '/', $relativePath);
    if (is_file($abs)) {
        $real = realpath($abs);
        $root = realpath(dirname(__DIR__));
        if ($real && $root && strpos($real, $root) === 0) {
            @unlink($abs);
        }
    }
}

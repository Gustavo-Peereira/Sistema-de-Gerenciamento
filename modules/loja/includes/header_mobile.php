<?php
require_once __DIR__ . '/verifica_permissao.php';
require_once __DIR__ . '/funcoes.php';

verificarLogin();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>São Pedro Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/loja-theme.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode/dist/html5-qrcode.min.js"></script>
</head>
<body<?= !empty($loja_pdv_layout) ? ' class="body-pdv-mobile"' : '' ?>>

<?php if (!empty($loja_pdv_layout)): ?>
<div class="pdv-shell">
<?php endif; ?>

    <header class="mobile-header<?= !empty($loja_pdv_layout) ? ' mobile-header--pdv' : '' ?>">
        <div class="mobile-header-start">
            <?php if (!empty($loja_pdv_layout)): ?>
            <a href="index.php" class="mobile-header-home" title="Início" aria-label="Voltar ao início">
                <i class="bi bi-house-door"></i>
            </a>
            <?php endif; ?>
            <a href="index.php" class="brand text-decoration-none">
                <i class="bi bi-shop me-1"></i> São Pedro Store
            </a>
            <?php if (!empty($loja_pdv_page_title)): ?>
            <span class="mobile-header-pdv-title"><?= escapar($loja_pdv_page_title) ?></span>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="user-info<?= !empty($loja_pdv_layout) ? '' : ' d-none d-sm-inline' ?>">
                <?= escapar($_SESSION['usuario_nome'] ?? '') ?>
            </span>
            <a href="logout.php" class="btn-logout" title="Sair">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </header>

    <main class="main-wrapper<?= !empty($loja_pdv_layout) ? ' main-wrapper--pdv' : '' ?>">
        <?php mostrarAlerta(); ?>

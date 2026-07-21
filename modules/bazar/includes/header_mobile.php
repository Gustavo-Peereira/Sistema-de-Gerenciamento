<?php
require_once __DIR__ . '/verifica_permissao.php';
require_once __DIR__ . '/funcoes.php';

verificarLogin();

$_SESSION['bazar_gestor_eventos_agenda'] =
    (usuarioEhAdministradorBazar() || temPermissao('gerenciar_eventos_agenda')) ? 1 : 0;

$pageTitle = $bazar_pdv_page_title ?? 'Bazar Paroquial';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?= escapar($pageTitle) ?> — Bazar Paroquial</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/bazar-theme.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode/dist/html5-qrcode.min.js"></script>
</head>
<body<?= !empty($bazar_pdv_layout) ? ' class="body-pdv-mobile"' : '' ?>>

<?php if (!empty($bazar_pdv_layout)): ?>
<div class="pdv-shell">
<?php endif; ?>

    <header class="mobile-header<?= !empty($bazar_pdv_layout) ? ' mobile-header--pdv' : '' ?>">
        <div class="mobile-header-start">
            <a href="index.php" class="mobile-header-home" title="Início" aria-label="Voltar ao início">
                <i class="bi bi-house-door"></i>
            </a>
            <a href="index.php" class="brand text-decoration-none">
                <i class="bi bi-shop-window me-1"></i> Bazar
            </a>
            <?php if (!empty($bazar_pdv_page_title)): ?>
            <span class="mobile-header-pdv-title"><?= escapar($bazar_pdv_page_title) ?></span>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="user-info<?= !empty($bazar_pdv_layout) ? '' : ' d-none d-sm-inline' ?>">
                <?= escapar($_SESSION['usuario_nome'] ?? '') ?>
            </span>
            <a href="logout.php" class="btn-logout" title="Sair">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </header>

    <nav class="pdv-mobile-nav" aria-label="Navegação do Bazar">
        <div class="nav-icons-container pdv-mobile-nav-scroll" id="navIconsMobile">
            <?php include __DIR__ . '/nav_tab_items.php'; ?>
        </div>
    </nav>

    <main class="main-wrapper<?= !empty($bazar_pdv_layout) ? ' main-wrapper--pdv' : '' ?>">
        <?php mostrarAlerta(); ?>

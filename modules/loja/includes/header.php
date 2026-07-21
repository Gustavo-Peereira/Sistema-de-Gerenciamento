<?php
require_once __DIR__ . '/verifica_permissao.php';
require_once __DIR__ . '/funcoes.php';

verificarLogin();

$loja_use_sidebar = true;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>São Pedro Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $module_path ?? '' ?>css/loja-theme.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode/dist/html5-qrcode.min.js"></script>
</head>
<body class="loja-body">

<div class="loja-app">
    <div class="loja-sidebar-backdrop" id="lojaSidebarBackdrop" aria-hidden="true"></div>

    <aside class="loja-sidebar" id="lojaSidebar" aria-label="Menu principal">
        <div class="loja-sidebar__brand">
            <a href="index.php" class="loja-sidebar__logo">
                <span class="loja-sidebar__icon" aria-hidden="true"><i class="bi bi-shop"></i></span>
                <span>
                    <span class="loja-sidebar__title">São Pedro</span>
                    <span class="loja-sidebar__subtitle">Store</span>
                </span>
            </a>
        </div>

        <div class="loja-sidebar__user">
            <span>Conectado como</span>
            <strong><?= escapar($_SESSION['usuario_nome'] ?? 'Usuário') ?></strong>
        </div>

        <nav class="loja-sidebar__nav" id="lojaSidebarNav">
            <div class="loja-sidebar__section">Principal</div>
            <a href="index.php" class="loja-sidebar-link">
                <i class="bi bi-house-door"></i>
                <span>Início</span>
            </a>

            <?php if (temPermissao('vendas_mobile')): ?>
            <a href="vendas_mobile.php" class="loja-sidebar-link">
                <i class="bi bi-phone"></i>
                <span>Vender</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissao('visualizar_caixa')): ?>
            <a href="caixa.php" class="loja-sidebar-link">
                <i class="bi bi-cash-stack"></i>
                <span>Caixa</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissaoParaPaginaLoja('encomendas.php')): ?>
            <a href="encomendas.php" class="loja-sidebar-link">
                <i class="bi bi-clipboard-check"></i>
                <span>Encomendas</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissao('visualizar_relatorios')): ?>
            <div class="loja-sidebar__section">Relatórios</div>
            <a href="relatorios.php" class="loja-sidebar-link">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Relatório</span>
            </a>
            <a href="relatorio_categorias.php" class="loja-sidebar-link">
                <i class="bi bi-pie-chart"></i>
                <span>Por categoria</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissao('gerenciar_produtos')): ?>
            <div class="loja-sidebar__section">Catálogo</div>
            <a href="produtos.php" class="loja-sidebar-link">
                <i class="bi bi-box-seam"></i>
                <span>Produtos</span>
            </a>
            <a href="produtos_estoque.php" class="loja-sidebar-link">
                <i class="bi bi-boxes"></i>
                <span>Estoque</span>
            </a>
            <a href="produtos_etiquetas.php" class="loja-sidebar-link">
                <i class="bi bi-upc-scan"></i>
                <span>Etiquetas</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissao('gerenciar_categorias')): ?>
            <a href="categorias.php" class="loja-sidebar-link">
                <i class="bi bi-tags"></i>
                <span>Categorias</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissao('gerenciar_fornecedores')): ?>
            <a href="fornecedores.php" class="loja-sidebar-link">
                <i class="bi bi-truck"></i>
                <span>Fornecedores</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissao('gerenciar_contatos_whatsapp') || temPermissao('visualizar_auditoria') || temPermissao('gerenciar_usuarios') || temPermissao('gerenciar_grupos') || temPermissao('gerenciar_permissoes')): ?>
            <div class="loja-sidebar__section">Sistema</div>
            <?php endif; ?>

            <?php if (temPermissao('gerenciar_contatos_whatsapp')): ?>
            <a href="contatos_whatsapp.php" class="loja-sidebar-link">
                <i class="bi bi-whatsapp"></i>
                <span>Clientes WhatsApp</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissao('visualizar_auditoria')): ?>
            <a href="auditoria.php" class="loja-sidebar-link">
                <i class="bi bi-journal-text"></i>
                <span>Auditoria</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissao('gerenciar_usuarios')): ?>
            <a href="usuarios_lista.php" class="loja-sidebar-link">
                <i class="bi bi-people-fill"></i>
                <span>Usuários</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissao('gerenciar_grupos')): ?>
            <a href="gerenciar_grupos.php" class="loja-sidebar-link">
                <i class="bi bi-diagram-3"></i>
                <span>Grupos</span>
            </a>
            <?php endif; ?>

            <?php if (temPermissao('gerenciar_permissoes')): ?>
            <a href="gerenciar_permissoes.php" class="loja-sidebar-link">
                <i class="bi bi-shield-lock"></i>
                <span>Permissões</span>
            </a>
            <?php endif; ?>
        </nav>

        <div class="loja-sidebar__footer">
            <a href="logout.php" class="loja-sidebar-link loja-sidebar-link--logout">
                <i class="bi bi-box-arrow-right"></i>
                <span>Sair do sistema</span>
            </a>
        </div>
    </aside>

    <div class="loja-main">
        <header class="loja-mobile-topbar">
            <button type="button" class="loja-mobile-topbar__toggle" id="lojaSidebarToggle" aria-label="Abrir menu" aria-expanded="false" aria-controls="lojaSidebar">
                <i class="bi bi-list"></i>
            </button>
            <span class="loja-mobile-topbar__title">São Pedro Store</span>
        </header>

        <main class="main-wrapper">
            <?php mostrarAlerta(); ?>

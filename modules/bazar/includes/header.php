<?php
require_once __DIR__ . '/verifica_permissao.php';
require_once __DIR__ . '/funcoes.php';

verificarLogin();

$_SESSION['bazar_gestor_eventos_agenda'] =
    (usuarioEhAdministradorBazar() || temPermissao('gerenciar_eventos_agenda')) ? 1 : 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bazar Paroquial</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $module_path ?? '' ?>css/bazar-theme.css" rel="stylesheet">
    <?php
    if (!empty($bazar_extra_head)) {
        echo $bazar_extra_head;
    }
    ?>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bazar-topbar">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold bazar-navbar-brand" href="index.php">
                <i class="bi bi-shop-window me-1"></i>
                <span>Bazar</span>&nbsp;<span>Paroquial</span>
            </a>

            <div class="nav-icons-container" id="navIcons">
                <?php include __DIR__ . '/nav_tab_items.php'; ?>
            </div>

            <div class="d-flex align-items-center ms-3" style="position: relative;">
                <div class="user-menu" id="userMenu">
                    <i class="bi bi-person-circle"></i>
                    <span class="d-none d-xl-inline"><?= escapar($_SESSION['usuario_nome'] ?? 'Usuário') ?></span>
                    <i class="bi bi-chevron-down"></i>
                </div>
                <div class="user-menu-dropdown" id="userMenuDropdown">
                    <a href="logout.php">
                        <i class="bi bi-box-arrow-right"></i> Sair do Sistema
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="main-wrapper">
        <?php mostrarAlerta(); ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const userMenu = document.getElementById('userMenu');
        const userMenuDropdown = document.getElementById('userMenuDropdown');
        if (userMenu && userMenuDropdown) {
            userMenu.addEventListener('click', function(e) {
                e.stopPropagation();
                e.preventDefault();
                userMenuDropdown.classList.toggle('show');
            });
            document.addEventListener('click', function(e) {
                if (!userMenu.contains(e.target) && !userMenuDropdown.contains(e.target)) {
                    userMenuDropdown.classList.remove('show');
                }
            });
        }

        // Marcar item ativo na navbar
        var currentPage = window.location.pathname.split('/').pop();
        document.querySelectorAll('.nav-tab-item').forEach(function(item) {
            var href = item.getAttribute('href');
            if (href && href === currentPage) {
                item.classList.add('active');
            }
        });

        // Tooltips customizados (desktop)
        const tooltip = document.createElement('div');
        tooltip.className = 'nav-tooltip';
        document.body.appendChild(tooltip);
        document.querySelectorAll('.nav-tab-item[data-tooltip]').forEach(function(item) {
            item.addEventListener('mouseenter', function(e) {
                const rect = item.getBoundingClientRect();
                tooltip.textContent = item.dataset.tooltip;
                tooltip.style.left = (rect.left + rect.width/2) + 'px';
                tooltip.style.top  = (rect.bottom + 8) + 'px';
                tooltip.style.transform = 'translateX(-50%)';
                tooltip.classList.add('show');
            });
            item.addEventListener('mouseleave', function() {
                tooltip.classList.remove('show');
            });
        });
    });
    </script>

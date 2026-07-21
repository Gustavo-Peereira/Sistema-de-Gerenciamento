<?php
require_once __DIR__ . '/../../../config/paths.php';

$current_page = $_GET['page'] ?? 'dashboard';
$ps_page_titles = [
    'dashboard' => 'Dashboard',
    'usuarios' => 'Usuários',
    'usuarios_novo' => 'Novo usuário',
    'usuarios_editar' => 'Editar usuário',
    'equipe' => 'Equipe pastoral',
    'equipe_pastoral' => 'Equipe pastoral',
    'equipe_pastoral_novo' => 'Nova equipe',
    'equipe_pastoral_editar' => 'Editar equipe',
    'editar_membro' => 'Editar membro',
    'estoque' => 'Estoque',
    'calendario' => 'Calendário',
    'relatorios' => 'Relatórios',
    'cadastro_equipe' => 'Cadastro de equipe',
];
$ps_topbar_title = $ps_page_titles[$current_page] ?? 'Pastoral Social';

$ps_theme_v = (int) @filemtime(__DIR__ . '/../assets/css/ps-theme.css');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($ps_topbar_title); ?> — Pastoral Social</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/ps-theme.css?v=<?php echo $ps_theme_v; ?>">
</head>
<body class="ps-body">
<div class="ps-app">
    <div class="ps-sidebar-backdrop" id="ps-sidebar-backdrop" aria-hidden="true"></div>

    <aside class="ps-sidebar" id="ps-sidebar" aria-label="Menu principal">
        <div class="ps-sidebar__brand">
            <a href="index.php?page=dashboard" class="ps-sidebar__logo">
                <span class="ps-sidebar__icon" aria-hidden="true"><i class="bi bi-heart-fill"></i></span>
                <span>
                    <span class="ps-sidebar__title">Pastoral Social</span> <br>
                    <span class="ps-sidebar__subtitle">Gestão paroquial</span>
                </span>
            </a>
        </div>
        <div class="ps-sidebar__user">
            <span>Conectado como</span>
            <strong><?php echo htmlspecialchars($_SESSION['nome_completo'] ?? 'Usuário'); ?></strong>
        </div>

        <nav class="ps-nav">
            <div class="ps-nav__label">Principal</div>
            <a class="ps-nav__link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>" href="index.php?page=dashboard">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>

            <div class="ps-nav__label">Cadastro</div>
            <a class="ps-nav__link <?php echo $current_page === 'usuarios' ? 'active' : ''; ?>" href="index.php?page=usuarios">
                <i class="bi bi-people-fill"></i> Pessoas
            </a>
            <a class="ps-nav__link <?php echo in_array($current_page, ['equipe', 'equipe_pastoral', 'cadastro_equipe'], true) ? 'active' : ''; ?>" href="index.php?page=equipe">
                <i class="bi bi-person-badge-fill"></i> Equipe pastoral
            </a>

            <div class="ps-nav__label">Operação</div>
            <a class="ps-nav__link <?php echo $current_page === 'estoque' ? 'active' : ''; ?>" href="index.php?page=estoque">
                <i class="bi bi-box-seam-fill"></i> Estoque
            </a>
            <a class="ps-nav__link <?php echo $current_page === 'calendario' ? 'active' : ''; ?>" href="index.php?page=calendario">
                <i class="bi bi-calendar-event-fill"></i> Calendário
            </a>

            <div class="ps-nav__label">Relatórios</div>
            <a class="ps-nav__link <?php echo $current_page === 'relatorios' ? 'active' : ''; ?>" href="index.php?page=relatorios">
                <i class="bi bi-file-earmark-bar-graph-fill"></i> Relatórios
            </a>
        </nav>

        <div class="ps-sidebar__footer">
            <a class="ps-nav__link ps-nav__link--system" href="logout.php">
                <i class="bi bi-arrow-left-circle"></i> Voltar ao sistema
            </a>
        </div>
    </aside>

    <div class="ps-main">
        <header class="ps-topbar">
            <button type="button" class="ps-topbar__toggle" id="ps-sidebar-toggle" aria-label="Abrir menu">
                <i class="bi bi-list"></i>
            </button>
    
        </header>
        <main class="ps-content">

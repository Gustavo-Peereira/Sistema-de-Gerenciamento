<?php
require_once __DIR__ . '/../../../config/paths.php';

if (!function_exists('obras_assets_prefix')) {
    function obras_assets_prefix(): string
    {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        return (strpos($script, '/pages/') !== false) ? '../' : '';
    }
}

if (!function_exists('obras_web_base')) {
    function obras_web_base(): string
    {
        static $base = null;
        if ($base !== null) {
            return $base;
        }
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        if (preg_match('#/pages/#', $script)) {
            $base = preg_replace('#/pages/[^/]+$#', '', $script);
        } else {
            $base = preg_replace('#/index\.php$#', '', $script);
            if ($base === $script) {
                $base = rtrim($script, '/');
            }
        }
        return $base;
    }
}

$ob_assets = obras_assets_prefix();
$ob_base = obras_web_base();
$ob_current_page = $ob_current_page ?? ($_GET['page'] ?? 'dashboard');
$ob_page_titles = [
    'dashboard' => 'Dashboard',
    'relatorios' => 'Relatórios',
    'analytics' => 'Analytics BI',
    'usuarios' => 'Usuários',
    'usuarios_novo' => 'Novo usuário',
    'usuarios_editar' => 'Editar usuário',
    'cadastro_obra' => 'Nova obra',
    'editar_obra' => 'Editar obra',
    'visualizar_obra' => 'Detalhes da obra',
];
$ob_topbar_title = $ob_page_title ?? ($ob_page_titles[$ob_current_page] ?? 'Sistema de Obras');

$ob_theme_v = (int) @filemtime(__DIR__ . '/../assets/css/obras-theme.css');
$ob_dash_v = (int) @filemtime(__DIR__ . '/../assets/css/obras-dashboard.css');
$ob_is_dashboard = ($ob_current_page === 'dashboard');
$ob_is_analytics = ($ob_current_page === 'analytics');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($ob_topbar_title); ?> — Sistema de Obras</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $ob_assets; ?>assets/css/obras-theme.css?v=<?php echo $ob_theme_v; ?>">
    <?php if ($ob_is_dashboard): ?>
    <link rel="stylesheet" href="<?php echo $ob_assets; ?>assets/css/obras-dashboard.css?v=<?php echo $ob_dash_v; ?>">
    <?php endif; ?>
    <?php if ($ob_is_analytics): ?>
    <link rel="stylesheet" href="<?php echo $ob_assets; ?>assets/css/obras-analytics.css?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/css/obras-analytics.css'); ?>">
    <?php endif; ?>
    <?php if (!empty($ob_extra_head)): echo $ob_extra_head; endif; ?>
</head>
<body class="ob-body">
<div class="ob-app">
    <div class="ob-sidebar-backdrop" id="ob-sidebar-backdrop" aria-hidden="true"></div>

    <aside class="ob-sidebar" id="ob-sidebar" aria-label="Menu principal">
        <div class="ob-sidebar__brand">
            <a href="<?php echo htmlspecialchars($ob_base); ?>/index.php?page=dashboard" class="ob-sidebar__logo">
                <span class="ob-sidebar__icon" aria-hidden="true"><i class="bi bi-building-gear"></i></span>
                <span>
                    <span class="ob-sidebar__title">Sistema de Obras</span>
                    <span class="ob-sidebar__subtitle">Paróquia São Pedro</span>
                </span>
            </a>
        </div>
        <div class="ob-sidebar__user">
            <span>Conectado como</span>
            <strong><?php echo htmlspecialchars($_SESSION['nome_completo'] ?? $_SESSION['username'] ?? 'Usuário'); ?></strong>
        </div>

        <nav class="ob-nav">
            <div class="ob-nav__label">Principal</div>
            <a class="ob-nav__link <?php echo $ob_current_page === 'dashboard' ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($ob_base); ?>/index.php?page=dashboard">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>

            <div class="ob-nav__label">Operação</div>
            <a class="ob-nav__link <?php echo in_array($ob_current_page, ['cadastro_obra'], true) ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($ob_base); ?>/pages/cadastro_obra.php">
                <i class="bi bi-plus-circle-fill"></i> Nova obra
            </a>
            <a class="ob-nav__link <?php echo $ob_current_page === 'relatorios' ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($ob_base); ?>/index.php?page=relatorios">
                <i class="bi bi-file-earmark-bar-graph-fill"></i> Relatórios
            </a>
            <a class="ob-nav__link <?php echo $ob_current_page === 'analytics' ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($ob_base); ?>/index.php?page=analytics">
                <i class="bi bi-graph-up-arrow"></i> Analytics BI
            </a>

            <div class="ob-nav__label">Administração</div>
            <a class="ob-nav__link <?php echo in_array($ob_current_page, ['usuarios', 'usuarios_novo', 'usuarios_editar'], true) ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($ob_base); ?>/index.php?page=usuarios">
                <i class="bi bi-people-fill"></i> Usuários
            </a>
        </nav>

        <div class="ob-sidebar__footer">
            <a class="ob-nav__link ob-nav__link--system" href="logout.php">
                <i class="bi bi-arrow-left-circle"></i> Voltar ao sistema
            </a>
        </div>
    </aside>

    <div class="ob-main">
        <header class="ob-topbar">

        </header>
        <main class="ob-content">

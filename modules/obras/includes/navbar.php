<?php
require_once __DIR__ . '/../../../config/paths.php';

$ob_nav_base = gerencial_project_web_root() . 'modules/obras';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= htmlspecialchars($ob_nav_base, ENT_QUOTES, 'UTF-8') ?>/">Sistema de Obras</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="<?= htmlspecialchars($ob_nav_base, ENT_QUOTES, 'UTF-8') ?>/">
                        <i class="bi bi-house-door"></i> Início
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'cadastrar_obra.php' ? 'active' : ''; ?>" href="<?= htmlspecialchars($ob_nav_base, ENT_QUOTES, 'UTF-8') ?>/pages/cadastrar_obra.php">
                        <i class="bi bi-plus-circle"></i> Novo Serviço
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'relatorios.php' ? 'active' : ''; ?>" href="<?= htmlspecialchars($ob_nav_base, ENT_QUOTES, 'UTF-8') ?>/index.php?page=relatorios">
                        <i class="bi bi-file-earmark-text"></i> Relatórios
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['username'] ?? 'Usuário'); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                            <li><a class="dropdown-item" href="<?= htmlspecialchars($ob_nav_base, ENT_QUOTES, 'UTF-8') ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Sair</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars(gerencial_unified_login_href('obras'), ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-box-arrow-in-right"></i> Entrar
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

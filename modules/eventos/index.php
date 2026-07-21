<?php
session_start();
require_once __DIR__ . '/../../config/paths.php';
require_once '../../config/database.php';

if (
    !isset($_SESSION['module_logged_in']) ||
    $_SESSION['module_logged_in'] !== true ||
    $_SESSION['module_access'] !== 'eventos'
) {
    header('Location: ' . gerencial_module_login_href('eventos'));
    exit;
}

$username = $_SESSION['module_username'] ?? 'Usuário';
$module_name = 'Eventos';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($module_name); ?> — Gestão Paroquial</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <link rel="stylesheet" href="../../assets/css/module.css">
    <link rel="stylesheet" href="../membros/assets/css/calendario_eventos.css">
    <link rel="stylesheet" href="assets/css/eventos_modal.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="module-container">
        <header class="module-header">
            <div class="header-content">
                <div class="module-info">
                    <h1><i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars($module_name); ?></h1>
                    <p>Calendário dos eventos da paróquia. Os dados são os mesmos do módulo Membros.</p>
                </div>
                <div class="user-info">
                    <span>Olá, <?php echo htmlspecialchars($username); ?></span>
                    <a href="../../auth/module_logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Sair
                    </a>
                </div>
            </div>
        </header>

        <main class="module-main" style="padding: 1rem 1.5rem;">
            <div class="section-header" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1rem;">
                <h2><i class="fas fa-calendar-week"></i> Agenda paroquial</h2>
                <div class="section-actions" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                    <button type="button" id="btn-novo-evento-eventos" class="btn btn-primary" style="display:none">
                        <i class="fas fa-plus"></i> Novo evento geral
                    </button>
                    <a href="../../dashboard.html" class="btn btn-secondary">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                </div>
            </div>

            <div class="events-calendar" id="calendario-eventos">
                <div class="loading-card">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Carregando eventos...</p>
                </div>
            </div>
        </main>
    </div>

    <div id="modal-container"></div>

    <script src="assets/js/eventos.js?v=<?php echo time(); ?>"></script>
</body>
</html>

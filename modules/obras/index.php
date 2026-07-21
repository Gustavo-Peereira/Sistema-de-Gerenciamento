<?php
require_once __DIR__ . '/../../config/session_start_safe.php';
gerencial_session_start();
require_once 'config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

if (!isset($_SESSION['user_id'])) {
    gerencial_redirecionar_login_modulo('obras');
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$allowed_pages = ['dashboard', 'usuarios', 'usuarios_novo', 'usuarios_editar', 'relatorios', 'obras', 'cadastro_obra', 'lista_obras', 'detalhes_obra', 'analytics'];

if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard';
}

require_once 'includes/db_connection.php';
require_once 'includes/auth_check.php';

$ob_current_page = $page;
include 'includes/header.php';

if (file_exists("pages/{$page}.php")) {
    include "pages/{$page}.php";
} else {
    echo '<div class="alert alert-danger">Página não encontrada.</div>';
}

include 'includes/footer.php';

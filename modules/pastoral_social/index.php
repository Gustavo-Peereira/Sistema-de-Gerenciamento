<?php
require_once __DIR__ . '/../../config/session_start_safe.php';
gerencial_session_start();
require_once 'config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

if (!isset($_SESSION['user_id'])) {
    gerencial_redirecionar_login_modulo('pastoral-social');
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$allowed_pages = ['dashboard', 'usuarios', 'usuarios_novo', 'usuarios_editar', 'excluir_usuario', 'relatorios', 'estoque', 'equipe', 'editar_membro', 'calendario', 'equipe_pastoral', 'equipe_pastoral_novo', 'equipe_pastoral_editar', 'excluir_membro'];

if (!in_array($page, $allowed_pages, true)) {
    $page = 'dashboard';
}

include 'includes/header.php';
include "pages/{$page}.php";
include 'includes/footer.php';

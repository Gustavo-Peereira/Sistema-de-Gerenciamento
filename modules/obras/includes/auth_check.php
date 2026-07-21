<?php
require_once __DIR__ . '/../../../config/session_start_safe.php';
gerencial_session_start();
require_once __DIR__ . '/auth_guard.php';

if (!isset($_SESSION['user_id'])) {
    gerencial_redirecionar_login_modulo('obras');
}

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 3600)) {
    unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['nome_completo'], $_SESSION['tipo_acesso']);
    gerencial_redirecionar_login_modulo('obras');
}

$_SESSION['last_activity'] = time();

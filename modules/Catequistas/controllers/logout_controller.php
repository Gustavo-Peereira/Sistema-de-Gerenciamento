<?php
/**
 * Controlador de Logout
 */
require_once __DIR__ . '/../../../config/session_start_safe.php';
gerencial_session_start();

$_SESSION = [];
session_destroy();

if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

require_once __DIR__ . '/../../../config/paths.php';
header('Location: ' . gerencial_dashboard_href());
exit();

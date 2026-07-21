<?php
require_once __DIR__ . '/../../config/session_start_safe.php';
gerencial_session_start();

$_SESSION = [];

if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, gerencial_session_cookie_path());
}

session_destroy();

require_once __DIR__ . '/../../config/paths.php';
header('Location: ' . gerencial_dashboard_href());
exit();

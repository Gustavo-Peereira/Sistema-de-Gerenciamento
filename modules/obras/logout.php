<?php
require_once __DIR__ . '/../../config/session_start_safe.php';
gerencial_session_start();

$_SESSION = [];
session_destroy();

require_once __DIR__ . '/../../config/paths.php';
header('Location: ' . gerencial_dashboard_href());
exit;

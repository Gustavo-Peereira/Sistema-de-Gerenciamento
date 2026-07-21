<?php
/**
 * Conexão do módulo Obras com o mesmo banco do Gerencial Paroq (config/database_connection.php + .env).
 */
try {
    require_once __DIR__ . '/../../../config/database_connection.php';

    $pdo = getConnection();
    $conn = $pdo;
} catch (Throwable $e) {
    error_log('[obras] Erro de conexão: ' . $e->getMessage());
    if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Erro de conexão com o banco de dados']);
        exit;
    }
    die('Erro de conexão: ' . $e->getMessage());
}

<?php
/**
 * Conexão do módulo Pastoral Social com o mesmo banco do Gerencial Paroq.
 *
 * Tabelas no banco usam o prefixo ps_ (ex.: ps_users, ps_system_users).
 * Ajuste PASTORAL_SOCIAL_TABLE_PREFIX se o prefixo mudar.
 */
if (!defined('PASTORAL_SOCIAL_TABLE_PREFIX')) {
    define('PASTORAL_SOCIAL_TABLE_PREFIX', 'ps_');
}

if (!function_exists('ps_tbl')) {
    /**
     * Nome completo da tabela do módulo (ex.: pastoral users -> ps_users).
     */
    function ps_tbl(string $baseName): string
    {
        return PASTORAL_SOCIAL_TABLE_PREFIX . $baseName;
    }
}

try {
    require_once __DIR__ . '/../../../config/database_connection.php';

    $pdo = getConnection();

    $eventosTable = ps_tbl('eventos');
    $hasEventos = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($eventosTable));
    if ($hasEventos && $hasEventos->rowCount() > 0) {
        $stmt = $pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '``', $eventosTable) . "` LIKE 'status'");
        if ($stmt->rowCount() === 0) {
            $pdo->exec("ALTER TABLE `{$eventosTable}` ADD COLUMN status ENUM('pendente', 'realizado', 'cancelado') DEFAULT 'pendente'");
        } else {
            $pdo->exec("ALTER TABLE `{$eventosTable}` MODIFY COLUMN status ENUM('pendente', 'realizado', 'cancelado') DEFAULT 'pendente'");
        }
    }
} catch (Exception $e) {
    error_log('[pastoral_social] Erro de conexão: ' . $e->getMessage());
    if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Erro de conexão com o banco de dados']);
        exit;
    }
    die('Erro de conexão: ' . $e->getMessage());
}

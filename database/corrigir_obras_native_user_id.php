<?php
declare(strict_types=1);

/**
 * Corrige user_modulos Obras com native_user_id=0 (legado invalido) e re-sincroniza espelho nativo.
 * Uso: php database/corrigir_obras_native_user_id.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

function fix6b_log(string $msg): void
{
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro de conexao: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if (!unified_table_exists($pdo, 'obras_system_users')) {
    fix6b_log('Tabela obras_system_users ausente — execute run_migracao_obras_schema.php primeiro.');
    exit(1);
}

$zeroed = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = 'obras' AND native_user_id = 0")->fetchColumn();
if ($zeroed > 0) {
    $pdo->exec("UPDATE user_modulos SET native_user_id = NULL WHERE module_slug = 'obras' AND native_user_id = 0");
    fix6b_log("Corrigidos {$zeroed} registro(s) com native_user_id=0 -> NULL.");
}

$rows = $pdo->query("
    SELECT um.user_id, u.email
    FROM user_modulos um
    INNER JOIN users u ON u.id = um.user_id
    WHERE um.module_slug = 'obras' AND um.is_active = 1
      AND (um.native_user_id IS NULL OR um.native_user_id <= 0)
")->fetchAll(PDO::FETCH_ASSOC) ?: [];

foreach ($rows as $row) {
    $userId = (int) $row['user_id'];
    try {
        unified_sync_module_native($pdo, $userId, 'obras');
        fix6b_log('Sync OK: ' . $row['email']);
    } catch (Throwable $e) {
        fix6b_log('Sync falhou (' . $row['email'] . '): ' . $e->getMessage());
    }
}

fix6b_log('Concluido. Rode: php database/revisar_migracao_unificar_logins_fase6b_obras.php');

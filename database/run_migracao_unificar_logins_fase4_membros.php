<?php
declare(strict_types=1);

/**
 * DDL Fase 4 — Membros em user_modulos.
 * Uso: php database/run_migracao_unificar_logins_fase4_membros.php
 */

require_once __DIR__ . '/../config/database_connection.php';

function mig4_log(string $msg, bool $err = false): void
{
    echo ($err ? '[ERR] ' : '[OK] ') . $msg . PHP_EOL;
}

function mig4_enum_has_value(PDO $pdo, string $table, string $column, string $value): bool
{
    $st = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $st->execute([$table, $column]);
    $type = (string) $st->fetchColumn();

    return stripos($type, "'" . $value . "'") !== false;
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    mig4_log('Conexao: ' . $e->getMessage(), true);
    exit(1);
}

$st = $pdo->query("SHOW TABLES LIKE 'user_modulos'");
if (!$st->fetch()) {
    mig4_log('Tabela user_modulos ausente. Execute a migracao Fase 1 primeiro.', true);
    exit(1);
}

$errors = 0;

try {
    if (!mig4_enum_has_value($pdo, 'user_modulos', 'module_slug', 'membros')) {
        $pdo->exec("ALTER TABLE `user_modulos`
            MODIFY COLUMN `module_slug` ENUM('cafe','loja','bazar','ctq','secretaria','membros') NOT NULL");
        mig4_log('ENUM module_slug estendido com membros.');
    } else {
        mig4_log('ENUM module_slug ja inclui membros.');
    }
} catch (Throwable $e) {
    mig4_log('module_slug: ' . $e->getMessage(), true);
    $errors++;
}

exit($errors > 0 ? 1 : 0);

<?php
declare(strict_types=1);

/**
 * DDL Fase 2 — CTQ em user_modulos.
 * Uso: php database/run_migracao_unificar_logins_fase2_ctq.php
 */

require_once __DIR__ . '/../config/database_connection.php';

function mig2_log(string $msg, bool $err = false): void
{
    echo ($err ? '[ERR] ' : '[OK] ') . $msg . PHP_EOL;
}

function mig2_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);

    return ((int) $st->fetchColumn()) > 0;
}

function mig2_enum_has_value(PDO $pdo, string $table, string $column, string $value): bool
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
    mig2_log('Conexao: ' . $e->getMessage(), true);
    exit(1);
}

if (!mig2_column_exists($pdo, 'user_modulos', 'module_slug')) {
    mig2_log('Tabela user_modulos ausente. Execute a migracao Fase 1 primeiro.', true);
    exit(1);
}

$errors = 0;

try {
    if (!mig2_enum_has_value($pdo, 'user_modulos', 'module_slug', 'ctq')) {
        $pdo->exec("ALTER TABLE `user_modulos`
            MODIFY COLUMN `module_slug` ENUM('cafe','loja','bazar','ctq') NOT NULL");
        mig2_log('ENUM module_slug estendido com ctq.');
    } else {
        mig2_log('ENUM module_slug ja inclui ctq.');
    }
} catch (Throwable $e) {
    mig2_log('module_slug: ' . $e->getMessage(), true);
    $errors++;
}

try {
    if (!mig2_column_exists($pdo, 'user_modulos', 'extra_json')) {
        $pdo->exec("ALTER TABLE `user_modulos`
            ADD COLUMN `extra_json` JSON NULL COMMENT 'Config por modulo' AFTER `native_user_id`");
        mig2_log('Coluna extra_json criada.');
    } else {
        mig2_log('Coluna extra_json ja existe.');
    }
} catch (Throwable $e) {
    mig2_log('extra_json: ' . $e->getMessage(), true);
    $errors++;
}

exit($errors > 0 ? 1 : 0);

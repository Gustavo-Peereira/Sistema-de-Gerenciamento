<?php
declare(strict_types=1);

/**
 * DDL Fase 6b — Obras em user_modulos.
 * Uso: php database/run_migracao_unificar_logins_fase6b_obras.php
 */

require_once __DIR__ . '/../config/database_connection.php';

function mig6b_log(string $msg, bool $err = false): void
{
    echo ($err ? '[ERR] ' : '[OK] ') . $msg . PHP_EOL;
}

function mig6b_enum_has_value(PDO $pdo, string $value): bool
{
    $st = $pdo->query("SHOW COLUMNS FROM user_modulos WHERE Field = 'module_slug'");
    $col = $st->fetch(PDO::FETCH_ASSOC);

    return stripos((string) ($col['Type'] ?? ''), "'" . $value . "'") !== false;
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    mig6b_log('Conexao: ' . $e->getMessage(), true);
    exit(1);
}

$errors = 0;
$target = "ENUM('cafe','loja','bazar','ctq','secretaria','membros','eventos','sistema','pastoral_social','obras')";

try {
    if (!mig6b_enum_has_value($pdo, 'obras')) {
        $pdo->exec("ALTER TABLE `user_modulos` MODIFY COLUMN `module_slug` {$target} NOT NULL");
        mig6b_log('ENUM module_slug estendido com obras.');
    } else {
        mig6b_log('ENUM module_slug ja inclui obras.');
    }
} catch (Throwable $e) {
    mig6b_log('module_slug: ' . $e->getMessage(), true);
    $errors++;
}

exit($errors > 0 ? 1 : 0);

<?php
declare(strict_types=1);

/**
 * DDL Fase 6a — Pastoral Social em user_modulos.
 * Uso: php database/run_migracao_unificar_logins_fase6a_pastoral.php
 */

require_once __DIR__ . '/../config/database_connection.php';

function mig6a_log(string $msg, bool $err = false): void
{
    echo ($err ? '[ERR] ' : '[OK] ') . $msg . PHP_EOL;
}

function mig6a_enum_has_value(PDO $pdo, string $value): bool
{
    $st = $pdo->query("SHOW COLUMNS FROM user_modulos WHERE Field = 'module_slug'");
    $col = $st->fetch(PDO::FETCH_ASSOC);

    return stripos((string) ($col['Type'] ?? ''), "'" . $value . "'") !== false;
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    mig6a_log('Conexao: ' . $e->getMessage(), true);
    exit(1);
}

if (!mig6a_enum_has_value($pdo, 'cafe')) {
    mig6a_log('Tabela user_modulos ausente ou invalida.', true);
    exit(1);
}

$errors = 0;
$target = "ENUM('cafe','loja','bazar','ctq','secretaria','membros','eventos','sistema','pastoral_social')";

try {
    if (!mig6a_enum_has_value($pdo, 'pastoral_social')) {
        $pdo->exec("ALTER TABLE `user_modulos` MODIFY COLUMN `module_slug` {$target} NOT NULL");
        mig6a_log('ENUM module_slug estendido com pastoral_social.');
    } else {
        mig6a_log('ENUM module_slug ja inclui pastoral_social.');
    }
} catch (Throwable $e) {
    mig6a_log('module_slug: ' . $e->getMessage(), true);
    $errors++;
}

exit($errors > 0 ? 1 : 0);

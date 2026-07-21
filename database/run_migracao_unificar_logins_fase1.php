<?php
declare(strict_types=1);

/**
 * Executa a migracao DDL da Fase 1 (login unificado).
 * Usa checagens em PHP — evita PREPARE/EXECUTE que falham no PDO (erro 2014).
 *
 * Uso: php database/run_migracao_unificar_logins_fase1.php
 */

require_once __DIR__ . '/../config/database_connection.php';

function mig_log(string $msg, bool $isError = false): void
{
    $prefix = $isError ? 'ERR' : 'OK';
    echo "[{$prefix}] {$msg}" . PHP_EOL;
}

function mig_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    $count = (int) $st->fetchColumn();
    $st->closeCursor();

    return $count > 0;
}

function mig_index_exists(PDO $pdo, string $table, string $indexName): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $st->execute([$table, $indexName]);
    $count = (int) $st->fetchColumn();
    $st->closeCursor();

    return $count > 0;
}

function mig_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    $count = (int) $st->fetchColumn();
    $st->closeCursor();

    return $count > 0;
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    mig_log('Conexao: ' . $e->getMessage(), true);
    exit(1);
}

$errors = 0;

try {
    if (!mig_column_exists($pdo, 'users', 'membro_id')) {
        $pdo->exec(
            "ALTER TABLE `users`
             ADD COLUMN `membro_id` VARCHAR(36) DEFAULT NULL
             COMMENT 'UUID membros_membros' AFTER `email`"
        );
        mig_log('Coluna users.membro_id criada.');
    } else {
        mig_log('Coluna users.membro_id ja existe — pulando.');
    }
} catch (Throwable $e) {
    mig_log('users.membro_id: ' . $e->getMessage(), true);
    $errors++;
}

try {
    if (!mig_index_exists($pdo, 'users', 'uk_users_email')) {
        $pdo->exec('ALTER TABLE `users` ADD UNIQUE KEY `uk_users_email` (`email`)');
        mig_log('Indice uk_users_email criado.');
    } else {
        mig_log('Indice uk_users_email ja existe — pulando.');
    }
} catch (Throwable $e) {
    mig_log('uk_users_email: ' . $e->getMessage(), true);
    $errors++;
}

try {
    if (!mig_table_exists($pdo, 'user_modulos')) {
        $pdo->exec("
            CREATE TABLE `user_modulos` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `user_id` INT NOT NULL,
              `module_slug` ENUM('cafe','loja','bazar') NOT NULL,
              `grupo_id` INT NULL COMMENT 'FK logica cafe_grupos / loja_grupos / bazar_grupos',
              `native_user_id` INT NULL COMMENT 'ID legado em {mod}_usuarios',
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uk_user_modulo` (`user_id`, `module_slug`),
              KEY `idx_user_modulos_modulo_ativo` (`module_slug`, `is_active`),
              KEY `idx_user_modulos_user` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            COMMENT='Vinculos de modulo por conta unificada (users)'
        ");
        mig_log('Tabela user_modulos criada.');
    } else {
        mig_log('Tabela user_modulos ja existe — pulando.');
    }
} catch (Throwable $e) {
    mig_log('user_modulos: ' . $e->getMessage(), true);
    $errors++;
}

if ($errors > 0) {
    mig_log("Migracao concluida com {$errors} erro(s). Revise as mensagens acima.", true);
    exit(1);
}

mig_log('Migracao DDL concluida com sucesso.');
exit(0);

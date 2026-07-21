<?php
declare(strict_types=1);

/**
 * Cria/atualiza tabelas do modulo Obras no banco unificado.
 * Idempotente — nao remove dados existentes.
 *
 * Uso:
 *   php database/run_migracao_obras_schema.php
 *   php database/run_migracao_obras_schema.php --sync-unificado
 *
 * Apos o schema (login unificado Fase 6b):
 *   php database/seed_unificar_logins_fase6b_obras.php
 *   php database/revisar_e_seed_admin_geral_unificado.php --admin-only --reset-password
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

const OBRAS_DEFAULT_ADMIN_USER = 'admin';
const OBRAS_DEFAULT_ADMIN_PASS = 'admin123';
const OBRAS_DEFAULT_ADMIN_NAME = 'Administrador Obras';

$syncUnificado = in_array('--sync-unificado', array_slice($argv ?? [], 1), true);

function obras_schema_log(string $msg, bool $err = false): void
{
    echo ($err ? '[ERR] ' : '[OK] ') . $msg . PHP_EOL;
}

/** @return list<string> */
function obras_schema_statements(): array
{
    return [
        "CREATE TABLE IF NOT EXISTS `obras_system_users` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `username` VARCHAR(50) NOT NULL,
            `password` VARCHAR(255) NOT NULL,
            `nome_completo` VARCHAR(255) NOT NULL,
            `tipo_acesso` ENUM('Administrador','Operador') NOT NULL,
            `ativo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_obras_system_users_username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `obras_users` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `nome` VARCHAR(255) NOT NULL,
            `cpf` VARCHAR(14) DEFAULT NULL,
            `data_nascimento` DATE DEFAULT NULL,
            `data_cadastro` DATE NOT NULL,
            `endereco` VARCHAR(255) DEFAULT NULL,
            `bairro` VARCHAR(100) DEFAULT NULL,
            `cidade` VARCHAR(100) DEFAULT NULL,
            `estado` VARCHAR(2) DEFAULT NULL,
            `cep` VARCHAR(10) DEFAULT NULL,
            `telefone` VARCHAR(20) DEFAULT NULL,
            `email` VARCHAR(255) DEFAULT NULL,
            `visitado_por` VARCHAR(100) DEFAULT NULL,
            `qtd_moram_casa` INT DEFAULT NULL,
            `paga_aluguel` ENUM('Sim','Não') DEFAULT NULL,
            `paroquia` VARCHAR(100) DEFAULT NULL,
            `situacao` ENUM('Ativo','Inativo','Aguardando Documentação','Outros') NOT NULL DEFAULT 'Ativo',
            `observacoes` TEXT DEFAULT NULL,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_obras_users_cpf` (`cpf`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `obras_servicos` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `descricao` TEXT NOT NULL,
            `responsavel` VARCHAR(255) NOT NULL,
            `responsavel_autorizacao` VARCHAR(255) DEFAULT NULL,
            `adiantamento_1` DECIMAL(10,2) DEFAULT NULL,
            `data_adiant_1` DATE DEFAULT NULL,
            `adiantamento_2` DECIMAL(10,2) DEFAULT NULL,
            `data_adiant_2` DATE DEFAULT NULL,
            `adiantamento_3` DECIMAL(10,2) DEFAULT NULL,
            `data_adiant_3` DATE DEFAULT NULL,
            `valor_antecipado` DECIMAL(10,2) DEFAULT NULL,
            `total` DECIMAL(10,2) DEFAULT NULL,
            `falta_pagar` DECIMAL(10,2) DEFAULT NULL,
            `status` ENUM('Em Andamento','Concluído','Pendente','Cancelado') NOT NULL,
            `previsao_entrega` DATE DEFAULT NULL,
            `data_ordem_servico` DATE DEFAULT NULL,
            `data_previsao_entrega` DATE DEFAULT NULL,
            `data_entrega_final` DATE DEFAULT NULL,
            `observacoes` TEXT DEFAULT NULL,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `obras_servicos_arquivos` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `servico_id` INT DEFAULT NULL,
            `tipo` ENUM('comprovante_pagamento','nota_fiscal','ordem_servico') DEFAULT NULL,
            `nome_arquivo` VARCHAR(255) DEFAULT NULL,
            `caminho_arquivo` VARCHAR(255) DEFAULT NULL,
            `data_upload` DATETIME DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_obras_servicos_arquivos_servico` (`servico_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `obras_obras` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `descricao` VARCHAR(255) NOT NULL,
            `responsavel_tecnico` VARCHAR(100) NOT NULL,
            `status` ENUM('Em Andamento','Concluída','Pendente','Cancelada') NOT NULL DEFAULT 'Pendente',
            `total` DECIMAL(10,2) DEFAULT NULL,
            `valor_adiantado` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `data_ordem_servico` DATE DEFAULT NULL,
            `data_conclusao` DATE DEFAULT NULL,
            `previsao_entrega` DATE DEFAULT NULL,
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
}

function obras_schema_seed_default_admin(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM obras_system_users')->fetchColumn();
    if ($count > 0) {
        obras_schema_log('obras_system_users ja possui registros — admin padrao nao inserido.');
        return;
    }

    $hash = password_hash(OBRAS_DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT);
    $pdo->prepare('
        INSERT INTO obras_system_users (username, password, nome_completo, tipo_acesso, ativo)
        VALUES (?, ?, ?, ?, 1)
    ')->execute([OBRAS_DEFAULT_ADMIN_USER, $hash, OBRAS_DEFAULT_ADMIN_NAME, 'Administrador']);

    obras_schema_log('Admin padrao criado: usuario "' . OBRAS_DEFAULT_ADMIN_USER . '" / senha "' . OBRAS_DEFAULT_ADMIN_PASS . '".');
}

function obras_schema_sync_admin_geral(PDO $pdo): void
{
    if (!unified_is_enabled($pdo)) {
        obras_schema_log('user_modulos ausente — sync unificado ignorado.', true);
        return;
    }

    $email = 'admin_geral@gerencial.com';
    $st = $pdo->prepare('SELECT id FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $st->execute([$email]);
    $userId = (int) ($st->fetchColumn() ?: 0);
    if ($userId <= 0) {
        obras_schema_log('Conta admin_geral@gerencial.com nao encontrada — execute revisar_e_seed_admin_geral_unificado.php primeiro.', true);
        return;
    }

    $chk = $pdo->prepare('SELECT 1 FROM user_modulos WHERE user_id = ? AND module_slug = ? AND is_active = 1 LIMIT 1');
    $chk->execute([$userId, 'obras']);
    if (!$chk->fetchColumn()) {
        obras_schema_log('Admin geral sem modulo obras em user_modulos — execute seed Fase 6b.', true);
        return;
    }

    try {
        unified_sync_module_native($pdo, $userId, 'obras');
        obras_schema_log('Espelho nativo Obras sincronizado para admin_geral@gerencial.com.');
    } catch (Throwable $e) {
        obras_schema_log('Sync unificado Obras: ' . $e->getMessage(), true);
    }
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    obras_schema_log('Conexao: ' . $e->getMessage(), true);
    exit(1);
}

$errors = 0;

echo PHP_EOL . '=== Schema modulo Obras ===' . PHP_EOL;

foreach (obras_schema_statements() as $i => $sql) {
    try {
        $pdo->exec($sql);
        obras_schema_log('Statement ' . ($i + 1) . ' executado.');
    } catch (Throwable $e) {
        obras_schema_log('Statement ' . ($i + 1) . ': ' . $e->getMessage(), true);
        $errors++;
    }
}

$required = [
    'obras_system_users',
    'obras_users',
    'obras_servicos',
    'obras_servicos_arquivos',
    'obras_obras',
];

foreach ($required as $table) {
    if (unified_table_exists($pdo, $table)) {
        obras_schema_log("Tabela {$table} OK.");
    } else {
        obras_schema_log("Tabela {$table} ausente.", true);
        $errors++;
    }
}

if ($errors === 0) {
    try {
        obras_schema_seed_default_admin($pdo);
    } catch (Throwable $e) {
        obras_schema_log('Seed admin: ' . $e->getMessage(), true);
        $errors++;
    }
}

if ($syncUnificado && $errors === 0) {
    echo PHP_EOL . '--- Sync login unificado ---' . PHP_EOL;
    obras_schema_sync_admin_geral($pdo);
}

echo PHP_EOL . 'Proximos passos (login unificado):' . PHP_EOL;
echo '  php database/seed_unificar_logins_fase6b_obras.php' . PHP_EOL;
echo '  php database/revisar_e_seed_admin_geral_unificado.php --admin-only --reset-password' . PHP_EOL;
echo '  php database/revisar_migracao_unificar_logins_fase6b_obras.php' . PHP_EOL;

exit($errors > 0 ? 1 : 0);

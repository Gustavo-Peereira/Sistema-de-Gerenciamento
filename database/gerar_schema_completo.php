<?php
/**
 * Gera snapshot DDL do banco atual (somente leitura).
 * Uso: php database/gerar_schema_completo.php
 * Saída: database/schema_completo_gerencialparoq.sql
 */
declare(strict_types=1);

$outFile = __DIR__ . '/schema_completo_gerencialparoq.sql';

require_once dirname(__DIR__) . '/config/database_connection.php';
require_once dirname(__DIR__) . '/config/module_accounts.php';

const SCHEMA_ADMIN_EMAIL = 'admin_geral@gerencial.com';
const SCHEMA_ADMIN_PASSWORD = 'AdminGeral@2026';
const SCHEMA_ADMIN_FULL_NAME = 'Administrador Geral';
const SCHEMA_ADMIN_LOGIN_USERNAME = 'admin_geral';

/**
 * @return list<string>
 */
function schema_admin_geral_seed_lines(): array
{
    $hash = password_hash(SCHEMA_ADMIN_PASSWORD, PASSWORD_DEFAULT);
    $hashSql = str_replace("'", "''", $hash);
    $email = SCHEMA_ADMIN_EMAIL;
    $fullName = SCHEMA_ADMIN_FULL_NAME;
    $loginUser = SCHEMA_ADMIN_LOGIN_USERNAME;

    $extraCtq = str_replace("'", "''", json_encode([
        'tipo_usuario' => 'admin',
        'area_acesso' => 'geral',
        'login_usuario' => $loginUser,
    ], JSON_UNESCAPED_UNICODE));
    $extraMembros = str_replace("'", "''", json_encode([
        'papel' => 'admin',
        'login_username' => $loginUser,
    ], JSON_UNESCAPED_UNICODE));
    $extraPastoral = str_replace("'", "''", json_encode([
        'tipo_acesso' => 'Administrador',
        'login_username' => $loginUser,
    ], JSON_UNESCAPED_UNICODE));
    $extraObras = str_replace("'", "''", json_encode([
        'tipo_acesso' => 'Administrador',
        'login_username' => $loginUser,
    ], JSON_UNESCAPED_UNICODE));

    $lines = [];
    $lines[] = '';
    $lines[] = '-- =============================================================================';
    $lines[] = '-- Seed: Administrador geral (login unificado — todos os modulos)';
    $lines[] = '-- =============================================================================';
    $lines[] = '-- E-mail: ' . $email;
    $lines[] = '-- Senha:  ' . SCHEMA_ADMIN_PASSWORD;
    $lines[] = '-- Login username (CTQ/Membros/Pastoral/Obras): ' . $loginUser;
    $lines[] = '--';
    $lines[] = '-- ALTERE a senha apos o primeiro acesso em producao.';
    $lines[] = '-- Espelhos nativos (cafe_usuarios, ctq_usuarios, etc.): execute apos este script:';
    $lines[] = '--   php database/revisar_e_seed_admin_geral_unificado.php --admin-only';
    $lines[] = '';
    $lines[] = 'INSERT INTO `users` (`username`, `password`, `full_name`, `email`, `membro_id`, `module_access`, `role`, `is_active`)';
    $lines[] = "VALUES ('{$email}', '{$hashSql}', '{$fullName}', '{$email}', NULL, 'cafe', 'admin', 1)";
    $lines[] = 'ON DUPLICATE KEY UPDATE';
    $lines[] = "  `password` = VALUES(`password`),";
    $lines[] = "  `full_name` = VALUES(`full_name`),";
    $lines[] = "  `role` = 'admin',";
    $lines[] = '  `is_active` = 1;';
    $lines[] = '';
    $lines[] = "SET @admin_geral_id = (SELECT `id` FROM `users` WHERE `email` = '{$email}' LIMIT 1);";
    $lines[] = '';
    $lines[] = 'INSERT INTO `user_modulos` (`user_id`, `module_slug`, `grupo_id`, `native_user_id`, `extra_json`, `is_active`) VALUES';
    $lines[] = "  (@admin_geral_id, 'cafe', (SELECT `id` FROM `cafe_grupos` ORDER BY `id` ASC LIMIT 1), NULL, NULL, 1),";
    $lines[] = "  (@admin_geral_id, 'loja', (SELECT `id` FROM `loja_grupos` ORDER BY `id` ASC LIMIT 1), NULL, NULL, 1),";
    $lines[] = "  (@admin_geral_id, 'bazar', (SELECT `id` FROM `bazar_grupos` ORDER BY `id` ASC LIMIT 1), NULL, NULL, 1),";
    $lines[] = "  (@admin_geral_id, 'ctq', NULL, NULL, '{$extraCtq}', 1),";
    $lines[] = "  (@admin_geral_id, 'secretaria', NULL, NULL, NULL, 1),";
    $lines[] = "  (@admin_geral_id, 'membros', NULL, NULL, '{$extraMembros}', 1),";
    $lines[] = "  (@admin_geral_id, 'eventos', NULL, NULL, NULL, 1),";
    $lines[] = "  (@admin_geral_id, 'sistema', NULL, NULL, NULL, 1),";
    $lines[] = "  (@admin_geral_id, 'pastoral_social', NULL, NULL, '{$extraPastoral}', 1),";
    $lines[] = "  (@admin_geral_id, 'obras', NULL, NULL, '{$extraObras}', 1)";
    $lines[] = 'ON DUPLICATE KEY UPDATE';
    $lines[] = '  `grupo_id` = VALUES(`grupo_id`),';
    $lines[] = '  `extra_json` = VALUES(`extra_json`),';
    $lines[] = '  `is_active` = 1;';
    $lines[] = '';

    return $lines;
}

function schema_modulo_da_tabela(string $table): string
{
    static $map = [
        'users' => '00 — Núcleo / Login unificado',
        'user_modulos' => '00 — Núcleo / Login unificado',
        'access_logs' => '00 — Núcleo / Login unificado',
        'bazar_' => '01 — Bazar',
        'cafe_' => '02 — Café',
        'loja_' => '03 — Loja (São Pedro Store)',
        'ctq_' => '04 — Catequistas',
        'membros_' => '05 — Membros',
        'ps_' => '06 — Pastoral Social',
        'obras_' => '07 — Obras',
        'secretaria_' => '08 — Secretaria',
        'nf_' => '09 — Notas fiscais (legado/auxiliar)',
    ];

    foreach ($map as $prefix => $label) {
        if ($table === rtrim($prefix, '_') || strpos($table, $prefix) === 0) {
            return $label;
        }
    }

    return '99 — Outros / legado';
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, 'Falha na conexao: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$dbName = DB_NAME;

$objectsStmt = $pdo->query('SHOW FULL TABLES');
$tables = [];
$views = [];
while ($row = $objectsStmt->fetch(PDO::FETCH_NUM)) {
    $name = (string) $row[0];
    $type = (string) ($row[1] ?? '');
    if ($type === 'BASE TABLE') {
        $tables[] = $name;
    } elseif ($type === 'VIEW') {
        $views[] = $name;
    }
}

$priority = ['users' => 1, 'user_modulos' => 2, 'access_logs' => 3];
usort($tables, static function (string $a, string $b) use ($priority): int {
    $ma = schema_modulo_da_tabela($a);
    $mb = schema_modulo_da_tabela($b);
    if ($ma !== $mb) {
        return strcmp($ma, $mb);
    }
    $pa = $priority[$a] ?? 100;
    $pb = $priority[$b] ?? 100;
    if ($pa !== $pb) {
        return $pa <=> $pb;
    }

    return strcmp($a, $b);
});
sort($views, SORT_STRING);

$lines = [];
$lines[] = '-- =============================================================================';
$lines[] = '-- GerencialParoq — Schema completo do banco de dados (DDL)';
$lines[] = '-- =============================================================================';
$lines[] = '-- Gerado em: ' . date('Y-m-d H:i:s');
$lines[] = '-- Banco origem: ' . $dbName;
$lines[] = '-- Tabelas: ' . count($tables) . ' | Views: ' . count($views);
$lines[] = '--';
$lines[] = '-- CONTEUDO: apenas estrutura (CREATE TABLE/VIEW). Sem INSERT, sem senhas,';
$lines[] = '-- sem dados de producao. Seguro para versionar no Git.';
$lines[] = '--';
$lines[] = '-- COMO EXECUTAR (manual):';
$lines[] = '--   1. Faca backup completo do banco antes de qualquer alteracao.';
$lines[] = '--   2. Abra phpMyAdmin, DBeaver ou cliente MySQL da hospedagem.';
$lines[] = '--   3. Cole e execute este script em ambiente de homologacao primeiro.';
$lines[] = '--';
$lines[] = '-- ATENCAO — Banco existente:';
$lines[] = '--   Este script usa DROP TABLE IF EXISTS antes de cada CREATE.';
$lines[] = '--   Isso APAGA tabelas e dados existentes. Nao execute em producao';
$lines[] = '--   com dados sem backup e janela de manutencao.';
$lines[] = '--';
$lines[] = '-- Banco novo (instalacao limpa):';
$lines[] = '--   Apos criar o banco vazio, execute este arquivo e depois os seeds';
$lines[] = '--   (php database/seed_unificar_logins_fase*.php) conforme RUNBOOK_DEPLOY.md.';
$lines[] = '--';
$lines[] = '-- Regenerar este arquivo a partir do banco atual:';
$lines[] = '--   php database/gerar_schema_completo.php';
$lines[] = '-- =============================================================================';
$lines[] = '';
$lines[] = '-- INDICE POR MODULO';
$moduloCount = [];
foreach ($tables as $table) {
    $mod = schema_modulo_da_tabela($table);
    $moduloCount[$mod] = ($moduloCount[$mod] ?? 0) + 1;
}
foreach ($moduloCount as $mod => $count) {
    $lines[] = '--   ' . $mod . ': ' . $count . ' tabela(s)';
}
if ($views) {
    $lines[] = '--   Views: ' . count($views);
}
$lines[] = '';
$lines[] = 'SET NAMES utf8mb4;';
$lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
$lines[] = 'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";';
$lines[] = 'SET time_zone = "+00:00";';
$lines[] = '';
$lines[] = 'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $dbName) . '`';
$lines[] = "  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";
$lines[] = 'USE `' . str_replace('`', '``', $dbName) . '`;';
$lines[] = '';

$moduloAtual = '';
foreach ($tables as $table) {
    $mod = schema_modulo_da_tabela($table);
    if ($mod !== $moduloAtual) {
        $moduloAtual = $mod;
        $lines[] = '';
        $lines[] = '-- =============================================================================';
        $lines[] = '-- ' . $mod;
        $lines[] = '-- =============================================================================';
        $lines[] = '';
    }

    $safeTable = str_replace('`', '``', $table);
    $lines[] = '-- Tabela: ' . $table;
    $lines[] = 'DROP TABLE IF EXISTS `' . $safeTable . '`;';

    $createStmt = $pdo->query('SHOW CREATE TABLE `' . $safeTable . '`');
    $createRow = $createStmt->fetch(PDO::FETCH_ASSOC);
    $ddl = $createRow['Create Table'] ?? '';
    if ($ddl === '') {
        continue;
    }

    $ddl = preg_replace('/ AUTO_INCREMENT=\d+/', '', $ddl) ?? $ddl;
    $lines[] = $ddl . ';';
    $lines[] = '';
}

if ($views) {
    $lines[] = '';
    $lines[] = '-- =============================================================================';
    $lines[] = '-- Views';
    $lines[] = '-- =============================================================================';
    $lines[] = '';
    foreach ($views as $view) {
        $safeView = str_replace('`', '``', $view);
        $lines[] = '-- View: ' . $view;
        $lines[] = 'DROP VIEW IF EXISTS `' . $safeView . '`;';
        $createStmt = $pdo->query('SHOW CREATE VIEW `' . $safeView . '`');
        $createRow = $createStmt->fetch(PDO::FETCH_ASSOC);
        $ddl = $createRow['Create View'] ?? '';
        if ($ddl !== '') {
            $lines[] = $ddl . ';';
            $lines[] = '';
        }
    }
}

$lines = array_merge($lines, schema_admin_geral_seed_lines());

$lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
$lines[] = '';
$lines[] = '-- Fim do schema GerencialParoq';

$content = implode(PHP_EOL, $lines) . PHP_EOL;
file_put_contents($outFile, $content);

echo 'Schema exportado: ' . $outFile . PHP_EOL;
echo 'Tabelas: ' . count($tables) . PHP_EOL;
echo 'Views: ' . count($views) . PHP_EOL;

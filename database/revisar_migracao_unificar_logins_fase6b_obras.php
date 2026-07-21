<?php
declare(strict_types=1);

/**
 * Revisao Fase 6b — Obras no login unificado.
 * Uso: php database/revisar_migracao_unificar_logins_fase6b_obras.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

function rev6b_ok(string $msg): void { echo "[OK]   {$msg}" . PHP_EOL; }
function rev6b_warn(string $msg): void { echo "[WARN] {$msg}" . PHP_EOL; }
function rev6b_fail(string $msg): void { echo "[FAIL] {$msg}" . PHP_EOL; }

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    rev6b_fail('Conexao: ' . $e->getMessage());
    exit(1);
}

$issues = 0;
$warnings = 0;

echo PHP_EOL . '=== Fase 6b Obras ===' . PHP_EOL;

$st = $pdo->query("SHOW COLUMNS FROM user_modulos WHERE Field = 'module_slug'");
$col = $st->fetch(PDO::FETCH_ASSOC);
if ($col && stripos((string) ($col['Type'] ?? ''), 'obras') !== false) {
    rev6b_ok('ENUM module_slug inclui obras.');
} else {
    rev6b_fail('ENUM module_slug sem obras.');
    $issues++;
}

if (!unified_table_exists($pdo, 'obras_system_users')) {
    rev6b_warn('Tabela obras_system_users ausente.');
    $warnings++;
} else {
    $native = (int) $pdo->query('SELECT COUNT(*) FROM obras_system_users WHERE ativo = 1')->fetchColumn();
    $linked = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = 'obras' AND is_active = 1")->fetchColumn();
    $withNative = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = 'obras' AND is_active = 1 AND native_user_id IS NOT NULL AND native_user_id > 0")->fetchColumn();
    echo "nativos ativos={$native} | user_modulos obras ativos={$linked} | com native_user_id={$withNative}" . PHP_EOL;

    if ($native > 0 && $linked === 0) {
        rev6b_fail('Nenhum vinculo user_modulos para Obras.');
        $issues++;
    } elseif ($linked < $native) {
        rev6b_warn('Menos vinculos que nativos — execute o seed.');
        $warnings++;
    } else {
        rev6b_ok('Cobertura Obras OK.');
    }

    $orphanZero = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = 'obras' AND is_active = 1 AND native_user_id = 0")->fetchColumn();
    if ($orphanZero > 0) {
        rev6b_warn("{$orphanZero} vinculo(s) com native_user_id=0 (legado invalido) — execute: php database/corrigir_obras_native_user_id.php");
        $warnings++;
    }

    $badNative = 0;
    $rows = $pdo->query("
        SELECT um.native_user_id, um.extra_json, u.email
        FROM user_modulos um
        INNER JOIN users u ON u.id = um.user_id
        WHERE um.module_slug = 'obras' AND um.is_active = 1 AND um.native_user_id IS NOT NULL AND um.native_user_id > 0
    ")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as $row) {
        $nativeId = (int) $row['native_user_id'];
        $st = $pdo->prepare('SELECT id, username, ativo FROM obras_system_users WHERE id = ? LIMIT 1');
        $st->execute([$nativeId]);
        $native = $st->fetch(PDO::FETCH_ASSOC);
        if (!$native || (int) $native['ativo'] !== 1) {
            rev6b_fail("native_user_id={$nativeId} sem linha ativa em obras_system_users (email {$row['email']}).");
            $issues++;
            $badNative++;
            continue;
        }
        $extra = unified_decode_extra_json($row['extra_json'] ?? null);
        $loginUser = trim((string) ($extra['login_username'] ?? ''));
        if ($loginUser !== '' && (string) $native['username'] !== $loginUser) {
            rev6b_warn("native_user_id={$nativeId}: login_username extra_json ({$loginUser}) difere de username nativo ({$native['username']}).");
            $warnings++;
        }
    }
    if ($badNative === 0 && $rows !== []) {
        rev6b_ok('Integridade native_user_id Obras OK.');
    }
}

echo PHP_EOL . "Falhas: {$issues} | Avisos: {$warnings}" . PHP_EOL;
exit($issues > 0 ? 1 : 0);

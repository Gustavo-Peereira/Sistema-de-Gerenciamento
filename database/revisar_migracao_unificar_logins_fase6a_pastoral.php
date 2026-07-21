<?php
declare(strict_types=1);

/**
 * Revisao Fase 6a — Pastoral Social no login unificado.
 * Uso: php database/revisar_migracao_unificar_logins_fase6a_pastoral.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';
require_once __DIR__ . '/../modules/pastoral_social/config/database.php';

function rev6a_ok(string $msg): void { echo "[OK]   {$msg}" . PHP_EOL; }
function rev6a_warn(string $msg): void { echo "[WARN] {$msg}" . PHP_EOL; }
function rev6a_fail(string $msg): void { echo "[FAIL] {$msg}" . PHP_EOL; }

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    rev6a_fail('Conexao: ' . $e->getMessage());
    exit(1);
}

$issues = 0;
$warnings = 0;
$tNative = ps_tbl('system_users');

echo PHP_EOL . '=== Fase 6a Pastoral Social ===' . PHP_EOL;

$st = $pdo->query("SHOW COLUMNS FROM user_modulos WHERE Field = 'module_slug'");
$col = $st->fetch(PDO::FETCH_ASSOC);
if ($col && stripos((string) ($col['Type'] ?? ''), 'pastoral_social') !== false) {
    rev6a_ok('ENUM module_slug inclui pastoral_social.');
} else {
    rev6a_fail('ENUM module_slug sem pastoral_social.');
    $issues++;
}

if (!unified_table_exists($pdo, $tNative)) {
    rev6a_warn('Tabela ps_system_users ausente.');
    $warnings++;
} else {
    $native = (int) $pdo->query("SELECT COUNT(*) FROM `{$tNative}` WHERE ativo = 1")->fetchColumn();
    $linked = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = 'pastoral_social' AND is_active = 1")->fetchColumn();
    $withNative = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = 'pastoral_social' AND native_user_id IS NOT NULL")->fetchColumn();
    echo "nativos ativos={$native} | user_modulos pastoral_social ativos={$linked} | com native_user_id={$withNative}" . PHP_EOL;

    if ($native > 0 && $linked === 0) {
        rev6a_fail('Nenhum vinculo user_modulos para Pastoral.');
        $issues++;
    } elseif ($linked < $native) {
        rev6a_warn('Menos vinculos que nativos — execute o seed.');
        $warnings++;
    } else {
        rev6a_ok('Cobertura Pastoral OK.');
    }

    $badNative = 0;
    $rows = $pdo->query("
        SELECT um.native_user_id, um.extra_json, u.email
        FROM user_modulos um
        INNER JOIN users u ON u.id = um.user_id
        WHERE um.module_slug = 'pastoral_social' AND um.is_active = 1 AND um.native_user_id IS NOT NULL
    ")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as $row) {
        $nativeId = (int) $row['native_user_id'];
        $st = $pdo->prepare("SELECT id, username, ativo FROM `{$tNative}` WHERE id = ? LIMIT 1");
        $st->execute([$nativeId]);
        $native = $st->fetch(PDO::FETCH_ASSOC);
        if (!$native || (int) $native['ativo'] !== 1) {
            rev6a_fail("native_user_id={$nativeId} sem linha ativa em {$tNative} (email {$row['email']}).");
            $issues++;
            $badNative++;
            continue;
        }
        $extra = unified_decode_extra_json($row['extra_json'] ?? null);
        $loginUser = trim((string) ($extra['login_username'] ?? ''));
        if ($loginUser !== '' && (string) $native['username'] !== $loginUser) {
            rev6a_warn("native_user_id={$nativeId}: login_username extra_json ({$loginUser}) difere de username nativo ({$native['username']}).");
            $warnings++;
        }
    }
    if ($badNative === 0 && $rows !== []) {
        rev6a_ok('Integridade native_user_id Pastoral OK.');
    }
}

echo PHP_EOL . "Falhas: {$issues} | Avisos: {$warnings}" . PHP_EOL;
exit($issues > 0 ? 1 : 0);

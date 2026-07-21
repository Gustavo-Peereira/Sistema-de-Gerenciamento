<?php
declare(strict_types=1);

/**
 * Revisao Fase 5 — Eventos e Sistema no login unificado.
 * Uso: php database/revisar_migracao_unificar_logins_fase5_portal.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

function rev5_ok(string $msg): void { echo "[OK]   {$msg}" . PHP_EOL; }
function rev5_warn(string $msg): void { echo "[WARN] {$msg}" . PHP_EOL; }
function rev5_fail(string $msg): void { echo "[FAIL] {$msg}" . PHP_EOL; }

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    rev5_fail('Conexao: ' . $e->getMessage());
    exit(1);
}

$issues = 0;
$warnings = 0;

echo PHP_EOL . '=== Fase 5 Eventos + Sistema ===' . PHP_EOL;

$st = $pdo->query("SHOW COLUMNS FROM user_modulos WHERE Field = 'module_slug'");
$col = $st->fetch(PDO::FETCH_ASSOC);
$type = (string) ($col['Type'] ?? '');
foreach (['eventos', 'sistema'] as $slug) {
    if (stripos($type, $slug) !== false) {
        rev5_ok("ENUM module_slug inclui {$slug}.");
    } else {
        rev5_fail("ENUM module_slug sem {$slug}.");
        $issues++;
    }
}

foreach (['eventos', 'sistema'] as $slug) {
    $legacy = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE module_access = " . $pdo->quote($slug) . " AND is_active = 1")->fetchColumn();
    $linked = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = " . $pdo->quote($slug) . " AND is_active = 1")->fetchColumn();
    echo "{$slug}: users legados ativos={$legacy} | user_modulos ativos={$linked}" . PHP_EOL;

    if ($legacy > 0 && $linked === 0) {
        rev5_fail("Nenhum vinculo user_modulos para {$slug}.");
        $issues++;
    } elseif ($linked < $legacy) {
        rev5_warn("{$slug}: menos vinculos que contas legadas — execute o seed.");
        $warnings++;
    } else {
        rev5_ok("Cobertura {$slug} OK.");
    }
}

echo PHP_EOL . "Falhas: {$issues} | Avisos: {$warnings}" . PHP_EOL;
exit($issues > 0 ? 1 : 0);

<?php
declare(strict_types=1);

/**
 * Revisao Fase 3 — Secretaria no login unificado.
 * Uso: php database/revisar_migracao_unificar_logins_fase3_secretaria.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

function rev3_ok(string $msg): void { echo "[OK]   {$msg}" . PHP_EOL; }
function rev3_warn(string $msg): void { echo "[WARN] {$msg}" . PHP_EOL; }
function rev3_fail(string $msg): void { echo "[FAIL] {$msg}" . PHP_EOL; }

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    rev3_fail('Conexao: ' . $e->getMessage());
    exit(1);
}

$issues = 0;
$warnings = 0;

echo PHP_EOL . '=== Fase 3 Secretaria ===' . PHP_EOL;

$st = $pdo->query("SHOW COLUMNS FROM user_modulos WHERE Field = 'module_slug'");
$col = $st->fetch(PDO::FETCH_ASSOC);
if ($col && stripos((string) ($col['Type'] ?? ''), 'secretaria') !== false) {
    rev3_ok('ENUM module_slug inclui secretaria.');
} else {
    rev3_fail('ENUM module_slug sem secretaria.');
    $issues++;
}

$legacy = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE module_access = 'secretaria' AND is_active = 1")->fetchColumn();
$linked = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = 'secretaria' AND is_active = 1")->fetchColumn();
echo "users legados secretaria ativos={$legacy} | user_modulos secretaria ativos={$linked}" . PHP_EOL;

if ($legacy > 0 && $linked === 0) {
    rev3_fail('Nenhum vinculo user_modulos para Secretaria.');
    $issues++;
} elseif ($linked < $legacy) {
    rev3_warn('Menos vinculos que contas legadas — execute o seed.');
    $warnings++;
} else {
    rev3_ok('Cobertura Secretaria OK.');
}

$orphan = (int) $pdo->query("
    SELECT COUNT(*) FROM users u
    WHERE u.module_access = 'secretaria' AND u.is_active = 1
      AND NOT EXISTS (
          SELECT 1 FROM user_modulos um
          WHERE um.user_id = u.id AND um.module_slug = 'secretaria' AND um.is_active = 1
      )
")->fetchColumn();
if ($orphan > 0) {
    rev3_warn("{$orphan} conta(s) secretaria ativa(s) sem user_modulos.");
    $warnings++;
} else {
    rev3_ok('Nenhuma conta secretaria orfa.');
}

echo PHP_EOL . "Falhas: {$issues} | Avisos: {$warnings}" . PHP_EOL;
exit($issues > 0 ? 1 : 0);

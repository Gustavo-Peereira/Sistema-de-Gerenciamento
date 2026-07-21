<?php
declare(strict_types=1);

/**
 * Revisao Fase 4 — Membros no login unificado.
 * Uso: php database/revisar_migracao_unificar_logins_fase4_membros.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

function rev4_ok(string $msg): void { echo "[OK]   {$msg}" . PHP_EOL; }
function rev4_warn(string $msg): void { echo "[WARN] {$msg}" . PHP_EOL; }
function rev4_fail(string $msg): void { echo "[FAIL] {$msg}" . PHP_EOL; }

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    rev4_fail('Conexao: ' . $e->getMessage());
    exit(1);
}

$issues = 0;
$warnings = 0;

echo PHP_EOL . '=== Fase 4 Membros ===' . PHP_EOL;

$st = $pdo->query("SHOW COLUMNS FROM user_modulos WHERE Field = 'module_slug'");
$col = $st->fetch(PDO::FETCH_ASSOC);
if ($col && stripos((string) ($col['Type'] ?? ''), 'membros') !== false) {
    rev4_ok('ENUM module_slug inclui membros.');
} else {
    rev4_fail('ENUM module_slug sem membros.');
    $issues++;
}

if (!unified_table_exists($pdo, 'membros_modulo_usuarios')) {
    rev4_warn('Tabela membros_modulo_usuarios ausente.');
    $warnings++;
} else {
    $native = (int) $pdo->query('SELECT COUNT(*) FROM membros_modulo_usuarios WHERE ativo = 1')->fetchColumn();
    $linked = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = 'membros' AND is_active = 1")->fetchColumn();
    $withNative = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = 'membros' AND native_user_id IS NOT NULL")->fetchColumn();
    echo "nativos ativos={$native} | user_modulos membros ativos={$linked} | com native_user_id={$withNative}" . PHP_EOL;

    if ($native > 0 && $linked === 0) {
        rev4_fail('Nenhum vinculo user_modulos para Membros.');
        $issues++;
    } elseif ($linked < $native) {
        rev4_warn('Menos vinculos que nativos — execute o seed.');
        $warnings++;
    } else {
        rev4_ok('Cobertura Membros OK.');
    }

    $orphan = (int) $pdo->query("
        SELECT COUNT(*) FROM membros_modulo_usuarios n
        WHERE n.ativo = 1
          AND NOT EXISTS (
              SELECT 1 FROM user_modulos um
              WHERE um.module_slug = 'membros' AND um.native_user_id = n.id AND um.is_active = 1
          )
    ")->fetchColumn();
    if ($orphan > 0) {
        rev4_warn("{$orphan} nativo(s) Membros ativo(s) sem user_modulos.");
        $warnings++;
    } else {
        rev4_ok('Nenhum nativo Membros orfao.');
    }
}

echo PHP_EOL . "Falhas: {$issues} | Avisos: {$warnings}" . PHP_EOL;
exit($issues > 0 ? 1 : 0);

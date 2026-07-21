<?php
declare(strict_types=1);

/**
 * Backfill Fase 6a: ps_system_users → users + user_modulos (slug pastoral_social)
 * Uso: php database/seed_unificar_logins_fase6a_pastoral.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';
require_once __DIR__ . '/../modules/pastoral_social/config/database.php';

function seed6a_log(string $msg): void
{
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro de conexao: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if (!unified_table_exists($pdo, 'user_modulos')) {
    seed6a_log('Execute a migracao Fase 1 primeiro.');
    exit(1);
}

$tNative = ps_tbl('system_users');
if (!unified_table_exists($pdo, $tNative)) {
    seed6a_log('Tabela ps_system_users ausente.');
    exit(1);
}

$linked = 0;
$pdo->beginTransaction();

try {
    $rows = $pdo->query("
        SELECT id, username, password, nome_completo, tipo_acesso, ativo
        FROM `{$tNative}`
        ORDER BY id
    ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as $row) {
        $email = strtolower(preg_replace('/[^a-z0-9._-]/i', '', (string) $row['username'])) . '@pastoral.paroquia.local';

        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $userId = (int) ($st->fetchColumn() ?: 0);

        if ($userId <= 0) {
            $nome = trim((string) ($row['nome_completo'] ?? ''));
            $ativo = (int) ($row['ativo'] ?? 0) === 1 ? 1 : 0;
            $role = (($row['tipo_acesso'] ?? '') === 'Administrador') ? 'admin' : 'user';
            $pdo->prepare('INSERT INTO users (username, password, full_name, email, module_access, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$email, $row['password'], $nome !== '' ? $nome : $row['username'], $email, 'pastoral-social', $role, $ativo]);
            $userId = (int) $pdo->lastInsertId();
        }

        $tipoAcesso = in_array($row['tipo_acesso'] ?? '', ['Administrador', 'Operador'], true)
            ? $row['tipo_acesso']
            : 'Operador';
        $extra = json_encode([
            'tipo_acesso' => $tipoAcesso,
            'login_username' => $row['username'],
        ], JSON_UNESCAPED_UNICODE);

        $stM = $pdo->prepare('SELECT id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
        $stM->execute([$userId, 'pastoral_social']);
        $modId = $stM->fetchColumn();
        $ativoMod = (int) ($row['ativo'] ?? 0) === 1 ? 1 : 0;
        $nativeId = (int) $row['id'];

        if ($modId) {
            if (unified_user_modulos_has_extra_json($pdo)) {
                $pdo->prepare('UPDATE user_modulos SET native_user_id = ?, extra_json = ?, is_active = ? WHERE id = ?')
                    ->execute([$nativeId, $extra, $ativoMod, (int) $modId]);
            } else {
                $pdo->prepare('UPDATE user_modulos SET native_user_id = ?, is_active = ? WHERE id = ?')
                    ->execute([$nativeId, $ativoMod, (int) $modId]);
            }
        } elseif (unified_user_modulos_has_extra_json($pdo)) {
            $pdo->prepare('INSERT INTO user_modulos (user_id, module_slug, grupo_id, native_user_id, extra_json, is_active) VALUES (?, ?, NULL, ?, ?, ?)')
                ->execute([$userId, 'pastoral_social', $nativeId, $extra, $ativoMod]);
        } else {
            $pdo->prepare('INSERT INTO user_modulos (user_id, module_slug, native_user_id, is_active) VALUES (?, ?, ?, ?)')
                ->execute([$userId, 'pastoral_social', $nativeId, $ativoMod]);
        }
        $linked++;
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

seed6a_log("Vinculos Pastoral processados: {$linked}");
seed6a_log('Concluido.');

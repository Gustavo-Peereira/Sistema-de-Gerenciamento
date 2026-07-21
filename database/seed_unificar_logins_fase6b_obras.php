<?php
declare(strict_types=1);

/**
 * Backfill Fase 6b: obras_system_users (+ pool legado users module_access=obras) → user_modulos
 * Uso: php database/seed_unificar_logins_fase6b_obras.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

function seed6b_log(string $msg): void
{
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
}

function seed6b_link_obras(PDO $pdo, int $userId, ?int $nativeId, string $username, string $tipoAcesso, int $ativoMod): void
{
    if (!in_array($tipoAcesso, ['Administrador', 'Operador'], true)) {
        $tipoAcesso = 'Operador';
    }
    if ($nativeId !== null && $nativeId <= 0) {
        $nativeId = null;
    }
    $extra = json_encode([
        'tipo_acesso' => $tipoAcesso,
        'login_username' => $username,
    ], JSON_UNESCAPED_UNICODE);

    $stM = $pdo->prepare('SELECT id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
    $stM->execute([$userId, 'obras']);
    $modId = $stM->fetchColumn();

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
            ->execute([$userId, 'obras', $nativeId, $extra, $ativoMod]);
    } else {
        $pdo->prepare('INSERT INTO user_modulos (user_id, module_slug, native_user_id, is_active) VALUES (?, ?, ?, ?)')
            ->execute([$userId, 'obras', $nativeId, $ativoMod]);
    }
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro de conexao: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if (!unified_table_exists($pdo, 'user_modulos')) {
    seed6b_log('Execute a migracao Fase 1 primeiro.');
    exit(1);
}

if (!unified_table_exists($pdo, 'obras_system_users')) {
    seed6b_log('Tabela obras_system_users ausente.');
    exit(1);
}

$linked = 0;
$pdo->beginTransaction();

try {
    $rows = $pdo->query('
        SELECT id, username, password, nome_completo, tipo_acesso, ativo
        FROM obras_system_users
        ORDER BY id
    ')->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as $row) {
        $email = strtolower(preg_replace('/[^a-z0-9._-]/i', '', (string) $row['username'])) . '@obras.paroquia.local';

        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $userId = (int) ($st->fetchColumn() ?: 0);

        if ($userId <= 0) {
            $nome = trim((string) ($row['nome_completo'] ?? ''));
            $ativo = (int) ($row['ativo'] ?? 0) === 1 ? 1 : 0;
            $role = (($row['tipo_acesso'] ?? '') === 'Administrador') ? 'admin' : 'user';
            $pdo->prepare('INSERT INTO users (username, password, full_name, email, module_access, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$email, $row['password'], $nome !== '' ? $nome : $row['username'], $email, 'obras', $role, $ativo]);
            $userId = (int) $pdo->lastInsertId();
        }

        seed6b_link_obras(
            $pdo,
            $userId,
            (int) $row['id'],
            (string) $row['username'],
            (string) ($row['tipo_acesso'] ?? 'Operador'),
            (int) ($row['ativo'] ?? 0) === 1 ? 1 : 0
        );
        $linked++;
    }

    $legacy = $pdo->prepare('
        SELECT id, username, password, full_name, role, is_active
        FROM users
        WHERE module_access = ?
        ORDER BY id
    ');
    $legacy->execute(['obras']);
    foreach ($legacy->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $userId = (int) $row['id'];
        $stM = $pdo->prepare('SELECT id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
        $stM->execute([$userId, 'obras']);
        if ($stM->fetchColumn()) {
            continue;
        }
        $loginUser = (string) $row['username'];
        $tipo = (($row['role'] ?? '') === 'admin') ? 'Administrador' : 'Operador';
        seed6b_link_obras($pdo, $userId, null, $loginUser, $tipo, (int) ($row['is_active'] ?? 0) === 1 ? 1 : 0);
        if (unified_user_modulos_has_extra_json($pdo)) {
            try {
                unified_sync_module_native($pdo, $userId, 'obras');
            } catch (Throwable $e) {
                seed6b_log('Sync legado obras user_id=' . $userId . ': ' . $e->getMessage());
            }
        }
        $linked++;
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

seed6b_log("Vinculos Obras processados: {$linked}");
seed6b_log('Concluido.');

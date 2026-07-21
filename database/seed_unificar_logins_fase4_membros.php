<?php
declare(strict_types=1);

/**
 * Backfill Fase 4: membros_modulo_usuarios → users + user_modulos (slug membros)
 * Uso: php database/seed_unificar_logins_fase4_membros.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

function seed4_log(string $msg): void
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
    seed4_log('Execute a migracao Fase 1 primeiro.');
    exit(1);
}

if (!unified_table_exists($pdo, 'membros_modulo_usuarios')) {
    seed4_log('Tabela membros_modulo_usuarios ausente.');
    exit(1);
}

$linked = 0;
$pdo->beginTransaction();

try {
    $rows = $pdo->query('
        SELECT id, username, password, membro_id, papel, nome_exibicao, email, ativo
        FROM membros_modulo_usuarios
        ORDER BY id
    ')->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as $row) {
        $email = strtolower(trim((string) ($row['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = strtolower(preg_replace('/[^a-z0-9._-]/i', '', (string) $row['username'])) . '@membros.paroquia.local';
        }

        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $userId = (int) ($st->fetchColumn() ?: 0);

        if ($userId <= 0) {
            $nome = trim((string) ($row['nome_exibicao'] ?? ''));
            $membroId = !empty($row['membro_id']) ? (string) $row['membro_id'] : null;
            $ativo = (int) ($row['ativo'] ?? 0) === 1 ? 1 : 0;
            if (unified_users_has_membro_id($pdo)) {
                $pdo->prepare('INSERT INTO users (username, password, full_name, email, membro_id, module_access, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$email, $row['password'], $nome !== '' ? $nome : $row['username'], $email, $membroId, 'membros', 'user', $ativo]);
            } else {
                $pdo->prepare('INSERT INTO users (username, password, full_name, email, module_access, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$email, $row['password'], $nome !== '' ? $nome : $row['username'], $email, 'membros', 'user', $ativo]);
            }
            $userId = (int) $pdo->lastInsertId();
        }

        $extra = json_encode([
            'papel' => $row['papel'] ?? 'coordenador',
            'login_username' => $row['username'],
        ], JSON_UNESCAPED_UNICODE);

        $stM = $pdo->prepare('SELECT id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
        $stM->execute([$userId, 'membros']);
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
                ->execute([$userId, 'membros', $nativeId, $extra, $ativoMod]);
        } else {
            $pdo->prepare('INSERT INTO user_modulos (user_id, module_slug, native_user_id, is_active) VALUES (?, ?, ?, ?)')
                ->execute([$userId, 'membros', $nativeId, $ativoMod]);
        }
        $linked++;
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

seed4_log("Vinculos Membros processados: {$linked}");
seed4_log('Concluido.');

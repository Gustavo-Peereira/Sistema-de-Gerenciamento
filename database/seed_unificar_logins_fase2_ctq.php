<?php
declare(strict_types=1);

/**
 * Backfill Fase 2: ctq_usuarios → users + user_modulos (slug ctq)
 * Uso: php database/seed_unificar_logins_fase2_ctq.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/module_accounts.php';
require_once __DIR__ . '/../config/unified_native_sync.php';
require_once __DIR__ . '/../modules/Catequistas/config/database.php';
require_once __DIR__ . '/../modules/Catequistas/config/database_helper.php';

function seed2_log(string $msg): void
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
    seed2_log('Execute a migracao Fase 1 primeiro.');
    exit(1);
}

ensureSistemaDinamico($pdo);
$tUsuarios = ctq_t('usuarios');
if (!unified_table_exists($pdo, $tUsuarios)) {
    seed2_log('Tabela CTQ ausente.');
    exit(1);
}

$linked = 0;
$pdo->beginTransaction();

try {
    $rows = $pdo->query("SELECT id, usuario, email, senha, nome_completo, tipo_usuario, area_acesso, ativo, membro_id FROM `{$tUsuarios}` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as $row) {
        $email = strtolower(trim((string) ($row['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = strtolower(preg_replace('/[^a-z0-9._-]/i', '', (string) $row['usuario'])) . '@ctq.paroquia.local';
        }

        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $userId = (int) ($st->fetchColumn() ?: 0);

        if ($userId <= 0) {
            $nome = trim((string) ($row['nome_completo'] ?? ''));
            $membroId = !empty($row['membro_id']) ? (string) $row['membro_id'] : null;
            $ativo = (int) ($row['ativo'] ?? 0) === 1 ? 1 : 0;
            if (unified_users_has_membro_id($pdo)) {
                $pdo->prepare('INSERT INTO users (username, password, full_name, email, membro_id, module_access, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$email, $row['senha'], $nome !== '' ? $nome : $row['usuario'], $email, $membroId, 'catequese', 'user', $ativo]);
            } else {
                $pdo->prepare('INSERT INTO users (username, password, full_name, email, module_access, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$email, $row['senha'], $nome !== '' ? $nome : $row['usuario'], $email, 'catequese', 'user', $ativo]);
            }
            $userId = (int) $pdo->lastInsertId();
        }

        $extra = json_encode([
            'tipo_usuario' => $row['tipo_usuario'] ?? 'catequista',
            'area_acesso' => $row['area_acesso'] ?? 'crisma',
            'login_usuario' => $row['usuario'],
        ], JSON_UNESCAPED_UNICODE);

        $stM = $pdo->prepare('SELECT id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
        $stM->execute([$userId, 'ctq']);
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
                ->execute([$userId, 'ctq', $nativeId, $extra, $ativoMod]);
        } else {
            $pdo->prepare('INSERT INTO user_modulos (user_id, module_slug, native_user_id, is_active) VALUES (?, ?, ?, ?)')
                ->execute([$userId, 'ctq', $nativeId, $ativoMod]);
        }
        $linked++;
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

seed2_log("Vinculos CTQ processados: {$linked}");
seed2_log('Concluido.');

<?php
declare(strict_types=1);

/**
 * Backfill Fase 1: cafe_usuarios + loja_usuarios + bazar_usuarios → users + user_modulos
 *
 * Uso:
 *   php database/seed_unificar_logins_fase1.php
 *
 * Execute antes (se ainda nao rodou):
 *   mysql ... < database/migracao_unificar_logins_fase1.sql
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/module_accounts.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

function seed_log(string $msg): void
{
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
}

function seed_table_exists(PDO $pdo, string $table): bool
{
    return unified_table_exists($pdo, $table);
}

function seed_find_or_create_user(PDO $pdo, string $email, string $passwordHash, string $fullName, ?string $membroId, int $ativo): int
{
    $st = $pdo->prepare('SELECT id, password FROM users WHERE email = ? LIMIT 1');
    $st->execute([$email]);
    $existing = $st->fetch(PDO::FETCH_ASSOC);
    if ($existing) {
        return (int) $existing['id'];
    }

    $username = $email;
    $hasMembro = unified_users_has_membro_id($pdo);
    if ($hasMembro) {
        $pdo->prepare('
            INSERT INTO users (username, password, full_name, email, membro_id, module_access, role, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ')->execute([
            $username,
            $passwordHash,
            $fullName !== '' ? $fullName : $username,
            $email,
            $membroId,
            'cafe',
            'user',
            $ativo,
        ]);
    } else {
        $pdo->prepare('
            INSERT INTO users (username, password, full_name, email, module_access, role, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ')->execute([
            $username,
            $passwordHash,
            $fullName !== '' ? $fullName : $username,
            $email,
            'cafe',
            'user',
            $ativo,
        ]);
    }

    return (int) $pdo->lastInsertId();
}

function seed_upsert_user_modulo(PDO $pdo, int $userId, string $moduleSlug, ?int $grupoId, ?int $nativeUserId, int $isActive): void
{
    $st = $pdo->prepare('SELECT id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
    $st->execute([$userId, $moduleSlug]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $pdo->prepare('
            UPDATE user_modulos
            SET grupo_id = ?, native_user_id = ?, is_active = ?
            WHERE id = ?
        ')->execute([$grupoId, $nativeUserId, $isActive, (int) $row['id']]);

        return;
    }

    $pdo->prepare('
        INSERT INTO user_modulos (user_id, module_slug, grupo_id, native_user_id, is_active)
        VALUES (?, ?, ?, ?, ?)
    ')->execute([$userId, $moduleSlug, $grupoId, $nativeUserId, $isActive]);
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro de conexao: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if (!seed_table_exists($pdo, 'user_modulos')) {
    seed_log('Tabela user_modulos ausente. Execute database/migracao_unificar_logins_fase1.sql primeiro.');
    exit(1);
}

$conflicts = [];
$skipped = [];
$linked = 0;

$nativeSources = [
    'cafe' => 'cafe_usuarios',
    'loja' => 'loja_usuarios',
    'bazar' => 'bazar_usuarios',
];

$pdo->beginTransaction();

try {
    foreach ($nativeSources as $moduleSlug => $table) {
        if (!seed_table_exists($pdo, $table)) {
            seed_log("Tabela {$table} ausente — pulando modulo {$moduleSlug}.");
            continue;
        }

        $hasMembro = unified_native_has_membro_id($pdo, $table);
        $cols = 'id, nome, email, senha, grupo_id, ativo' . ($hasMembro ? ', membro_id' : '');
        $rows = $pdo->query("SELECT {$cols} FROM `{$table}` ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as $row) {
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped[] = "{$table}#{$row['id']}: e-mail vazio ou invalido";
                continue;
            }

            $nome = trim((string) ($row['nome'] ?? ''));
            $membroId = $hasMembro && !empty($row['membro_id']) ? (string) $row['membro_id'] : null;
            $ativo = (int) ($row['ativo'] ?? 0) === 1 ? 1 : 0;
            $grupoId = isset($row['grupo_id']) && $row['grupo_id'] !== null && $row['grupo_id'] !== ''
                ? (int) $row['grupo_id']
                : null;
            $nativeId = (int) $row['id'];
            $passHash = (string) $row['senha'];

            $stDup = $pdo->prepare('SELECT id, password FROM users WHERE email = ? LIMIT 1');
            $stDup->execute([$email]);
            $existing = $stDup->fetch(PDO::FETCH_ASSOC);

            if ($existing && $existing['password'] !== $passHash) {
                $conflicts[] = "{$email} ({$moduleSlug}): senhas diferentes entre users e {$table}";
            }

            $userId = seed_find_or_create_user($pdo, $email, $passHash, $nome, $membroId, $ativo);
            seed_upsert_user_modulo($pdo, $userId, $moduleSlug, $grupoId, $nativeId, $ativo);
            $linked++;
        }
    }

    // Contas legadas em users (module_access cafe/lojinha/bazar) sem user_modulos
    $portalMap = [
        'cafe' => 'cafe',
        'lojinha' => 'loja',
        'bazar' => 'bazar',
    ];
    foreach ($portalMap as $moduleAccess => $moduleSlug) {
        $st = $pdo->prepare("
            SELECT id, email, password, full_name, membro_id, is_active
            FROM users
            WHERE module_access = ? AND email IS NOT NULL AND TRIM(email) <> ''
        ");
        $st->execute([$moduleAccess]);
        $users = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($users as $u) {
            $email = strtolower(trim((string) $u['email']));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $chk = $pdo->prepare('SELECT id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
            $chk->execute([(int) $u['id'], $moduleSlug]);
            if ($chk->fetch()) {
                continue;
            }
            $ativo = (int) ($u['is_active'] ?? 0) === 1 ? 1 : 0;
            seed_upsert_user_modulo($pdo, (int) $u['id'], $moduleSlug, null, null, $ativo);
            try {
                unified_sync_module_native($pdo, (int) $u['id'], $moduleSlug);
            } catch (Throwable $syncErr) {
                $skipped[] = "users#{$u['id']} ({$moduleSlug}): sync nativo — " . $syncErr->getMessage();
            }
            $linked++;
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Erro na migracao: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

seed_log("Vinculos processados/atualizados: {$linked}");
if ($conflicts) {
    seed_log('Conflitos de senha (revisar manualmente):');
    foreach ($conflicts as $c) {
        seed_log('  - ' . $c);
    }
}
if ($skipped) {
    seed_log('Registros ignorados ou com aviso:');
    foreach ($skipped as $s) {
        seed_log('  - ' . $s);
    }
}
seed_log('Concluido.');

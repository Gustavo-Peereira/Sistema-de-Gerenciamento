<?php
declare(strict_types=1);

/**
 * Backfill Fase 5: users (module_access=eventos|sistema) → user_modulos
 * Uso: php database/seed_unificar_logins_fase5_portal.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

function seed5_log(string $msg): void
{
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
}

function seed5_link_module(PDO $pdo, array $row, string $slug, string $emailDomain): void
{
    $email = strtolower(trim((string) ($row['email'] ?? '')));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = strtolower(preg_replace('/[^a-z0-9._-]/i', '', (string) $row['username'])) . '@' . $emailDomain;
        $pdo->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$email, (int) $row['id']]);
    }

    $userId = (int) $row['id'];
    $stM = $pdo->prepare('SELECT id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
    $stM->execute([$userId, $slug]);
    $modId = $stM->fetchColumn();
    $ativoMod = (int) ($row['is_active'] ?? 0) === 1 ? 1 : 0;

    if ($modId) {
        $pdo->prepare('UPDATE user_modulos SET is_active = ?, native_user_id = NULL WHERE id = ?')
            ->execute([$ativoMod, (int) $modId]);
    } else {
        $pdo->prepare('INSERT INTO user_modulos (user_id, module_slug, grupo_id, native_user_id, is_active) VALUES (?, ?, NULL, NULL, ?)')
            ->execute([$userId, $slug, $ativoMod]);
    }
}

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro de conexao: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if (!unified_table_exists($pdo, 'user_modulos')) {
    seed5_log('Execute a migracao Fase 1 primeiro.');
    exit(1);
}

$linked = 0;
$pdo->beginTransaction();

try {
    $modules = [
        'eventos' => 'eventos.paroquia.local',
        'sistema' => 'sistema.paroquia.local',
    ];

    foreach ($modules as $slug => $domain) {
        $rows = $pdo->prepare('
            SELECT id, username, email, password, full_name, role, is_active
            FROM users
            WHERE module_access = ?
            ORDER BY id
        ');
        $rows->execute([$slug]);
        foreach ($rows->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            seed5_link_module($pdo, $row, $slug, $domain);
            $linked++;
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

seed5_log("Vinculos Eventos/Sistema processados: {$linked}");
seed5_log('Concluido.');

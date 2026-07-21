<?php
declare(strict_types=1);

/**
 * Backfill Fase 3: users (module_access=secretaria) → user_modulos
 * Uso: php database/seed_unificar_logins_fase3_secretaria.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

function seed3_log(string $msg): void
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
    seed3_log('Execute a migracao Fase 1 primeiro.');
    exit(1);
}

$linked = 0;
$pdo->beginTransaction();

try {
    $rows = $pdo->query("
        SELECT id, username, email, password, full_name, role, is_active
        FROM users
        WHERE module_access = 'secretaria'
        ORDER BY id
    ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as $row) {
        $email = strtolower(trim((string) ($row['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = strtolower(preg_replace('/[^a-z0-9._-]/i', '', (string) $row['username'])) . '@secretaria.paroquia.local';
            $pdo->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$email, (int) $row['id']]);
        }

        $userId = (int) $row['id'];
        $stM = $pdo->prepare('SELECT id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
        $stM->execute([$userId, 'secretaria']);
        $modId = $stM->fetchColumn();
        $ativoMod = (int) ($row['is_active'] ?? 0) === 1 ? 1 : 0;

        if ($modId) {
            $pdo->prepare('UPDATE user_modulos SET is_active = ?, native_user_id = NULL WHERE id = ?')
                ->execute([$ativoMod, (int) $modId]);
        } else {
            $pdo->prepare('INSERT INTO user_modulos (user_id, module_slug, grupo_id, native_user_id, is_active) VALUES (?, ?, NULL, NULL, ?)')
                ->execute([$userId, 'secretaria', $ativoMod]);
        }
        $linked++;
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

seed3_log("Vinculos Secretaria processados: {$linked}");
seed3_log('Concluido.');

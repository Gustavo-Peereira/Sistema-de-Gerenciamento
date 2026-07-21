<?php
declare(strict_types=1);

/**
 * Revisao completa da migracao Fase 1 (login unificado).
 * Uso: php database/revisar_migracao_unificar_logins_fase1.php
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_auth.php';

function rev_section(string $title): void
{
    echo PHP_EOL . str_repeat('=', 60) . PHP_EOL . $title . PHP_EOL . str_repeat('=', 60) . PHP_EOL;
}

function rev_ok(string $msg): void { echo "[OK]   {$msg}" . PHP_EOL; }
function rev_warn(string $msg): void { echo "[WARN] {$msg}" . PHP_EOL; }
function rev_fail(string $msg): void { echo "[FAIL] {$msg}" . PHP_EOL; }

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    rev_fail('Conexao: ' . $e->getMessage());
    exit(1);
}

$issues = 0;
$warnings = 0;

rev_section('1. Estrutura (DDL)');

if (unified_is_enabled($pdo)) {
    rev_ok('Tabela user_modulos existe.');
} else {
    rev_fail('Tabela user_modulos ausente.');
    $issues++;
}

$st = $pdo->query("SHOW COLUMNS FROM users LIKE 'membro_id'");
if ($st->fetch()) {
    rev_ok('Coluna users.membro_id existe.');
} else {
    rev_fail('Coluna users.membro_id ausente.');
    $issues++;
}

$st = $pdo->query("SHOW INDEX FROM users WHERE Key_name = 'uk_users_email'");
if ($st->fetch()) {
    rev_ok('Indice uk_users_email existe.');
} else {
    rev_fail('Indice uk_users_email ausente.');
    $issues++;
}

rev_section('2. Cobertura por modulo (nativo vs user_modulos)');

$modules = [
    'cafe' => 'cafe_usuarios',
    'loja' => 'loja_usuarios',
    'bazar' => 'bazar_usuarios',
];

foreach ($modules as $slug => $table) {
    try {
        $totalNative = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}` WHERE email IS NOT NULL AND TRIM(email) <> ''")->fetchColumn();
        $totalLinked = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = " . $pdo->quote($slug))->fetchColumn();
        $activeLinked = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = " . $pdo->quote($slug) . " AND is_active = 1")->fetchColumn();
        $withNativeId = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = " . $pdo->quote($slug) . " AND native_user_id IS NOT NULL")->fetchColumn();

        echo "{$slug}: nativos c/ email={$totalNative} | user_modulos={$totalLinked} (ativos={$activeLinked}, com native_user_id={$withNativeId})" . PHP_EOL;

        if ($totalLinked === 0 && $totalNative > 0) {
            rev_fail("Nenhum vinculo em user_modulos para {$slug}, mas existem {$totalNative} usuarios nativos.");
            $issues++;
        } elseif ($totalLinked < $totalNative) {
            rev_warn("{$slug}: menos vinculos ({$totalLinked}) que nativos com email ({$totalNative}) — possivel e-mail invalido/vazio ignorado no seed.");
            $warnings++;
        } else {
            rev_ok("{$slug}: vinculos cobrem os nativos com e-mail.");
        }
    } catch (Throwable $e) {
        rev_fail("{$slug}: " . $e->getMessage());
        $issues++;
    }
}

rev_section('3. Integridade native_user_id (FK operacional)');

foreach ($modules as $slug => $table) {
    $sql = "
        SELECT um.id, um.user_id, um.native_user_id, u.email AS unified_email, n.email AS native_email
        FROM user_modulos um
        JOIN users u ON u.id = um.user_id
        LEFT JOIN `{$table}` n ON n.id = um.native_user_id
        WHERE um.module_slug = ?
          AND um.is_active = 1
          AND (um.native_user_id IS NULL OR n.id IS NULL OR LOWER(TRIM(u.email)) <> LOWER(TRIM(n.email)))
    ";
    $st = $pdo->prepare($sql);
    $st->execute([$slug]);
    $bad = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    if (!$bad) {
        rev_ok("{$slug}: todos os native_user_id ativos batem com loja/cafe/bazar e e-mail.");
        continue;
    }

    foreach ($bad as $row) {
        if ($row['native_user_id'] === null) {
            rev_warn("{$slug} user#{$row['user_id']} ({$row['unified_email']}): native_user_id NULL — sync pendente.");
            $warnings++;
        } elseif ($row['native_email'] === null) {
            rev_fail("{$slug} user#{$row['user_id']}: native_user_id={$row['native_user_id']} inexistente em {$table}.");
            $issues++;
        } else {
            rev_warn("{$slug} user#{$row['user_id']}: e-mail diverge unified={$row['unified_email']} native={$row['native_email']}.");
            $warnings++;
        }
    }
}

rev_section('4. E-mails duplicados / contas unificadas');

$dupEmail = $pdo->query("
    SELECT email, COUNT(*) AS c FROM users
    WHERE email IS NOT NULL AND TRIM(email) <> ''
    GROUP BY email HAVING c > 1
")->fetchAll(PDO::FETCH_ASSOC) ?: [];
if ($dupEmail) {
    foreach ($dupEmail as $d) {
        rev_fail("E-mail duplicado em users: {$d['email']} ({$d['c']} linhas).");
        $issues++;
    }
} else {
    rev_ok('Nenhum e-mail duplicado em users.');
}

$multiModule = $pdo->query("
    SELECT u.id, u.email, COUNT(um.id) AS mod_count, GROUP_CONCAT(um.module_slug ORDER BY um.module_slug) AS mods
    FROM users u
    JOIN user_modulos um ON um.user_id = u.id AND um.is_active = 1
    GROUP BY u.id, u.email
    HAVING mod_count > 1
")->fetchAll(PDO::FETCH_ASSOC) ?: [];

if ($multiModule) {
    rev_ok('Contas multi-modulo encontradas: ' . count($multiModule));
    foreach ($multiModule as $m) {
        echo "       - {$m['email']} => {$m['mods']}" . PHP_EOL;
    }
} else {
    rev_warn('Nenhuma conta com 2+ modulos ativos — login unificado multi-modulo ainda nao testavel sem cadastro manual.');
    $warnings++;
}

rev_section('5. Nativos orfaos (sem user_modulos)');

foreach ($modules as $slug => $table) {
    $sql = "
        SELECT n.id, n.email, n.nome
        FROM `{$table}` n
        LEFT JOIN user_modulos um ON um.module_slug = ? AND um.native_user_id = n.id
        WHERE n.email IS NOT NULL AND TRIM(n.email) <> ''
          AND um.id IS NULL
        LIMIT 20
    ";
    $st = $pdo->prepare($sql);
    $st->execute([$slug]);
    $orphans = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    if (!$orphans) {
        rev_ok("{$slug}: nenhum nativo com e-mail orfao (via native_user_id).");
    } else {
        rev_warn("{$slug}: " . count($orphans) . "+ nativo(s) sem vinculo por native_user_id (mostrando ate 20):");
        $warnings++;
        foreach ($orphans as $o) {
            echo "       - #{$o['id']} {$o['email']} ({$o['nome']})" . PHP_EOL;
        }
    }
}

rev_section('6. Contas users legadas (module_access cafe/lojinha/bazar)');

$legacy = $pdo->query("
    SELECT u.id, u.email, u.module_access, u.is_active,
           (SELECT COUNT(*) FROM user_modulos um WHERE um.user_id = u.id) AS mod_links
    FROM users u
    WHERE u.module_access IN ('cafe', 'lojinha', 'bazar')
      AND u.email IS NOT NULL AND TRIM(u.email) <> ''
")->fetchAll(PDO::FETCH_ASSOC) ?: [];

if (!$legacy) {
    rev_ok('Nenhuma conta legada portal cafe/lojinha/bazar com e-mail.');
} else {
    echo 'Contas legadas portal: ' . count($legacy) . PHP_EOL;
    foreach ($legacy as $l) {
        $status = (int) $l['mod_links'] > 0 ? 'com user_modulos' : 'SEM user_modulos';
        echo "       - #{$l['id']} {$l['email']} ({$l['module_access']}) => {$status}" . PHP_EOL;
        if ((int) $l['mod_links'] === 0) {
            rev_warn("Legado #{$l['id']} sem user_modulos.");
            $warnings++;
        }
    }
}

rev_section('7. Resumo');

echo "Falhas criticas: {$issues}" . PHP_EOL;
echo "Avisos:          {$warnings}" . PHP_EOL;

if ($issues === 0 && $warnings === 0) {
    rev_ok('Migracao revisada — sem pendencias.');
    exit(0);
}
if ($issues === 0) {
    rev_warn('Migracao funcional, com avisos a revisar.');
    exit(0);
}

rev_fail('Migracao com pendencias criticas — corrija antes de cutover total.');
exit(1);

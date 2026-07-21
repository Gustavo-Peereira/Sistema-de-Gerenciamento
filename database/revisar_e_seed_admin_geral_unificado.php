<?php
declare(strict_types=1);

/**
 * Revisao completa do login unificado (Fases 1–6) + conta admin geral multi-modulo.
 *
 * Uso:
 *   php database/revisar_e_seed_admin_geral_unificado.php
 *   php database/revisar_e_seed_admin_geral_unificado.php --review-only
 *   php database/revisar_e_seed_admin_geral_unificado.php --admin-only
 *   php database/revisar_e_seed_admin_geral_unificado.php --reset-password
 *
 * Credenciais padrao do admin geral (criacao ou --reset-password):
 *   E-mail: admin_geral@gerencial.com
 *   Senha:  AdminGeral@2026
 */

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/module_accounts.php';
require_once __DIR__ . '/../config/unified_native_sync.php';

const ADMIN_GERAL_EMAIL = 'admin_geral@gerencial.com';
const ADMIN_GERAL_PASSWORD = 'AdminGeral@2026';
const ADMIN_GERAL_FULL_NAME = 'Administrador Geral';
const ADMIN_GERAL_LOGIN_USERNAME = 'admin_geral';

$argvFlags = array_slice($argv ?? [], 1);
$reviewOnly = in_array('--review-only', $argvFlags, true);
$adminOnly = in_array('--admin-only', $argvFlags, true);
$resetPassword = in_array('--reset-password', $argvFlags, true);

$issues = 0;
$warnings = 0;

function rev_all_section(string $title): void
{
    echo PHP_EOL . str_repeat('=', 62) . PHP_EOL . $title . PHP_EOL . str_repeat('=', 62) . PHP_EOL;
}

function rev_all_ok(string $msg): void
{
    echo "[OK]   {$msg}" . PHP_EOL;
}

function rev_all_warn(string $msg): void
{
    global $warnings;
    echo "[WARN] {$msg}" . PHP_EOL;
    $warnings++;
}

function rev_all_fail(string $msg): void
{
    global $issues;
    echo "[FAIL] {$msg}" . PHP_EOL;
    $issues++;
}

function rev_all_enum_has(PDO $pdo, string $value): bool
{
    static $enumType = null;
    if ($enumType === null) {
        $st = $pdo->query("SHOW COLUMNS FROM user_modulos WHERE Field = 'module_slug'");
        $col = $st->fetch(PDO::FETCH_ASSOC);
        $enumType = (string) ($col['Type'] ?? '');
    }

    return stripos($enumType, "'" . $value . "'") !== false;
}

function rev_all_pick_grupo(PDO $pdo, string $table): ?int
{
    if (!unified_table_exists($pdo, $table)) {
        return null;
    }
    $id = $pdo->query("SELECT id FROM `{$table}` ORDER BY id ASC LIMIT 1")->fetchColumn();

    return $id ? (int) $id : null;
}

function rev_all_review_native_coverage(PDO $pdo, string $slug, string $nativeTable, string $emailColumn = 'email'): void
{
    if (!unified_table_exists($pdo, $nativeTable)) {
        rev_all_warn("Fase {$slug}: tabela nativa {$nativeTable} ausente.");
        return;
    }

    $whereEmail = $emailColumn === 'email'
        ? 'email IS NOT NULL AND TRIM(email) <> \'\''
        : '1=1';

    $native = (int) $pdo->query("SELECT COUNT(*) FROM `{$nativeTable}` WHERE ativo = 1" . ($emailColumn === 'email' ? " AND {$whereEmail}" : ''))->fetchColumn();
    $linked = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = " . $pdo->quote($slug) . " AND is_active = 1")->fetchColumn();
    $withNative = (int) $pdo->query("SELECT COUNT(*) FROM user_modulos WHERE module_slug = " . $pdo->quote($slug) . " AND native_user_id IS NOT NULL AND native_user_id > 0 AND is_active = 1")->fetchColumn();

    echo "{$slug}: nativos ativos={$native} | user_modulos ativos={$linked} | com native_user_id={$withNative}" . PHP_EOL;

    if ($native > 0 && $linked === 0) {
        rev_all_fail("{$slug}: nenhum vinculo user_modulos.");
    } elseif ($linked < $native) {
        rev_all_warn("{$slug}: menos vinculos ({$linked}) que nativos ativos ({$native}).");
    } else {
        rev_all_ok("{$slug}: cobertura OK.");
    }
}

function rev_all_review_portal_slug(PDO $pdo, string $slug): void
{
    $legacy = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE module_access = ' . $pdo->quote($slug) . ' AND is_active = 1')->fetchColumn();
    $linked = (int) $pdo->query('SELECT COUNT(*) FROM user_modulos WHERE module_slug = ' . $pdo->quote($slug) . ' AND is_active = 1')->fetchColumn();
    echo "{$slug}: users legados ativos={$legacy} | user_modulos ativos={$linked}" . PHP_EOL;

    if ($legacy > 0 && $linked === 0) {
        rev_all_fail("{$slug}: nenhum vinculo user_modulos.");
    } elseif ($linked < $legacy) {
        rev_all_warn("{$slug}: menos vinculos que contas legadas.");
    } else {
        rev_all_ok("{$slug}: cobertura OK.");
    }
}

function rev_all_review_tipo_acesso_native(PDO $pdo, string $slug, string $nativeTable): void
{
    if (!unified_table_exists($pdo, $nativeTable)) {
        rev_all_warn("Fase {$slug}: tabela {$nativeTable} ausente.");
        return;
    }

    rev_all_review_native_coverage($pdo, $slug, $nativeTable, 'none');

    $rows = $pdo->query("
        SELECT um.native_user_id, um.extra_json, u.email
        FROM user_modulos um
        INNER JOIN users u ON u.id = um.user_id
        WHERE um.module_slug = " . $pdo->quote($slug) . " AND um.is_active = 1 AND um.native_user_id IS NOT NULL AND um.native_user_id > 0
    ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as $row) {
        $nativeId = (int) $row['native_user_id'];
        $st = $pdo->prepare("SELECT id, username, ativo FROM `{$nativeTable}` WHERE id = ? LIMIT 1");
        $st->execute([$nativeId]);
        $native = $st->fetch(PDO::FETCH_ASSOC);
        if (!$native || (int) $native['ativo'] !== 1) {
            rev_all_fail("{$slug}: native_user_id={$nativeId} invalido ({$row['email']}).");
        }
    }
    if ($rows !== []) {
        rev_all_ok("{$slug}: integridade native_user_id verificada.");
    }
}

function rev_all_run(PDO $pdo): void
{
    rev_all_section('Fase 1 — Estrutura e Cafe/Loja/Bazar');

    if (unified_is_enabled($pdo)) {
        rev_all_ok('Tabela user_modulos existe.');
    } else {
        rev_all_fail('Tabela user_modulos ausente — execute migracao Fase 1.');
        return;
    }

    if ($pdo->query("SHOW COLUMNS FROM users LIKE 'membro_id'")->fetch()) {
        rev_all_ok('Coluna users.membro_id existe.');
    } else {
        rev_all_warn('Coluna users.membro_id ausente.');
    }

    if ($pdo->query("SHOW INDEX FROM users WHERE Key_name = 'uk_users_email'")->fetch()) {
        rev_all_ok('Indice uk_users_email existe.');
    } else {
        rev_all_warn('Indice uk_users_email ausente.');
    }

    $dup = (int) $pdo->query('SELECT COUNT(*) FROM (SELECT email FROM users GROUP BY email HAVING COUNT(*) > 1) t')->fetchColumn();
    if ($dup === 0) {
        rev_all_ok('Nenhum e-mail duplicado em users.');
    } else {
        rev_all_fail("{$dup} e-mail(s) duplicado(s) em users.");
    }

    foreach (['cafe' => 'cafe_usuarios', 'loja' => 'loja_usuarios', 'bazar' => 'bazar_usuarios'] as $slug => $table) {
        rev_all_review_native_coverage($pdo, $slug, $table);
    }

    rev_all_section('Fase 2 — Catequistas (CTQ)');
    if (rev_all_enum_has($pdo, 'ctq')) {
        rev_all_ok('ENUM module_slug inclui ctq.');
    } else {
        rev_all_fail('ENUM module_slug sem ctq.');
    }
    if (file_exists(__DIR__ . '/../modules/Catequistas/config/database.php')) {
        require_once __DIR__ . '/../modules/Catequistas/config/database.php';
        rev_all_review_native_coverage($pdo, 'ctq', ctq_t('usuarios'), 'none');
    } else {
        rev_all_warn('Modulo Catequistas/config/database.php ausente.');
    }

    rev_all_section('Fase 3 — Secretaria');
    if (rev_all_enum_has($pdo, 'secretaria')) {
        rev_all_ok('ENUM module_slug inclui secretaria.');
    } else {
        rev_all_fail('ENUM module_slug sem secretaria.');
    }
    rev_all_review_portal_slug($pdo, 'secretaria');

    rev_all_section('Fase 4 — Membros');
    if (rev_all_enum_has($pdo, 'membros')) {
        rev_all_ok('ENUM module_slug inclui membros.');
    } else {
        rev_all_fail('ENUM module_slug sem membros.');
    }
    rev_all_review_native_coverage($pdo, 'membros', 'membros_modulo_usuarios', 'none');

    rev_all_section('Fase 5 — Eventos + Sistema');
    foreach (['eventos', 'sistema'] as $slug) {
        if (rev_all_enum_has($pdo, $slug)) {
            rev_all_ok("ENUM module_slug inclui {$slug}.");
        } else {
            rev_all_fail("ENUM module_slug sem {$slug}.");
        }
        rev_all_review_portal_slug($pdo, $slug);
    }

    rev_all_section('Fase 6a — Pastoral Social');
    if (rev_all_enum_has($pdo, 'pastoral_social')) {
        rev_all_ok('ENUM module_slug inclui pastoral_social.');
    } else {
        rev_all_fail('ENUM module_slug sem pastoral_social.');
    }
    if (file_exists(__DIR__ . '/../modules/pastoral_social/config/database.php')) {
        require_once __DIR__ . '/../modules/pastoral_social/config/database.php';
        rev_all_review_tipo_acesso_native($pdo, 'pastoral_social', ps_tbl('system_users'));
    }

    rev_all_section('Fase 6b — Obras');
    if (rev_all_enum_has($pdo, 'obras')) {
        rev_all_ok('ENUM module_slug inclui obras.');
    } else {
        rev_all_fail('ENUM module_slug sem obras.');
    }
    rev_all_review_tipo_acesso_native($pdo, 'obras', 'obras_system_users');

    rev_all_section('ENUM completo vs config');
    foreach (gerencial_unified_module_slugs() as $slug) {
        if (rev_all_enum_has($pdo, $slug)) {
            rev_all_ok("Slug configurado presente no ENUM: {$slug}.");
        } else {
            rev_all_fail("Slug configurado ausente no ENUM: {$slug}.");
        }
    }
}

/**
 * @return array<string, array<string, mixed>>
 */
function admin_geral_modules_config(PDO $pdo): array
{
    $loginUser = ADMIN_GERAL_LOGIN_USERNAME;
    $modules = [];

    foreach (gerencial_unified_module_slugs() as $slug) {
        $modules[$slug] = [
            'enabled' => true,
            'grupo_id' => null,
            'is_active' => 1,
        ];
    }

    $modules['cafe']['grupo_id'] = rev_all_pick_grupo($pdo, 'cafe_grupos');
    $modules['loja']['grupo_id'] = rev_all_pick_grupo($pdo, 'loja_grupos');
    $modules['bazar']['grupo_id'] = rev_all_pick_grupo($pdo, 'bazar_grupos');

    $modules['ctq']['tipo_usuario'] = 'admin';
    $modules['ctq']['area_acesso'] = 'geral';
    $modules['ctq']['login_usuario'] = $loginUser;

    $modules['membros']['papel'] = 'admin';
    $modules['membros']['login_username'] = $loginUser;

    $modules['pastoral_social']['tipo_acesso'] = 'Administrador';
    $modules['pastoral_social']['login_username'] = $loginUser;

    $modules['obras']['tipo_acesso'] = 'Administrador';
    $modules['obras']['login_username'] = $loginUser;

    return $modules;
}

function admin_geral_extra_json(string $slug, array $cfg): ?string
{
    if (!in_array($slug, gerencial_unified_extra_module_slugs(), true)) {
        return null;
    }

    if ($slug === 'ctq') {
        return json_encode([
            'tipo_usuario' => 'admin',
            'area_acesso' => 'geral',
            'login_usuario' => $cfg['login_usuario'] ?? ADMIN_GERAL_LOGIN_USERNAME,
        ], JSON_UNESCAPED_UNICODE);
    }
    if ($slug === 'membros') {
        return json_encode([
            'papel' => 'admin',
            'login_username' => $cfg['login_username'] ?? ADMIN_GERAL_LOGIN_USERNAME,
        ], JSON_UNESCAPED_UNICODE);
    }
    if (in_array($slug, ['pastoral_social', 'obras'], true)) {
        return json_encode([
            'tipo_acesso' => $cfg['tipo_acesso'] ?? 'Administrador',
            'login_username' => $cfg['login_username'] ?? ADMIN_GERAL_LOGIN_USERNAME,
        ], JSON_UNESCAPED_UNICODE);
    }

    return null;
}

function admin_geral_seed(PDO $pdo, bool $resetPassword): void
{
    rev_all_section('Admin geral — criar/atualizar conta multi-modulo');

    if (!unified_is_enabled($pdo)) {
        rev_all_fail('user_modulos ausente — impossivel criar admin geral.');
        return;
    }

    $email = strtolower(ADMIN_GERAL_EMAIL);
    $modules = admin_geral_modules_config($pdo);

    foreach (['cafe' => 'cafe_grupos', 'loja' => 'loja_grupos', 'bazar' => 'bazar_grupos'] as $slug => $table) {
        if ($modules[$slug]['grupo_id'] === null && unified_table_exists($pdo, $table)) {
            rev_all_warn("{$slug}: nenhum grupo em {$table} — vinculo sem grupo_id.");
        }
    }

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $userId = (int) ($st->fetchColumn() ?: 0);
        $isNew = $userId <= 0;

        if ($isNew) {
            $cols = ['username', 'password', 'full_name', 'email', 'module_access', 'role', 'is_active'];
            $vals = [$email, password_hash(ADMIN_GERAL_PASSWORD, PASSWORD_DEFAULT), ADMIN_GERAL_FULL_NAME, $email, 'cafe', 'admin', 1];
            if (unified_users_has_membro_id($pdo)) {
                $cols[] = 'membro_id';
                $vals[] = null;
            }
            $pdo->prepare('INSERT INTO users (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
                ->execute($vals);
            $userId = (int) $pdo->lastInsertId();
            rev_all_ok('Conta users criada (id=' . $userId . ').');
        } else {
            $sets = ['full_name = ?', 'is_active = 1', 'role = \'admin\''];
            $params = [ADMIN_GERAL_FULL_NAME];
            if ($resetPassword) {
                $sets[] = 'password = ?';
                $params[] = password_hash(ADMIN_GERAL_PASSWORD, PASSWORD_DEFAULT);
            }
            $params[] = $userId;
            $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
            rev_all_ok('Conta users atualizada (id=' . $userId . ').');
        }

        foreach (gerencial_unified_module_slugs() as $slug) {
            $cfg = $modules[$slug];
            $extraJson = admin_geral_extra_json($slug, $cfg);
            $grupoId = $cfg['grupo_id'] ?? null;

            $stMod = $pdo->prepare('SELECT id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
            $stMod->execute([$userId, $slug]);
            $modId = $stMod->fetchColumn();

            if ($modId) {
                if ($extraJson !== null && unified_user_modulos_has_extra_json($pdo)) {
                    $pdo->prepare('UPDATE user_modulos SET grupo_id = ?, is_active = 1, extra_json = ? WHERE id = ?')
                        ->execute([$grupoId, $extraJson, (int) $modId]);
                } else {
                    $pdo->prepare('UPDATE user_modulos SET grupo_id = ?, is_active = 1 WHERE id = ?')
                        ->execute([$grupoId, (int) $modId]);
                }
            } elseif ($extraJson !== null && unified_user_modulos_has_extra_json($pdo)) {
                $pdo->prepare('INSERT INTO user_modulos (user_id, module_slug, grupo_id, native_user_id, extra_json, is_active) VALUES (?, ?, ?, NULL, ?, 1)')
                    ->execute([$userId, $slug, $grupoId, $extraJson]);
            } else {
                $pdo->prepare('INSERT INTO user_modulos (user_id, module_slug, grupo_id, native_user_id, is_active) VALUES (?, ?, ?, NULL, 1)')
                    ->execute([$userId, $slug, $grupoId]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        rev_all_fail('Erro ao salvar admin geral: ' . $e->getMessage());
        return;
    }

    rev_all_ok('Vinculos user_modulos atualizados para todos os modulos: ' . implode(', ', gerencial_unified_module_slugs()) . '.');

    foreach (gerencial_unified_native_mirror_slugs() as $slug) {
        try {
            $table = unified_native_table_for_slug($slug);
            if (!unified_table_exists($pdo, $table)) {
                rev_all_warn("Sync nativo {$slug} ignorado — tabela {$table} ausente.");
                continue;
            }
            unified_sync_module_native($pdo, $userId, $slug);
            rev_all_ok("Espelho nativo sincronizado: {$slug}.");
        } catch (Throwable $e) {
            rev_all_warn("Sync nativo {$slug}: " . $e->getMessage());
        }
    }

    $linked = (int) $pdo->query('SELECT COUNT(*) FROM user_modulos WHERE user_id = ' . $userId . ' AND is_active = 1')->fetchColumn();
    $expected = count(gerencial_unified_module_slugs());
    if ($linked === $expected) {
        rev_all_ok("Admin geral com {$linked}/{$expected} modulos ativos.");
    } else {
        rev_all_fail("Admin geral com {$linked}/{$expected} modulos ativos.");
    }

    echo PHP_EOL . '--- Credenciais admin geral ---' . PHP_EOL;
    echo 'E-mail: ' . ADMIN_GERAL_EMAIL . PHP_EOL;
    if ($isNew || $resetPassword) {
        echo 'Senha:  ' . ADMIN_GERAL_PASSWORD . PHP_EOL;
    } else {
        echo 'Senha:  (mantida — use --reset-password para redefinir para ' . ADMIN_GERAL_PASSWORD . ')' . PHP_EOL;
    }
    echo 'Login username (CTQ/Membros/Pastoral/Obras): ' . ADMIN_GERAL_LOGIN_USERNAME . PHP_EOL;
    echo 'Entrada: auth/unified_login.php' . PHP_EOL;
}

// --- execucao ---

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    rev_all_fail('Conexao: ' . $e->getMessage());
    exit(1);
}

echo PHP_EOL . 'Revisao completa — login unificado (Fases 1–6)' . PHP_EOL;

if (!$adminOnly) {
    rev_all_run($pdo);
}

if (!$reviewOnly) {
    admin_geral_seed($pdo, $resetPassword || $adminOnly);
}

rev_all_section('Resumo final');
echo "Falhas criticas: {$issues}" . PHP_EOL;
echo "Avisos:          {$warnings}" . PHP_EOL;

if ($issues > 0) {
    rev_all_fail('Revisao concluida com pendencias.');
    exit(1);
}

rev_all_ok('Revisao concluida sem falhas criticas.');
exit(0);

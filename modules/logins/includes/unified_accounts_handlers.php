<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../config/module_accounts.php';
require_once __DIR__ . '/../../../config/unified_auth.php';
require_once __DIR__ . '/../../../config/unified_native_sync.php';
require_once __DIR__ . '/../../cafe/includes/cafe_usuario_membro.php';
require_once __DIR__ . '/../../loja/includes/loja_usuario_membro.php';
require_once __DIR__ . '/../../bazar/includes/bazar_usuario_membro.php';
require_once __DIR__ . '/../../Catequistas/config/ctq_usuario_membro.php';
require_once __DIR__ . '/../../membros/includes/auto_link_sao_pedro_store.php';

function logins_unified_table_ready(PDO $pdo): bool
{
    return unified_is_enabled($pdo);
}

/**
 * @return array<int, array<string, mixed>>
 */
function logins_unified_fetch_accounts(PDO $pdo, string $search = '', string $moduleFilter = ''): array
{
    if (!logins_unified_table_ready($pdo)) {
        return [];
    }

    if ($moduleFilter !== '' && !in_array($moduleFilter, gerencial_unified_module_slugs(), true)) {
        $moduleFilter = '';
    }

    $sql = '
        SELECT u.id, u.email, u.full_name, u.is_active, u.membro_id, u.created_at, u.last_access,
               GROUP_CONCAT(DISTINCT um.module_slug ORDER BY um.module_slug SEPARATOR \', \') AS modulos
        FROM users u
    ';
    $params = [];

    if ($moduleFilter !== '') {
        $sql .= '
        INNER JOIN user_modulos um_filter ON um_filter.user_id = u.id
            AND um_filter.module_slug = ?
            AND um_filter.is_active = 1
        ';
        $params[] = $moduleFilter;
    }

    $sql .= '
        LEFT JOIN user_modulos um ON um.user_id = u.id AND um.is_active = 1
        WHERE u.email IS NOT NULL AND TRIM(u.email) <> \'\'
    ';

    if ($search !== '') {
        $sql .= ' AND (u.email LIKE ? OR u.full_name LIKE ?) ';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    $sql .= ' GROUP BY u.id ORDER BY u.email ASC';

    $st = $pdo->prepare($sql);
    $st->execute($params);

    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * @return array<string, array<string, mixed>>
 */
function logins_unified_modules_from_post(): array
{
    $out = [];
    foreach (gerencial_unified_module_slugs() as $slug) {
        $enabled = isset($_POST['unified_mod_' . $slug]);
        if ($slug === 'ctq') {
            $tipo = $_POST['unified_ctq_tipo_usuario'] ?? 'catequista';
            $area = trim($_POST['unified_ctq_area_acesso'] ?? 'crisma');
            $out[$slug] = [
                'enabled' => $enabled,
                'grupo_id' => null,
                'is_active' => $enabled ? 1 : 0,
                'tipo_usuario' => $tipo,
                'area_acesso' => $area,
                'login_usuario' => trim($_POST['unified_ctq_login_usuario'] ?? ''),
            ];
            continue;
        }
        if ($slug === 'membros') {
            $papel = $_POST['unified_membros_papel'] ?? 'coordenador';
            $out[$slug] = [
                'enabled' => $enabled,
                'grupo_id' => null,
                'is_active' => $enabled ? 1 : 0,
                'papel' => $papel,
                'login_username' => trim($_POST['unified_membros_login_username'] ?? ''),
            ];
            continue;
        }
        if (in_array($slug, ['pastoral_social', 'obras'], true)) {
            $tipo = $_POST['unified_' . $slug . '_tipo_acesso'] ?? 'Operador';
            $out[$slug] = [
                'enabled' => $enabled,
                'grupo_id' => null,
                'is_active' => $enabled ? 1 : 0,
                'tipo_acesso' => $tipo,
                'login_username' => trim($_POST['unified_' . $slug . '_login_username'] ?? ''),
            ];
            continue;
        }
        if ($slug === 'secretaria') {
            $out[$slug] = [
                'enabled' => $enabled,
                'grupo_id' => null,
                'is_active' => $enabled ? 1 : 0,
            ];
            continue;
        }
        if (in_array($slug, ['eventos', 'sistema'], true)) {
            $out[$slug] = [
                'enabled' => $enabled,
                'grupo_id' => null,
                'is_active' => $enabled ? 1 : 0,
            ];
            continue;
        }
        $grupoRaw = $_POST['unified_grupo_' . $slug] ?? '';
        $grupoId = $grupoRaw === '' ? null : (int) $grupoRaw;
        $out[$slug] = [
            'enabled' => $enabled,
            'grupo_id' => $grupoId,
            'is_active' => $enabled ? 1 : 0,
        ];
    }

    return $out;
}

function logins_unified_validate_grupo(PDO $pdo, string $moduleSlug, ?int $grupoId): void
{
    if ($grupoId === null) {
        return;
    }
    $tables = [
        'cafe' => 'cafe_grupos',
        'loja' => 'loja_grupos',
        'bazar' => 'bazar_grupos',
    ];
    $table = $tables[$moduleSlug] ?? null;
    if (!$table || !logins_native_table_exists($pdo, $table)) {
        throw new RuntimeException('Grupos do modulo ' . $moduleSlug . ' indisponiveis.');
    }
    $st = $pdo->prepare("SELECT id FROM `{$table}` WHERE id = ? LIMIT 1");
    $st->execute([$grupoId]);
    if (!$st->fetch()) {
        throw new RuntimeException('Grupo invalido para ' . $moduleSlug . '.');
    }
}

function logins_save_unified_account(PDO $pdo): void
{
    if (!logins_unified_table_ready($pdo)) {
        throw new RuntimeException('Execute database/migracao_unificar_logins_fase1.sql antes de usar contas unificadas.');
    }

    $id = (int) ($_POST['unified_id'] ?? 0);
    $email = strtolower(trim($_POST['unified_email'] ?? ''));
    $fullName = trim($_POST['unified_full_name'] ?? '');
    $password = $_POST['unified_password'] ?? '';
    $isActive = isset($_POST['unified_is_active']) ? 1 : 0;
    $membroRaw = trim($_POST['unified_membro_id'] ?? '');
    $membroId = $membroRaw === '' ? null : $membroRaw;
    $modules = logins_unified_modules_from_post();

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('E-mail invalido.');
    }
    if ($id <= 0 && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }
    if ($password !== '' && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A nova senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }
    if ($membroId !== null && !preg_match('/^[a-f0-9\-]{36}$/i', $membroId)) {
        throw new RuntimeException('ID do membro invalido (UUID).');
    }
    if ($membroId !== null) {
        $chk = $pdo->prepare('SELECT id FROM membros_membros WHERE id = ? LIMIT 1');
        $chk->execute([$membroId]);
        if (!$chk->fetch()) {
            throw new RuntimeException('Membro nao encontrado.');
        }
    }

    $hasAnyModule = false;
    $requiresAdminRole = false;
    foreach ($modules as $slug => $cfg) {
        if (empty($cfg['enabled'])) {
            continue;
        }
        $hasAnyModule = true;
        if ($slug === 'sistema') {
            $requiresAdminRole = true;
        }
        if ($slug === 'ctq') {
            $tipo = (string) ($cfg['tipo_usuario'] ?? 'catequista');
            if (!in_array($tipo, ['admin', 'coordenador', 'catequista'], true)) {
                throw new RuntimeException('Tipo de usuario CTQ invalido.');
            }
            $area = (string) ($cfg['area_acesso'] ?? 'crisma');
            if ($tipo === 'admin') {
                $modules[$slug]['area_acesso'] = 'geral';
            } elseif (!in_array($area, ['crisma', 'catequese'], true)) {
                throw new RuntimeException('Area de acesso CTQ invalida.');
            }
            if ($tipo !== 'admin' && $membroId === null) {
                throw new RuntimeException('Catequistas (nao admin): vincule um membro na conta unificada.');
            }
        } elseif ($slug === 'membros') {
            $papel = (string) ($cfg['papel'] ?? 'coordenador');
            if (!in_array($papel, ['admin', 'coordenador', 'membro'], true)) {
                throw new RuntimeException('Papel Membros invalido (admin, coordenador ou membro).');
            }
        } elseif (in_array($slug, ['pastoral_social', 'obras'], true)) {
            $tipo = (string) ($cfg['tipo_acesso'] ?? 'Operador');
            if (!in_array($tipo, ['Administrador', 'Operador'], true)) {
                throw new RuntimeException('Tipo de acesso invalido (Administrador ou Operador).');
            }
        } elseif ($slug === 'sistema') {
            // perfil admin obrigatorio — aplicado no save abaixo
        } elseif ($slug !== 'secretaria' && $slug !== 'eventos' && !in_array($slug, ['pastoral_social', 'obras'], true)) {
            logins_unified_validate_grupo($pdo, $slug, $cfg['grupo_id'] ?? null);
        }
    }
    if (!$hasAnyModule) {
        throw new RuntimeException('Selecione ao menos um modulo.');
    }

    if ($id > 0) {
        assertUnifiedKeepsSistemaAdmin($pdo, $id, $modules, $isActive);
    }

    $saveRole = $requiresAdminRole ? 'admin' : 'user';

    $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $dup->execute([$email, $id]);
    if ($dup->fetch()) {
        throw new RuntimeException('Ja existe uma conta com este e-mail.');
    }

    $params = ['pool' => 'unificado'];
    $username = $email;
    $displayName = $fullName !== '' ? $fullName : $username;
    $hasMembroCol = unified_users_has_membro_id($pdo);

    $pdo->beginTransaction();
    try {
        if ($id > 0) {
            $sets = ['email = ?', 'full_name = ?', 'is_active = ?'];
            $vals = [$email, $displayName, $isActive];
            if ($hasMembroCol) {
                $sets[] = 'membro_id = ?';
                $vals[] = $membroId;
            }
            if ($password !== '') {
                $sets[] = 'password = ?';
                $vals[] = password_hash($password, PASSWORD_DEFAULT);
            }
            $vals[] = $id;
            $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
            $userId = $id;
            $params['edit_unificado'] = $id;
        } else {
            if ($hasMembroCol) {
                $pdo->prepare('
                    INSERT INTO users (username, password, full_name, email, membro_id, module_access, role, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ')->execute([
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $displayName,
                    $email,
                    $membroId,
                    'cafe',
                    $saveRole,
                    $isActive,
                ]);
            } else {
                $pdo->prepare('
                    INSERT INTO users (username, password, full_name, email, module_access, role, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ')->execute([
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $displayName,
                    $email,
                    'cafe',
                    $saveRole,
                    $isActive,
                ]);
            }
            $userId = (int) $pdo->lastInsertId();
        }

        foreach (gerencial_unified_module_slugs() as $slug) {
            $cfg = $modules[$slug];
            $st = $pdo->prepare('SELECT id, native_user_id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
            $st->execute([$userId, $slug]);
            $existing = $st->fetch(PDO::FETCH_ASSOC);

            $extraJson = null;
            if ($slug === 'ctq' && !empty($cfg['enabled']) && unified_user_modulos_has_extra_json($pdo)) {
                $loginUser = trim((string) ($cfg['login_usuario'] ?? ''));
                if ($loginUser === '') {
                    $loginUser = strstr($email, '@', true) ?: $email;
                }
                $extraJson = json_encode([
                    'tipo_usuario' => $cfg['tipo_usuario'] ?? 'catequista',
                    'area_acesso' => ($cfg['tipo_usuario'] ?? '') === 'admin' ? 'geral' : ($cfg['area_acesso'] ?? 'crisma'),
                    'login_usuario' => $loginUser,
                ], JSON_UNESCAPED_UNICODE);
            } elseif ($slug === 'membros' && !empty($cfg['enabled']) && unified_user_modulos_has_extra_json($pdo)) {
                $loginUser = trim((string) ($cfg['login_username'] ?? ''));
                if ($loginUser === '') {
                    $loginUser = strstr($email, '@', true) ?: $email;
                }
                $extraJson = json_encode([
                    'papel' => $cfg['papel'] ?? 'coordenador',
                    'login_username' => $loginUser,
                ], JSON_UNESCAPED_UNICODE);
            } elseif (in_array($slug, ['pastoral_social', 'obras'], true) && !empty($cfg['enabled']) && unified_user_modulos_has_extra_json($pdo)) {
                $loginUser = trim((string) ($cfg['login_username'] ?? ''));
                if ($loginUser === '') {
                    $loginUser = strstr($email, '@', true) ?: $email;
                }
                $extraJson = json_encode([
                    'tipo_acesso' => $cfg['tipo_acesso'] ?? 'Operador',
                    'login_username' => $loginUser,
                ], JSON_UNESCAPED_UNICODE);
            }

            if ($cfg['enabled']) {
                $modActive = $isActive ? 1 : 0;
                $grupoId = $cfg['grupo_id'] ?? null;
                if ($existing) {
                    if ($extraJson !== null) {
                        $pdo->prepare('UPDATE user_modulos SET grupo_id = ?, is_active = ?, extra_json = ? WHERE id = ?')
                            ->execute([$grupoId, $modActive, $extraJson, (int) $existing['id']]);
                    } else {
                        $pdo->prepare('UPDATE user_modulos SET grupo_id = ?, is_active = ? WHERE id = ?')
                            ->execute([$grupoId, $modActive, (int) $existing['id']]);
                    }
                } elseif ($extraJson !== null) {
                    $pdo->prepare('
                        INSERT INTO user_modulos (user_id, module_slug, grupo_id, native_user_id, extra_json, is_active)
                        VALUES (?, ?, ?, NULL, ?, ?)
                    ')->execute([$userId, $slug, $grupoId, $extraJson, $modActive]);
                } else {
                    $pdo->prepare('
                        INSERT INTO user_modulos (user_id, module_slug, grupo_id, native_user_id, is_active)
                        VALUES (?, ?, ?, NULL, ?)
                    ')->execute([$userId, $slug, $grupoId, $modActive]);
                }
            } elseif ($existing) {
                $pdo->prepare('UPDATE user_modulos SET is_active = 0 WHERE id = ?')->execute([(int) $existing['id']]);
                if (in_array($slug, gerencial_unified_native_mirror_slugs(), true)) {
                    $nativeId = (int) ($existing['native_user_id'] ?? 0);
                    if ($nativeId > 0) {
                        $table = unified_native_table_for_slug($slug);
                        $pdo->prepare("UPDATE `{$table}` SET ativo = 0 WHERE id = ?")->execute([$nativeId]);
                    }
                }
            }
        }

        if ($requiresAdminRole) {
            $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$userId]);
        }

        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    if ($isActive) {
        try {
            unified_sync_all_modules_for_user($pdo, $userId, $modules);
        } catch (Throwable $syncErr) {
            $msg = $id > 0 ? 'Conta atualizada, mas falha ao sincronizar espelhos nativos: ' : 'Conta criada, mas falha ao sincronizar espelhos nativos: ';
            redirectWithMessage('error', $msg . $syncErr->getMessage(), $params);
            return;
        }
    }

    redirectWithMessage('success', $id > 0 ? 'Conta unificada atualizada.' : 'Conta unificada criada.', $params);
}

function logins_deactivate_unified_account(PDO $pdo): void
{
    $id = (int) ($_POST['unified_id'] ?? 0);
    if ($id <= 0) {
        throw new RuntimeException('Registro invalido.');
    }
    if ($id === (int) ($_SESSION['login_manager_user_id'] ?? 0)) {
        throw new RuntimeException('Voce nao pode desativar o usuario em uso nesta sessao.');
    }
    if (unified_user_has_module($pdo, $id, 'sistema') && countActiveSistemaUsers($pdo) <= 1) {
        throw new RuntimeException('Nao e possivel desativar o ultimo administrador ativo do modulo Sistema.');
    }
    $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([$id]);
    $pdo->prepare('UPDATE user_modulos SET is_active = 0 WHERE user_id = ?')->execute([$id]);
    foreach (gerencial_unified_native_mirror_slugs() as $slug) {
        $st = $pdo->prepare('SELECT native_user_id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
        $st->execute([$id, $slug]);
        $nativeId = (int) ($st->fetchColumn() ?: 0);
        if ($nativeId > 0) {
            $table = unified_native_table_for_slug($slug);
            $pdo->prepare("UPDATE `{$table}` SET ativo = 0 WHERE id = ?")->execute([$nativeId]);
        }
    }
    redirectWithMessage('success', 'Conta unificada desativada.', ['pool' => 'unificado']);
}

function logins_delete_unified_account(PDO $pdo): void
{
    $id = (int) ($_POST['unified_id'] ?? 0);
    if ($id <= 0) {
        throw new RuntimeException('Registro invalido.');
    }
    if ($id === (int) ($_SESSION['login_manager_user_id'] ?? 0)) {
        throw new RuntimeException('Nao e possivel excluir o usuario em uso nesta sessao.');
    }

    assertCanDeleteUnifiedUser($pdo, $id);

    $pdo->beginTransaction();
    try {
        foreach (gerencial_unified_native_mirror_slugs() as $slug) {
            $st = $pdo->prepare('SELECT native_user_id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1');
            $st->execute([$id, $slug]);
            $nativeId = (int) ($st->fetchColumn() ?: 0);
            if ($nativeId > 0) {
                $table = unified_native_table_for_slug($slug);
                $pdo->prepare("DELETE FROM `{$table}` WHERE id = ?")->execute([$nativeId]);
            }
        }
        $pdo->prepare('DELETE FROM user_modulos WHERE user_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $msg = $e->getMessage();
        if (stripos($msg, 'foreign key') !== false || stripos($msg, '1451') !== false) {
            throw new RuntimeException('Nao foi possivel excluir: existem registros vinculados. Use Desativar.');
        }
        throw new RuntimeException('Erro ao excluir conta unificada.');
    }

    redirectWithMessage('success', 'Conta unificada excluida.', ['pool' => 'unificado']);
}

function logins_unified_fetch_user_modulos(PDO $pdo, int $userId): array
{
    $out = [];
    foreach (gerencial_unified_module_slugs() as $slug) {
        $out[$slug] = [
            'enabled' => false,
            'grupo_id' => '',
            'is_active' => 0,
            'tipo_usuario' => 'catequista',
            'area_acesso' => 'crisma',
            'login_usuario' => '',
            'papel' => 'coordenador',
            'login_username' => '',
            'tipo_acesso' => 'Operador',
        ];
    }
    if ($userId <= 0 || !logins_unified_table_ready($pdo)) {
        return $out;
    }
    $st = $pdo->prepare('SELECT module_slug, grupo_id, is_active, extra_json FROM user_modulos WHERE user_id = ?');
    $st->execute([$userId]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $slug = (string) $row['module_slug'];
        if (!isset($out[$slug])) {
            continue;
        }
        $extra = unified_decode_extra_json($row['extra_json'] ?? null);
        $out[$slug] = [
            'enabled' => (int) $row['is_active'] === 1,
            'grupo_id' => $row['grupo_id'] !== null ? (string) $row['grupo_id'] : '',
            'is_active' => (int) $row['is_active'],
            'tipo_usuario' => (string) ($extra['tipo_usuario'] ?? 'catequista'),
            'area_acesso' => (string) ($extra['area_acesso'] ?? 'crisma'),
            'login_usuario' => (string) ($extra['login_usuario'] ?? ''),
            'papel' => (string) ($extra['papel'] ?? 'coordenador'),
            'login_username' => (string) ($extra['login_username'] ?? ''),
            'tipo_acesso' => (string) ($extra['tipo_acesso'] ?? 'Operador'),
        ];
    }

    return $out;
}

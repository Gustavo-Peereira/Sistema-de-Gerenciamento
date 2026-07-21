<?php
declare(strict_types=1);

require_once __DIR__ . '/module_accounts.php';
require_once __DIR__ . '/unified_native_sync.php';

function unified_normalize_email(string $email): string
{
    return strtolower(trim($email));
}

/**
 * @return array<string, mixed>|null
 */
function unified_authenticate(PDO $pdo, string $email, string $password): ?array
{
    if (!unified_is_enabled($pdo)) {
        return null;
    }

    $email = unified_normalize_email($email);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return null;
    }

    $st = $pdo->prepare('
        SELECT id, email, password, full_name, membro_id, is_active
        FROM users
        WHERE email = ? AND is_active = 1
        LIMIT 1
    ');
    $st->execute([$email]);
    $user = $st->fetch(PDO::FETCH_ASSOC);
    if (!$user || !password_verify($password, (string) $user['password'])) {
        return null;
    }

    $pdo->prepare('UPDATE users SET last_access = NOW() WHERE id = ?')->execute([(int) $user['id']]);

    return $user;
}

/**
 * Autentica Catequistas pelo login nativo (campo usuario) em extra_json.
 *
 * @return array{handled:bool,error:?string,fallback:bool}
 */
function unified_try_ctq_login_by_usuario(PDO $pdo, string $loginUsuario, string $password): array
{
    if (!unified_is_enabled($pdo)) {
        return ['handled' => false, 'error' => null, 'fallback' => true];
    }

    $loginUsuario = trim($loginUsuario);
    if ($loginUsuario === '' || !unified_user_modulos_has_extra_json($pdo)) {
        return ['handled' => false, 'error' => null, 'fallback' => true];
    }

    $st = $pdo->prepare("
        SELECT u.id, u.email, u.password, u.full_name, u.is_active
        FROM users u
        INNER JOIN user_modulos um ON um.user_id = u.id AND um.module_slug = 'ctq' AND um.is_active = 1
        WHERE u.is_active = 1
          AND JSON_UNQUOTE(JSON_EXTRACT(um.extra_json, '$.login_usuario')) = ?
        LIMIT 1
    ");
    $st->execute([$loginUsuario]);
    $user = $st->fetch(PDO::FETCH_ASSOC);
    if (!$user || !password_verify($password, (string) $user['password'])) {
        return ['handled' => false, 'error' => null, 'fallback' => true];
    }

    try {
        unified_start_module_session($pdo, (int) $user['id'], 'ctq');
    } catch (Throwable $e) {
        return ['handled' => true, 'error' => $e->getMessage(), 'fallback' => false];
    }

    return ['handled' => true, 'error' => null, 'fallback' => false];
}

/**
 * Autentica Membros pelo login nativo (username) em extra_json.
 *
 * @return array{handled:bool,error:?string,fallback:bool}
 */
function unified_try_membros_login_by_username(PDO $pdo, string $username, string $password): array
{
    if (!unified_is_enabled($pdo)) {
        return ['handled' => false, 'error' => null, 'fallback' => true];
    }

    $username = trim($username);
    if ($username === '' || !unified_user_modulos_has_extra_json($pdo)) {
        return ['handled' => false, 'error' => null, 'fallback' => true];
    }

    $st = $pdo->prepare("
        SELECT u.id, u.email, u.password, u.full_name, u.is_active
        FROM users u
        INNER JOIN user_modulos um ON um.user_id = u.id AND um.module_slug = 'membros' AND um.is_active = 1
        WHERE u.is_active = 1
          AND JSON_UNQUOTE(JSON_EXTRACT(um.extra_json, '$.login_username')) = ?
        LIMIT 1
    ");
    $st->execute([$username]);
    $user = $st->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($password, (string) $user['password'])) {
        try {
            unified_start_module_session($pdo, (int) $user['id'], 'membros');
        } catch (Throwable $e) {
            return ['handled' => true, 'error' => $e->getMessage(), 'fallback' => false];
        }

        return ['handled' => true, 'error' => null, 'fallback' => false];
    }

    $stNat = $pdo->prepare(
        'SELECT id, password FROM membros_modulo_usuarios WHERE username = ? AND ativo = 1 LIMIT 1'
    );
    $stNat->execute([$username]);
    $nat = $stNat->fetch(PDO::FETCH_ASSOC);
    if ($nat && password_verify($password, (string) $nat['password'])) {
        try {
            unified_bootstrap_membros_session($pdo, (int) $nat['id']);
        } catch (Throwable $e) {
            return ['handled' => true, 'error' => $e->getMessage(), 'fallback' => false];
        }

        return ['handled' => true, 'error' => null, 'fallback' => false];
    }

    return ['handled' => false, 'error' => null, 'fallback' => true];
}

/**
 * Autentica Pastoral Social pelo login nativo (username) em extra_json.
 *
 * @return array{handled:bool,error:?string,fallback:bool}
 */
function unified_try_pastoral_login_by_username(PDO $pdo, string $username, string $password): array
{
    return unified_try_tipo_acesso_login_by_username($pdo, $username, $password, 'pastoral_social');
}

/**
 * Autentica Obras pelo login nativo (username) em extra_json.
 *
 * @return array{handled:bool,error:?string,fallback:bool}
 */
function unified_try_obras_login_by_username(PDO $pdo, string $username, string $password): array
{
    return unified_try_tipo_acesso_login_by_username($pdo, $username, $password, 'obras');
}

/**
 * @return array{handled:bool,error:?string,fallback:bool}
 */
function unified_try_tipo_acesso_login_by_username(PDO $pdo, string $username, string $password, string $moduleSlug): array
{
    if (!unified_is_enabled($pdo)) {
        return ['handled' => false, 'error' => null, 'fallback' => true];
    }

    $username = trim($username);
    if ($username === '' || !unified_user_modulos_has_extra_json($pdo)) {
        return ['handled' => false, 'error' => null, 'fallback' => true];
    }

    $st = $pdo->prepare("
        SELECT u.id, u.email, u.password, u.full_name, u.is_active
        FROM users u
        INNER JOIN user_modulos um ON um.user_id = u.id AND um.module_slug = ? AND um.is_active = 1
        WHERE u.is_active = 1
          AND JSON_UNQUOTE(JSON_EXTRACT(um.extra_json, '$.login_username')) = ?
        LIMIT 1
    ");
    $st->execute([$moduleSlug, $username]);
    $user = $st->fetch(PDO::FETCH_ASSOC);
    if (!$user || !password_verify($password, (string) $user['password'])) {
        return ['handled' => false, 'error' => null, 'fallback' => true];
    }

    try {
        unified_start_module_session($pdo, (int) $user['id'], $moduleSlug);
    } catch (Throwable $e) {
        return ['handled' => true, 'error' => $e->getMessage(), 'fallback' => false];
    }

    return ['handled' => true, 'error' => null, 'fallback' => false];
}

function unified_bootstrap_secretaria_session(PDO $pdo, int $userId): void
{
    unified_bootstrap_users_portal_session($pdo, $userId, 'secretaria');
}

function unified_bootstrap_eventos_session(PDO $pdo, int $userId): void
{
    unified_bootstrap_users_portal_session($pdo, $userId, 'eventos');
}

/**
 * Sessao portal generica (users + module_*), sem espelho nativo.
 */
function unified_bootstrap_users_portal_session(PDO $pdo, int $userId, string $moduleAccess): void
{
    $st = $pdo->prepare('SELECT id, username, email, role, is_active FROM users WHERE id = ? AND is_active = 1 LIMIT 1');
    $st->execute([$userId]);
    $user = $st->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        throw new RuntimeException('Conta nao encontrada para o modulo ' . $moduleAccess . '.');
    }

    $_SESSION['module_user_id'] = (int) $user['id'];
    $_SESSION['module_username'] = (string) $user['username'];
    $_SESSION['module_access'] = $moduleAccess;
    $_SESSION['module_logged_in'] = true;
    $_SESSION['module_login_time'] = time();
    $_SESSION['module_role'] = (($user['role'] ?? 'user') === 'admin') ? 'admin' : 'user';
    $_SESSION['module_membro_id'] = null;
    $_SESSION['module_auth_source'] = 'users';
}

function unified_bootstrap_sistema_session(PDO $pdo, int $userId): void
{
    $st = $pdo->prepare('SELECT id, username, email, full_name, role, is_active FROM users WHERE id = ? AND is_active = 1 LIMIT 1');
    $st->execute([$userId]);
    $user = $st->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        throw new RuntimeException('Conta administrador Sistema nao encontrada.');
    }
    if (($user['role'] ?? 'user') !== 'admin') {
        throw new RuntimeException('Acesso Sistema exige perfil administrador.');
    }

    $_SESSION['login_manager_authenticated'] = true;
    $_SESSION['login_manager_user_id'] = (int) $user['id'];
    $_SESSION['login_manager_username'] = (string) $user['username'];
    $_SESSION['login_manager_name'] = trim((string) ($user['full_name'] ?? '')) !== ''
        ? (string) $user['full_name']
        : (string) $user['username'];
}

function unified_bootstrap_membros_session(PDO $pdo, int $nativeUserId): void
{
    $stmt = $pdo->prepare('
        SELECT id, username, password, membro_id, papel, nome_exibicao, email, ativo
        FROM membros_modulo_usuarios
        WHERE id = ? AND ativo = 1
        LIMIT 1
    ');
    $stmt->execute([$nativeUserId]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$usuario) {
        throw new RuntimeException('Usuario nativo Membros nao encontrado.');
    }

    $_SESSION['module_user_id'] = (int) $usuario['id'];
    $_SESSION['module_username'] = (string) $usuario['username'];
    $_SESSION['module_access'] = 'membros';
    $_SESSION['module_logged_in'] = true;
    $_SESSION['module_login_time'] = time();
    require_once __DIR__ . '/../modules/membros/api/utils/Permissions.php';
    $_SESSION['module_role'] = Permissions::moduleRoleFromPapel($usuario['papel'] ?? '');
    $_SESSION['module_papel'] = (string) ($usuario['papel'] ?? '');
    $_SESSION['module_membro_id'] = $usuario['membro_id'] ?? null;
    $_SESSION['module_auth_source'] = 'membros_modulo';

    $pdo->prepare('UPDATE membros_modulo_usuarios SET last_access = NOW() WHERE id = ?')->execute([$nativeUserId]);
}

function unified_bootstrap_pastoral_session(PDO $pdo, int $nativeUserId): void
{
    unified_bootstrap_tipo_acesso_session($pdo, $nativeUserId, 'pastoral_social');
}

function unified_bootstrap_obras_session(PDO $pdo, int $nativeUserId): void
{
    unified_bootstrap_tipo_acesso_session($pdo, $nativeUserId, 'obras');
}

function unified_bootstrap_tipo_acesso_session(PDO $pdo, int $nativeUserId, string $moduleSlug): void
{
    $nativeTable = unified_native_table_for_slug($moduleSlug);
    $stmt = $pdo->prepare("
        SELECT id, username, nome_completo, tipo_acesso, ativo
        FROM `{$nativeTable}`
        WHERE id = ? AND ativo = 1
        LIMIT 1
    ");
    $stmt->execute([$nativeUserId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        throw new RuntimeException('Usuario nativo nao encontrado.');
    }

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['nome_completo'] = (string) $user['nome_completo'];
    $_SESSION['tipo_acesso'] = (string) $user['tipo_acesso'];
}

/**
 * @return array<int, array{slug:string,label:string,grupo_id:?int,native_user_id:?int}>
 */
function unified_list_modules(PDO $pdo, int $userId): array
{
    if (!unified_is_enabled($pdo)) {
        return [];
    }

    $labels = gerencial_unified_module_labels();
    $st = $pdo->prepare('
        SELECT module_slug, grupo_id, native_user_id, is_active
        FROM user_modulos
        WHERE user_id = ? AND is_active = 1
        ORDER BY FIELD(module_slug, \'cafe\', \'loja\', \'bazar\', \'ctq\', \'secretaria\', \'membros\', \'eventos\', \'sistema\', \'pastoral_social\', \'obras\')
    ');
    $st->execute([$userId]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $out = [];
    foreach ($rows as $row) {
        $slug = (string) $row['module_slug'];
        $out[] = [
            'slug' => $slug,
            'label' => $labels[$slug] ?? $slug,
            'grupo_id' => $row['grupo_id'] !== null ? (int) $row['grupo_id'] : null,
            'native_user_id' => $row['native_user_id'] !== null ? (int) $row['native_user_id'] : null,
        ];
    }

    return $out;
}

function unified_user_has_module(PDO $pdo, int $userId, string $moduleSlug): bool
{
    if (!unified_is_enabled($pdo)) {
        return false;
    }
    $moduleSlug = strtolower(trim($moduleSlug));
    $st = $pdo->prepare('
        SELECT 1 FROM user_modulos
        WHERE user_id = ? AND module_slug = ? AND is_active = 1
        LIMIT 1
    ');
    $st->execute([$userId, $moduleSlug]);

    return (bool) $st->fetchColumn();
}

function unified_module_index_path(string $moduleSlug): string
{
    if ($moduleSlug === 'ctq') {
        return 'modules/Catequistas/index.php';
    }
    if ($moduleSlug === 'sistema') {
        return 'modules/logins/index.php';
    }
    $folder = gerencial_unified_module_folder($moduleSlug);

    return 'modules/' . $folder . '/index.php';
}

function unified_bootstrap_cafe_session(PDO $pdo, int $nativeUserId): void
{
    require_once __DIR__ . '/../modules/cafe/includes/cafe_usuario_membro.php';

    if (cafe_usuarios_tem_coluna_membro($pdo)) {
        $stmt = $pdo->prepare("
            SELECT u.*, g.nome AS grupo_nome, m.nome_completo AS membro_nome_completo
            FROM cafe_usuarios u
            LEFT JOIN cafe_grupos g ON u.grupo_id = g.id
            LEFT JOIN membros_membros m ON u.membro_id = m.id
            WHERE u.id = ? AND u.ativo = 1
            LIMIT 1
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT u.*, g.nome AS grupo_nome
            FROM cafe_usuarios u
            LEFT JOIN cafe_grupos g ON u.grupo_id = g.id
            WHERE u.id = ? AND u.ativo = 1
            LIMIT 1
        ");
    }
    $stmt->execute([$nativeUserId]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$usuario) {
        throw new RuntimeException('Usuario nativo do Cafe nao encontrado.');
    }

    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $nomeSessao = !empty($usuario['membro_nome_completo'])
        ? $usuario['membro_nome_completo']
        : ($usuario['nome'] ?? '');
    $_SESSION['usuario_nome'] = $nomeSessao;
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_grupo'] = $usuario['grupo_nome'] ?? '';
    $_SESSION['projeto'] = 'paroquianspraga';

    $stmtPerm = $pdo->prepare("
        SELECT p.nome
        FROM cafe_permissoes p
        JOIN cafe_grupos_permissoes gp ON p.id = gp.permissao_id
        WHERE gp.grupo_id = ?
    ");
    $stmtPerm->execute([$usuario['grupo_id']]);
    $_SESSION['usuario_permissoes'] = $stmtPerm->fetchAll(PDO::FETCH_COLUMN);
}

function unified_bootstrap_loja_session(PDO $pdo, int $nativeUserId): void
{
    $stmt = $pdo->prepare('SELECT * FROM loja_usuarios WHERE id = ? AND ativo = 1 LIMIT 1');
    $stmt->execute([$nativeUserId]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$usuario) {
        throw new RuntimeException('Usuario nativo da Loja nao encontrado.');
    }

    if (empty($usuario['grupo_id'])) {
        $stmtG = $pdo->query("SELECT id FROM loja_grupos WHERE nome = 'Administrador' LIMIT 1");
        $gid = $stmtG ? $stmtG->fetchColumn() : null;
        if ($gid) {
            $pdo->prepare('UPDATE loja_usuarios SET grupo_id = ? WHERE id = ?')->execute([$gid, $usuario['id']]);
            $usuario['grupo_id'] = $gid;
        }
    }

    $_SESSION['loja_usuario_id'] = (int) $usuario['id'];
    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_grupo_id'] = $usuario['grupo_id'];
    $_SESSION['projeto'] = 'paroquianspraga';

    if ($usuario['grupo_id']) {
        $stmtG = $pdo->prepare('SELECT nome FROM loja_grupos WHERE id = ?');
        $stmtG->execute([$usuario['grupo_id']]);
        $_SESSION['usuario_grupo'] = $stmtG->fetchColumn() ?: '';
    }
}

function unified_bootstrap_bazar_session(PDO $pdo, int $nativeUserId): void
{
    $stmt = $pdo->prepare('SELECT * FROM bazar_usuarios WHERE id = ? AND ativo = 1 LIMIT 1');
    $stmt->execute([$nativeUserId]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$usuario) {
        throw new RuntimeException('Usuario nativo do Bazar nao encontrado.');
    }

    if (empty($usuario['grupo_id'])) {
        $stmtG = $pdo->query("SELECT id FROM bazar_grupos WHERE nome = 'Administrador' LIMIT 1");
        $gid = $stmtG ? $stmtG->fetchColumn() : null;
        if ($gid) {
            $pdo->prepare('UPDATE bazar_usuarios SET grupo_id = ? WHERE id = ?')->execute([$gid, $usuario['id']]);
            $usuario['grupo_id'] = $gid;
        }
    }

    $_SESSION['bazar_usuario_id'] = (int) $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_grupo_id'] = $usuario['grupo_id'];
    $_SESSION['projeto'] = 'paroquianspraga';

    if ($usuario['grupo_id']) {
        $stmtG = $pdo->prepare('SELECT nome FROM bazar_grupos WHERE id = ?');
        $stmtG->execute([$usuario['grupo_id']]);
        $_SESSION['usuario_grupo'] = $stmtG->fetchColumn() ?: '';
    }
}

function unified_bootstrap_ctq_session(PDO $pdo, int $nativeUserId): void
{
    require_once __DIR__ . '/../modules/Catequistas/config/database.php';
    require_once __DIR__ . '/../modules/Catequistas/config/ctq_usuario_membro.php';

    $tUsuarios = ctq_t('usuarios');
    if (ctq_usuarios_tem_coluna_membro($pdo)) {
        $stmt = $pdo->prepare("
            SELECT u.*, m.nome_completo AS membro_nome_completo
            FROM `{$tUsuarios}` u
            LEFT JOIN membros_membros m ON u.membro_id = m.id
            WHERE u.id = ? AND u.ativo = 1
            LIMIT 1
        ");
    } else {
        $stmt = $pdo->prepare("SELECT u.*, NULL AS membro_nome_completo FROM `{$tUsuarios}` u WHERE u.id = ? AND u.ativo = 1 LIMIT 1");
    }
    $stmt->execute([$nativeUserId]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$usuario) {
        throw new RuntimeException('Usuario nativo Catequistas nao encontrado.');
    }

    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $nomeSessao = !empty(trim((string) ($usuario['membro_nome_completo'] ?? '')))
        ? trim((string) $usuario['membro_nome_completo'])
        : (string) ($usuario['nome_completo'] ?? '');
    $_SESSION['usuario_nome'] = $nomeSessao;
    $_SESSION['usuario_tipo'] = $usuario['tipo_usuario'] ?? 'catequista';
    $_SESSION['usuario_login'] = $usuario['usuario'] ?? '';
    $_SESSION['area_acesso'] = $usuario['area_acesso'] ?: 'crisma';
}

/**
 * Tenta login unificado para um modulo especifico.
 *
 * @return array{handled:bool,error:?string,fallback:bool}
 */
function unified_try_module_login(PDO $pdo, string $email, string $password, string $moduleSlug): array
{
    if (!unified_is_enabled($pdo)) {
        return ['handled' => false, 'error' => null, 'fallback' => true];
    }

    $user = unified_authenticate($pdo, $email, $password);
    if (!$user) {
        return ['handled' => false, 'error' => null, 'fallback' => true];
    }

    if (!unified_user_has_module($pdo, (int) $user['id'], $moduleSlug)) {
        return [
            'handled' => true,
            'error' => 'Sua conta nao tem acesso a este modulo.',
            'fallback' => false,
        ];
    }

    try {
        unified_start_module_session($pdo, (int) $user['id'], $moduleSlug);
    } catch (Throwable $e) {
        return ['handled' => true, 'error' => $e->getMessage(), 'fallback' => false];
    }

    return ['handled' => true, 'error' => null, 'fallback' => false];
}

function unified_start_module_session(PDO $pdo, int $userId, string $moduleSlug): void
{
    $moduleSlug = strtolower(trim($moduleSlug));
    if (!unified_user_has_module($pdo, $userId, $moduleSlug)) {
        throw new RuntimeException('Sem acesso ao modulo solicitado.');
    }

    if ($moduleSlug === 'secretaria') {
        unified_bootstrap_secretaria_session($pdo, $userId);

        return;
    }

    if ($moduleSlug === 'eventos') {
        unified_bootstrap_eventos_session($pdo, $userId);

        return;
    }

    if ($moduleSlug === 'sistema') {
        unified_bootstrap_sistema_session($pdo, $userId);

        return;
    }

    $nativeUserId = unified_sync_module_native($pdo, $userId, $moduleSlug);

    switch ($moduleSlug) {
        case 'cafe':
            unified_bootstrap_cafe_session($pdo, $nativeUserId);
            break;
        case 'loja':
            unified_bootstrap_loja_session($pdo, $nativeUserId);
            break;
        case 'bazar':
            unified_bootstrap_bazar_session($pdo, $nativeUserId);
            break;
        case 'ctq':
            unified_bootstrap_ctq_session($pdo, $nativeUserId);
            break;
        case 'membros':
            unified_bootstrap_membros_session($pdo, $nativeUserId);
            break;
        case 'pastoral_social':
            unified_bootstrap_pastoral_session($pdo, $nativeUserId);
            break;
        case 'obras':
            unified_bootstrap_obras_session($pdo, $nativeUserId);
            break;
        default:
            throw new InvalidArgumentException('Modulo nao suportado.');
    }
}

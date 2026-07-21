<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/session_start_safe.php';
gerencial_session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/module_accounts.php';
require_once __DIR__ . '/../config/unified_auth.php';
require_once __DIR__ . '/../config/unified_transition.php';
require_once __DIR__ . '/../modules/membros/api/utils/Permissions.php';

try {
    $pdo = getConnection();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro de conexão com o banco de dados']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

$input_username = trim($_POST['username'] ?? '');
$input_password = $_POST['password'] ?? '';
$module = $_POST['module'] ?? '';

if ($input_username === '' || $input_password === '' || $module === '') {
    echo json_encode(['success' => false, 'message' => 'Todos os campos são obrigatórios']);
    exit;
}

if (!in_array($module, gerencial_module_login_slugs(), true)) {
    echo json_encode(['success' => false, 'message' => 'Módulo inválido']);
    exit;
}

/**
 * @return array{handled:bool,error:?string,fallback:bool}
 */
function auth_login_unified_username(PDO $pdo, string $username, string $password, string $unifiedSlug): array
{
    if ($unifiedSlug === 'membros') {
        return unified_try_membros_login_by_username($pdo, $username, $password);
    }
    if ($unifiedSlug === 'ctq') {
        return unified_try_ctq_login_by_usuario($pdo, $username, $password);
    }
    if ($unifiedSlug === 'pastoral_social') {
        return unified_try_pastoral_login_by_username($pdo, $username, $password);
    }
    if ($unifiedSlug === 'obras') {
        return unified_try_obras_login_by_username($pdo, $username, $password);
    }

    return ['handled' => false, 'error' => null, 'fallback' => true];
}

function auth_login_json_success(string $unifiedSlug): void
{
    echo json_encode([
        'success' => true,
        'message' => 'Login realizado com sucesso',
        'redirect' => unified_module_index_path($unifiedSlug),
    ]);
    exit;
}

function auth_login_json_unified_result(array $result, string $unifiedSlug): bool
{
    if (!$result['handled']) {
        return false;
    }
    if ($result['error'] === null) {
        auth_login_json_success($unifiedSlug);
    }
    echo json_encode(['success' => false, 'message' => $result['error']]);
    exit;
}

try {
    $unifiedSlug = gerencial_portal_slug_to_unified($module);
    if ($unifiedSlug !== null && unified_is_enabled($pdo)) {
        $handledUnified = false;
        if (filter_var($input_username, FILTER_VALIDATE_EMAIL)) {
            $user = unified_authenticate($pdo, $input_username, $input_password);
            if ($user) {
                if (!unified_user_has_module($pdo, (int) $user['id'], $unifiedSlug)) {
                    echo json_encode(['success' => false, 'message' => 'Conta sem acesso a este modulo']);
                    exit;
                }
                try {
                    unified_start_module_session($pdo, (int) $user['id'], $unifiedSlug);
                    auth_login_json_success($unifiedSlug);
                } catch (Throwable $bootErr) {
                    echo json_encode(['success' => false, 'message' => $bootErr->getMessage()]);
                    exit;
                }
            }
            $handledUnified = true;
        } else {
            $result = auth_login_unified_username($pdo, $input_username, $input_password, $unifiedSlug);
            auth_login_json_unified_result($result, $unifiedSlug);
            if (!$result['fallback'] || !unified_native_fallback_allowed()) {
                echo json_encode(['success' => false, 'message' => 'Usuario ou senha invalidos']);
                exit;
            }
        }

        if ($handledUnified) {
            echo json_encode(['success' => false, 'message' => 'E-mail ou senha invalidos']);
            exit;
        }
    }

    if (unified_is_enabled($pdo) || !unified_legacy_portal_login_allowed()) {
        echo json_encode(['success' => false, 'message' => 'E-mail ou senha invalidos']);
        exit;
    }

    if ($module === 'pastoral-social') {
        require_once __DIR__ . '/../modules/pastoral_social/config/database.php';
        $stmt = $pdo->prepare('SELECT * FROM ' . ps_tbl('system_users') . ' WHERE username = ? AND ativo = 1');
        $stmt->execute([$input_username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($input_password, (string) $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nome_completo'] = $user['nome_completo'];
            $_SESSION['tipo_acesso'] = $user['tipo_acesso'];
            echo json_encode([
                'success' => true,
                'message' => 'Login realizado com sucesso',
                'redirect' => unified_module_index_path('pastoral_social'),
            ]);
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Usuario ou senha invalidos']);
        exit;
    }

    if ($module === 'obras') {
        $stmt = $pdo->prepare('SELECT * FROM obras_system_users WHERE username = ? AND ativo = 1');
        $stmt->execute([$input_username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($input_password, (string) $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nome_completo'] = $user['nome_completo'];
            $_SESSION['tipo_acesso'] = $user['tipo_acesso'];
            echo json_encode([
                'success' => true,
                'message' => 'Login realizado com sucesso',
                'redirect' => unified_module_index_path('obras'),
            ]);
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Usuario ou senha invalidos']);
        exit;
    }

    if ($module === 'membros') {
        try {
            $stMod = $pdo->prepare('
                SELECT id, username, password, membro_id, papel
                FROM membros_modulo_usuarios
                WHERE username = ? AND ativo = 1
            ');
            $stMod->execute([$input_username]);
            $modUser = $stMod->fetch(PDO::FETCH_ASSOC);

            if ($modUser) {
                if (password_verify($input_password, (string) $modUser['password'])) {
                    $_SESSION['module_user_id'] = (int) $modUser['id'];
                    $_SESSION['module_username'] = $modUser['username'];
                    $_SESSION['module_access'] = 'membros';
                    $_SESSION['module_logged_in'] = true;
                    $_SESSION['module_login_time'] = time();
                    $_SESSION['module_role'] = Permissions::moduleRoleFromPapel($modUser['papel'] ?? '');
                    $_SESSION['module_papel'] = (string) ($modUser['papel'] ?? '');
                    $_SESSION['module_membro_id'] = $modUser['membro_id'];
                    $_SESSION['module_auth_source'] = 'membros_modulo';

                    $pdo->prepare('UPDATE membros_modulo_usuarios SET last_access = NOW() WHERE id = ?')
                        ->execute([(int) $modUser['id']]);

                    echo json_encode([
                        'success' => true,
                        'message' => 'Login realizado com sucesso',
                        'redirect' => unified_module_index_path('membros'),
                    ]);
                    exit;
                }
                echo json_encode(['success' => false, 'message' => 'Senha incorreta']);
                exit;
            }
        } catch (PDOException $e) {
            $err = $e->getMessage();
            if (strpos($err, '1146') === false && stripos($err, "doesn't exist") === false
                && stripos($err, 'Unknown table') === false) {
                throw $e;
            }
        }
    }

    $legacyModuleAccess = ($module === 'logins') ? 'sistema' : $module;

    $stmt = $pdo->prepare('
        SELECT id, username, password, module_access, is_active, role
        FROM users
        WHERE username = ? AND module_access = ? AND is_active = 1
    ');
    $stmt->execute([$input_username, $legacyModuleAccess]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Usuário não encontrado ou sem acesso a este módulo']);
        exit;
    }

    if (!password_verify($input_password, (string) $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Senha incorreta']);
        exit;
    }

    $_SESSION['module_user_id'] = $user['id'];
    $_SESSION['module_username'] = $user['username'];
    $_SESSION['module_access'] = $legacyModuleAccess;
    $_SESSION['module_logged_in'] = true;
    $_SESSION['module_login_time'] = time();
    $_SESSION['module_role'] = ($user['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
    $_SESSION['module_membro_id'] = null;
    $_SESSION['module_auth_source'] = 'users';

    $pdo->prepare('UPDATE users SET last_access = NOW() WHERE id = ?')->execute([(int) $user['id']]);

    $redirectSlug = gerencial_portal_slug_to_unified($module) ?? ($module === 'logins' ? 'sistema' : $module);
    if ($redirectSlug === 'sistema' || $module === 'logins') {
        if (($user['role'] ?? 'user') !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Acesso Sistema exige perfil administrador.']);
            exit;
        }
        $_SESSION['login_manager_authenticated'] = true;
        $_SESSION['login_manager_user_id'] = (int) $user['id'];
        $_SESSION['login_manager_username'] = $user['username'];
        $_SESSION['login_manager_name'] = $user['username'];
        $redirect = unified_module_index_path('sistema');
    } elseif ($redirectSlug === 'ctq' || $module === 'catequese') {
        $redirect = unified_module_index_path('ctq');
    } else {
        $redirect = 'modules/' . $module . '/index.php';
    }

    echo json_encode([
        'success' => true,
        'message' => 'Login realizado com sucesso',
        'redirect' => $redirect,
    ]);
} catch (PDOException $e) {
    error_log('Erro de banco de dados: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro interno do servidor']);
}

<?php
/**
 * Perfil da conta no módulo Membros (qualquer usuário autenticado no módulo)
 * GET  /api/perfil/conta
 * PUT  /api/perfil/conta
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Permissions.php';
require_once __DIR__ . '/../../../../config/database_connection.php';
require_once __DIR__ . '/../../../../config/unified_native_sync.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!Permissions::isAuthenticated()) {
    Response::error('Usuário não autenticado', 401);
}

$moduleUserId = (int) ($_SESSION['module_user_id'] ?? 0);

if ($moduleUserId <= 0) {
    Response::error('Sessão inválida', 401);
}

$authSrc = $_SESSION['module_auth_source'] ?? null;
if ($authSrc !== 'membros_modulo' && $authSrc !== 'users') {
    try {
        $dbDetect = new MembrosDatabase();
        $pdoDet = $dbDetect->getConnection();
        $stDet = $pdoDet->prepare('SELECT id FROM membros_modulo_usuarios WHERE id = ? LIMIT 1');
        $stDet->execute([$moduleUserId]);
        $authSrc = $stDet->fetch(PDO::FETCH_ASSOC) ? 'membros_modulo' : 'users';
    } catch (Throwable $e) {
        $authSrc = 'users';
    }
    $_SESSION['module_auth_source'] = $authSrc;
}

/**
 * @return array{native_id:int,user_id:int,auth_source:string}
 */
function perfil_conta_resolve_ids(PDO $pdo, int $moduleUserId, string $authSrc): array
{
    $nativeId = 0;
    $userId = 0;

    if ($authSrc === 'membros_modulo') {
        $nativeId = $moduleUserId;
        if (unified_table_exists($pdo, 'user_modulos')) {
            $stUm = $pdo->prepare(
                'SELECT user_id FROM user_modulos WHERE module_slug = ? AND native_user_id = ? LIMIT 1'
            );
            $stUm->execute(['membros', $nativeId]);
            $userId = (int) ($stUm->fetchColumn() ?: 0);
        }
    } else {
        $userId = $moduleUserId;
        if (unified_table_exists($pdo, 'user_modulos')) {
            $stUm = $pdo->prepare(
                'SELECT native_user_id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1'
            );
            $stUm->execute([$userId, 'membros']);
            $nativeId = (int) ($stUm->fetchColumn() ?: 0);
        }
    }

    return [
        'native_id' => $nativeId,
        'user_id' => $userId,
        'auth_source' => $authSrc,
    ];
}

$papelLabels = [
    'admin' => 'Administrador',
    'coordenador' => 'Coordenador',
    'membro' => 'Membro',
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    try {
        $pdo = getConnection();
        $ids = perfil_conta_resolve_ids($pdo, $moduleUserId, (string) $authSrc);

        if ($ids['native_id'] > 0) {
            $st = $pdo->prepare(
                'SELECT id, username, nome_exibicao, email, papel, membro_id, ativo, last_access
                 FROM membros_modulo_usuarios WHERE id = ?'
            );
            $st->execute([$ids['native_id']]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                Response::error('Conta não encontrada', 404);
            }
            $papelLabel = $papelLabels[$row['papel'] ?? ''] ?? 'Usuário';
            Response::success([
                'auth_source' => 'membros_modulo',
                'username' => $row['username'],
                'nome_exibicao' => $row['nome_exibicao'],
                'email' => $row['email'],
                'papel' => $row['papel'],
                'papel_label' => $papelLabel,
                'membro_id' => $row['membro_id'],
                'ativo' => (int) $row['ativo'],
                'last_access' => $row['last_access'],
                'has_unified_link' => $ids['user_id'] > 0,
            ]);
        }

        if ($ids['user_id'] > 0) {
            $st = $pdo->prepare('SELECT id, username, full_name, email, `role` FROM users WHERE id = ?');
            $st->execute([$ids['user_id']]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                Response::error('Conta não encontrada', 404);
            }
            $papelLabel = (($row['role'] ?? '') === 'admin') ? 'Administrador' : 'Usuário do módulo';
            Response::success([
                'auth_source' => 'users',
                'username' => $row['username'],
                'nome_exibicao' => $row['full_name'],
                'email' => $row['email'],
                'papel' => $row['role'] ?? 'user',
                'papel_label' => $papelLabel,
                'membro_id' => $_SESSION['module_membro_id'] ?? null,
                'last_access' => null,
                'has_unified_link' => false,
            ]);
        }

        Response::error('Conta não encontrada', 404);
    } catch (Throwable $e) {
        error_log('perfil_conta GET: ' . $e->getMessage());
        Response::error('Erro ao carregar perfil.', 500);
    }
}

if ($method !== 'PUT') {
    Response::error('Método não permitido', 405);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    Response::error('JSON inválido', 400);
}

$nomeExibicao = isset($data['nome_exibicao']) ? trim((string) $data['nome_exibicao']) : null;
$email = isset($data['email']) ? trim((string) $data['email']) : null;
$newPass = isset($data['new_password']) ? (string) $data['new_password'] : '';
$curPass = isset($data['current_password']) ? (string) $data['current_password'] : '';

if ($nomeExibicao === null && $email === null && $newPass === '') {
    Response::error('Informe ao menos um campo para atualizar.', 400);
}

$minLen = defined('PASSWORD_MIN_LENGTH') ? PASSWORD_MIN_LENGTH : 4;

try {
    $pdo = getConnection();
    $ids = perfil_conta_resolve_ids($pdo, $moduleUserId, (string) $authSrc);

    if ($newPass !== '') {
        if (strlen($newPass) < $minLen) {
            Response::error('Nova senha muito curta.', 400);
        }
        if ($curPass === '') {
            Response::error('Informe a senha atual.', 400);
        }
    }

    $passwordHash = null;
    if ($newPass !== '') {
        $passwordHash = password_hash($newPass, PASSWORD_DEFAULT);
    }

    if ($ids['native_id'] > 0) {
        if ($newPass !== '' && !membros_modulo_verify_password($pdo, $ids['native_id'], $curPass)) {
            Response::error('Senha atual incorreta.', 403);
        }

        $sets = [];
        $params = [];
        if ($nomeExibicao !== null) {
            $sets[] = 'nome_exibicao = ?';
            $params[] = $nomeExibicao === '' ? null : $nomeExibicao;
        }
        if ($email !== null) {
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Response::error('E-mail inválido.', 400);
            }
            $sets[] = 'email = ?';
            $params[] = $email === '' ? null : $email;
        }
        if ($passwordHash !== null) {
            $sets[] = 'password = ?';
            $params[] = $passwordHash;
        }
        if ($sets === []) {
            Response::error('Nada para atualizar.', 400);
        }
        $params[] = $ids['native_id'];
        $pdo->prepare(
            'UPDATE membros_modulo_usuarios SET ' . implode(', ', $sets) . ' WHERE id = ?'
        )->execute($params);

        membros_modulo_push_native_to_unified($pdo, $ids['native_id']);

        Response::success(['updated' => true]);
    }

    if ($ids['user_id'] > 0) {
        $st = $pdo->prepare('SELECT id, password FROM users WHERE id = ?');
        $st->execute([$ids['user_id']]);
        $acc = $st->fetch(PDO::FETCH_ASSOC);
        if (!$acc) {
            Response::error('Conta não encontrada', 404);
        }

        if ($newPass !== '' && !password_verify($curPass, (string) $acc['password'])) {
            Response::error('Senha atual incorreta.', 403);
        }

        $sets = [];
        $params = [];
        if ($nomeExibicao !== null) {
            if ($nomeExibicao === '') {
                Response::error('Nome não pode ficar vazio.', 400);
            }
            $sets[] = 'full_name = ?';
            $params[] = $nomeExibicao;
        }
        if ($email !== null) {
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Response::error('E-mail inválido.', 400);
            }
            $sets[] = 'email = ?';
            $params[] = $email === '' ? null : $email;
        }
        if ($passwordHash !== null) {
            $sets[] = 'password = ?';
            $params[] = $passwordHash;
        }
        if ($sets === []) {
            Response::error('Nada para atualizar.', 400);
        }
        $params[] = $ids['user_id'];
        $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

        membros_modulo_pull_unified_to_native(
            $pdo,
            $ids['user_id'],
            $passwordHash,
            $nomeExibicao,
            $email
        );

        Response::success(['updated' => true]);
    }

    Response::error('Conta não encontrada', 404);
} catch (Throwable $e) {
    error_log('perfil_conta PUT: ' . $e->getMessage());
    Response::error('Erro ao atualizar perfil.', 500);
}

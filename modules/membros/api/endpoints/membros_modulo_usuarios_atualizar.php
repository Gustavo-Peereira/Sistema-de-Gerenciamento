<?php
/**
 * PUT /api/membros-modulo-usuarios/{id}
 * Atualiza vínculo, papel, senha opcional, ativo. Somente administrador.
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Permissions.php';
require_once __DIR__ . '/../../includes/auto_link_sao_pedro_store.php';
require_once __DIR__ . '/../../../../config/unified_native_sync.php';

Permissions::requireAdmin('atualizar usuários do módulo');

global $membros_modulo_usuario_id;
$id = isset($membros_modulo_usuario_id) ? (int) $membros_modulo_usuario_id : 0;
if ($id <= 0) {
    Response::error('ID inválido', 400);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    Response::error('JSON inválido', 400);
}

try {
    $db = new MembrosDatabase();
    $pdo = $db->getConnection();
    /** @var string|null membro_id atual antes desta requisição (quando o payload altera vínculo) */
    $membroPastoralAntesSync = null;
    $pastoralMidNovoControle = '__NAO_APLICAR__';

    $cur = $pdo->prepare('SELECT id FROM membros_modulo_usuarios WHERE id = ?');
    $cur->execute([$id]);
    if (!$cur->fetch()) {
        Response::error('Usuário do módulo não encontrado.', 404);
    }

    if (array_key_exists('membro_id', $data)) {
        $pst = $pdo->prepare('SELECT membro_id FROM membros_modulo_usuarios WHERE id = ? LIMIT 1');
        $pst->execute([$id]);
        $rpr = $pst->fetch(PDO::FETCH_ASSOC);
        if ($rpr !== false && isset($rpr['membro_id']) && $rpr['membro_id'] !== null && trim((string) $rpr['membro_id']) !== '') {
            $membroPastoralAntesSync = (string) $rpr['membro_id'];
        }
    }

    $sets = [];
    $params = [];

    if (array_key_exists('papel', $data)) {
        $papel = trim((string) $data['papel']);
        if (!in_array($papel, ['admin', 'coordenador', 'membro'], true)) {
            Response::error('Papel inválido.', 400);
        }
        $sets[] = 'papel = ?';
        $params[] = $papel;
    }

    if (array_key_exists('username', $data)) {
        $username = trim((string) $data['username']);
        if (strlen($username) < (defined('USERNAME_MIN_LENGTH') ? USERNAME_MIN_LENGTH : 3)) {
            Response::error('O usuário deve ter pelo menos ' . (defined('USERNAME_MIN_LENGTH') ? USERNAME_MIN_LENGTH : 3) . ' caracteres.', 400);
        }
        $dupUser = $pdo->prepare('SELECT id FROM membros_modulo_usuarios WHERE username = ? AND id != ? LIMIT 1');
        $dupUser->execute([$username, $id]);
        if ($dupUser->fetch()) {
            Response::error('Nome de usuário já em uso neste módulo.', 409);
        }
        $sets[] = 'username = ?';
        $params[] = $username;
    }

    if (array_key_exists('nome_exibicao', $data)) {
        $sets[] = 'nome_exibicao = ?';
        $params[] = trim((string) $data['nome_exibicao']) ?: null;
    }

    if (array_key_exists('email', $data)) {
        $sets[] = 'email = ?';
        $params[] = trim((string) $data['email']) ?: null;
    }

    if (array_key_exists('ativo', $data)) {
        $sets[] = 'ativo = ?';
        $params[] = !empty($data['ativo']) ? 1 : 0;
    }

    if (array_key_exists('membro_id', $data)) {
        $mid = $data['membro_id'];
        if ($mid === null || $mid === '') {
            $sets[] = 'membro_id = NULL';
            $pastoralMidNovoControle = null;
        } else {
            $mid = trim((string) $mid);
            if (!preg_match('/^[a-f0-9\-]{36}$/i', $mid)) {
                Response::error('ID do membro inválido.', 400);
            }
            $chk = $pdo->prepare('SELECT id FROM membros_membros WHERE id = ?');
            $chk->execute([$mid]);
            if (!$chk->fetch()) {
                Response::error('Membro não encontrado.', 404);
            }
            $dup = $pdo->prepare('SELECT id FROM membros_modulo_usuarios WHERE membro_id = ? AND id != ?');
            $dup->execute([$mid, $id]);
            if ($dup->fetch()) {
                Response::error('Este membro já está vinculado a outro login.', 409);
            }
            $sets[] = 'membro_id = ?';
            $params[] = $mid;
            $pastoralMidNovoControle = $mid;
        }
    }

    if (!empty($data['password'])) {
        $pwd = (string) $data['password'];
        $minLen = defined('PASSWORD_MIN_LENGTH') ? PASSWORD_MIN_LENGTH : 4;
        if (strlen($pwd) < $minLen) {
            Response::error('Senha muito curta.', 400);
        }
        $sets[] = 'password = ?';
        $params[] = password_hash($pwd, PASSWORD_DEFAULT);
    }

    if ($sets === []) {
        Response::error('Nenhum campo para atualizar.', 400);
    }

    $params[] = $id;
    $sql = 'UPDATE membros_modulo_usuarios SET ' . implode(', ', $sets) . ' WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    if ($pastoralMidNovoControle !== '__NAO_APLICAR__') {
        membros_sync_login_membro_pastoral_sao_pedro($pdo, $membroPastoralAntesSync, $pastoralMidNovoControle);
    }

    membros_modulo_push_native_to_unified($pdo, $id);

    Response::success(['id' => $id, 'updated' => true]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        Response::error('Conflito de vínculo (membro já usado).', 409);
    }
    error_log('membros_modulo_usuarios_atualizar: ' . $e->getMessage());
    Response::error('Erro ao atualizar usuário.', 500);
}

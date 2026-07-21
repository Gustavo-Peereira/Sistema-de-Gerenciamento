<?php
/**
 * POST /api/membros-modulo-usuarios
 * Cria conta em membros_modulo_usuarios. Somente administrador.
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Permissions.php';
require_once __DIR__ . '/../../includes/auto_link_sao_pedro_store.php';
require_once __DIR__ . '/../../../../config/unified_native_sync.php';

Permissions::requireAdmin('criar usuários do módulo');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    Response::error('JSON inválido', 400);
}

$username = isset($data['username']) ? trim((string) $data['username']) : '';
$password = isset($data['password']) ? (string) $data['password'] : '';
$nomeExibicao = isset($data['nome_exibicao']) ? trim((string) $data['nome_exibicao']) : null;
$email = isset($data['email']) ? trim((string) $data['email']) : null;
$papel = isset($data['papel']) ? trim((string) $data['papel']) : 'coordenador';
$membroId = isset($data['membro_id']) ? trim((string) $data['membro_id']) : '';

if ($username === '' || strlen($username) < 3) {
    Response::error('Usuário deve ter pelo menos 3 caracteres.', 400);
}
if ($password === '' || strlen($password) < (defined('PASSWORD_MIN_LENGTH') ? PASSWORD_MIN_LENGTH : 4)) {
    Response::error('Senha muito curta.', 400);
}
if (!in_array($papel, ['admin', 'coordenador', 'membro'], true)) {
    Response::error('Papel inválido. Use admin, coordenador ou membro.', 400);
}

$membroId = $membroId === '' ? null : $membroId;
if ($membroId !== null && !preg_match('/^[a-f0-9\-]{36}$/i', $membroId)) {
    Response::error('ID do membro inválido.', 400);
}

try {
    $db = new MembrosDatabase();
    $pdo = $db->getConnection();

    if ($membroId !== null) {
        $chk = $pdo->prepare('SELECT id FROM membros_membros WHERE id = ?');
        $chk->execute([$membroId]);
        if (!$chk->fetch()) {
            Response::error('Membro não encontrado.', 404);
        }
        $dup = $pdo->prepare('SELECT id FROM membros_modulo_usuarios WHERE membro_id = ?');
        $dup->execute([$membroId]);
        if ($dup->fetch()) {
            Response::error('Este membro já está vinculado a outro login do módulo.', 409);
        }
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO membros_modulo_usuarios (username, password, membro_id, papel, nome_exibicao, email, ativo)
         VALUES (?, ?, ?, ?, ?, ?, 1)'
    );
    $stmt->execute([
        $username,
        $hash,
        $membroId,
        $papel,
        $nomeExibicao ?: null,
        $email ?: null,
    ]);

    $newId = (int) $pdo->lastInsertId();
    membros_sync_login_membro_pastoral_sao_pedro($pdo, null, $membroId);
    membros_modulo_push_native_to_unified($pdo, $newId);
    Response::success(['id' => $newId, 'username' => $username], null, 201);
} catch (PDOException $e) {
    if ($e->getCode() === '23000' || strpos($e->getMessage(), 'Duplicate') !== false) {
        Response::error('Nome de usuário já em uso neste módulo.', 409);
    }
    if ((int) $e->getCode() === 1146) {
        Response::error(
            'Tabela membros_modulo_usuarios não encontrada. Execute database/criar_tabela_membros_modulo_usuarios.sql.',
            503
        );
    }
    error_log('membros_modulo_usuarios_criar: ' . $e->getMessage());
    Response::error('Erro ao criar usuário.', 500);
}

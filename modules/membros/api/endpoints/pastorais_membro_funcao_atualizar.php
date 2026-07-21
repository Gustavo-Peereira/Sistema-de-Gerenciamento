<?php
/**
 * Atualiza a função (membros_funcoes) de um membro na pastoral.
 * POST /api/pastorais/atualizar-funcao-membro
 * Body JSON: { "pastoral_id", "membro_id", "funcao_id": uuid|null }
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Permissions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!Permissions::canManagePastoralMembros()) {
    Permissions::denyAccess('alterar função do membro na pastoral');
}

ob_start();

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        Response::error('Dados inválidos', 400);
    }

    $pastoral_id = $input['pastoral_id'] ?? null;
    $membro_id = $input['membro_id'] ?? null;
    $funcao_id = array_key_exists('funcao_id', $input) ? $input['funcao_id'] : null;

    if (empty($pastoral_id) || empty($membro_id)) {
        Response::error('pastoral_id e membro_id são obrigatórios', 400);
    }

    if ($funcao_id !== null && $funcao_id !== '') {
        $funcao_id = trim((string) $funcao_id);
        if (!preg_match('/^[a-f0-9\-]{36}$/i', $funcao_id)) {
            Response::error('funcao_id inválido', 400);
        }
    } else {
        $funcao_id = null;
    }

    $db = new MembrosDatabase();

    $chk = $db->prepare('SELECT id FROM membros_membros_pastorais WHERE pastoral_id = ? AND membro_id = ? LIMIT 1');
    $chk->execute([$pastoral_id, $membro_id]);
    $vinculo = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$vinculo) {
        Response::error('Vínculo membro/pastoral não encontrado', 404);
    }

    if ($funcao_id !== null) {
        $f = $db->prepare('SELECT id FROM membros_funcoes WHERE id = ? AND ativo = 1');
        $f->execute([$funcao_id]);
        if (!$f->fetch(PDO::FETCH_ASSOC)) {
            Response::error('Função não encontrada ou inativa', 400);
        }
    }

    // Bases antigas podem não ter coluna updated_at em membros_membros_pastorais.
    $upd = $db->prepare('UPDATE membros_membros_pastorais SET funcao_id = ? WHERE pastoral_id = ? AND membro_id = ?');
    $upd->execute([$funcao_id, $pastoral_id, $membro_id]);

    ob_end_clean();
    Response::success([
        'pastoral_id' => $pastoral_id,
        'membro_id' => $membro_id,
        'funcao_id' => $funcao_id,
    ], 'Função atualizada');
} catch (Exception $e) {
    if (ob_get_level()) {
        ob_end_clean();
    }
    error_log('pastorais_membro_funcao_atualizar.php: ' . $e->getMessage());
    Response::error('Erro ao atualizar função', 500);
}

<?php
/**
 * Atualiza coordenador e vice-coordenador da pastoral (membros_pastorais).
 * POST /api/pastorais/atualizar-coordenadores
 * Body JSON: { "pastoral_id", "coordenador_id": uuid|null, "vice_coordenador_id": uuid|null }
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Permissions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!Permissions::canManagePastoralMembros()) {
    Permissions::denyAccess('definir coordenadores da pastoral');
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        Response::error('Dados inválidos', 400);
    }

    $pastoral_id = $input['pastoral_id'] ?? null;
    $coordenador_id = array_key_exists('coordenador_id', $input) ? $input['coordenador_id'] : null;
    $vice_coordenador_id = array_key_exists('vice_coordenador_id', $input) ? $input['vice_coordenador_id'] : null;

    if (empty($pastoral_id)) {
        Response::error('pastoral_id é obrigatório', 400);
    }

    $normalizeUuid = function ($v) {
        if ($v === null || $v === '') {
            return null;
        }
        $v = trim((string) $v);
        if (!preg_match('/^[a-f0-9\-]{36}$/i', $v)) {
            return false;
        }
        return $v;
    };

    $coordenador_id = $normalizeUuid($coordenador_id);
    $vice_coordenador_id = $normalizeUuid($vice_coordenador_id);
    if ($coordenador_id === false || $vice_coordenador_id === false) {
        Response::error('coordenador_id ou vice_coordenador_id inválido', 400);
    }

    if ($coordenador_id !== null && $vice_coordenador_id !== null && $coordenador_id === $vice_coordenador_id) {
        Response::error('Coordenador e vice-coordenador devem ser pessoas diferentes', 400);
    }

    $db = new MembrosDatabase();

    $chk = $db->prepare('SELECT id FROM membros_pastorais WHERE id = ? LIMIT 1');
    $chk->execute([$pastoral_id]);
    if (!$chk->fetch(PDO::FETCH_ASSOC)) {
        Response::error('Pastoral não encontrada', 404);
    }

    $assertVinculo = function ($membro_id) use ($db, $pastoral_id) {
        if ($membro_id === null) {
            return;
        }
        $s = $db->prepare('SELECT 1 FROM membros_membros_pastorais WHERE pastoral_id = ? AND membro_id = ? LIMIT 1');
        $s->execute([$pastoral_id, $membro_id]);
        if (!$s->fetchColumn()) {
            Response::error('O membro escolhido precisa estar vinculado a esta pastoral', 400);
        }
    };

    $assertVinculo($coordenador_id);
    $assertVinculo($vice_coordenador_id);

    $upd = $db->prepare('UPDATE membros_pastorais SET coordenador_id = ?, vice_coordenador_id = ?, updated_at = NOW() WHERE id = ?');
    $upd->execute([$coordenador_id, $vice_coordenador_id, $pastoral_id]);

    Response::success([
        'pastoral_id' => $pastoral_id,
        'coordenador_id' => $coordenador_id,
        'vice_coordenador_id' => $vice_coordenador_id,
    ], 'Coordenadores atualizados');
} catch (Exception $e) {
    error_log('pastorais_coordenadores_atualizar.php: ' . $e->getMessage());
    Response::error('Erro ao atualizar coordenadores', 500);
}

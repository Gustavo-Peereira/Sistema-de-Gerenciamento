<?php
/**
 * Endpoint: Excluir Evento de Pastoral
 * Método: DELETE
 * URL: /api/pastorais/{pastoral_id}/eventos/{evento_id}
 *
 * Modelo N:N: remove o vínculo e o evento em membros_eventos se não houver outras ligações.
 * Modelo legado: remove a linha em membros_eventos_pastorais.
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Permissions.php';
require_once __DIR__ . '/../utils/eventos_schema_compat.php';

try {
    global $pastoral_id, $evento_id;

    if (!isset($pastoral_id) || empty($pastoral_id)) {
        Response::error('ID da pastoral é obrigatório', 400);
    }

    if (!isset($evento_id) || empty($evento_id)) {
        Response::error('ID do evento é obrigatório', 400);
    }

    if (!Permissions::canManagePastoralEventosForPastoral((string) $pastoral_id)) {
        Permissions::denyAccess('excluir eventos de pastorais');
    }

    $db = new MembrosDatabase();
    $pdo = $db->getConnection();

    $modeloJunction = eventos_schema_junction_pastorais($pdo);

    if ($modeloJunction) {
        $check = $db->prepare(
            'SELECT id FROM membros_eventos_pastorais WHERE evento_id = ? AND pastoral_id = ?'
        );
        $check->execute([$evento_id, $pastoral_id]);
        if (!$check->fetch(PDO::FETCH_ASSOC)) {
            Response::error('Evento não encontrado ou não pertence a esta pastoral', 404);
        }

        $db->beginTransaction();

        try {
            $del = $db->prepare(
                'DELETE FROM membros_eventos_pastorais WHERE evento_id = ? AND pastoral_id = ?'
            );
            $del->execute([$evento_id, $pastoral_id]);

            $cnt = $db->prepare('SELECT COUNT(*) FROM membros_eventos_pastorais WHERE evento_id = ?');
            $cnt->execute([$evento_id]);
            $restantes = (int) $cnt->fetchColumn();

            if ($restantes === 0) {
                $delEv = $db->prepare('DELETE FROM membros_eventos WHERE id = ?');
                $delEv->execute([$evento_id]);
            }

            $db->commit();
        } catch (Throwable $e) {
            try {
                $db->rollback();
            } catch (Throwable $ignored) {
            }
            throw $e;
        }
    } else {
        $check = $db->prepare('SELECT id FROM membros_eventos_pastorais WHERE id = ? AND pastoral_id = ?');
        $check->execute([$evento_id, $pastoral_id]);
        if (!$check->fetch(PDO::FETCH_ASSOC)) {
            Response::error('Evento não encontrado ou não pertence a esta pastoral', 404);
        }

        $del = $db->prepare('DELETE FROM membros_eventos_pastorais WHERE id = ? AND pastoral_id = ?');
        $del->execute([$evento_id, $pastoral_id]);
    }

    Response::success(['id' => $evento_id], 'Evento excluído com sucesso');
} catch (Throwable $e) {
    error_log('Erro ao excluir evento da pastoral: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Response::error('Erro interno ao excluir evento.', 500);
}

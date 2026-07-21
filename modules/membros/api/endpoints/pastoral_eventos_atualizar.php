<?php
/**
 * Endpoint: Atualizar Evento de Pastoral
 * PUT /api/pastorais/{pastoral_id}/eventos/{evento_id}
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
        Permissions::denyAccess('editar eventos de pastorais');
    }

    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        Response::error('Dados inválidos', 400);
    }

    if (array_key_exists('tipo', $input) && $input['tipo'] !== '' && $input['tipo'] !== null) {
        $tiposPermitidos = ['missa', 'reuniao', 'formacao', 'acao_social', 'feira', 'festa_patronal', 'outro'];
        if (!in_array($input['tipo'], $tiposPermitidos, true)) {
            Response::error('Tipo de evento inválido', 400);
        }
    }

    $db = new MembrosDatabase();
    $pdo = $db->getConnection();

    $modeloJunction = eventos_schema_junction_pastorais($pdo);

    if ($modeloJunction) {
        $check = $db->prepare(
            'SELECT 1 FROM membros_eventos_pastorais WHERE evento_id = ? AND pastoral_id = ?'
        );
        $check->execute([$evento_id, $pastoral_id]);
        if (!$check->fetch(PDO::FETCH_ASSOC)) {
            Response::error('Evento não encontrado ou não pertence a esta pastoral', 404);
        }

        $campos = [];
        $valores = [];

        $semHorario = ['nome', 'tipo', 'data_evento', 'local', 'responsavel_id', 'descricao', 'ativo'];
        foreach ($semHorario as $campo) {
            if (array_key_exists($campo, $input)) {
                $campos[] = "{$campo} = ?";
                $valores[] = $input[$campo] === '' ? null : $input[$campo];
            }
        }

        $colHor = eventos_schema_coluna_horario_membros_eventos($pdo);
        if ($colHor !== null && array_key_exists('horario', $input)) {
            $campos[] = "{$colHor} = ?";
            $valores[] = $input['horario'] === '' ? null : $input['horario'];
        }

        if (empty($campos)) {
            Response::error('Nenhum campo para atualizar', 400);
        }

        $campos[] = 'updated_at = NOW()';

        $valores[] = $evento_id;

        $query = 'UPDATE membros_eventos SET ' . implode(', ', $campos) . ' WHERE id = ?';

        $stmt = $db->prepare($query);
        $stmt->execute($valores);

        $exprHor = eventos_schema_expr_horario($pdo, 'membros_eventos', 'e');
        $buscarQuery = "
            SELECT 
                e.id,
                e.nome,
                e.tipo,
                e.data_evento as data,
                {$exprHor} as horario,
                e.local,
                e.descricao,
                e.responsavel_id,
                e.ativo,
                ? as pastoral_id,
                p.nome as pastoral_nome,
                m.nome_completo as responsavel_nome
            FROM membros_eventos e
            LEFT JOIN membros_pastorais p ON p.id = ?
            LEFT JOIN membros_membros m ON e.responsavel_id = m.id
            WHERE e.id = ?
        ";

        $buscarStmt = $db->prepare($buscarQuery);
        $buscarStmt->execute([$pastoral_id, $pastoral_id, $evento_id]);
        $evento = $buscarStmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $camposPast = eventos_schema_listar_campos($pdo, 'membros_eventos_pastorais');
        $check = $db->prepare('SELECT id FROM membros_eventos_pastorais WHERE id = ? AND pastoral_id = ?');
        $check->execute([$evento_id, $pastoral_id]);
        if (!$check->fetch(PDO::FETCH_ASSOC)) {
            Response::error('Evento não encontrado ou não pertence a esta pastoral', 404);
        }

        $campos = [];
        $valores = [];

        $semHorario = ['nome', 'tipo', 'data_evento', 'local', 'responsavel_id', 'descricao', 'ativo'];
        foreach ($semHorario as $campo) {
            if (!array_key_exists($campo, $input) || !in_array($campo, $camposPast, true)) {
                continue;
            }
            $campos[] = "`{$campo}` = ?";
            $valores[] = $input[$campo] === '' ? null : $input[$campo];
        }

        $colHorPast = eventos_schema_coluna_horario_tabela($pdo, 'membros_eventos_pastorais');
        if ($colHorPast !== null && array_key_exists('horario', $input) && in_array($colHorPast, $camposPast, true)) {
            $campos[] = "`{$colHorPast}` = ?";
            $valores[] = $input['horario'] === '' ? null : $input['horario'];
        }

        if (empty($campos)) {
            Response::error('Nenhum campo para atualizar', 400);
        }

        if (in_array('updated_at', $camposPast, true)) {
            $campos[] = '`updated_at` = NOW()';
        }

        $valores[] = $evento_id;
        $valores[] = $pastoral_id;

        $query = 'UPDATE membros_eventos_pastorais SET ' . implode(', ', $campos) . ' WHERE id = ? AND pastoral_id = ?';

        $stmt = $db->prepare($query);
        $stmt->execute($valores);

        $exprHor = eventos_schema_expr_horario($pdo, 'membros_eventos_pastorais', 'e');
        $buscarQuery = "
            SELECT 
                e.id,
                e.nome,
                e.tipo,
                e.data_evento as data,
                {$exprHor} as horario,
                e.local,
                e.descricao,
                e.responsavel_id,
                e.ativo,
                e.pastoral_id as pastoral_id,
                p.nome as pastoral_nome,
                m.nome_completo as responsavel_nome
            FROM membros_eventos_pastorais e
            LEFT JOIN membros_pastorais p ON e.pastoral_id = p.id
            LEFT JOIN membros_membros m ON e.responsavel_id = m.id
            WHERE e.id = ?
        ";

        $buscarStmt = $db->prepare($buscarQuery);
        $buscarStmt->execute([$evento_id]);
        $evento = $buscarStmt->fetch(PDO::FETCH_ASSOC);
    }

    Response::success($evento, 'Evento atualizado com sucesso');
} catch (Throwable $e) {
    error_log('Erro ao atualizar evento da pastoral: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Response::error('Erro interno ao atualizar evento.', 500);
}

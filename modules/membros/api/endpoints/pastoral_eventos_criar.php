<?php
/**
 * Endpoint: Criar Evento de Pastoral
 * POST /api/pastorais/{id}/eventos
 * Grava horário em horario ou hora_inicio conforme o schema.
 * Suporta modelo N:N (membros_eventos + vínculo) ou modelo legado (só membros_eventos_pastorais).
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Permissions.php';
require_once __DIR__ . '/../utils/eventos_schema_compat.php';

global $pastoral_id;

if (!isset($pastoral_id) || $pastoral_id === '') {
    Response::error('ID da pastoral é obrigatório', 400);
}

if (!Permissions::canManagePastoralEventosForPastoral((string) $pastoral_id)) {
    Permissions::denyAccess('criar eventos de pastorais');
}

try {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        Response::error('Dados inválidos', 400);
    }

    if (empty($input['nome']) || !isset($input['nome'])) {
        Response::error('Nome do evento é obrigatório', 400);
    }

    if (empty($input['data_evento']) || !isset($input['data_evento'])) {
        Response::error('Data do evento é obrigatória', 400);
    }

    if (isset($input['tipo']) && $input['tipo'] !== '' && $input['tipo'] !== null) {
        $tiposPermitidos = ['missa', 'reuniao', 'formacao', 'acao_social', 'feira', 'festa_patronal', 'outro'];
        if (!in_array($input['tipo'], $tiposPermitidos, true)) {
            Response::error('Tipo de evento inválido', 400);
        }
    }

    $db = new MembrosDatabase();
    $pdo = $db->getConnection();

    $checkPastoral = $db->prepare('SELECT id FROM membros_pastorais WHERE id = ?');
    $checkPastoral->execute([$pastoral_id]);
    if (!$checkPastoral->fetch(PDO::FETCH_ASSOC)) {
        Response::error('Pastoral não encontrada', 404);
    }

    $gerarUuid = static function (): string {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );
    };

    $modeloJunction = eventos_schema_junction_pastorais($pdo);

    if ($modeloJunction) {
        $evento_id = $gerarUuid();
        $link_id = $gerarUuid();

        $campos = ['id', 'nome', 'data_evento'];
        $valores = [$evento_id, trim($input['nome']), $input['data_evento']];

        $camposOpcionais = ['tipo', 'local', 'responsavel_id', 'descricao', 'ativo'];
        foreach ($camposOpcionais as $campo) {
            if (isset($input[$campo])) {
                $campos[] = $campo;
                $valores[] = $input[$campo] === '' ? null : $input[$campo];
            }
        }

        $colHor = eventos_schema_coluna_horario_membros_eventos($pdo);
        if ($colHor !== null && array_key_exists('horario', $input)) {
            $campos[] = $colHor;
            $valores[] = $input['horario'] === '' ? null : $input['horario'];
        }

        if (!isset($input['ativo'])) {
            $campos[] = 'ativo';
            $valores[] = 1;
        }

        $placeholders = implode(',', array_fill(0, count($valores), '?'));
        $camposStr = implode(', ', $campos);

        $db->beginTransaction();

        try {
            $q1 = "INSERT INTO membros_eventos ({$camposStr}) VALUES ({$placeholders})";
            $stmt = $db->prepare($q1);
            $stmt->execute($valores);

            $q2 = 'INSERT INTO membros_eventos_pastorais (id, evento_id, pastoral_id) VALUES (?, ?, ?)';
            $stmt2 = $db->prepare($q2);
            $stmt2->execute([$link_id, $evento_id, $pastoral_id]);

            $db->commit();
        } catch (Throwable $e) {
            try {
                $db->rollback();
            } catch (Throwable $ignored) {
            }
            throw $e;
        }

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
                m.nome_completo as responsavel_nome,
                ? as pastoral_id,
                p.nome as pastoral_nome
            FROM membros_eventos e
            LEFT JOIN membros_membros m ON e.responsavel_id = m.id
            LEFT JOIN membros_pastorais p ON p.id = ?
            WHERE e.id = ?
        ";

        $buscarStmt = $db->prepare($buscarQuery);
        $buscarStmt->execute([$pastoral_id, $pastoral_id, $evento_id]);
        $evento = $buscarStmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $camposPast = eventos_schema_listar_campos($pdo, 'membros_eventos_pastorais');
        foreach (['id', 'pastoral_id', 'nome', 'data_evento'] as $req) {
            if (!in_array($req, $camposPast, true)) {
                Response::error(
                    'Esta base ainda não foi migrada: falta coluna ' . $req . ' em membros_eventos_pastorais, ou use a migração unificada de eventos.',
                    500
                );
            }
        }

        $evento_id = $gerarUuid();
        $insertCols = [];
        $insertVals = [];

        $push = static function (string $col, $val) use (&$insertCols, &$insertVals, $camposPast): void {
            if (in_array($col, $camposPast, true)) {
                $insertCols[] = '`' . str_replace('`', '', $col) . '`';
                $insertVals[] = $val;
            }
        };

        $push('id', $evento_id);
        $push('pastoral_id', $pastoral_id);
        $push('nome', trim($input['nome']));
        $push('data_evento', $input['data_evento']);

        $opcionais = ['tipo', 'local', 'responsavel_id', 'descricao', 'ativo'];
        foreach ($opcionais as $c) {
            if (isset($input[$c]) && in_array($c, $camposPast, true)) {
                $push($c, $input[$c] === '' ? null : $input[$c]);
            }
        }
        if (!isset($input['ativo']) && in_array('ativo', $camposPast, true)) {
            $push('ativo', 1);
        }

        $colHorPast = eventos_schema_coluna_horario_tabela($pdo, 'membros_eventos_pastorais');
        if ($colHorPast !== null && array_key_exists('horario', $input)) {
            $push($colHorPast, $input['horario'] === '' ? null : $input['horario']);
        }

        if ($insertCols === []) {
            Response::error('Não foi possível montar o INSERT do evento.', 500);
        }

        $ph = implode(',', array_fill(0, count($insertVals), '?'));
        $sqlIns = 'INSERT INTO membros_eventos_pastorais (' . implode(', ', $insertCols) . ') VALUES (' . $ph . ')';
        $stmt = $db->prepare($sqlIns);
        $stmt->execute($insertVals);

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
                m.nome_completo as responsavel_nome,
                e.pastoral_id as pastoral_id,
                p.nome as pastoral_nome
            FROM membros_eventos_pastorais e
            LEFT JOIN membros_membros m ON e.responsavel_id = m.id
            LEFT JOIN membros_pastorais p ON e.pastoral_id = p.id
            WHERE e.id = ?
        ";
        $buscarStmt = $db->prepare($buscarQuery);
        $buscarStmt->execute([$evento_id]);
        $evento = $buscarStmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$evento) {
        Response::error('Erro ao recuperar evento criado', 500);
    }

    Response::success($evento, 'Evento criado com sucesso');
} catch (Throwable $e) {
    error_log('Erro ao criar evento da pastoral: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Response::error('Erro interno ao criar evento.', 500);
}

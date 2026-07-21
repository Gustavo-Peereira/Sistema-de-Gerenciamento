<?php
/**
 * Endpoint: Listar Eventos
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/eventos_schema_compat.php';

try {
    $db = new MembrosDatabase();
    $pdo = $db->getConnection();

    $data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : null;
    $data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : null;
    $tipo = isset($_GET['tipo']) ? $_GET['tipo'] : null;

    $where = ['1=1'];
    $params = [];

    if ($data_inicio) {
        $where[] = 'e.data_evento >= :data_inicio';
        $params[':data_inicio'] = $data_inicio;
    }

    if ($data_fim) {
        $where[] = 'e.data_evento <= :data_fim';
        $params[':data_fim'] = $data_fim;
    }

    if ($tipo) {
        $where[] = 'e.tipo = :tipo';
        $params[':tipo'] = $tipo;
    }

    $whereClause = implode(' AND ', $where);
    $exprHor = eventos_schema_expr_horario($pdo, 'membros_eventos', 'e');

    $query = "
        SELECT 
            e.id,
            e.nome as titulo,
            e.descricao,
            e.data_evento,
            {$exprHor} as hora_inicio,
            e.local,
            e.tipo,
            e.ativo,
            e.created_at,
            0 as total_inscritos
        FROM membros_eventos e
        WHERE {$whereClause}
        ORDER BY e.data_evento ASC
    ";

    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();

    $eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    Response::success([
        'data' => $eventos,
    ]);
} catch (Throwable $e) {
    Response::error('Erro ao carregar eventos.', 500);
}

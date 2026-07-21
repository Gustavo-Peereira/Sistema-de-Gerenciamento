<?php
/**
 * Endpoint: Eventos da Pastoral
 * Método: GET
 * URL: /api/pastorais/{id}/eventos
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/eventos_schema_compat.php';

try {
    global $pastoral_id;

    if (!isset($pastoral_id) || empty($pastoral_id)) {
        error_log('pastoral_eventos.php: ID da pastoral não fornecido');
        Response::error('ID da pastoral é obrigatório', 400);
    }

    $db = new MembrosDatabase();
    $pdo = $db->getConnection();

    $camposPast = eventos_schema_listar_campos($pdo, 'membros_eventos_pastorais');
    $modeloJunction = in_array('evento_id', $camposPast, true);

    if ($modeloJunction) {
        $exprHor = eventos_schema_expr_horario($pdo, 'membros_eventos', 'e');
        $query = "
            SELECT 
                e.id,
                e.nome,
                e.data_evento as data,
                {$exprHor} as horario,
                COALESCE(e.local, 'A definir') as local,
                COALESCE(e.descricao, '') as descricao,
                e.tipo,
                e.responsavel_id,
                m.nome_completo as responsavel_nome,
                0 as total_inscritos
            FROM membros_eventos e
            INNER JOIN membros_eventos_pastorais ep ON e.id = ep.evento_id AND ep.pastoral_id = ?
            LEFT JOIN membros_membros m ON e.responsavel_id = m.id
            WHERE e.ativo = 1
            ORDER BY e.data_evento ASC
        ";
        $stmt = $db->prepare($query);
        $stmt->execute([$pastoral_id]);
        $eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (eventos_schema_hibrido_pastorais($pdo)) {
            $exprFat = eventos_schema_expr_horario($pdo, 'membros_eventos_pastorais', 'e');
            $whereFat = [eventos_schema_sql_fat_orfa('e'), 'e.pastoral_id = ?'];
            if (in_array('ativo', $camposPast, true)) {
                $whereFat[] = 'e.ativo = 1';
            }
            $qFat = "
                SELECT 
                    e.id,
                    e.nome,
                    e.data_evento as data,
                    {$exprFat} as horario,
                    COALESCE(e.local, 'A definir') as local,
                    COALESCE(e.descricao, '') as descricao,
                    e.tipo,
                    e.responsavel_id,
                    m.nome_completo as responsavel_nome,
                    0 as total_inscritos
                FROM membros_eventos_pastorais e
                LEFT JOIN membros_membros m ON e.responsavel_id = m.id
                WHERE " . implode(' AND ', $whereFat) . "
                ORDER BY e.data_evento ASC
            ";
            $stFat = $db->prepare($qFat);
            $stFat->execute([$pastoral_id]);
            $eventos = array_merge($eventos, $stFat->fetchAll(PDO::FETCH_ASSOC));
            usort($eventos, static function ($a, $b) {
                return strcmp((string) ($a['data'] ?? ''), (string) ($b['data'] ?? ''));
            });
        }
    } else {
        // Modelo antigo: eventos ficam em membros_eventos_pastorais (sem coluna evento_id)
        $exprHor = eventos_schema_expr_horario($pdo, 'membros_eventos_pastorais', 'e');
        $where = ['e.pastoral_id = ?'];
        if (in_array('ativo', $camposPast, true)) {
            $where[] = 'e.ativo = 1';
        }
        $whereSql = implode(' AND ', $where);
        $query = "
            SELECT 
                e.id,
                e.nome,
                e.data_evento as data,
                {$exprHor} as horario,
                COALESCE(e.local, 'A definir') as local,
                COALESCE(e.descricao, '') as descricao,
                e.tipo,
                e.responsavel_id,
                m.nome_completo as responsavel_nome,
                0 as total_inscritos
            FROM membros_eventos_pastorais e
            LEFT JOIN membros_membros m ON e.responsavel_id = m.id
            WHERE {$whereSql}
            ORDER BY e.data_evento ASC
        ";
        $stmt = $db->prepare($query);
        $stmt->execute([$pastoral_id]);
        $eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    Response::success($eventos);
} catch (Throwable $e) {
    error_log('Erro ao buscar eventos da pastoral: ' . $e->getMessage());
    Response::error('Erro ao carregar eventos da pastoral.', 500);
}

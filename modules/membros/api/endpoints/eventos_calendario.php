<?php
/**
 * Endpoint: Buscar Todos os Eventos para Calendário
 * Método: GET
 * URL: /api/eventos/calendario
 * Query opcional:
 *   pastoral_id={uuid} — restringe aos eventos vinculados a essa pastoral
 *   ano={int}&mes={int} — mês exibido no calendário (padrão: mês atual)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/eventos_schema_compat.php';

$filterPastoralId = null;
if (isset($_GET['pastoral_id']) && is_string($_GET['pastoral_id'])) {
    $pidRaw = trim($_GET['pastoral_id']);
    if ($pidRaw !== '' && preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $pidRaw)) {
        $filterPastoralId = $pidRaw;
    }
}

$anoParam = isset($_GET['ano']) ? (int) $_GET['ano'] : null;
$mesParam = isset($_GET['mes']) ? (int) $_GET['mes'] : null;
$periodo = eventos_schema_periodo_calendario($anoParam, $mesParam);

try {
    $db = new MembrosDatabase();
    $pdo = $db->getConnection();

    $camposPast = eventos_schema_listar_campos($pdo, 'membros_eventos_pastorais');
    $modeloJunction = in_array('evento_id', $camposPast, true);
    $modeloHibrido = $modeloJunction && eventos_schema_hibrido_pastorais($pdo);

    $exprEv = eventos_schema_expr_horario($pdo, 'membros_eventos', 'e');
    $filtroData = 'BETWEEN ? AND ?';
    $paramsData = [$periodo['inicio'], $periodo['fim']];

    $todosEventos = [];

    if ($modeloJunction) {
        if ($filterPastoralId !== null) {
            $query = "
                SELECT 
                    e.id,
                    e.nome,
                    e.tipo,
                    e.data_evento as data,
                    {$exprEv} as horario,
                    e.local,
                    e.descricao,
                    e.responsavel_id,
                    m.nome_completo as responsavel_nome,
                    ep.pastoral_id,
                    p.nome as pastoral_nome,
                    'pastoral' as origem
                FROM membros_eventos e
                INNER JOIN membros_eventos_pastorais ep ON e.id = ep.evento_id AND ep.pastoral_id = ?
                LEFT JOIN membros_membros m ON e.responsavel_id = m.id
                LEFT JOIN membros_pastorais p ON ep.pastoral_id = p.id
                WHERE e.ativo = 1 AND e.data_evento {$filtroData}
                ORDER BY e.data_evento ASC, e.nome ASC
            ";
            $stmt = $pdo->prepare($query);
            $stmt->execute(array_merge([$filterPastoralId], $paramsData));
        } else {
            $query = "
                SELECT 
                    e.id,
                    e.nome,
                    e.tipo,
                    e.data_evento as data,
                    {$exprEv} as horario,
                    e.local,
                    e.descricao,
                    e.responsavel_id,
                    m.nome_completo as responsavel_nome,
                    ep.pastoral_id,
                    p.nome as pastoral_nome,
                    CASE WHEN ep.id IS NULL THEN 'geral' ELSE 'pastoral' END as origem
                FROM membros_eventos e
                LEFT JOIN membros_membros m ON e.responsavel_id = m.id
                LEFT JOIN membros_eventos_pastorais ep ON e.id = ep.evento_id
                LEFT JOIN membros_pastorais p ON ep.pastoral_id = p.id
                WHERE e.ativo = 1 AND e.data_evento {$filtroData}
                ORDER BY e.data_evento ASC, e.nome ASC
            ";
            $stmt = $pdo->prepare($query);
            $stmt->execute($paramsData);
        }
        $todosEventos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($modeloHibrido) {
            $exprPa = eventos_schema_expr_horario($pdo, 'membros_eventos_pastorais', 'e');
            $whereFat = [eventos_schema_sql_fat_orfa('e'), "e.data_evento {$filtroData}"];
            if (in_array('ativo', $camposPast, true)) {
                $whereFat[] = 'e.ativo = 1';
            }
            if ($filterPastoralId !== null) {
                $whereFat[] = 'e.pastoral_id = ?';
            }
            $whereFatSql = implode(' AND ', $whereFat);

            $qFat = "
                SELECT 
                    e.id,
                    e.nome,
                    e.tipo,
                    e.data_evento as data,
                    {$exprPa} as horario,
                    e.local,
                    e.descricao,
                    e.responsavel_id,
                    m.nome_completo as responsavel_nome,
                    e.pastoral_id,
                    p.nome as pastoral_nome,
                    'pastoral' as origem
                FROM membros_eventos_pastorais e
                LEFT JOIN membros_membros m ON e.responsavel_id = m.id
                LEFT JOIN membros_pastorais p ON e.pastoral_id = p.id
                WHERE {$whereFatSql}
                ORDER BY e.data_evento ASC, e.nome ASC
            ";
            $stFat = $pdo->prepare($qFat);
            $fatParams = $paramsData;
            if ($filterPastoralId !== null) {
                $fatParams[] = $filterPastoralId;
            }
            $stFat->execute($fatParams);
            $todosEventos = array_merge($todosEventos, $stFat->fetchAll(PDO::FETCH_ASSOC));
        }
    } else {
        if ($filterPastoralId === null) {
            $qGerais = "
                SELECT 
                    e.id,
                    e.nome,
                    e.tipo,
                    e.data_evento as data,
                    {$exprEv} as horario,
                    e.local,
                    e.descricao,
                    e.responsavel_id,
                    m.nome_completo as responsavel_nome,
                    NULL as pastoral_id,
                    NULL as pastoral_nome,
                    'geral' as origem
                FROM membros_eventos e
                LEFT JOIN membros_membros m ON e.responsavel_id = m.id
                WHERE e.ativo = 1 AND e.data_evento {$filtroData}
                ORDER BY e.data_evento ASC
            ";
            $st1 = $pdo->prepare($qGerais);
            $st1->execute($paramsData);
            $todosEventos = $st1->fetchAll(PDO::FETCH_ASSOC);
        }

        $exprPa = eventos_schema_expr_horario($pdo, 'membros_eventos_pastorais', 'e');
        $wherePast = ["e.data_evento {$filtroData}"];
        if (in_array('ativo', $camposPast, true)) {
            $wherePast[] = 'e.ativo = 1';
        }
        if ($filterPastoralId !== null) {
            $wherePast[] = 'e.pastoral_id = ?';
        }
        $wherePastSql = implode(' AND ', $wherePast);

        $qPast = "
            SELECT 
                e.id,
                e.nome,
                e.tipo,
                e.data_evento as data,
                {$exprPa} as horario,
                e.local,
                e.descricao,
                e.responsavel_id,
                m.nome_completo as responsavel_nome,
                e.pastoral_id,
                p.nome as pastoral_nome,
                'pastoral' as origem
            FROM membros_eventos_pastorais e
            LEFT JOIN membros_membros m ON e.responsavel_id = m.id
            LEFT JOIN membros_pastorais p ON e.pastoral_id = p.id
            WHERE {$wherePastSql}
            ORDER BY e.data_evento ASC
        ";
        $st2 = $pdo->prepare($qPast);
        $pastParams = $paramsData;
        if ($filterPastoralId !== null) {
            $pastParams[] = $filterPastoralId;
        }
        $st2->execute($pastParams);
        $eventosPastorais = $st2->fetchAll(PDO::FETCH_ASSOC);

        $todosEventos = $filterPastoralId !== null
            ? $eventosPastorais
            : array_merge($todosEventos, $eventosPastorais);
    }

    if (count($todosEventos) > 1) {
        usort($todosEventos, static function ($a, $b) {
            $cmp = strcmp((string) ($a['data'] ?? ''), (string) ($b['data'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp((string) ($a['nome'] ?? ''), (string) ($b['nome'] ?? ''));
        });
    }

    $eventosPorData = [];
    $eventosNormalizados = [];
    foreach ($todosEventos as $evento) {
        $dataChave = eventos_schema_normalizar_data($evento['data'] ?? null);
        if ($dataChave === null) {
            continue;
        }
        $evento['data'] = $dataChave;
        $eventosNormalizados[] = $evento;
        if (!isset($eventosPorData[$dataChave])) {
            $eventosPorData[$dataChave] = [];
        }
        $eventosPorData[$dataChave][] = $evento;
    }

    $totalGeral = 0;
    $totalPastoral = 0;
    foreach ($eventosNormalizados as $ev) {
        if (($ev['origem'] ?? '') === 'pastoral') {
            $totalPastoral++;
        } else {
            $totalGeral++;
        }
    }

    Response::success([
        'eventos' => $eventosNormalizados,
        'eventos_por_data' => $eventosPorData,
        'total' => count($eventosNormalizados),
        'total_gerais' => $totalGeral,
        'total_pastorais' => $totalPastoral,
        'pastoral_id_filtro' => $filterPastoralId,
        'ano' => $periodo['ano'],
        'mes' => $periodo['mes'],
        'periodo_inicio' => $periodo['inicio'],
        'periodo_fim' => $periodo['fim'],
    ]);
} catch (Throwable $e) {
    error_log('Erro ao buscar eventos para calendário: ' . $e->getMessage());
    Response::error('Erro ao carregar calendário de eventos.', 500);
}

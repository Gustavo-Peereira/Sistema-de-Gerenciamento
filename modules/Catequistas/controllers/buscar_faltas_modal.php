<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

require_once '../config/database.php';
require_once '../config/database_helper.php';
$database = new Database();
$conn = $database->getConnection();

try {
    ensureSistemaDinamico($conn);
    $ctx = normalizarContexto($_GET['contexto'] ?? getAreaUsuarioLogado());
    if (!usuarioPodeAcessarContexto($ctx)) {
        throw new Exception('Sem permissão para este contexto');
    }
    $map = ctqTurmasMapFrontend($conn, normalizarContexto($ctx) === 'geral' ? null : $ctx);
    $tCrismandos = ctq_t('catequizandos');
    $tEnc = ctq_t('encontros');
    $tPres = ctq_t('presencas');

    $filtro_turma = $_GET['turma'] ?? null;
    if ($filtro_turma === 'todos' || ($filtro_turma !== null && !isset($map[$filtro_turma]))) {
        $filtro_turma = null;
    }

    $chaves = $filtro_turma ? [$filtro_turma] : array_keys($map);
    $faltas = [];

    $tids = [];
    foreach ($chaves as $k) {
        if (!isset($map[$k])) {
            continue;
        }
        $tid = (int)$map[$k]['turma_id'];
        if ($tid > 0) {
            $tids[$tid] = true;
        }
    }
    $tids = array_keys($tids);

    validarNomeTabela($tEnc);
    validarNomeTabela($tCrismandos);
    validarNomeTabela($tPres);

    if ($tids !== []) {
        $ph = ctqInPlaceholders(count($tids));
        $stmt = $conn->prepare("
            SELECT
                c.id,
                c.nome_completo,
                c.turma,
                e.id AS encontro_id,
                e.data_encontro,
                e.tema_completo AS tema,
                COUNT(p.id) AS faltas_no_encontro
            FROM `{$tCrismandos}` c
            INNER JOIN `{$tPres}` p ON c.id = p.catequizando_id AND c.turma_id IN ({$ph})
            INNER JOIN `{$tEnc}` e ON p.encontro_id = e.id AND e.turma_id = c.turma_id
            WHERE p.presente = 0 AND e.concluido = 1 AND c.ativo = 1
            GROUP BY c.id, c.nome_completo, c.turma, e.id, e.data_encontro, e.tema_completo
            ORDER BY c.nome_completo, e.data_encontro DESC
        ");
        $stmt->execute($tids);
        $faltas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    usort($faltas, function ($a, $b) {
        $ordem = ['Domingo A' => 1, 'Domingo B' => 2, 'Terça A' => 3, 'Terça' => 3];
        $oa = $ordem[$a['turma']] ?? 99;
        $ob = $ordem[$b['turma']] ?? 99;
        if ($oa !== $ob) {
            return $oa - $ob;
        }
        $cmpNome = strcmp($a['nome_completo'], $b['nome_completo']);
        if ($cmpNome !== 0) {
            return $cmpNome;
        }
        return (new DateTime($b['data_encontro'])) <=> (new DateTime($a['data_encontro']));
    });

    $faltas_agrupadas = [];
    foreach ($faltas as $falta) {
        $id = (int)$falta['id'];
        if (!isset($faltas_agrupadas[$id])) {
            $faltas_agrupadas[$id] = [
                'id' => $id,
                'nome_completo' => $falta['nome_completo'],
                'turma' => $falta['turma'],
                'faltas' => [],
            ];
        }
        $dataFmt = (new DateTime($falta['data_encontro']))->format('d/m/Y');
        $faltas_agrupadas[$id]['faltas'][] = [
            'encontro_id' => $falta['encontro_id'],
            'data_encontro' => $dataFmt,
            'tema' => $falta['tema'],
        ];
    }

    $resultado = array_values($faltas_agrupadas);

    echo json_encode([
        'success' => true,
        'data' => $resultado,
        'total' => count($resultado),
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar dados: ' . $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}

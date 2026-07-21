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
    $map = ctqTurmasCrismaMap($conn);

    $filtro_turma = $_GET['turma'] ?? null;
    if ($filtro_turma === 'todos' || !isset($map[$filtro_turma])) {
        $filtro_turma = null;
    }

    $chaves = $filtro_turma ? [$filtro_turma] : array_keys($map);

    $tabela = ctq_t('encontros');
    $tPres = ctq_t('presencas');
    validarNomeTabela($tabela);
    validarNomeTabela($tPres);

    $turmaIdsPorTid = [];
    foreach ($chaves as $k) {
        if (!isset($map[$k])) {
            continue;
        }
        $turma = $map[$k];
        $tid = (int)$turma['turma_id'];
        if ($tid <= 0) {
            continue;
        }
        $turmaIdsPorTid[$tid] = [
            'label' => $turma['label'],
            'origem' => $turma['origem'],
        ];
    }
    $tids = array_keys($turmaIdsPorTid);

    $encontros = [];
    if ($tids !== []) {
        $ph = ctqInPlaceholders(count($tids));
        $stmt = $conn->prepare("
            SELECT
                e.id AS id,
                e.data_encontro,
                e.tema_completo AS tema,
                e.turma_id
            FROM `{$tabela}` e
            WHERE e.concluido = 1
              AND e.tem_encontro = 1
              AND e.ativo = 1
              AND e.turma_id IN ({$ph})
              AND NOT EXISTS (SELECT 1 FROM `{$tPres}` p WHERE p.encontro_id = e.id)
            ORDER BY e.data_encontro DESC
        ");
        $stmt->execute($tids);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tidRow = (int)$row['turma_id'];
            if (!isset($turmaIdsPorTid[$tidRow])) {
                continue;
            }
            $meta = $turmaIdsPorTid[$tidRow];
            $row['turma'] = $meta['label'];
            $row['origem'] = $meta['origem'];
            unset($row['turma_id']);
            $encontros[] = $row;
        }
    }

    usort($encontros, function ($a, $b) {
        $ordem = ['Domingo A' => 1, 'Domingo B' => 2, 'Terça' => 3];
        $oa = $ordem[$a['turma']] ?? 99;
        $ob = $ordem[$b['turma']] ?? 99;
        if ($oa !== $ob) {
            return $oa - $ob;
        }
        return (new DateTime($b['data_encontro'])) <=> (new DateTime($a['data_encontro']));
    });

    foreach ($encontros as &$encontro) {
        if (!empty($encontro['data_encontro'])) {
            $encontro['data_formatada'] = (new DateTime($encontro['data_encontro']))->format('d/m/Y');
        }
    }
    unset($encontro);

    echo json_encode([
        'success' => true,
        'data' => $encontros,
        'total' => count($encontros),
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

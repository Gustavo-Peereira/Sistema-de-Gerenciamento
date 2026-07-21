<?php
/**
 * Controller para buscar dados do dashboard filtrados por turma.
 */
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
    $tCQ = ctq_t('catequizandos');

    $filtro_turma = $_GET['turma'] ?? null;
    if ($filtro_turma === 'todos' || !isset($map[$filtro_turma])) {
        $filtro_turma = null;
    }

    $chaves = $filtro_turma ? [$filtro_turma] : array_keys($map);

    if ($filtro_turma === null) {
        $stmt = $conn->query("SELECT COUNT(*) as total FROM `{$tCQ}` WHERE ativo = 1");
        $total_crismandos = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];
    } else {
        $tid = (int)$map[$filtro_turma]['turma_id'];
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM `{$tCQ}` WHERE ativo = 1 AND turma_id = :tid");
        $stmt->bindValue(':tid', $tid, PDO::PARAM_INT);
        $stmt->execute();
        $total_crismandos = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }

    $total_encontros_concluidos = 0;
    $total_encontros_programados = 0;
    $total_faltas = 0;
    $total_registros_presenca = 0;
    $total_presencas = 0;
    $crismandos_com_faltas = [];
    $crismandos_sem_faltas = 0;
    $crismandos_alerta = 0;
    $encontros_sem_presenca = 0;
    $encontros_nao_concluidos = 0;
    $comparativo_turmas = [];

    $data_atual = date('Y-m-d');
    $tEnc = ctq_t('encontros');
    $tPre = ctq_t('presencas');
    validarNomeTabela($tEnc);
    validarNomeTabela($tPre);
    validarNomeTabela($tCQ);

    $tids_dashboard = [];
    foreach ($chaves as $ck) {
        if (!isset($map[$ck])) {
            continue;
        }
        $ix = (int)$map[$ck]['turma_id'];
        if ($ix > 0) {
            $tids_dashboard[$ix] = true;
        }
    }
    $tids_dashboard = array_keys($tids_dashboard);

    $crismandos_com_faltas = [];
    if ($tids_dashboard !== []) {
        $phF = ctqInPlaceholders(count($tids_dashboard));
        $stmtFalt = $conn->prepare("
            SELECT c.id, c.nome_completo, c.turma, e.id AS encontro_id, e.data_encontro, e.tema_completo AS tema,
                   COUNT(p.id) AS faltas_no_encontro
            FROM `{$tCQ}` c
            INNER JOIN `{$tPre}` p ON c.id = p.catequizando_id AND c.turma_id IN ({$phF})
            INNER JOIN `{$tEnc}` e ON p.encontro_id = e.id AND e.turma_id = c.turma_id
            WHERE p.presente = 0 AND e.concluido = 1 AND c.ativo = 1
            GROUP BY c.id, c.nome_completo, c.turma, e.id, e.data_encontro, e.tema_completo
        ");
        $stmtFalt->execute($tids_dashboard);
        $crismandos_com_faltas = $stmtFalt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Métricas por turma_id em até 6 idas ao banco (GROUP BY), em vez de N×consultas por turma
    $encConcl = [];
    $encProg = [];
    $presRegistros = [];
    $presSomaPresentes = [];
    $presAusencias = [];
    $semFaltas = [];
    $alertaCnt = [];
    $encSemPres = [];
    $encNaoConc = [];

    if ($tids_dashboard !== []) {
        $ph = ctqInPlaceholders(count($tids_dashboard));

        $stmt = $conn->prepare("
            SELECT e.turma_id,
                   COALESCE(SUM(e.concluido = 1), 0) AS enc_concl,
                   COALESCE(SUM(e.tem_encontro = 1), 0) AS enc_prog
            FROM `{$tEnc}` e
            WHERE e.turma_id IN ({$ph})
            GROUP BY e.turma_id
        ");
        $stmt->execute($tids_dashboard);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tidR = (int)$row['turma_id'];
            $encConcl[$tidR] = (int)$row['enc_concl'];
            $encProg[$tidR] = (int)$row['enc_prog'];
        }

        $stmt = $conn->prepare("
            SELECT e.turma_id,
                   COUNT(*) AS total_registros,
                   COALESCE(SUM(p.presente), 0) AS total_presencas,
                   SUM(p.presente = 0) AS total_ausencias
            FROM `{$tPre}` p
            INNER JOIN `{$tEnc}` e ON p.encontro_id = e.id
            WHERE e.concluido = 1 AND e.turma_id IN ({$ph})
            GROUP BY e.turma_id
        ");
        $stmt->execute($tids_dashboard);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tidR = (int)$row['turma_id'];
            $presRegistros[$tidR] = (int)$row['total_registros'];
            $presSomaPresentes[$tidR] = (int)$row['total_presencas'];
            $presAusencias[$tidR] = (int)$row['total_ausencias'];
        }

        $stmt = $conn->prepare("
            SELECT c.turma_id, COUNT(DISTINCT c.id) AS total
            FROM `{$tCQ}` c
            WHERE c.ativo = 1 AND c.turma_id IN ({$ph})
              AND NOT EXISTS (
                SELECT 1 FROM `{$tPre}` p
                INNER JOIN `{$tEnc}` e ON p.encontro_id = e.id
                WHERE p.catequizando_id = c.id AND p.presente = 0 AND e.concluido = 1 AND e.turma_id = c.turma_id
              )
            GROUP BY c.turma_id
        ");
        $stmt->execute($tids_dashboard);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $semFaltas[(int)$row['turma_id']] = (int)$row['total'];
        }

        $stmt = $conn->prepare("
            SELECT c.turma_id, COUNT(DISTINCT c.id) AS total
            FROM `{$tCQ}` c
            WHERE c.ativo = 1 AND c.turma_id IN ({$ph})
              AND (
                SELECT COUNT(DISTINCT p.encontro_id)
                FROM `{$tPre}` p
                INNER JOIN `{$tEnc}` e ON p.encontro_id = e.id
                WHERE p.catequizando_id = c.id AND p.presente = 0 AND e.concluido = 1 AND e.turma_id = c.turma_id
              ) > 3
            GROUP BY c.turma_id
        ");
        $stmt->execute($tids_dashboard);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $alertaCnt[(int)$row['turma_id']] = (int)$row['total'];
        }

        $stmt = $conn->prepare("
            SELECT e.turma_id, COUNT(*) AS total
            FROM `{$tEnc}` e
            WHERE e.concluido = 1 AND e.tem_encontro = 1 AND e.turma_id IN ({$ph})
              AND NOT EXISTS (SELECT 1 FROM `{$tPre}` p WHERE p.encontro_id = e.id)
            GROUP BY e.turma_id
        ");
        $stmt->execute($tids_dashboard);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $encSemPres[(int)$row['turma_id']] = (int)$row['total'];
        }

        $stmt = $conn->prepare("
            SELECT e.turma_id, COUNT(*) AS total
            FROM `{$tEnc}` e
            WHERE e.concluido = 0 AND e.tem_encontro = 1 AND e.ativo = 1
              AND e.data_encontro < ?
              AND e.turma_id IN ({$ph})
            GROUP BY e.turma_id
        ");
        $stmt->execute(array_merge([$data_atual], $tids_dashboard));
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $encNaoConc[(int)$row['turma_id']] = (int)$row['total'];
        }

        foreach ($tids_dashboard as $tidSum) {
            $total_encontros_concluidos += ($encConcl[$tidSum] ?? 0);
            $total_encontros_programados += ($encProg[$tidSum] ?? 0);
            $total_faltas += ($presAusencias[$tidSum] ?? 0);
            $total_registros_presenca += ($presRegistros[$tidSum] ?? 0);
            $total_presencas += ($presSomaPresentes[$tidSum] ?? 0);
            $crismandos_sem_faltas += ($semFaltas[$tidSum] ?? 0);
            $crismandos_alerta += ($alertaCnt[$tidSum] ?? 0);
            $encontros_sem_presenca += ($encSemPres[$tidSum] ?? 0);
            $encontros_nao_concluidos += ($encNaoConc[$tidSum] ?? 0);
        }

        if ($filtro_turma === null) {
            foreach ($chaves as $k) {
                if (!isset($map[$k])) {
                    continue;
                }
                $info = $map[$k];
                $tid = (int)$info['turma_id'];
                if ($tid <= 0) {
                    continue;
                }
                $comparativo_turmas[] = [
                    'turma' => $info['label'],
                    'faltas' => ($presAusencias[$tid] ?? 0),
                    'encontros_concluidos' => ($encConcl[$tid] ?? 0),
                    'sem_faltas' => ($semFaltas[$tid] ?? 0),
                ];
            }
        }
    }

    $presenca_media = $total_registros_presenca > 0
        ? (int)round(($total_presencas / $total_registros_presenca) * 100)
        : 0;

    usort($crismandos_com_faltas, function ($a, $b) {
        $cmp = strcmp($a['nome_completo'], $b['nome_completo']);
        if ($cmp !== 0) {
            return $cmp;
        }
        return (new DateTime($b['data_encontro'])) <=> (new DateTime($a['data_encontro']));
    });

    echo json_encode([
        'success' => true,
        'data' => [
            'total_crismandos' => $total_crismandos,
            'total_encontros_concluidos' => $total_encontros_concluidos,
            'total_encontros_programados' => $total_encontros_programados,
            'total_faltas' => $total_faltas,
            'presenca_media' => $presenca_media,
            'crismandos_com_faltas' => $crismandos_com_faltas,
            'crismandos_sem_faltas' => $crismandos_sem_faltas,
            'crismandos_alerta' => $crismandos_alerta,
            'encontros_sem_presenca' => $encontros_sem_presenca,
            'encontros_nao_concluidos' => $encontros_nao_concluidos,
            'comparativo_turmas' => $comparativo_turmas,
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar dados: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

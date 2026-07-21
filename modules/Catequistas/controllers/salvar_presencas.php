<?php
/**
 * Controlador para Salvar Presenças
 */
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Não autenticado'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

header('Content-Type: application/json; charset=utf-8');

// Verifica se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Método não permitido'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

// Recebe dados JSON
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!isset($data['presencas']) || !is_array($data['presencas'])) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Dados inválidos'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

if (!isset($data['turma']) || empty($data['turma'])) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Turma não informada'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';

$presencas = $data['presencas'];
$turma = normalizeTurma($data['turma']);
$contexto = normalizarContexto($data['contexto'] ?? getAreaUsuarioLogado());
$usuario_id = $_SESSION['usuario_id'];

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn === null) {
        throw new Exception("Erro ao conectar com o banco de dados");
    }
    ensureSistemaDinamico($conn);
    if (!usuarioPodeAcessarContexto($contexto)) {
        throw new Exception('Sem permissão para acessar este contexto');
    }
    
    $meta = ctqResolverTurmaFrontend($conn, $contexto, $turma);
    if (!usuarioPodeAcessarContexto($meta['contexto'] ?? $contexto)) {
        throw new Exception('Turma inválida ou sem permissão');
    }
    $turma_id = (int)$meta['id'];

    $tabela_presencas = ctq_t('presencas');
    $tabela_encontros = ctq_t('encontros');
    $tabela_alunos = ctq_t('catequizandos');

    $idsEncCand = [];
    $idsAlCand = [];
    foreach ($presencas as $presenca) {
        $idsEncCand[(int)($presenca['encontro_id'] ?? 0)] = true;
        $idsAlCand[(int)($presenca['crismando_id'] ?? 0)] = true;
    }
    unset($idsEncCand[0], $idsAlCand[0]);
    $listaEnc = array_keys($idsEncCand);
    $listaAl = array_keys($idsAlCand);

    // Inicia transação
    $conn->beginTransaction();

    $validEnc = [];
    $validAl = [];
    if ($listaEnc !== []) {
        $ph = ctqInPlaceholders(count($listaEnc));
        $stVe = $conn->prepare(
            "SELECT id FROM `{$tabela_encontros}` WHERE turma_id = ? AND ativo = 1 AND id IN ({$ph})"
        );
        $stVe->execute(array_merge([$turma_id], $listaEnc));
        foreach ($stVe->fetchAll(PDO::FETCH_COLUMN) as $vid) {
            $validEnc[(int)$vid] = true;
        }
    }
    if ($listaAl !== []) {
        $ph = ctqInPlaceholders(count($listaAl));
        $stVa = $conn->prepare(
            "SELECT id FROM `{$tabela_alunos}` WHERE turma_id = ? AND ativo = 1 AND id IN ({$ph})"
        );
        $stVa->execute(array_merge([$turma_id], $listaAl));
        foreach ($stVa->fetchAll(PDO::FETCH_COLUMN) as $vid) {
            $validAl[(int)$vid] = true;
        }
    }

    $query = "INSERT INTO `{$tabela_presencas}`
              (catequizando_id, encontro_id, presente, usuario_registro_id, data_registro)
              VALUES (:crismando_id, :encontro_id, :presente, :usuario_registro_id, NOW())
              ON DUPLICATE KEY UPDATE
              presente = VALUES(presente),
              usuario_registro_id = VALUES(usuario_registro_id),
              data_registro = NOW()";
    
    $stmt = $conn->prepare($query);
    
    $sucessos = 0;
    $erros = 0;
    
    // Salva cada presença
    foreach ($presencas as $presenca) {
        try {
            $cid = (int)$presenca['crismando_id'];
            $eid = (int)$presenca['encontro_id'];
            if (empty($validEnc[$eid]) || empty($validAl[$cid])) {
                $erros++;
                continue;
            }
            $stmt->execute([
                ':crismando_id' => $cid,
                ':encontro_id' => $eid,
                ':presente' => $presenca['presente'],
                ':usuario_registro_id' => $usuario_id
            ]);
            $sucessos++;
        } catch (PDOException $e) {
            $erros++;
            error_log("Erro ao salvar presença: " . $e->getMessage());
        }
    }
    
    // Commit da transação
    $conn->commit();
    
    ob_clean();
    
    if ($erros > 0) {
        echo json_encode([
            'success' => true,
            'message' => "Presenças salvas com avisos. {$sucessos} registros salvos, {$erros} erros.",
            'sucessos' => $sucessos,
            'erros' => $erros
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'success' => true,
            'message' => "Todas as {$sucessos} presenças foram salvas com sucesso!",
            'sucessos' => $sucessos
        ], JSON_UNESCAPED_UNICODE);
    }
    
    ob_end_flush();
    
} catch (PDOException $e) {
    // Rollback em caso de erro
    if (isset($conn) && $conn && $conn->inTransaction()) {
        $conn->rollBack();
    }
    
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao salvar presenças. Tente novamente.'
    ], JSON_UNESCAPED_UNICODE);
    
    error_log("Erro ao salvar presenças: " . $e->getMessage());
    ob_end_flush();
} catch (Exception $e) {
    // Rollback em caso de erro
    if (isset($conn) && $conn && $conn->inTransaction()) {
        $conn->rollBack();
    }
    
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao salvar presenças: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
    error_log("Erro ao salvar presenças: " . $e->getMessage());
    ob_end_flush();
}
?>


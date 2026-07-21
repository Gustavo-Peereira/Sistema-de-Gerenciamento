<?php
/**
 * Controller para Salvar Justificativa de Falta
 */

// Desabilita exibição de erros HTML
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Define header JSON ANTES de qualquer output
header('Content-Type: application/json; charset=utf-8');

session_start();

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado'], JSON_UNESCAPED_UNICODE);
    exit();
}

// Verifica se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido'], JSON_UNESCAPED_UNICODE);
    exit();
}

// Recebe dados JSON
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!isset($data['crismando_id']) || !isset($data['encontro_id']) || !isset($data['turma'])) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos'], JSON_UNESCAPED_UNICODE);
    exit();
}

$crismando_id = intval($data['crismando_id']);
$encontro_id = intval($data['encontro_id']);
$turmaInput = trim((string)$data['turma']);
$contexto_raw = $data['contexto'] ?? null;
$justificativa = isset($data['justificativa']) ? trim($data['justificativa']) : '';
$usuario_id = $_SESSION['usuario_id'];

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';
$contexto = normalizarContexto($contexto_raw ?? getAreaUsuarioLogado());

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
    
    $metaTurma = ctqResolverTurmaFrontend($conn, $contexto, $turmaInput);
    $tid = (int)$metaTurma['id'];

    $tEnc = ctq_t('encontros');
    $chk = $conn->prepare(
        "SELECT id FROM `{$tEnc}` WHERE id = ? AND turma_id = ? AND ativo = 1 LIMIT 1"
    );
    $chk->execute([$encontro_id, $tid]);
    if (!$chk->fetchColumn()) {
        throw new Exception('Encontro não encontrado para esta turma');
    }

    $tabela_presencas = ctq_t('presencas');
    $tAl = ctq_t('catequizandos');
    $chkA = $conn->prepare(
        "SELECT id FROM `{$tAl}` WHERE id = ? AND turma_id = ? AND ativo = 1 LIMIT 1"
    );
    $chkA->execute([$crismando_id, $tid]);
    if (!$chkA->fetchColumn()) {
        throw new Exception('Participante não encontrado para esta turma');
    }

    $stmt = $conn->prepare(
        "SELECT id FROM `{$tabela_presencas}` WHERE catequizando_id = :crismando_id AND encontro_id = :encontro_id"
    );
    $stmt->execute([
        ':crismando_id' => $crismando_id,
        ':encontro_id' => $encontro_id,
    ]);
    $existe = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existe) {
        $stmt = $conn->prepare("UPDATE `{$tabela_presencas}`
                                SET justificativa = :justificativa,
                                    usuario_registro_id = :usuario_registro_id,
                                    data_registro = NOW()
                                WHERE catequizando_id = :crismando_id AND encontro_id = :encontro_id");
        $stmt->execute([
            ':justificativa' => $justificativa ?: null,
            ':usuario_registro_id' => $usuario_id,
            ':crismando_id' => $crismando_id,
            ':encontro_id' => $encontro_id,
        ]);
    } else {
        $stmt = $conn->prepare("INSERT INTO `{$tabela_presencas}`
                                (catequizando_id, encontro_id, presente, justificativa, usuario_registro_id, data_registro)
                                VALUES (:crismando_id, :encontro_id, 0, :justificativa, :usuario_registro_id, NOW())");
        $stmt->execute([
            ':crismando_id' => $crismando_id,
            ':encontro_id' => $encontro_id,
            ':justificativa' => $justificativa ?: null,
            ':usuario_registro_id' => $usuario_id,
        ]);
    }
    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Justificativa salva com sucesso!'
    ], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
    
} catch(Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao salvar justificativa: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
    error_log("Erro ao salvar justificativa: " . $e->getMessage());
    ob_end_flush();
    exit();
} catch(PDOException $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao salvar justificativa: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
    error_log("Erro ao salvar justificativa: " . $e->getMessage());
    ob_end_flush();
    exit();
}


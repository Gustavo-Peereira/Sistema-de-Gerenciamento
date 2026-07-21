<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

require_once '../config/database.php';
require_once '../config/database_helper.php';

$data = $_GET['data'] ?? null;
$turma = $_GET['turma'] ?? null;

if (!$data || !$turma) {
    echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
    exit();
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);

    $ctx = normalizarContexto($_GET['contexto'] ?? getAreaUsuarioLogado());
    if (!usuarioPodeAcessarContexto($ctx)) {
        echo json_encode(['success' => false, 'message' => 'Sem permissão para este contexto']);
        exit();
    }

    $turma_normalizada = normalizeTurma($turma);
    $meta = buscarTurmaDinamica($conn, $ctx, $turma_normalizada);
    $tid = (int)$meta['id'];
    $tabela_encontros = ctq_t('encontros');

    $stmt = $conn->prepare("
        SELECT id as id, data_encontro, tema_completo as tema
        FROM `{$tabela_encontros}`
        WHERE data_encontro = ? AND turma_id = ? AND ativo = 1
        LIMIT 1
    ");
    $stmt->execute([$data, $tid]);
    $encontro = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($encontro) {
        $data_obj = new DateTime($encontro['data_encontro']);
        $encontro['data_formatada'] = $data_obj->format('d/m/Y');

        echo json_encode([
            'success' => true,
            'encontro' => $encontro
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Nenhum encontro encontrado para esta data'
        ]);
    }

} catch (PDOException $e) {
    error_log('Erro ao buscar encontro por data: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar encontro'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

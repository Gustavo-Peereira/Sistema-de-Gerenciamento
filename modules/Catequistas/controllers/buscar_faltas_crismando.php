<?php
/**
 * Controller para buscar faltas detalhadas de um crismando
 */

header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

require_once '../config/database.php';
require_once '../config/database_helper.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);

    $crismando_id = $_GET['crismando_id'] ?? null;
    $contexto = normalizarContexto($_GET['contexto'] ?? getAreaUsuarioLogado());
    if (!usuarioPodeAcessarContexto($contexto)) {
        throw new Exception('Sem permissão para acessar este contexto');
    }

    $tabela_alunos = ctq_t('catequizandos');
    $tabela_encontros = ctq_t('encontros');
    $tabela_presencas = ctq_t('presencas');

    if (!$crismando_id || !is_numeric($crismando_id)) {
        throw new Exception('ID do crismando inválido');
    }

    $stmt = $conn->prepare(
        "SELECT nome_completo, turma, turma_id FROM `{$tabela_alunos}` WHERE id = ? AND ativo = 1"
    );
    $stmt->execute([(int)$crismando_id]);
    $crismando = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$crismando) {
        throw new Exception('Crismando não encontrado');
    }

    $turma_id = (int)$crismando['turma_id'];

    $stmt = $conn->prepare("
        SELECT DISTINCT
            e.id AS encontro_id,
            e.data_encontro,
            e.tema_completo,
            p.justificativa,
            p.observacao
        FROM `{$tabela_presencas}` p
        INNER JOIN `{$tabela_encontros}` e ON p.encontro_id = e.id AND e.turma_id = :tid
        WHERE p.catequizando_id = :cq
            AND p.presente = 0
            AND e.concluido = 1
        ORDER BY e.data_encontro ASC
    ");
    $stmt->bindValue(':tid', $turma_id, PDO::PARAM_INT);
    $stmt->bindValue(':cq', (int)$crismando_id, PDO::PARAM_INT);
    $stmt->execute();
    $faltas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($faltas as &$falta) {
        if (!empty($falta['data_encontro'])) {
            $falta['data_encontro'] = (new DateTime($falta['data_encontro']))->format('d/m/Y');
        }
    }
    unset($falta);

    echo json_encode([
        'success' => true,
        'crismando' => $crismando['nome_completo'],
        'faltas' => $faltas,
        'total' => count($faltas),
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no banco de dados: ' . $e->getMessage(),
    ]);
}

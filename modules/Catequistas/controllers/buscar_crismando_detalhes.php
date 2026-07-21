<?php
/**
 * Controller para buscar detalhes completos de um crismando
 * Sistema de Catequistas
 */

header('Content-Type: application/json');

// Inicia sessão
session_start();

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

// Verifica se é GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

// Conecta ao banco de dados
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
    $tab = ctq_t('catequizandos');
    $tTu = ctq_t('turmas_encontros');

    // Validações
    if (!$crismando_id || !is_numeric($crismando_id)) {
        throw new Exception('ID do crismando inválido');
    }

    if ($contexto !== 'geral') {
        $stmt = $conn->prepare("\n            SELECT c.*, 0 AS total_faltas\n            FROM `{$tab}` c\n            INNER JOIN `{$tTu}` tu ON tu.id = c.turma_id\n            WHERE c.id = ? AND c.ativo = 1 AND tu.contexto = ?\n        ");
        $stmt->execute([(int)$crismando_id, $contexto]);
    } else {
        $stmt = $conn->prepare("\n            SELECT c.*, 0 AS total_faltas\n            FROM `{$tab}` c\n            WHERE c.id = ? AND c.ativo = 1\n        ");
        $stmt->execute([(int)$crismando_id]);
    }
    $crismando = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$crismando) {
        throw new Exception('Crismando não encontrado');
    }

    $payload = [
        'success' => true,
        'crismando' => $crismando,
    ];

    if (!empty($_GET['incluir_faltas'])) {
        $tabela_encontros = ctq_t('encontros');
        $tabela_presencas = ctq_t('presencas');
        $turma_id = (int)$crismando['turma_id'];

        $stmtF = $conn->prepare("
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
        $stmtF->bindValue(':tid', $turma_id, PDO::PARAM_INT);
        $stmtF->bindValue(':cq', (int)$crismando_id, PDO::PARAM_INT);
        $stmtF->execute();
        $faltas = $stmtF->fetchAll(PDO::FETCH_ASSOC);

        foreach ($faltas as &$falta) {
            if (!empty($falta['data_encontro'])) {
                $falta['data_encontro'] = (new DateTime($falta['data_encontro']))->format('d/m/Y');
            }
        }
        unset($falta);

        $payload['faltas'] = $faltas;
        $payload['total_faltas'] = count($faltas);
    }

    echo json_encode($payload);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no banco de dados: ' . $e->getMessage()
    ]);
}
?>

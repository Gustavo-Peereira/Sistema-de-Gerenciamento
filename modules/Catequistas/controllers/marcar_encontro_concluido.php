<?php
/**
 * Controller para marcar/desmarcar encontro como concluído
 */

ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['usuario_id'])) {
    ob_clean();
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    ob_end_flush();
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    ob_end_flush();
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Dados inválidos');
    }

    $encontro_id = $input['encontro_id'] ?? null;
    $turma = $input['turma'] ?? null;
    $concluido = isset($input['concluido']) ? (int)$input['concluido'] : null;
    $observacoes = $input['observacoes'] ?? '';
    $contexto = normalizarContexto($input['contexto'] ?? getAreaUsuarioLogado());

    if (!$encontro_id || !is_numeric($encontro_id)) {
        throw new Exception('ID do encontro inválido');
    }

    if (!$turma) {
        throw new Exception('Turma não especificada');
    }

    if (!in_array($concluido, [0, 1], true)) {
        throw new Exception('Status de conclusão inválido');
    }

    ensureSistemaDinamico($conn);
    if (!usuarioPodeAcessarContexto($contexto)) {
        throw new Exception('Sem permissão para acessar este contexto');
    }

    $meta = ctqResolverTurmaFrontend($conn, $contexto, $turma);
    $turma_id = (int)$meta['id'];
    $tabela_encontros = ctq_t('encontros');

    $stmt = $conn->prepare(
        "SELECT id, tema_completo FROM `{$tabela_encontros}` WHERE id = ? AND turma_id = ? AND ativo = 1"
    );
    $stmt->execute([(int)$encontro_id, $turma_id]);
    $encontro = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$encontro) {
        throw new Exception('Encontro não encontrado');
    }

    if ($observacoes !== '' && $observacoes !== null) {
        $stmt = $conn->prepare(
            "UPDATE `{$tabela_encontros}` SET concluido = ?, observacoes_encontro = ? WHERE id = ? AND turma_id = ?"
        );
        $resultado = $stmt->execute([$concluido, $observacoes, $encontro_id, $turma_id]);
    } else {
        $stmt = $conn->prepare(
            "UPDATE `{$tabela_encontros}` SET concluido = ? WHERE id = ? AND turma_id = ?"
        );
        $resultado = $stmt->execute([$concluido, $encontro_id, $turma_id]);
    }

    if (!$resultado) {
        throw new Exception('Erro ao atualizar encontro');
    }

    $acao = $concluido ? 'concluído' : 'desmarcado';

    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => "Encontro {$acao} com sucesso",
        'data' => [
            'encontro_id' => (int)$encontro_id,
            'concluido' => $concluido,
            'tema' => $encontro['tema_completo']
        ]
    ]);
    ob_end_flush();

} catch (Exception $e) {
    ob_clean();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    ob_end_flush();
} catch (PDOException $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no banco de dados: ' . $e->getMessage()
    ]);
    ob_end_flush();
}

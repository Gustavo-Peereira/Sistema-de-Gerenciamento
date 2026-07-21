<?php
/**
 * Controller para salvar conclusão de encontro
 * Sistema de Catequistas
 */

header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Dados inválidos');
    }

    $encontro_id = $input['encontro_id'] ?? null;
    $origem = $input['origem'] ?? null;
    $concluido = $input['concluido'] ?? null;
    $observacoes = $input['observacoes'] ?? '';
    $ctx = normalizarContexto($input['contexto'] ?? getAreaUsuarioLogado());

    if (!$encontro_id || !is_numeric($encontro_id)) {
        throw new Exception('ID do encontro inválido');
    }

    if (!in_array((int)$concluido, [0, 1], true)) {
        throw new Exception('Status de conclusão inválido');
    }

    if (!$origem) {
        throw new Exception('Origem do encontro não informada');
    }

    ensureSistemaDinamico($conn);
    if (!usuarioPodeAcessarContexto($ctx)) {
        throw new Exception('Sem permissão para este contexto');
    }

    $meta = ctqResolverTurmaFrontend($conn, $ctx, $origem);
    if (!usuarioPodeAcessarContexto($meta['contexto'])) {
        throw new Exception('Turma inválida ou sem permissão');
    }
    $turma_id = (int)$meta['id'];

    $tabela = ctq_t('encontros');

    $stmt = $conn->prepare(
        "SELECT id, tema_completo FROM `{$tabela}` WHERE id = ? AND turma_id = ? LIMIT 1"
    );
    $stmt->execute([(int)$encontro_id, $turma_id]);
    $encontro = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$encontro) {
        throw new Exception('Encontro não encontrado');
    }

    $stmt = $conn->prepare("
        UPDATE `{$tabela}`
        SET concluido = ?,
            observacoes_encontro = ?,
            data_atualizacao = CURRENT_TIMESTAMP
        WHERE id = ?
    ");

    $resultado = $stmt->execute([(int)$concluido, $observacoes, (int)$encontro_id]);

    if (!$resultado) {
        throw new Exception('Erro ao atualizar encontro');
    }

    $acao = (int)$concluido ? 'concluído' : 'desmarcado';
    $log = "Encontro '{$encontro['tema_completo']}' {$acao} por " . ($_SESSION['usuario_nome'] ?? '');

    echo json_encode([
        'success' => true,
        'message' => 'Encontro atualizado com sucesso',
        'data' => [
            'encontro_id' => (int)$encontro_id,
            'concluido' => (int)$concluido,
            'tema' => $encontro['tema_completo'],
            'log' => $log
        ]
    ]);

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

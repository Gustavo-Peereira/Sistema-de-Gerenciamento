<?php
/**
 * Controller para Excluir Encontro
 */
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit();
}

require_once '../config/database.php';
require_once '../config/configuracoes_helper.php';
require_once '../config/database_helper.php';

$database = new Database();
$conn = $database->getConnection();
ensureSistemaDinamico($conn);

if (!temPermissao($conn, $_SESSION['usuario_id'], 'excluir_encontro', false)) {
    echo json_encode(['success' => false, 'message' => 'Você não tem permissão para excluir encontros']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$encontro_id = $data['encontro_id'] ?? null;
$origem = $data['origem'] ?? null;

if (!$encontro_id) {
    echo json_encode(['success' => false, 'message' => 'ID do encontro não fornecido.']);
    exit();
}

try {
    if (!$origem) {
        throw new Exception('Origem do encontro não fornecida.');
    }

    $ctx = normalizarContexto($data['contexto'] ?? getAreaUsuarioLogado());
    if (!usuarioPodeAcessarContexto($ctx)) {
        throw new Exception('Turma inválida ou sem permissão.');
    }

    $meta = ctqResolverTurmaFrontend($conn, $ctx, $origem);
    if (!usuarioPodeAcessarContexto($meta['contexto'])) {
        throw new Exception('Turma inválida ou sem permissão.');
    }

    $turma_id = (int)$meta['id'];
    $tabela_encontros = ctq_t('encontros');
    $tabela_presencas = ctq_t('presencas');

    $stmt = $conn->prepare(
        "SELECT * FROM `{$tabela_encontros}` WHERE id = :id AND turma_id = :tid AND ativo = 1"
    );
    $stmt->bindParam(':id', $encontro_id, PDO::PARAM_INT);
    $stmt->bindParam(':tid', $turma_id, PDO::PARAM_INT);
    $stmt->execute();
    $encontro = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$encontro) {
        echo json_encode(['success' => false, 'message' => 'Encontro não encontrado ou já foi excluído.']);
        exit();
    }

    $data_encontro = new DateTime($encontro['data_encontro']);
    $hoje = new DateTime();
    $hoje->setTime(0, 0, 0);

    if ($data_encontro < $hoje) {
        echo json_encode([
            'success' => false,
            'message' => 'Não é possível excluir encontros que já passaram. Data do encontro: ' . $data_encontro->format('d/m/Y')
        ]);
        exit();
    }

    if ((int)$encontro['concluido'] === 1) {
        echo json_encode([
            'success' => false,
            'message' => 'Não é possível excluir encontros já concluídos.'
        ]);
        exit();
    }

    $conn->beginTransaction();

    $stmt = $conn->prepare("DELETE FROM `{$tabela_presencas}` WHERE encontro_id = ?");
    $stmt->execute([(int)$encontro_id]);

    $stmt = $conn->prepare(
        "DELETE FROM `{$tabela_encontros}` WHERE id = :id AND turma_id = :tid"
    );
    $stmt->execute([':id' => $encontro_id, ':tid' => $turma_id]);

    if ($stmt->rowCount() === 0) {
        throw new Exception('Erro ao excluir encontro.');
    }

    try {
        $stmt = $conn->prepare("
            INSERT INTO auditoria (usuario_id, acao, tabela, registro_id, detalhes)
            VALUES (:usuario_id, :acao, :tabela, :registro_id, :detalhes)
        ");
        $acao = 'Exclusão Permanente';
        $nomeTabelaAudit = $tabela_encontros;
        $detalhes = 'Encontro excluído permanentemente com ID: ' . $encontro_id;
        $stmt->bindParam(':usuario_id', $_SESSION['usuario_id']);
        $stmt->bindParam(':acao', $acao);
        $stmt->bindParam(':tabela', $nomeTabelaAudit);
        $stmt->bindParam(':registro_id', $encontro_id);
        $stmt->bindParam(':detalhes', $detalhes);
        $stmt->execute();
    } catch (PDOException $e) {
        error_log('Auditoria de exclusão não registrada: ' . $e->getMessage());
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Encontro excluído com sucesso.']);

} catch (PDOException $e) {
    if ($conn && $conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('Erro ao excluir encontro: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro ao excluir encontro: ' . $e->getMessage()]);
} catch (Exception $e) {
    if ($conn && $conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('Erro ao excluir encontro: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

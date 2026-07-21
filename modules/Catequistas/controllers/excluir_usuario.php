<?php
/**
 * Exclui um usuário permanentemente do banco de dados
 */

header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['usuario_tipo'], ['admin', 'coordenador'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

require_once __DIR__ . '/../config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Dados inválidos');
    }
    
    $usuario_id = $input['usuario_id'] ?? null;
    
    if (!$usuario_id || !is_numeric($usuario_id)) {
        throw new Exception('ID do usuário inválido');
    }
    
    // Não permite excluir a si mesmo
    if ($usuario_id == $_SESSION['usuario_id']) {
        throw new Exception('Você não pode excluir seu próprio usuário');
    }
    
    // Verifica se o usuário existe
    $stmt = $conn->prepare("SELECT id, usuario, tipo_usuario, ativo FROM `ctq_usuarios` WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$usuario) {
        throw new Exception('Usuário não encontrado');
    }

    if (($_SESSION['usuario_tipo'] ?? '') === 'coordenador'
        && ($usuario['tipo_usuario'] ?? '') === 'admin') {
        throw new Exception('Coordenadores não podem excluir usuários administradores');
    }

    if (($usuario['tipo_usuario'] ?? '') === 'admin' && (int) ($usuario['ativo'] ?? 1) === 1) {
        $stmtCnt = $conn->prepare("
            SELECT COUNT(*) FROM `ctq_usuarios`
            WHERE tipo_usuario = 'admin' AND ativo = 1 AND id <> ?
        ");
        $stmtCnt->execute([(int) $usuario_id]);
        $outros = (int) $stmtCnt->fetchColumn();
        if ($outros < 1) {
            throw new Exception(
                'Não é possível excluir: é obrigatório manter pelo menos um administrador ativo no sistema.'
            );
        }
    }
    
    // Exclui as permissões do usuário (se existirem)
    try {
        $stmt = $conn->prepare("DELETE FROM `ctq_permissoes_usuarios` WHERE usuario_id = ?");
        $stmt->execute([$usuario_id]);
    } catch (PDOException $e) {
        // Tabela pode não existir, ignora o erro
    }
    
    // Exclui o usuário permanentemente
    $stmt = $conn->prepare("DELETE FROM `ctq_usuarios` WHERE id = ?");
    $stmt->execute([$usuario_id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Usuário excluído permanentemente com sucesso'
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no banco de dados: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>


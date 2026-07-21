<?php
/**
 * Controller para excluir crismando (soft delete)
 */
session_start();
header('Content-Type: application/json');

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

require_once '../config/database.php';
require_once '../config/configuracoes_helper.php';
require_once '../config/database_helper.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);
    
    // Verifica permissão de excluir crismando
    if (!temPermissao($conn, $_SESSION['usuario_id'], 'excluir_crismando', false)) {
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para excluir crismandos']);
        exit();
    }
    
    // Recebe dados do POST
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['crismando_id'])) {
        throw new Exception('ID do crismando não fornecido');
    }
    
    $crismando_id = intval($data['crismando_id']);
    $contexto = normalizarContexto($data['contexto'] ?? getAreaUsuarioLogado());
    if (!usuarioPodeAcessarContexto($contexto)) {
        throw new Exception('Sem permissão para acessar este contexto');
    }
    $tabela_alunos = getTabelaAlunos($contexto);
    
    // Busca nome do crismando antes de excluir (para log)
    $stmt = $conn->prepare("SELECT nome_completo FROM `{$tabela_alunos}` WHERE id = :id");
    $stmt->bindParam(':id', $crismando_id);
    $stmt->execute();
    $crismando = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$crismando) {
        throw new Exception('Crismando não encontrado');
    }
    
    // Soft delete - marca como inativo
    $stmt = $conn->prepare("UPDATE `{$tabela_alunos}` SET ativo = 0 WHERE id = :id");
    $stmt->bindParam(':id', $crismando_id);
    
    if ($stmt->execute()) {
        // Retorna sucesso sem tentar fazer log (tabela logs_sistema não existe)
        echo json_encode([
            'success' => true,
            'message' => ($contexto === 'catequese' ? 'Catequisando' : 'Crismando') . ' removido com sucesso!',
            'nome_crismando' => $crismando['nome_completo']
        ]);
    } else {
        throw new Exception('Erro ao excluir crismando');
    }
    
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>


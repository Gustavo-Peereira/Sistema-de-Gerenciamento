<?php
/**
 * Controller para salvar configurações via AJAX
 */

header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

// Apenas admin pode alterar essas configurações
if ($_SESSION['usuario_tipo'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Sem permissão']);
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
    
    if (!$input || !isset($input['chave']) || !isset($input['valor'])) {
        throw new Exception('Dados inválidos');
    }
    
    $chave = $input['chave'];
    $valor = $input['valor'] ? 1 : 0;
    $usuario_id = $_SESSION['usuario_id'];
    
    // Lista de configurações permitidas
    $configuracoes_permitidas = [
        'ocultar_importar_documentacao',
        'ocultar_importar_presenca'
    ];
    
    if (!in_array($chave, $configuracoes_permitidas)) {
        throw new Exception('Configuração não permitida');
    }
    
    // Atualiza a configuração nas permissões do usuário admin logado
    $stmt = $conn->prepare("
        INSERT INTO `ctq_permissoes_usuarios` (usuario_id, {$chave}) 
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE {$chave} = VALUES({$chave})
    ");
    $stmt->execute([$usuario_id, $valor]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Configuração salva com sucesso'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao salvar configuração: ' . $e->getMessage()
    ]);
}
?>


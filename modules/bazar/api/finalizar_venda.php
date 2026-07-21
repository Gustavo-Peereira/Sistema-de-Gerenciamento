<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';
require_once '../includes/funcoes.php';
require_once '../includes/finalizar_venda_service.php';

$permissao = verificarPermissaoApi('api_finalizar_venda');
if (!isset($permissao['tem_permissao']) || (int)$permissao['tem_permissao'] === 0) {
    echo json_encode(['success' => false, 'message' => 'Usuário sem permissão de acesso']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        throw new Exception('JSON inválido');
    }

    $out = bazar_servico_finalizar_venda($pdo, $data);
    echo json_encode([
        'success' => true,
        'message' => 'Venda finalizada',
        'id_venda' => $out['id_venda'],
        'tipo_venda' => $out['tipo_venda'],
        'valor_total' => number_format($out['valor_total'], 2, ',', '.'),
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('bazar finalizar_venda: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

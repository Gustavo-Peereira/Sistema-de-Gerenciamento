<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_produtos');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $id   = intval($data['id'] ?? 0);
    if (!$id) throw new Exception('ID inválido');

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bazar_itens_venda iv JOIN bazar_vendas v ON iv.id_venda = v.id_venda WHERE iv.id_produto = ? AND (v.estornada IS NULL OR v.estornada = 0)");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Produto possui vendas registradas e não pode ser excluído. Inative-o em vez disso.');
    }

    $pdo->prepare("DELETE FROM bazar_produtos WHERE id = ?")->execute([$id]);
    echo json_encode(['success' => true, 'message' => 'Produto excluído.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

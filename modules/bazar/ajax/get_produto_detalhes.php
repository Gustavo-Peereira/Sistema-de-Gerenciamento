<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_produtos');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

try {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) throw new Exception('ID inválido');

    $stmt = $pdo->prepare("SELECT p.*, c.nome as categoria_nome FROM bazar_produtos p LEFT JOIN bazar_categorias c ON p.categoria_id = c.id WHERE p.id = ?");
    $stmt->execute([$id]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$produto) throw new Exception('Produto não encontrado');

    echo json_encode(['success' => true, 'produto' => $produto]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

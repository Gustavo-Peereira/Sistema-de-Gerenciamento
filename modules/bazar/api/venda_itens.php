<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_vendas');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

try {
    $id_venda = intval($_GET['id_venda'] ?? 0);
    if (!$id_venda) throw new Exception('ID inválido');

    $stmt = $pdo->prepare("
        SELECT iv.*, p.nome_produto, p.estoque
        FROM bazar_itens_venda iv
        JOIN bazar_produtos p ON iv.id_produto = p.id
        WHERE iv.id_venda = ?
    ");
    $stmt->execute([$id_venda]);
    $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'itens' => $itens]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

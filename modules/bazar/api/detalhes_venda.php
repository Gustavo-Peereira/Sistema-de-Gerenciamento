<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_vendas');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

try {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) throw new Exception('ID inválido');

    $stmt = $pdo->prepare("SELECT v.*, COALESCE(v.comprador_opcional, '—') as nome_pessoa FROM bazar_vendas v WHERE v.id_venda = ?");
    $stmt->execute([$id]);
    $venda = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$venda) throw new Exception('Venda não encontrada');

    $stmt = $pdo->prepare("SELECT iv.*, pr.nome_produto FROM bazar_itens_venda iv JOIN bazar_produtos pr ON iv.id_produto = pr.id WHERE iv.id_venda = ?");
    $stmt->execute([$id]);
    $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'venda' => $venda, 'itens' => $itens]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

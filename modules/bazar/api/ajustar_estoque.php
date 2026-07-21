<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_produtos');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['success' => false, 'message' => 'Método não permitido']); exit;
}

try {
    $data       = json_decode(file_get_contents('php://input'), true);
    $id         = intval($data['id_produto'] ?? 0);
    $tipo       = $data['tipo'] ?? 'entrada';
    $quantidade = intval($data['quantidade'] ?? 0);
    $motivo     = trim($data['motivo'] ?? 'Ajuste via API');

    if (!$id || $quantidade <= 0) throw new Exception('Dados inválidos');

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT estoque FROM bazar_produtos WHERE id = ? FOR UPDATE");
    $stmt->execute([$id]);
    $estoque_atual = $stmt->fetchColumn();
    if ($estoque_atual === false) throw new Exception('Produto não encontrado');

    if ($tipo === 'saida' && $quantidade > $estoque_atual) throw new Exception('Estoque insuficiente');

    $novo = ($tipo === 'entrada') ? $estoque_atual + $quantidade : $estoque_atual - $quantidade;
    $pdo->prepare("UPDATE bazar_produtos SET estoque = ? WHERE id = ?")->execute([$novo, $id]);
    $pdo->prepare("INSERT INTO bazar_historico_estoque (id_produto, tipo_operacao, quantidade, quantidade_anterior, motivo, data_operacao) VALUES (?, ?, ?, ?, ?, NOW())")->execute([$id, $tipo, $quantidade, $estoque_atual, $motivo]);

    $pdo->commit();
    echo json_encode(['success' => true, 'novo_estoque' => $novo]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

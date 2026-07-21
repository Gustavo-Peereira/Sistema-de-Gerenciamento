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
    $fornecedor_id_post = intval($data['fornecedor_id'] ?? 0) ?: null;

    if (!$id || $quantidade <= 0) throw new Exception('Dados inválidos');

    $hasFornecedorHist = false;
    try {
        $hasFornecedorHist = (bool) $pdo->query("SHOW COLUMNS FROM loja_historico_estoque LIKE 'fornecedor_id'")->fetch();
    } catch (PDOException $e) {
        $hasFornecedorHist = false;
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT estoque FROM loja_produtos WHERE id = ? FOR UPDATE");
    $stmt->execute([$id]);
    $estoque_atual = $stmt->fetchColumn();
    if ($estoque_atual === false) throw new Exception('Produto não encontrado');

    if ($tipo === 'saida' && $quantidade > $estoque_atual) throw new Exception('Estoque insuficiente');

    $novo = ($tipo === 'entrada') ? $estoque_atual + $quantidade : $estoque_atual - $quantidade;
    $pdo->prepare("UPDATE loja_produtos SET estoque = ? WHERE id = ?")->execute([$novo, $id]);

    $motivoGravar = $motivo !== '' ? $motivo : 'Ajuste via API';
    $motivoIndicaCompra = (stripos($motivoGravar, 'compra') !== false);
    $fornecedorIns = (
        $tipo === 'entrada'
        && $hasFornecedorHist
        && $fornecedor_id_post
        && $motivoIndicaCompra
    ) ? $fornecedor_id_post : null;

    if ($hasFornecedorHist) {
        $pdo->prepare("INSERT INTO loja_historico_estoque (id_produto, tipo_operacao, quantidade, quantidade_anterior, motivo, fornecedor_id, data_operacao) VALUES (?, ?, ?, ?, ?, ?, NOW())")
            ->execute([$id, $tipo, $quantidade, $estoque_atual, $motivoGravar, $fornecedorIns]);
    } else {
        $pdo->prepare("INSERT INTO loja_historico_estoque (id_produto, tipo_operacao, quantidade, quantidade_anterior, motivo, data_operacao) VALUES (?, ?, ?, ?, ?, NOW())")
            ->execute([$id, $tipo, $quantidade, $estoque_atual, $motivoGravar]);
    }

    $pdo->commit();

    $extra = [];
    if ($tipo === 'entrada' && $fornecedor_id_post && !$motivoIndicaCompra) {
        $extra['aviso'] = 'Fornecedor só é gravado no histórico quando o motivo contém a palavra Compra.';
    }

    echo json_encode(array_merge(['success' => true, 'novo_estoque' => $novo], $extra));
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

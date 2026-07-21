<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';
require_once '../includes/loja_modelo_pagamento.php';
require_once '../includes/loja_auditoria.php';

$permissao = verificarPermissaoApi('api_processar_venda');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['success' => false, 'message' => 'Método não permitido']); exit;
}

try {
    $dados = json_decode(file_get_contents('php://input'), true);

    $id_pessoa = intval($dados['pessoa_id'] ?? 0);
    $itens     = $dados['itens'] ?? [];
    if (!$id_pessoa || empty($itens)) throw new Exception('Dados incompletos');

    $stmt = $pdo->prepare("SELECT saldo FROM loja_saldos_cartao WHERE id_pessoa = ?");
    $stmt->execute([$id_pessoa]);
    $saldo_atual = $stmt->fetchColumn();
    if ($saldo_atual === false) throw new Exception('Saldo não encontrado para este cliente');

    $pdo->beginTransaction();

    $total_venda = 0;
    foreach ($itens as $item) {
        $stmt = $pdo->prepare("SELECT preco, estoque, nome_produto FROM loja_produtos WHERE id = ?");
        $stmt->execute([$item['id_produto']]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$prod) throw new Exception('Produto não encontrado');
        if ($prod['estoque'] < $item['quantidade']) throw new Exception('Estoque insuficiente: ' . $prod['nome_produto']);
        $total_venda += $item['quantidade'] * $prod['preco'];
    }
    $total_venda = round($total_venda, 2);

    if ($saldo_atual < $total_venda) throw new Exception('Saldo insuficiente. Saldo: R$ ' . number_format($saldo_atual, 2, ',', '.'));

    $novo_saldo = $saldo_atual - $total_venda;
    $pdo->prepare("UPDATE loja_saldos_cartao SET saldo = ? WHERE id_pessoa = ?")->execute([$novo_saldo, $id_pessoa]);

    $caixa_id = loja_obter_caixa_aberto_id($pdo);
    $stmt_venda = $pdo->prepare("INSERT INTO loja_vendas (id_pessoa, valor_total, Tipo_venda, Atendente, caixa_id, data_venda) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt_venda->execute([$id_pessoa, $total_venda, LOJA_TIPO_VENDA_CARTAO_SALDO, $_SESSION['usuario_nome'] ?? 'Sistema', $caixa_id]);
    $id_venda = $pdo->lastInsertId();

    $stmt_item    = $pdo->prepare("INSERT INTO loja_itens_venda (id_venda, id_produto, quantidade, valor_unitario) VALUES (?, ?, ?, ?)");
    $stmt_estoque = $pdo->prepare("UPDATE loja_produtos SET estoque = estoque - ? WHERE id = ?");

    foreach ($itens as $item) {
        $stmt_preco = $pdo->prepare("SELECT preco FROM loja_produtos WHERE id = ?");
        $stmt_preco->execute([$item['id_produto']]);
        $preco = $stmt_preco->fetchColumn();
        $stmt_item->execute([$id_venda, $item['id_produto'], $item['quantidade'], $preco]);
        $stmt_estoque->execute([$item['quantidade'], $item['id_produto']]);
    }

    $pdo->prepare("INSERT INTO loja_historico_saldo (id_pessoa, tipo_operacao, valor, saldo_anterior, saldo_novo, motivo, data_operacao) VALUES (?, 'debito', ?, ?, ?, ?, NOW())")->execute([$id_pessoa, $total_venda, $saldo_atual, $novo_saldo, 'Venda #' . $id_venda]);

    $pdo->commit();

    loja_auditoria_registrar($pdo, 'venda_cartao_saldo', 'loja_vendas', (string) $id_venda, [
        'valor_total' => $total_venda,
        'id_pessoa' => $id_pessoa,
        'caixa_id' => $caixa_id,
    ]);

    echo json_encode(['success' => true, 'id_venda' => $id_venda, 'valor_total' => $total_venda, 'novo_saldo' => $novo_saldo]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

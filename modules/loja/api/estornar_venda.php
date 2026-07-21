<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';
require_once '../includes/loja_auditoria.php';

$permissao = verificarPermissaoApi('estornar_vendas');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['success' => false, 'message' => 'Método não permitido']); exit;
}

try {
    $data     = json_decode(file_get_contents('php://input'), true);
    $id_venda = intval($data['id_venda'] ?? 0);
    if (!$id_venda) throw new Exception('ID da venda inválido');

    $stmt = $pdo->prepare("SELECT * FROM loja_vendas WHERE id_venda = ?");
    $stmt->execute([$id_venda]);
    $venda = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$venda) throw new Exception('Venda não encontrada');
    if ($venda['estornada']) throw new Exception('Venda já foi estornada anteriormente');

    $pdo->beginTransaction();

    $pdo->prepare("UPDATE loja_vendas SET estornada = 1 WHERE id_venda = ?")->execute([$id_venda]);

    $stmt = $pdo->prepare("SELECT iv.id_produto, iv.quantidade FROM loja_itens_venda iv WHERE iv.id_venda = ?");
    $stmt->execute([$id_venda]);
    $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($itens as $item) {
        $pdo->prepare("UPDATE loja_produtos SET estoque = estoque + ? WHERE id = ?")->execute([$item['quantidade'], $item['id_produto']]);
    }

    // Se for venda de cartão / saldo pré-pago, devolver saldo ao cliente (normalizar tipo legado)
    $tipoNorm = strtolower(trim((string) ($venda['Tipo_venda'] ?? '')));
    if (in_array($tipoNorm, ['cartao', 'saldo'], true)) {
        $stmt = $pdo->prepare("SELECT saldo FROM loja_saldos_cartao WHERE id_pessoa = ? FOR UPDATE");
        $stmt->execute([$venda['id_pessoa']]);
        $saldo_atual = $stmt->fetchColumn();
        if ($saldo_atual !== false) {
            $novo_saldo = $saldo_atual + $venda['valor_total'];
            $pdo->prepare("UPDATE loja_saldos_cartao SET saldo = ? WHERE id_pessoa = ?")->execute([$novo_saldo, $venda['id_pessoa']]);
            $pdo->prepare("INSERT INTO loja_historico_saldo (id_pessoa, tipo_operacao, valor, saldo_anterior, saldo_novo, motivo, data_operacao) VALUES (?, 'credito', ?, ?, ?, ?, NOW())")->execute([$venda['id_pessoa'], $venda['valor_total'], $saldo_atual, $novo_saldo, 'Estorno Venda #' . $id_venda]);
        }
    }

    $pdo->commit();

    loja_auditoria_registrar($pdo, 'estornar_venda', 'loja_vendas', (string) $id_venda, [
        'Tipo_venda' => $venda['Tipo_venda'] ?? '',
        'valor_total' => $venda['valor_total'] ?? 0,
    ]);

    echo json_encode(['success' => true, 'message' => 'Venda estornada com sucesso']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('estornar_vendas');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['success' => false, 'message' => 'Método não permitido']); exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $id_venda = intval($data['id_venda'] ?? 0);
    if (!$id_venda) throw new Exception('ID da venda inválido');

    $stmt = $pdo->prepare('SELECT * FROM bazar_vendas WHERE id_venda = ?');
    $stmt->execute([$id_venda]);
    $venda = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$venda) throw new Exception('Venda não encontrada');
    if (!empty($venda['estornada'])) throw new Exception('Venda já foi estornada anteriormente');

    $pdo->beginTransaction();

    $pdo->prepare('UPDATE bazar_vendas SET estornada = 1 WHERE id_venda = ?')->execute([$id_venda]);

    $trocoRevert = isset($venda['troco_dado']) ? (float)$venda['troco_dado'] : 0.0;
    if ($trocoRevert > 0
        && strtolower(trim((string)$venda['Tipo_venda'])) === 'dinheiro'
        && !empty($venda['caixa_id'])
    ) {
        $stmtL = $pdo->prepare('SELECT id FROM bazar_caixas WHERE id = ? FOR UPDATE');
        $stmtL->execute([(int)$venda['caixa_id']]);
        if ($stmtL->fetch()) {
            $pdo->prepare(
                'UPDATE bazar_caixas SET total_trocos_dados = GREATEST(0, total_trocos_dados - ?) WHERE id = ?'
            )->execute([$trocoRevert, (int)$venda['caixa_id']]);
        }
    }

    $stmt = $pdo->prepare('SELECT iv.id_produto, iv.quantidade FROM bazar_itens_venda iv WHERE iv.id_venda = ?');
    $stmt->execute([$id_venda]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $pdo->prepare(
            'INSERT INTO bazar_historico_estoque (id_produto, tipo_operacao, quantidade, quantidade_anterior, motivo, data_operacao)
             SELECT ?, \'entrada\', ?, estoque, ?, NOW() FROM bazar_produtos WHERE id = ?'
        )->execute([(int)$item['id_produto'], (int)$item['quantidade'], 'Estorno Venda #' . $id_venda, (int)$item['id_produto']]);
        $pdo->prepare('UPDATE bazar_produtos SET estoque = estoque + ? WHERE id = ?')->execute([(int)$item['quantidade'], (int)$item['id_produto']]);
    }

    $pdo->prepare(
        'INSERT INTO bazar_historico_transacoes_sistema (nome_usuario, grupo_usuario, tipo, tipo_transacao, valor, id_pessoa, cartao)
         VALUES (?, ?, ?, ?, ?, NULL, NULL)'
    )->execute([
        $_SESSION['usuario_nome'] ?? 'Sistema',
        $_SESSION['usuario_grupo'] ?? '',
        'Estorno #' . $id_venda,
        'estorno',
        $venda['valor_total'],
    ]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Venda estornada']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

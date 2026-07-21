<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';
require_once '../includes/funcoes.php';
require_once '../includes/loja_modelo_pagamento.php';
require_once '../includes/loja_auditoria.php';

$permissao = verificarPermissaoApi('api_finalizar_venda');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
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

    if (!isset($data['pessoa_id']) || !isset($data['itens']) || empty($data['itens'])) {
        throw new Exception('Dados da venda incompletos');
    }

    $tipo_venda = loja_normalizar_tipo_venda((string) ($data['tipo_venda'] ?? ''));
    if (empty($tipo_venda)) throw new Exception('Tipo de pagamento não informado');
    if (!loja_tipo_venda_caixa_valido($tipo_venda)) {
        throw new Exception('Tipo de pagamento inválido para venda no caixa. Use: ' . implode(', ', LOJA_TIPOS_VENDA_CAIXA));
    }

    $stmt = $pdo->query("SELECT id, valor_troco_inicial FROM loja_caixas WHERE status = 'aberto' LIMIT 1");
    $caixaAberto = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$caixaAberto) throw new Exception('Não há caixa aberto. Abra um caixa antes de realizar vendas.');

    $caixa_id = $caixaAberto['id'];
    $valor_troco_dado = floatval($data['troco_dado'] ?? 0);

    $pdo->beginTransaction();

    $total_venda = 0;
    foreach ($data['itens'] as $item) {
        if (!isset($item['id_produto']) || !isset($item['quantidade'])) {
            throw new Exception('Dados do item incompletos');
        }
        $stmt = $pdo->prepare("SELECT preco, estoque, nome_produto, bloqueado FROM loja_produtos WHERE id = ?");
        $stmt->execute([$item['id_produto']]);
        $produto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produto) throw new Exception('Produto não encontrado: ' . $item['id_produto']);
        if ($produto['bloqueado']) throw new Exception('Produto bloqueado para venda: ' . $produto['nome_produto']);
        if ($produto['estoque'] < $item['quantidade']) throw new Exception('Estoque insuficiente: ' . $produto['nome_produto']);

        $total_venda += $item['quantidade'] * $produto['preco'];
    }

    $total_venda = round($total_venda, 2);

    $nome_atendente = $_SESSION['usuario_nome'] ?? 'Sistema';
    $stmt = $pdo->prepare("INSERT INTO loja_vendas (id_pessoa, valor_total, Tipo_venda, Atendente, caixa_id, data_venda) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$data['pessoa_id'], $total_venda, $tipo_venda, $nome_atendente, $caixa_id]);
    $id_venda = $pdo->lastInsertId();

    if ($tipo_venda === 'dinheiro' && $valor_troco_dado > 0) {
        $pdo->prepare("UPDATE loja_caixas SET total_trocos_dados = total_trocos_dados + ? WHERE id = ?")->execute([$valor_troco_dado, $caixa_id]);
    }

    $stmt_item    = $pdo->prepare("INSERT INTO loja_itens_venda (id_venda, id_produto, quantidade, valor_unitario) VALUES (?, ?, ?, ?)");
    $stmt_estoque = $pdo->prepare("UPDATE loja_produtos SET estoque = estoque - ? WHERE id = ?");

    foreach ($data['itens'] as $item) {
        $stmt_preco = $pdo->prepare("SELECT preco FROM loja_produtos WHERE id = ?");
        $stmt_preco->execute([$item['id_produto']]);
        $preco = $stmt_preco->fetchColumn();

        $stmt_item->execute([$id_venda, $item['id_produto'], $item['quantidade'], $preco]);
        $stmt_estoque->execute([$item['quantidade'], $item['id_produto']]);
    }

    $stmt_cartao = $pdo->prepare("SELECT codigo FROM loja_cartoes WHERE id_pessoa = ? AND usado = 1 LIMIT 1");
    $stmt_cartao->execute([$data['pessoa_id']]);
    $codigo_cartao = $stmt_cartao->fetchColumn();

    $pdo->prepare("INSERT INTO loja_historico_transacoes_sistema (nome_usuario, grupo_usuario, tipo, tipo_transacao, valor, id_pessoa, cartao) VALUES (?, ?, ?, 'débito', ?, ?, ?)")
        ->execute([$_SESSION['usuario_nome'], $_SESSION['usuario_grupo'] ?? '', 'Venda #' . $id_venda . ' (' . ucfirst($tipo_venda) . ')', $total_venda, $data['pessoa_id'], $codigo_cartao]);

    $pdo->commit();

    loja_auditoria_registrar($pdo, 'venda_caixa', 'loja_vendas', (string) $id_venda, [
        'tipo_venda' => $tipo_venda,
        'valor_total' => $total_venda,
        'id_pessoa' => $data['pessoa_id'],
        'caixa_id' => $caixa_id,
    ]);

    echo json_encode([
        'success'     => true,
        'message'     => 'Venda finalizada com sucesso',
        'id_venda'    => $id_venda,
        'tipo_venda'  => $tipo_venda,
        'valor_total' => number_format($total_venda, 2, ',', '.')
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Erro ao finalizar venda loja: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

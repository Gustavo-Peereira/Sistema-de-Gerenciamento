<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('visualizar_dashboard');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

try {
    $hoje = date('Y-m-d');

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(valor_total),0) as total_hoje,
               COUNT(*) as qtd_hoje
        FROM bazar_vendas
        WHERE DATE(data_venda) = ? AND (estornada IS NULL OR estornada = 0)
    ");
    $stmt->execute([$hoje]);
    $hoje_dados = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT Tipo_venda, COALESCE(SUM(valor_total),0) as total
        FROM bazar_vendas
        WHERE DATE(data_venda) = ? AND (estornada IS NULL OR estornada = 0)
        GROUP BY Tipo_venda
    ");
    $stmt->execute([$hoje]);
    $por_tipo = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $produtos_top = $pdo->prepare("
        SELECT pr.nome_produto, SUM(iv.quantidade) as qtd, SUM(iv.quantidade * iv.valor_unitario) as valor
        FROM bazar_itens_venda iv
        JOIN bazar_produtos pr ON iv.id_produto = pr.id
        JOIN bazar_vendas v ON iv.id_venda = v.id_venda
        WHERE DATE(v.data_venda) = ? AND (v.estornada IS NULL OR v.estornada = 0)
        GROUP BY pr.id ORDER BY valor DESC LIMIT 10
    ");
    $produtos_top->execute([$hoje]);
    $top_produtos = $produtos_top->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'     => true,
        'total_hoje'  => $hoje_dados['total_hoje'],
        'qtd_hoje'    => $hoje_dados['qtd_hoje'],
        'por_tipo'    => $por_tipo,
        'top_produtos'=> $top_produtos,
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

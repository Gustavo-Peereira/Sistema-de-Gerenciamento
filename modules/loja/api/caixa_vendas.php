<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('visualizar_caixa');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']);
    exit;
}

try {
    $caixa_id = isset($_GET['caixa_id']) ? intval($_GET['caixa_id']) : 0;
    if (!$caixa_id) {
        throw new Exception('caixa_id inválido');
    }

    $stmt = $pdo->prepare("
        SELECT v.id_venda, v.valor_total, v.Tipo_venda, v.Atendente, v.data_venda,
               p.nome as nome_pessoa
        FROM loja_vendas v
        JOIN loja_pessoas p ON v.id_pessoa = p.id_pessoa
        WHERE v.caixa_id = ? AND (v.estornada IS NULL OR v.estornada = 0)
        ORDER BY v.data_venda DESC
    ");
    $stmt->execute([$caixa_id]);
    $vendas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'vendas' => $vendas]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

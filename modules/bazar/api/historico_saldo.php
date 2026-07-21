<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_transacoes');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

try {
    $id_pessoa = intval($_GET['id_pessoa'] ?? 0);
    $limit     = min(intval($_GET['limit'] ?? 50), 200);

    if (!$id_pessoa) throw new Exception('ID da pessoa inválido');

    $stmt = $pdo->prepare("SELECT * FROM bazar_historico_saldo WHERE id_pessoa = ? ORDER BY data_operacao DESC LIMIT ?");
    $stmt->execute([$id_pessoa, $limit]);
    $historico = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'historico' => $historico]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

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
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if (!$id) throw new Exception('ID inválido');

    $stmt = $pdo->prepare("SELECT * FROM vw_bazar_caixas_resumo WHERE id = ?");
    $stmt->execute([$id]);
    $caixa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$caixa) throw new Exception('Caixa não encontrado');

    echo json_encode(['success' => true, 'caixa' => $caixa]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

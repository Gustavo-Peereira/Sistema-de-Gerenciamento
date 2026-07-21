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
    $stmt = $pdo->query("SELECT * FROM vw_bazar_caixas_resumo WHERE status = 'aberto' ORDER BY data_abertura DESC LIMIT 1");
    $caixa = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'      => true,
        'caixa_aberto' => $caixa ? true : false,
        'caixa'        => $caixa ?: null,
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

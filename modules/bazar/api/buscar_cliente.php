<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_pessoas');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

try {
    $busca = trim($_GET['q'] ?? '');
    if (strlen($busca) < 2) { echo json_encode(['success' => true, 'clientes' => []]); exit; }

    $stmt = $pdo->prepare("
        SELECT p.id_pessoa, p.nome, p.cpf, COALESCE(s.saldo, 0) as saldo
        FROM bazar_pessoas p
        LEFT JOIN bazar_saldos_cartao s ON s.id_pessoa = p.id_pessoa
        WHERE p.nome LIKE ? OR p.cpf LIKE ?
        ORDER BY p.nome LIMIT 20
    ");
    $stmt->execute(["%$busca%", "%$busca%"]);
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'clientes' => $clientes]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

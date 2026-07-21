<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_usuarios');
if (!$permissao['tem_permissao']) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

try {
    $stmt = $pdo->query("SELECT id, nome FROM bazar_grupos ORDER BY nome");
    $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'grupos' => $grupos]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

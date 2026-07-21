<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('visualizar_caixa');
if (!isset($permissao['tem_permissao']) || (int) $permissao['tem_permissao'] === 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']);
    exit;
}

try {
    $caixa_id = isset($_GET['caixa_id']) ? (int) $_GET['caixa_id'] : 0;
    if (!$caixa_id) {
        $st = $pdo->query("SELECT id FROM loja_caixas WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
        $caixa_id = (int) ($st->fetchColumn() ?: 0);
    }
    if (!$caixa_id) {
        echo json_encode(['success' => true, 'movimentos' => []]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT id, tipo, valor, motivo, usuario_nome, created_at
            FROM loja_caixa_movimentos
            WHERE caixa_id = ?
            ORDER BY id DESC
            LIMIT 100
        ");
        $stmt->execute([$caixa_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo json_encode(['success' => true, 'movimentos' => [], 'message' => 'Tabela de movimentos indisponível']);
        exit;
    }

    echo json_encode(['success' => true, 'movimentos' => $rows, 'caixa_id' => $caixa_id]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

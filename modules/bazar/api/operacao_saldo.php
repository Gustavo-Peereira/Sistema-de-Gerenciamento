<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_transacoes');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['success' => false, 'message' => 'Método não permitido']); exit;
}

try {
    $data      = json_decode(file_get_contents('php://input'), true);
    $id_pessoa = intval($data['id_pessoa'] ?? 0);
    $tipo      = $data['tipo'] ?? 'credito'; // credito | debito
    $valor     = floatval($data['valor'] ?? 0);
    $motivo    = trim($data['motivo'] ?? ucfirst($tipo));

    if (!$id_pessoa || $valor <= 0) throw new Exception('Dados inválidos');

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT saldo FROM bazar_saldos_cartao WHERE id_pessoa = ? FOR UPDATE");
    $stmt->execute([$id_pessoa]);
    $saldo_atual = $stmt->fetchColumn();

    if ($saldo_atual === false) {
        $pdo->prepare("INSERT INTO bazar_saldos_cartao (id_pessoa, saldo) VALUES (?, 0)")->execute([$id_pessoa]);
        $saldo_atual = 0;
    }

    $novo_saldo = ($tipo === 'credito') ? $saldo_atual + $valor : $saldo_atual - $valor;
    if ($novo_saldo < 0) throw new Exception('Saldo insuficiente');

    $pdo->prepare("UPDATE bazar_saldos_cartao SET saldo = ? WHERE id_pessoa = ?")->execute([$novo_saldo, $id_pessoa]);
    $pdo->prepare("INSERT INTO bazar_historico_saldo (id_pessoa, tipo_operacao, valor, saldo_anterior, saldo_novo, motivo, data_operacao) VALUES (?, ?, ?, ?, ?, ?, NOW())")->execute([$id_pessoa, $tipo, $valor, $saldo_atual, $novo_saldo, $motivo]);

    $pdo->commit();
    echo json_encode(['success' => true, 'novo_saldo' => $novo_saldo, 'saldo_anterior' => $saldo_atual]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

if (!isset($_SESSION['bazar_usuario_id'])) { echo json_encode(['success' => false, 'message' => 'Não autenticado']); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['success' => false, 'message' => 'Método não permitido']); exit;
}

try {
    $data      = json_decode(file_get_contents('php://input'), true);
    $id_pessoa = intval($data['id_pessoa'] ?? 0);
    $valor     = floatval($data['valor'] ?? 0);
    $tipo      = $data['tipo'] ?? 'debito';
    $motivo    = trim($data['motivo'] ?? 'Operação PDV');

    if (!$id_pessoa || $valor <= 0) throw new Exception('Dados inválidos');

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT saldo FROM bazar_saldos_cartao WHERE id_pessoa = ? FOR UPDATE");
    $stmt->execute([$id_pessoa]);
    $saldo = $stmt->fetchColumn();

    if ($saldo === false) throw new Exception('Saldo do cliente não encontrado');
    if ($tipo === 'debito' && $valor > $saldo) throw new Exception('Saldo insuficiente (R$ ' . number_format($saldo, 2, ',', '.') . ' disponível)');

    $novo_saldo = ($tipo === 'credito') ? $saldo + $valor : $saldo - $valor;
    $pdo->prepare("UPDATE bazar_saldos_cartao SET saldo = ? WHERE id_pessoa = ?")->execute([$novo_saldo, $id_pessoa]);
    $pdo->prepare("INSERT INTO bazar_historico_saldo (id_pessoa, tipo_operacao, valor, saldo_anterior, saldo_novo, motivo, data_operacao) VALUES (?, ?, ?, ?, ?, ?, NOW())")->execute([$id_pessoa, $tipo, $valor, $saldo, $novo_saldo, $motivo]);

    $pdo->commit();
    echo json_encode(['success' => true, 'novo_saldo' => $novo_saldo]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

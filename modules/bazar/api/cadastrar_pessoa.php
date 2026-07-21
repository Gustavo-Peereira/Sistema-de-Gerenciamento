<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_pessoas');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['success' => false, 'message' => 'Método não permitido']); exit;
}

try {
    $data     = json_decode(file_get_contents('php://input'), true);
    $nome     = trim($data['nome'] ?? '');
    $cpf      = preg_replace('/\D/', '', $data['cpf'] ?? '');
    $telefone = trim($data['telefone'] ?? '');

    if (empty($nome) || strlen($cpf) < 11) throw new Exception('Nome e CPF são obrigatórios');

    $cpf_fmt = substr($cpf,0,3).'.'.substr($cpf,3,3).'.'.substr($cpf,6,3).'-'.substr($cpf,9,2);

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO bazar_pessoas (nome, cpf, telefone) VALUES (?, ?, ?)");
    $stmt->execute([$nome, $cpf_fmt, $telefone ?: null]);
    $id_pessoa = $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO bazar_saldos_cartao (id_pessoa, saldo) VALUES (?, 0.00)")->execute([$id_pessoa]);
    $pdo->commit();

    echo json_encode(['success' => true, 'id_pessoa' => $id_pessoa, 'message' => 'Cliente cadastrado!']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $msg = str_contains($e->getMessage(), 'Duplicate') ? 'CPF já cadastrado.' : $e->getMessage();
    echo json_encode(['success' => false, 'message' => $msg]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

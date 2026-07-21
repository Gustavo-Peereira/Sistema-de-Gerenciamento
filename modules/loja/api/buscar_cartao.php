<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

if (!isset($_SESSION['usuario_id'])) { echo json_encode(['success' => false, 'message' => 'Não autenticado']); exit; }

try {
    $codigo = trim($_GET['codigo'] ?? $_POST['codigo'] ?? '');
    if (empty($codigo)) throw new Exception('Código não informado');

    $stmt = $pdo->prepare("
        SELECT c.id, c.codigo, c.usado, p.id_pessoa, p.nome, p.cpf, COALESCE(s.saldo, 0) as saldo
        FROM loja_cartoes c
        LEFT JOIN loja_pessoas p ON c.id_pessoa = p.id_pessoa
        LEFT JOIN loja_saldos_cartao s ON s.id_pessoa = p.id_pessoa
        WHERE c.codigo = ?
    ");
    $stmt->execute([$codigo]);
    $cartao = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cartao) { echo json_encode(['success' => false, 'message' => 'Cartão não encontrado']); exit; }

    echo json_encode(['success' => true, 'cartao' => $cartao]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

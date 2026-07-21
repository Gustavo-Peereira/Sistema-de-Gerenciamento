<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

if (!isset($_SESSION['bazar_usuario_id'])) { echo json_encode(['success' => false, 'message' => 'Não autenticado']); exit; }

try {
    $data   = json_decode(file_get_contents('php://input'), true);
    $codigo = trim($data['codigo'] ?? '');

    if (empty($codigo)) { echo json_encode(['success' => false, 'message' => 'Código não informado']); exit; }

    $stmt = $pdo->prepare("
        SELECT p.id_pessoa as id, p.nome, p.cpf, COALESCE(s.saldo, 0) as saldo,
               c.codigo as cartao_codigo
        FROM bazar_cartoes c
        JOIN bazar_pessoas p ON c.id_pessoa = p.id_pessoa
        LEFT JOIN bazar_saldos_cartao s ON s.id_pessoa = p.id_pessoa
        WHERE c.codigo = ? AND c.usado = 1
    ");
    $stmt->execute([$codigo]);
    $participante = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$participante) {
        echo json_encode(['success' => false, 'message' => 'Cartão não encontrado ou não ativado']); exit;
    }

    echo json_encode(['success' => true, 'participante' => $participante]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

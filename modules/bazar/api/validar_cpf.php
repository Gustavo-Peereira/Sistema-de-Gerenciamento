<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

if (!isset($_SESSION['bazar_usuario_id'])) { echo json_encode(['success' => false]); exit; }

try {
    $cpf  = preg_replace('/\D/', '', $_GET['cpf'] ?? '');
    if (strlen($cpf) !== 11) { echo json_encode(['valido' => false, 'existe' => false]); exit; }

    $cpf_fmt = substr($cpf,0,3).'.'.substr($cpf,3,3).'.'.substr($cpf,6,3).'-'.substr($cpf,9,2);
    $stmt = $pdo->prepare("SELECT id_pessoa, nome FROM bazar_pessoas WHERE cpf = ? LIMIT 1");
    $stmt->execute([$cpf_fmt]);
    $pessoa = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['valido' => true, 'existe' => (bool)$pessoa, 'pessoa' => $pessoa ?: null]);
} catch (Exception $e) {
    echo json_encode(['valido' => false, 'erro' => $e->getMessage()]);
}

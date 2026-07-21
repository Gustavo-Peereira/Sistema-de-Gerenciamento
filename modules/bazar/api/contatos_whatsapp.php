<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permissao = verificarPermissaoApi('gerenciar_contatos_whatsapp');
if (!$permissao['tem_permissao']) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']); exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'listar';
    } else {
        $body   = json_decode(file_get_contents('php://input'), true) ?? [];
        $action = $body['action'] ?? '';
    }

    switch ($action) {

        case 'listar':
            $stmt = $pdo->query("SELECT * FROM bazar_contatos_whatsapp ORDER BY nome ASC");
            $contatos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'contatos' => $contatos]);
            break;

        case 'salvar':
            $nome     = trim($body['nome'] ?? '');
            $telefone = trim($body['telefone'] ?? '');
            $id       = intval($body['id'] ?? 0);

            if (empty($nome) || empty($telefone)) throw new Exception('Nome e telefone são obrigatórios.');

            if ($id) {
                $pdo->prepare("UPDATE bazar_contatos_whatsapp SET nome=?, telefone=? WHERE id=?")
                    ->execute([$nome, $telefone, $id]);
                echo json_encode(['success' => true, 'message' => 'Contato atualizado.']);
            } else {
                $pdo->prepare("INSERT INTO bazar_contatos_whatsapp (nome, telefone) VALUES (?, ?)")
                    ->execute([$nome, $telefone]);
                echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Contato salvo.']);
            }
            break;

        case 'excluir':
            $id = intval($body['id'] ?? 0);
            if (!$id) throw new Exception('ID inválido.');
            $pdo->prepare("DELETE FROM bazar_contatos_whatsapp WHERE id = ?")->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Contato excluído.']);
            break;

        default:
            throw new Exception('Ação inválida.');
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

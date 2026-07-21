<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';
require_once '../includes/loja_produto_imagem.php';

$permissao = verificarPermissaoApi('gerenciar_produtos');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $id   = intval($data['id'] ?? 0);
    if (!$id) throw new Exception('ID inválido');

    $stEx = $pdo->prepare('SELECT id FROM loja_produtos WHERE id = ?');
    $stEx->execute([$id]);
    if (!$stEx->fetch()) {
        throw new Exception('Produto não encontrado');
    }

    $imgRow = ['imagem_path' => null];
    try {
        $stmt = $pdo->prepare('SELECT imagem_path FROM loja_produtos WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $imgRow = $row;
        }
    } catch (PDOException $e) {
        // coluna pode não existir antes da migração
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loja_itens_venda iv JOIN loja_vendas v ON iv.id_venda = v.id_venda WHERE iv.id_produto = ? AND (v.estornada IS NULL OR v.estornada = 0)");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Produto possui vendas registradas e não pode ser excluído. Inative-o em vez disso.');
    }

    $pdo->prepare("DELETE FROM loja_produtos WHERE id = ?")->execute([$id]);
    if (!empty($imgRow['imagem_path'])) {
        loja_produto_remover_imagem($imgRow['imagem_path']);
    }
    echo json_encode(['success' => true, 'message' => 'Produto excluído.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

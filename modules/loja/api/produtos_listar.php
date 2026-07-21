<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

$permOk = false;
foreach (['gerenciar_produtos', 'vendas_mobile', 'realizar_vendas'] as $permNome) {
    $permissao = verificarPermissaoApi($permNome);
    if (!empty($permissao['tem_permissao'])) {
        $permOk = true;
        break;
    }
}
if (!$permOk) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']);
    exit;
}

try {
    $categoria = isset($_GET['categoria_id']) ? intval($_GET['categoria_id']) : 0;
    $ativo     = isset($_GET['ativo'])         ? intval($_GET['ativo'])         : 1;
    $busca     = isset($_GET['busca']) ? trim($_GET['busca']) : '';
    $busca     = preg_replace('/[\x00-\x1F\x7F]/u', '', $busca);

    $hasBarcode = false;
    try {
        $hasBarcode = (bool) $pdo->query("SHOW COLUMNS FROM loja_produtos LIKE 'codigo_barras'")->fetch();
    } catch (PDOException $e) {
        $hasBarcode = false;
    }

    $where  = ['p.ativo = ?'];
    $params = [$ativo];

    if ($categoria) { $where[] = 'p.categoria_id = ?'; $params[] = $categoria; }
    if (strlen($busca) >= 2) {
        $eanLike = preg_match('/^\d{8,14}$/', $busca);
        if ($hasBarcode && $eanLike) {
            $where[] = '(p.codigo_barras = ? OR p.nome_produto LIKE ? OR (p.codigo_barras IS NOT NULL AND p.codigo_barras LIKE ?))';
            $params[] = $busca;
            $params[] = '%' . $busca . '%';
            $params[] = '%' . $busca . '%';
        } elseif ($hasBarcode) {
            $where[] = '(p.nome_produto LIKE ? OR (p.codigo_barras IS NOT NULL AND p.codigo_barras LIKE ?))';
            $like = '%' . $busca . '%';
            $params[] = $like;
            $params[] = $like;
        } else {
            $where[] = 'p.nome_produto LIKE ?';
            $params[] = '%' . $busca . '%';
        }
    }

    $colBarcode = $hasBarcode ? ', p.codigo_barras' : '';
    $stmt = $pdo->prepare("
        SELECT p.id, p.nome_produto{$colBarcode}, p.categoria_id, p.preco, p.estoque, p.ativo, p.bloqueado,
               c.nome as categoria_nome, c.icone as categoria_icone
        FROM loja_produtos p
        LEFT JOIN loja_categorias c ON p.categoria_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY c.ordem, c.nome, p.nome_produto
    ");
    $stmt->execute($params);
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'produtos' => $produtos]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

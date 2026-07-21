<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

// PDV mobile / vendas só têm garantidos gerenciar_vendas ou vendas_mobile; cadastro mantém gerenciar_produtos
$podeProdutosApi = false;
foreach (['gerenciar_produtos', 'gerenciar_vendas', 'vendas_mobile'] as $_permNome) {
    $_chk = verificarPermissaoApi($_permNome);
    if (isset($_chk['tem_permissao']) && (int) $_chk['tem_permissao'] > 0) {
        $podeProdutosApi = true;
        break;
    }
}
if (!$podeProdutosApi) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']);
    exit;
}

try {
    $categoria = isset($_GET['categoria_id']) ? intval($_GET['categoria_id']) : 0;
    $ativo     = isset($_GET['ativo'])         ? intval($_GET['ativo'])         : 1;

    $where  = ['p.ativo = ?'];
    $params = [$ativo];

    if ($categoria) { $where[] = 'p.categoria_id = ?'; $params[] = $categoria; }

    $stmt = $pdo->prepare("
        SELECT p.id,
               p.categoria_id,
               p.nome_produto,
               p.preco,
               p.estoque,
               p.ativo,
               p.bloqueado,
               c.nome as categoria_nome,
               c.icone as categoria_icone
        FROM bazar_produtos p
        LEFT JOIN bazar_categorias c ON p.categoria_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY c.ordem, c.nome, p.nome_produto
    ");
    $stmt->execute($params);
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'produtos' => $produtos]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

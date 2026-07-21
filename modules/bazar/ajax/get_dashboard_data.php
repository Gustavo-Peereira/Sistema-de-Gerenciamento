<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
header('Content-Type: application/json');

require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';
require_once '../includes/funcoes.php';
date_default_timezone_set('America/Sao_Paulo');

$dados = json_decode(file_get_contents('php://input'), true);

$permissao = verificarPermissaoApi('visualizar_dashboard');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']);
    exit;
}

$hoje         = date('Y-m-d');
$data_inicio  = $dados['data_inicial'] ?? $hoje;
$data_fim     = $dados['data_final']   ?? $hoje;
$categoria    = $dados['categoria']    ?? '';
$busca        = $dados['busca']        ?? '';

try {
    $query_base = "
        FROM bazar_itens_venda vi
        JOIN bazar_produtos p ON vi.id_produto = p.id
        JOIN bazar_vendas v ON vi.id_venda = v.id_venda
        LEFT JOIN bazar_categorias c ON p.categoria_id = c.id
        WHERE (v.estornada IS NULL OR v.estornada = 0)
          AND DATE(v.data_venda) BETWEEN :data_inicio AND :data_fim
          AND LOWER(TRIM(COALESCE(v.Tipo_venda,''))) NOT IN ('sobras','cortesia')
    ";

    $params = [':data_inicio' => $data_inicio, ':data_fim' => $data_fim];

    if ($categoria) { $query_base .= " AND p.categoria_id = :categoria_id"; $params[':categoria_id'] = $categoria; }
    if ($busca)     { $query_base .= " AND p.nome_produto LIKE :busca";       $params[':busca'] = "%{$busca}%"; }

    // Resumo
    $stmt = $pdo->prepare(
        'SELECT SUM(vi.quantidade * vi.valor_unitario) AS total_vendas,
                SUM(vi.quantidade) AS quantidade_vendida,
                COUNT(DISTINCT p.id) AS produtos_diferentes,
                COUNT(DISTINCT v.id_venda) AS num_vendas
         ' . $query_base
    );
    $stmt->execute($params);
    $resumo = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $numVendas = max(0, (int)($resumo['num_vendas'] ?? 0));
    $totalFat = (float)($resumo['total_vendas'] ?? 0);
    $resumo_flat = [
        'total_vendas'        => $totalFat,
        'quantidade_vendida'  => (int)($resumo['quantidade_vendida'] ?? 0),
        'produtos_diferentes' => (int)($resumo['produtos_diferentes'] ?? 0),
        'ticket_medio'        => $numVendas > 0 ? round($totalFat / $numVendas, 2) : 0.0,
    ];

    // Produtos mais vendidos
    $params_prod = array_merge($params, [':data_inicio_sub' => $data_inicio, ':data_fim_sub' => $data_fim]);
    $stmt = $pdo->prepare("
        SELECT p.id, p.nome_produto, c.nome as categoria, p.estoque,
               SUM(vi.quantidade) as quantidade_vendida,
               SUM(vi.quantidade * vi.valor_unitario) as valor_vendido,
               ROUND((SUM(vi.quantidade * vi.valor_unitario) / (
                   SELECT SUM(vi2.quantidade * vi2.valor_unitario)
                   FROM bazar_itens_venda vi2
                   JOIN bazar_vendas v2 ON vi2.id_venda = v2.id_venda
                   WHERE (v2.estornada IS NULL OR v2.estornada = 0)
                     AND DATE(v2.data_venda) BETWEEN :data_inicio_sub AND :data_fim_sub
                     AND LOWER(TRIM(COALESCE(v2.Tipo_venda,''))) NOT IN ('sobras','cortesia')
               )) * 100, 1) as percentual
        " . $query_base . "
        GROUP BY p.id, p.nome_produto, c.nome, p.estoque
        ORDER BY valor_vendido DESC LIMIT 20
    ");
    $stmt->execute($params_prod);
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $estoqueBaixo = (int)$pdo->query("SELECT COUNT(*) FROM bazar_produtos WHERE ativo = 1 AND bloqueado = 0 AND estoque <= 5")->fetchColumn();

    echo json_encode([
        'success' => true,
        'resumo'  => [
            'total_vendas'        => $resumo_flat['total_vendas'],
            'quantidade_vendida'  => $resumo_flat['quantidade_vendida'],
            'produtos_diferentes' => $resumo_flat['produtos_diferentes'],
            'ticket_medio'        => $resumo_flat['ticket_medio'],
            'variacao_vendas'     => 0,
            'variacao_quantidade' => 0,
            'variacao_ticket'     => 0,
            'estoque_baixo'       => $estoqueBaixo,
        ],
        'produtos' => $produtos,
        'saldos_cartao' => [
            'saldo_total'    => 0.0,
            'qtd_cartoes'    => 0,
            'saldo_medio'    => 0.0,
            'faixas'         => ['faixa_0_10' => 0, 'faixa_10_50' => 0, 'faixa_50_100' => 0, 'faixa_100_acima' => 0],
            'total_creditos' => 0.0,
        ],
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
}

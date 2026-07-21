<?php
/**
 * Legado PDV QR/cartão: agora apenas repassa tipo "credito" (máquina) ao fluxo atual.
 */
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';
require_once '../includes/finalizar_venda_service.php';

$p = verificarPermissaoApi('api_finalizar_venda');
if (!isset($p['tem_permissao']) || (int)$p['tem_permissao'] === 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

$dados = json_decode(file_get_contents('php://input'), true);
if (!is_array($dados)) {
    echo json_encode(['success' => false, 'message' => 'JSON inválido']);
    exit;
}

$payload = [
    'itens' => $dados['itens'] ?? [],
    'tipo_venda' => isset($dados['tipo_venda']) ? strtolower(trim((string)$dados['tipo_venda'])) : 'credito',
    'troco_dado' => $dados['troco_dado'] ?? 0,
    'comprador_opcional' => $dados['comprador_opcional'] ?? ($dados['comprador'] ?? ''),
    'observacao' => $dados['observacao'] ?? null,
];

if (empty($payload['itens'])) {
    echo json_encode(['success' => false, 'message' => 'Inclua itens (id_produto e quantidade). Vendas por saldo de cartão foram descontinuadas.']);
    exit;
}

try {
    $out = bazar_servico_finalizar_venda($pdo, $payload);
    echo json_encode([
        'success' => true,
        'id_venda' => $out['id_venda'],
        'valor_total' => $out['valor_total'],
        'tipo_venda' => $out['tipo_venda'],
        'mensagem_compat' => 'Use api/finalizar_venda.php com tipo_venda (dinheiro, pix, debito, credito, cortesia).',
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

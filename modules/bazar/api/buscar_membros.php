<?php
/**
 * Autocomplete: membros do módulo Membros (mesmo banco).
 * GET ?q=texto (mín. 2 caracteres)
 */
require_once __DIR__ . '/../includes/conexao.php';
require_once __DIR__ . '/../includes/verifica_permissao.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['bazar_usuario_id']) || !temPermissao('gerenciar_usuarios')) {
    http_response_code(403);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não autorizado', 'data' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) {
    echo json_encode(['sucesso' => true, 'data' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $qEsc = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
    $like = '%' . $qEsc . '%';
    $stmt = $pdo->prepare("
        SELECT 
            id,
            nome_completo,
            apelido,
            cpf,
            sexo,
            celular_whatsapp,
            telefone_fixo
        FROM membros_membros
        WHERE (nome_completo LIKE ? OR (apelido IS NOT NULL AND apelido LIKE ?) OR (cpf IS NOT NULL AND cpf LIKE ?))
          AND (status IS NULL OR status = '' OR LOWER(status) IN ('ativo', 'paroquiano'))
        ORDER BY nome_completo ASC
        LIMIT 30
    ");
    $stmt->execute([$like, $like, $like]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['sucesso' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('loja buscar_membros.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Erro ao buscar membros. Verifique se a tabela membros_membros existe.',
        'data' => []
    ], JSON_UNESCAPED_UNICODE);
}

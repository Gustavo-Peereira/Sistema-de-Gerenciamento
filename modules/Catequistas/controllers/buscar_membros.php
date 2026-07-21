<?php
/**
 * Autocomplete: membros do módulo Membros (mesmo banco central).
 * GET ?q=texto (mín. 2 caracteres)
 */
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['usuario_tipo'] ?? '', ['admin', 'coordenador'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Não autorizado', 'data' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$q = trim((string) ($_GET['q'] ?? ''));
if (strlen($q) < 2) {
    echo json_encode(['success' => true, 'data' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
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

    echo json_encode(['success' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('Catequistas buscar_membros: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar membros. Verifique se a tabela membros_membros existe.',
        'data' => [],
    ], JSON_UNESCAPED_UNICODE);
}

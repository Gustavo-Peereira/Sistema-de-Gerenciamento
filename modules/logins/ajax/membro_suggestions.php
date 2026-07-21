<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../config/session_start_safe.php';
gerencial_session_start();

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['login_manager_authenticated'])) {
    http_response_code(403);
    echo json_encode([]);
    exit;
}

require_once dirname(__DIR__, 3) . '/config/database_connection.php';

$q = trim($_GET['q'] ?? '');
if ($q === '') {
    echo json_encode([]);
    exit;
}

try {
    $pdo = getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([]);
    exit;
}

$out = [];
try {
    if (preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $q)) {
        $st = $pdo->prepare('
            SELECT id, nome_completo, cpf
            FROM membros_membros
            WHERE id = ? AND (status IS NULL OR status = \'\' OR LOWER(TRIM(status)) = \'ativo\')
            LIMIT 8
        ');
        $st->execute([$q]);
    } else {
        if (strlen($q) < 2) {
            echo json_encode([]);
            exit;
        }
        $term = '%' . $q . '%';
        $st = $pdo->prepare('
            SELECT id, nome_completo, cpf
            FROM membros_membros
            WHERE (status IS NULL OR status = \'\' OR LOWER(TRIM(status)) = \'ativo\')
              AND (
                  nome_completo LIKE ?
                  OR COALESCE(apelido, \'\') LIKE ?
                  OR REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(cpf, \'\'), \'.\', \'\'), \'-\', \'\'), \'/\', \'\'), \' \', \'\') LIKE ?
              )
            ORDER BY nome_completo ASC
            LIMIT 15
        ');
        $digits = preg_replace('/\D/', '', $q);
        $cpfLike = $digits !== '' ? '%' . $digits . '%' : $term;
        $st->execute([$term, $term, $cpfLike]);
    }

    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $nome = trim((string) ($row['nome_completo'] ?? ''));
        $cpf = trim((string) ($row['cpf'] ?? ''));
        $label = $nome;
        if ($cpf !== '') {
            $label .= ' — ' . $cpf;
        }
        $out[] = [
            'id' => $row['id'],
            'label' => $label,
        ];
    }
} catch (PDOException $e) {
    $out = [];
}

echo json_encode($out);

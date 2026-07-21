<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_tipo'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Apenas administradores podem criar dias/turmas.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        throw new Exception('Dados inválidos');
    }

    $contexto = normalizarContexto($input['contexto'] ?? '');
    $dia = trim($input['dia'] ?? '');
    $quantidade = max(1, min(6, (int)($input['quantidade'] ?? 1)));

    if ($dia === '') {
        throw new Exception('Informe o dia do encontro.');
    }

    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);

    for ($i = 0; $i < $quantidade; $i++) {
        $letra = chr(ord('a') + $i);
        registrarTurmaDinamica($conn, $contexto, $dia, $letra, ucfirst($dia) . ' ' . strtoupper($letra));
    }

    echo json_encode(['success' => true, 'message' => 'Dia/turma criado com sucesso.']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

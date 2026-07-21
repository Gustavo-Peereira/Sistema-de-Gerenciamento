<?php
/**
 * Controlador para Salvar Catequistas das Turmas A e B (campo Domingo nas mesmas datas)
 */

session_start();

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);

    $encontro_id = (int)$data['encontro_id'];
    $turmaSlug = isset($data['origem']) ? trim((string)$data['origem']) : '';
    $contexto = normalizarContexto($data['contexto'] ?? getAreaUsuarioLogado());

    $catequistas_turma_a = isset($data['catequistas_turma_a']) ? $data['catequistas_turma_a'] : [];
    $cores_turma_a = isset($data['cores_turma_a']) ? $data['cores_turma_a'] : [];
    $catequistas_turma_b = isset($data['catequistas_turma_b']) ? $data['catequistas_turma_b'] : [];
    $cores_turma_b = isset($data['cores_turma_b']) ? $data['cores_turma_b'] : [];

    if (!$encontro_id) {
        echo json_encode(['success' => false, 'message' => 'ID do encontro é obrigatório']);
        exit();
    }

    if ($turmaSlug === '') {
        echo json_encode(['success' => false, 'message' => 'Turma/origem obrigatória']);
        exit();
    }

    if (!usuarioPodeAcessarContexto($contexto)) {
        echo json_encode(['success' => false, 'message' => 'Sem permissão para este contexto']);
        exit();
    }

    $metaTurma = ctqResolverTurmaFrontend($conn, $contexto, $turmaSlug);
    $tid = (int)$metaTurma['id'];

    $tEnc = ctq_t('encontros');
    $chk = $conn->prepare(
        "SELECT id FROM `{$tEnc}` WHERE id = ? AND turma_id = ? AND ativo = 1 LIMIT 1"
    );
    $chk->execute([$encontro_id, $tid]);
    if (!$chk->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Encontro não encontrado para esta turma']);
        exit();
    }

    $catequistas_turma_a_json = json_encode($catequistas_turma_a);
    $cores_turma_a_json = json_encode($cores_turma_a);
    $catequistas_turma_b_json = json_encode($catequistas_turma_b);
    $cores_turma_b_json = json_encode($cores_turma_b);

    $query = "UPDATE `{$tEnc}` SET
                catequistas_domingo_a = ?,
                cores_domingo_a = ?,
                catequistas_domingo_b = ?,
                cores_domingo_b = ?,
                data_atualizacao = NOW()
              WHERE id = ? AND turma_id = ?";

    $stmt = $conn->prepare($query);
    $result = $stmt->execute([
        $catequistas_turma_a_json,
        $cores_turma_a_json,
        $catequistas_turma_b_json,
        $cores_turma_b_json,
        $encontro_id,
        $tid,
    ]);

    echo json_encode(
        [
            'success' => $result !== false,
            'message' => ($result !== false)
                ? 'Catequistas das turmas salvos com sucesso!'
                : 'Erro ao salvar catequistas das turmas',
            'encontro_id' => $encontro_id,
        ]
    );

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao salvar catequistas. Tente novamente.',
    ]);

    error_log('Erro ao salvar catequistas das turmas: ' . $e->getMessage());
}

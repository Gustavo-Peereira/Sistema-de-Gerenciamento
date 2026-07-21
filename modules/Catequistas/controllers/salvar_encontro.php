<?php
/**
 * Controlador para Salvar Encontro
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Não autenticado'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

header('Content-Type: application/json; charset=utf-8');

// Verifica se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Método não permitido'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

// Recebe dados JSON
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Dados inválidos'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';
require_once __DIR__ . '/../config/configuracoes_helper.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);
    
    // Verifica se é criação ou edição
    $is_edit = !empty($data['id']);
    $permissao_necessaria = $is_edit ? 'editar_encontro' : 'criar_encontro';
    
    // Verifica permissão
    if (!temPermissao($conn, $_SESSION['usuario_id'], $permissao_necessaria, true)) {
        ob_clean();
        echo json_encode([
            'success' => false,
            'message' => 'Você não tem permissão para ' . ($is_edit ? 'editar' : 'criar') . ' encontros'
        ], JSON_UNESCAPED_UNICODE);
        ob_end_flush();
        exit();
    }
    
    if ($conn === null) {
        throw new Exception("Erro ao conectar com o banco de dados");
    }
    
    $id = !empty($data['id']) ? intval($data['id']) : null;
    $ctx = normalizarContexto($data['contexto'] ?? getAreaUsuarioLogado());
    $turmaSlug = trim((string)($data['origem'] ?? $data['turma_encontro'] ?? $data['turma'] ?? ''));
    if ($turmaSlug === '') {
        throw new Exception('Turma/origem do encontro não informada');
    }
    $meta = ctqResolverTurmaFrontend($conn, $ctx, $turmaSlug);
    if (!usuarioPodeAcessarContexto($meta['contexto'])) {
        throw new Exception('Turma do encontro inválida ou sem permissão');
    }
    $turma_id = (int)$meta['id'];
    $tabela = ctq_t('encontros');

    $catequistas = $data['catequistas_terca']
        ?? $data['catequistas_domingo_a']
        ?? $data['catequistas_domingo_b']
        ?? null;
    $cores = $data['cores_terca']
        ?? $data['cores_domingo_a']
        ?? $data['cores_domingo_b']
        ?? null;

    $campos = [
        ':data_encontro' => $data['data_encontro'] ?? null,
        ':tema_completo' => !empty($data['tema_completo']) ? $data['tema_completo'] : null,
        ':catequistas' => ($catequistas !== '') ? $catequistas : null,
        ':cores_catequistas' => ($cores !== '') ? $cores : null,
        ':tem_encontro' => isset($data['tem_encontro']) ? intval($data['tem_encontro']) : 1,
        ':observacoes_encontro' => !empty($data['observacoes_encontro']) ? $data['observacoes_encontro'] : null
    ];

    if (empty($campos[':data_encontro'])) {
        throw new Exception('Data do encontro é obrigatória');
    }

    $domingo_campos_sql = '';
    $domingo_placeholder_sql = '';
    $domingo_merge = [];

    foreach ([
        'catequistas_domingo_a' => 'catequistas_domingo_a',
        'cores_domingo_a' => 'cores_domingo_a',
        'catequistas_domingo_b' => 'catequistas_domingo_b',
        'cores_domingo_b' => 'cores_domingo_b',
    ] as $payloadKey => $colName) {
        if (colunaExiste($conn, $tabela, $colName)) {
            $domingo_campos_sql .= ", {$colName}";
            $domingo_placeholder_sql .= ", :{$colName}";
            $v = isset($data[$payloadKey]) ? $data[$payloadKey] : null;
            $domingo_merge[":{$colName}"] = ($v !== null && $v !== '') ? $v : null;
        }
    }

    if ($id) {
        $domingo_updates = '';
        foreach (array_keys($domingo_merge) as $named) {
            $colPure = substr($named, 1);
            $domingo_updates .= ", {$colPure} = :{$colPure}";
        }
        $stmt = $conn->prepare("
            UPDATE `{$tabela}`
            SET data_encontro = :data_encontro,
                tema_completo = :tema_completo,
                catequistas = :catequistas,
                cores_catequistas = :cores_catequistas,
                tem_encontro = :tem_encontro,
                observacoes_encontro = :observacoes_encontro,
                data_atualizacao = NOW()
                {$domingo_updates}
            WHERE id = :id AND turma_id = :turma_id AND ativo = 1
        ");
        $campos[':id'] = $id;
        $campos[':turma_id'] = $turma_id;
        $result = $stmt->execute(array_merge($campos, $domingo_merge));
    } else {
        $stmt = $conn->prepare("
            INSERT INTO `{$tabela}`
                (turma_id, data_encontro, tema_completo, catequistas, cores_catequistas, tem_encontro, observacoes_encontro {$domingo_campos_sql})
            VALUES
                (:turma_id, :data_encontro, :tema_completo, :catequistas, :cores_catequistas, :tem_encontro, :observacoes_encontro {$domingo_placeholder_sql})
        ");
        $campos[':turma_id'] = $turma_id;
        $result = $stmt->execute(array_merge($campos, $domingo_merge));
        $id = (int)$conn->lastInsertId();
    }
    
    ob_clean();
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => $is_edit ? 'Encontro atualizado com sucesso!' : 'Encontro criado com sucesso!',
            'id' => $id
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao atualizar encontro'
        ], JSON_UNESCAPED_UNICODE);
    }
    
    ob_end_flush();
    
} catch(Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao salvar encontro: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
    error_log("Erro ao salvar encontro: " . $e->getMessage());
    ob_end_flush();
} catch(PDOException $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao salvar encontro. Tente novamente.'
    ], JSON_UNESCAPED_UNICODE);
    
    error_log("Erro ao salvar encontro: " . $e->getMessage());
    ob_end_flush();
}
?>

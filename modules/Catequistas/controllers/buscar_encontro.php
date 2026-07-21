<?php
/**
 * Controlador para Buscar Encontro
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

if (!isset($_SESSION['usuario_id'])) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Não autenticado'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

$id = intval($_GET['id']);
$origem = isset($_GET['origem']) ? $_GET['origem'] : null;

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    if ($conn === null) {
        throw new Exception('Erro ao conectar com o banco de dados');
    }
    ensureSistemaDinamico($conn);

    $tEnc = ctq_t('encontros');

    $encontro = null;

    if ($origem) {
        $ctx = normalizarContexto($_GET['contexto'] ?? getAreaUsuarioLogado());
        if (!usuarioPodeAcessarContexto($ctx)) {
            throw new Exception('Sem permissão para acessar este contexto');
        }
        $meta = buscarTurmaDinamica($conn, $ctx, $origem);
        if (!usuarioPodeAcessarContexto($meta['contexto'])) {
            throw new Exception('Origem do encontro inválida ou sem permissão');
        }
        $tid = (int)$meta['id'];
        $stmt = $conn->prepare("
            SELECT * FROM `{$tEnc}`
            WHERE id = :id AND turma_id = :tid AND ativo = 1
            LIMIT 1
        ");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':tid', $tid, PDO::PARAM_INT);
        $stmt->execute();
        $full = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($full) {
            $full['contexto'] = $meta['contexto'];
            $full['turma_label'] = $meta['turma_label'];
            $full['dia_slug'] = $meta['dia_slug'];
            $full['turma_letra'] = $meta['turma_letra'];
            $fk = ['contexto' => $full['contexto'], 'turma_label' => $full['turma_label'],
                'dia_slug' => $full['dia_slug'], 'turma_letra' => $full['turma_letra'],
            ];
            $encontro = [
                'id' => $full['id'],
                'data_encontro' => $full['data_encontro'],
                'tema_completo' => $full['tema_completo'],
                'tema' => $full['tema_completo'],
                'data_cadastro' => $full['data_cadastro'],
                'data_atualizacao' => $full['data_atualizacao'],
                'catequistas' => $full['catequistas'],
                'cores_catequistas' => $full['cores_catequistas'],
                'tem_encontro' => $full['tem_encontro'],
                'observacoes_encontro' => $full['observacoes_encontro'],
                'concluido' => $full['concluido'],
                'ativo' => $full['ativo'],
                'origem' => ctqFrontendKeyTurma($fk),
                'contexto' => $full['contexto'],
                'turma_label' => $full['turma_label'],
                'catequistas_terca' => $full['catequistas'],
                'cores_terca' => $full['cores_catequistas'],
            ];
        }
    } else {
        $tTur = ctq_t('turmas_encontros');
        $stmt = $conn->prepare("
            SELECT e.*, t.contexto AS ctx_turma, t.turma_label AS lbl_turma, t.dia_slug, t.turma_letra
            FROM `{$tEnc}` e
            INNER JOIN `{$tTur}` t ON e.turma_id = t.id
            WHERE e.id = :id AND e.ativo = 1 AND t.ativo = 1
            LIMIT 1
        ");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $full = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($full) {
            if (!usuarioPodeAcessarContexto($full['ctx_turma'])) {
                throw new Exception('Sem permissão para este encontro');
            }
            $fk = [
                'contexto' => $full['ctx_turma'],
                'turma_label' => $full['lbl_turma'],
                'dia_slug' => $full['dia_slug'],
                'turma_letra' => $full['turma_letra'],
            ];
            $encontro = [
                'id' => $full['id'],
                'data_encontro' => $full['data_encontro'],
                'tema_completo' => $full['tema_completo'],
                'tema' => $full['tema_completo'],
                'data_cadastro' => $full['data_cadastro'],
                'data_atualizacao' => $full['data_atualizacao'],
                'catequistas' => $full['catequistas'],
                'cores_catequistas' => $full['cores_catequistas'],
                'tem_encontro' => $full['tem_encontro'],
                'observacoes_encontro' => $full['observacoes_encontro'],
                'concluido' => $full['concluido'],
                'ativo' => $full['ativo'],
                'origem' => ctqFrontendKeyTurma($fk),
                'contexto' => $full['ctx_turma'],
                'turma_label' => $full['lbl_turma'],
                'catequistas_terca' => $full['catequistas'],
                'cores_terca' => $full['cores_catequistas'],
            ];
        }
    }

    ob_clean();

    if ($encontro) {
        echo json_encode([
            'success' => true,
            'encontro' => $encontro
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Encontro não encontrado'
        ], JSON_UNESCAPED_UNICODE);
    }

    ob_end_flush();

} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar encontro: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    error_log('Erro ao buscar encontro: ' . $e->getMessage());
    ob_end_flush();
} catch (PDOException $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar encontro'
    ], JSON_UNESCAPED_UNICODE);
    error_log('Erro ao buscar encontro: ' . $e->getMessage());
    ob_end_flush();
}

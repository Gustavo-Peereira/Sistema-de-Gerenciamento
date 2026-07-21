<?php
/**
 * Controller para buscar dados do encontro e crismandos para modal de presença
 */

ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['usuario_id'])) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Não autenticado'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

if (!isset($_GET['encontro_id']) || !is_numeric($_GET['encontro_id'])) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'ID do encontro inválido'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

if (!isset($_GET['turma']) || empty($_GET['turma'])) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Turma não informada'], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';

$encontro_id = intval($_GET['encontro_id']);
$turma = normalizeTurma($_GET['turma']);
$contexto = normalizarContexto($_GET['contexto'] ?? getAreaUsuarioLogado());

try {
    $database = new Database();
    $conn = $database->getConnection();

    if ($conn === null) {
        throw new Exception('Erro ao conectar com o banco de dados');
    }
    ensureSistemaDinamico($conn);
    if (!usuarioPodeAcessarContexto($contexto)) {
        throw new Exception('Sem permissão para acessar este contexto');
    }

    $meta_turma = buscarTurmaDinamica($conn, $contexto, $turma);
    $tid = (int)$meta_turma['id'];
    $tabela_encontros = ctq_t('encontros');
    $tabela_presencas = ctq_t('presencas');
    $tabela_alunos = ctq_t('catequizandos');

    $stmt = $conn->prepare("SELECT 
                                id as id,
                                data_encontro,
                                tema_completo,
                                tema_completo as tema,
                                data_cadastro,
                                data_atualizacao,
                                catequistas,
                                cores_catequistas,
                                tem_encontro,
                                observacoes_encontro,
                                concluido,
                                ativo
                            FROM `{$tabela_encontros}`
                            WHERE id = :id AND turma_id = :tid AND ativo = 1");
    $stmt->bindParam(':id', $encontro_id);
    $stmt->bindParam(':tid', $tid, PDO::PARAM_INT);
    $stmt->execute();
    $encontro = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$encontro) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Encontro não encontrado'], JSON_UNESCAPED_UNICODE);
        ob_end_flush();
        exit();
    }

    if (empty($encontro['tema']) && !empty($encontro['tema_completo'])) {
        $encontro['tema'] = $encontro['tema_completo'];
    } elseif (empty($encontro['tema'])) {
        $encontro['tema'] = 'Encontro';
    }

    $sql = "
        SELECT 
            c.id,
            c.nome_completo,
            c.turma,
            COALESCE(p.presente, 0) as presente,
            p.id as presenca_id,
            p.observacao,
            p.justificativa
        FROM `{$tabela_alunos}` c
        LEFT JOIN `{$tabela_presencas}` p ON c.id = p.catequizando_id AND p.encontro_id = :encontro_id
        WHERE c.ativo = 1 AND c.turma_id = :turma_id
        ORDER BY c.nome_completo
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':encontro_id', $encontro_id);
    $stmt->bindParam(':turma_id', $tid, PDO::PARAM_INT);
    $stmt->execute();
    $crismandos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($crismandos as &$c) {
        $c['presente'] = (int)$c['presente'];
    }
    unset($c);

    $total_crismandos = count($crismandos);
    $total_presentes = 0;
    $total_ausentes = 0;
    $total_faltas_justificadas = 0;

    foreach ($crismandos as $c) {
        if ($c['presente'] == 1) {
            $total_presentes++;
        } else {
            $total_ausentes++;
            if (!empty($c['justificativa'])) {
                $total_faltas_justificadas++;
            }
        }
    }

    ob_clean();

    echo json_encode([
        'success' => true,
        'encontro' => $encontro,
        'crismandos' => $crismandos,
        'estatisticas' => [
            'total' => $total_crismandos,
            'presentes' => $total_presentes,
            'ausentes' => $total_ausentes,
            'faltas_justificadas' => $total_faltas_justificadas
        ]
    ], JSON_UNESCAPED_UNICODE);

    ob_end_flush();
    exit();

} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar dados: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    error_log('Erro ao buscar dados do modal: ' . $e->getMessage());
    ob_end_flush();
    exit();
} catch (PDOException $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar dados: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    error_log('Erro ao buscar dados do modal: ' . $e->getMessage());
    ob_end_flush();
    exit();
}

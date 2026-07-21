<?php
/**
 * Controlador para Buscar Crismando
 */
session_start();

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit();
}

header('Content-Type: application/json');

// Verifica se foi passado o ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit();
}

$id = intval($_GET['id']);

require_once '../config/database.php';
require_once '../config/database_helper.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    ensureSistemaDinamico($conn);
    $contexto = normalizarContexto($_GET['contexto'] ?? getAreaUsuarioLogado());
    if (!usuarioPodeAcessarContexto($contexto)) {
        echo json_encode(['success' => false, 'message' => 'Sem permissão para este contexto']);
        exit();
    }

    $tab = ctq_t('catequizandos');
    $tTu = ctq_t('turmas_encontros');

    if ($contexto !== 'geral') {
        $stmt = $conn->prepare("\n            SELECT\n                c.id,\n                c.nome_completo,\n                c.data_nascimento,\n                c.idade,\n                c.turma,\n                c.telefone_crismando,\n                c.whatsapp_crismando,\n                c.telefone_responsavel,\n                c.whatsapp_responsavel,\n                c.observacoes,\n                c.tem_foto,\n                c.cert_batismo,\n                c.cert_primeira_comunhao,\n                c.taxa_paga,\n                c.valor_taxa,\n                c.nome_pai,\n                c.nome_mae,\n                c.padrinho_madrinha,\n                c.rg_padrinho_madrinha,\n                c.comp_residencia_padrinho_madrinha,\n                c.cert_crisma_padrinho_madrinha,\n                c.rg_crismando,\n                c.rg_pais,\n                c.comp_endereco,\n                c.ativo,\n                c.data_cadastro,\n                c.data_atualizacao\n            FROM `{$tab}` c\n            INNER JOIN `{$tTu}` tu ON tu.id = c.turma_id\n            WHERE c.id = :id AND c.ativo = 1 AND tu.contexto = :ctx\n        ");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ctx', $contexto);
    } else {
        $stmt = $conn->prepare("\n            SELECT\n                id,\n                nome_completo,\n                data_nascimento,\n                idade,\n                turma,\n                telefone_crismando,\n                whatsapp_crismando,\n                telefone_responsavel,\n                whatsapp_responsavel,\n                observacoes,\n                tem_foto,\n                cert_batismo,\n                cert_primeira_comunhao,\n                taxa_paga,\n                valor_taxa,\n                nome_pai,\n                nome_mae,\n                padrinho_madrinha,\n                rg_padrinho_madrinha,\n                comp_residencia_padrinho_madrinha,\n                cert_crisma_padrinho_madrinha,\n                rg_crismando,\n                rg_pais,\n                comp_endereco,\n                ativo,\n                data_cadastro,\n                data_atualizacao\n            FROM `{$tab}`\n            WHERE id = :id AND ativo = 1\n        ");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    }

    $stmt->execute();

    $crismando = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($crismando) {
        echo json_encode([
            'success' => true,
            'crismando' => $crismando
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Crismando não encontrado'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    error_log("Erro ao buscar crismando: " . $e->getMessage());
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar crismando'
    ]);
    
    error_log("Erro ao buscar crismando: " . $e->getMessage());
}
?>

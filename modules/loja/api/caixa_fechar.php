<?php
header('Content-Type: application/json');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';
require_once '../includes/loja_caixa_snapshot.php';

$permissao = verificarPermissaoApi('gerenciar_caixa');
if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Usuário sem permissão']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $observacao = $data['observacao'] ?? null;

    $pdo->beginTransaction();

    $stmt = $pdo->query("SELECT id, valor_troco_inicial, total_trocos_dados FROM loja_caixas WHERE status = 'aberto' LIMIT 1 FOR UPDATE");
    $caixa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$caixa) {
        $pdo->rollBack();
        throw new Exception('Nenhum caixa aberto encontrado');
    }

    $caixaId = (int) $caixa['id'];
    $valor_troco_final = (float) $caixa['valor_troco_inicial'] - (float) $caixa['total_trocos_dados'];

    $aggV = loja_caixa_agregar_vendas($pdo, $caixaId);
    $aggM = loja_caixa_agregar_movimentos($pdo, $caixaId);

    $stmt = $pdo->prepare("
        UPDATE loja_caixas SET
            data_fechamento = NOW(),
            valor_troco_final = ?,
            usuario_fechamento_id = ?,
            usuario_fechamento_nome = ?,
            observacao_fechamento = ?,
            status = 'fechado',
            fech_resumo_em = NOW(),
            fech_tot_dinheiro = ?,
            fech_tot_credito = ?,
            fech_tot_debito = ?,
            fech_tot_pix = ?,
            fech_tot_cortesia = ?,
            fech_tot_cartao = ?,
            fech_tot_outros = ?,
            fech_tot_geral = ?,
            fech_qtd_vendas = ?,
            fech_tot_sangrias = ?,
            fech_tot_suprimentos = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $valor_troco_final,
        $_SESSION['usuario_id'],
        $_SESSION['usuario_nome'],
        $observacao,
        $aggV['total_dinheiro'],
        $aggV['total_credito'],
        $aggV['total_debito'],
        $aggV['total_pix'],
        $aggV['total_cortesia'],
        $aggV['total_cartao'],
        $aggV['total_outros'],
        $aggV['total_geral'],
        $aggV['total_vendas'],
        $aggM['total_sangrias'],
        $aggM['total_suprimentos'],
        $caixaId,
    ]);

    $pdo->commit();

    $stmt = $pdo->prepare("SELECT * FROM vw_loja_caixas_resumo WHERE id = ?");
    $stmt->execute([$caixaId]);
    $resumo = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'message' => 'Caixa fechado com sucesso', 'resumo' => $resumo]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (strpos($e->getMessage(), 'fech_resumo_em') !== false || strpos($e->getMessage(), 'Unknown column') !== false) {
        echo json_encode([
            'success' => false,
            'message' => 'Execute no banco: modules/loja/database/migracao_loja_caixa_fechamento_snapshot.sql',
        ]);
        exit;
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

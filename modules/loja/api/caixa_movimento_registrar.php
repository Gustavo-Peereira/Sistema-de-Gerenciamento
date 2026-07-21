<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';
require_once '../includes/loja_auditoria.php';

$permissao = verificarPermissaoApi('gerenciar_caixa');
if (!isset($permissao['tem_permissao']) || (int) $permissao['tem_permissao'] === 0) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $tipo = strtolower(trim($data['tipo'] ?? ''));
    if (!in_array($tipo, ['sangria', 'suprimento'], true)) {
        throw new Exception('Tipo deve ser sangria ou suprimento');
    }
    $valor = floatval($data['valor'] ?? 0);
    if ($valor <= 0) {
        throw new Exception('Informe um valor maior que zero');
    }
    $motivo = trim($data['motivo'] ?? '');
    if (strlen($motivo) < 3) {
        throw new Exception('Informe o motivo (mínimo 3 caracteres)');
    }

    $st = $pdo->query("SELECT id FROM loja_caixas WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
    $caixa_id = $st ? $st->fetchColumn() : null;
    if (!$caixa_id) {
        throw new Exception('Não há caixa aberto');
    }

    $pdo->prepare("
        INSERT INTO loja_caixa_movimentos (caixa_id, tipo, valor, motivo, usuario_id, usuario_nome)
        VALUES (?, ?, ?, ?, ?, ?)
    ")->execute([
        $caixa_id,
        $tipo,
        $valor,
        $motivo,
        $_SESSION['usuario_id'] ?? null,
        $_SESSION['usuario_nome'] ?? null,
    ]);

    loja_auditoria_registrar($pdo, 'caixa_' . $tipo, 'loja_caixas', (string) $caixa_id, ['valor' => $valor, 'motivo' => $motivo]);

    echo json_encode(['success' => true, 'message' => ucfirst($tipo) . ' registrado.', 'id' => $pdo->lastInsertId()]);
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'loja_caixa_movimentos') !== false) {
        echo json_encode(['success' => false, 'message' => 'Execute a migração database/migracao_loja_sp_store_plano.sql']);
    } else {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

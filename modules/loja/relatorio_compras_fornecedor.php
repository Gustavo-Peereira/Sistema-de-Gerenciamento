<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_produtos');

$data_ini = $_GET['data_ini'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');

$rows = [];
$detalhes = [];
try {
    $stmt = $pdo->prepare('
        SELECT f.id, f.nome, f.nome_fantasia,
               COALESCE(SUM(h.quantidade), 0) AS total_qtd,
               COUNT(h.id_historico) AS n_movimentos
        FROM loja_fornecedores f
        INNER JOIN loja_historico_estoque h ON h.fornecedor_id = f.id
        WHERE h.tipo_operacao = \'entrada\'
          AND LOWER(h.motivo) LIKE \'%compra%\'
          AND DATE(h.data_operacao) BETWEEN ? AND ?
        GROUP BY f.id, f.nome, f.nome_fantasia
        ORDER BY total_qtd DESC, f.nome
    ');
    $stmt->execute([$data_ini, $data_fim]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (isset($_GET['fornecedor_id']) && intval($_GET['fornecedor_id']) > 0) {
        $fid = (int) $_GET['fornecedor_id'];
        $st2 = $pdo->prepare('
            SELECT h.data_operacao, h.quantidade, h.motivo, p.nome_produto
            FROM loja_historico_estoque h
            JOIN loja_produtos p ON p.id = h.id_produto
            WHERE h.fornecedor_id = ? AND h.tipo_operacao = \'entrada\'
              AND LOWER(h.motivo) LIKE \'%compra%\'
              AND DATE(h.data_operacao) BETWEEN ? AND ?
            ORDER BY h.data_operacao DESC
            LIMIT 200
        ');
        $st2->execute([$fid, $data_ini, $data_fim]);
        $detalhes = $st2->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    exibirAlerta('Execute a migração SQL (fornecedor no histórico) se necessário: ' . $e->getMessage(), 'warning');
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="relatorios.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-truck" style="color:var(--loja-gold);"></i> Entradas por fornecedor
        </h1>
    </div>
    <p class="text-muted small">Somente entradas em que o <strong>motivo</strong> contém <strong>compra</strong> (ignora maiúsculas/minúsculas) e há <strong>fornecedor</strong> gravado no ajuste.</p>

    <?php mostrarAlerta(); ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">De</label>
                    <input type="date" name="data_ini" class="form-control" value="<?= htmlspecialchars($data_ini) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Até</label>
                    <input type="date" name="data_fim" class="form-control" value="<?= htmlspecialchars($data_fim) ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-loja-secondary w-100">Atualizar</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($rows)): ?>
    <div class="alert alert-info">Nenhuma entrada com fornecedor no período.</div>
    <?php else: ?>
    <div class="card shadow-sm mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-loja mb-0">
                    <thead>
                        <tr><th>Fornecedor</th><th class="text-end">Unidades (entrada)</th><th class="text-end">Movimentos</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($r['nome']) ?></strong>
                                <?php if (!empty($r['nome_fantasia'])): ?>
                                <div class="small text-muted"><?= htmlspecialchars($r['nome_fantasia']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end"><?= (int) $r['total_qtd'] ?></td>
                            <td class="text-end"><?= (int) $r['n_movimentos'] ?></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="relatorio_compras_fornecedor.php?data_ini=<?= urlencode($data_ini) ?>&data_fim=<?= urlencode($data_fim) ?>&fornecedor_id=<?= (int) $r['id'] ?>">Detalhes</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($detalhes)): ?>
    <h5 class="fw-bold mt-4 mb-2">Movimentos do fornecedor</h5>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Data</th><th>Produto</th><th class="text-center">Qtd</th><th>Motivo</th></tr></thead>
                    <tbody>
                        <?php foreach ($detalhes as $d): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($d['data_operacao'])) ?></td>
                            <td><?= htmlspecialchars($d['nome_produto']) ?></td>
                            <td class="text-center"><?= (int) $d['quantidade'] ?></td>
                            <td><?= htmlspecialchars($d['motivo']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

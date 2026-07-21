<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('visualizar_relatorios');

$data_ini = $_GET['data_ini'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');

// Vendas por tipo de pagamento
$stmt = $pdo->prepare("
    SELECT Tipo_venda, COUNT(*) as qtd, SUM(valor_total) as total
    FROM loja_vendas
    WHERE (estornada IS NULL OR estornada = 0) AND DATE(data_venda) BETWEEN ? AND ?
    GROUP BY Tipo_venda
    ORDER BY total DESC
");
$stmt->execute([$data_ini, $data_fim]);
$por_tipo = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top 10 produtos
$stmt = $pdo->prepare("
    SELECT p.nome_produto, SUM(iv.quantidade) as qtd, SUM(iv.quantidade * iv.valor_unitario) as total
    FROM loja_itens_venda iv
    JOIN loja_produtos p ON iv.id_produto = p.id
    JOIN loja_vendas v ON iv.id_venda = v.id_venda
    WHERE (v.estornada IS NULL OR v.estornada = 0) AND DATE(v.data_venda) BETWEEN ? AND ?
    GROUP BY p.id ORDER BY total DESC LIMIT 10
");
$stmt->execute([$data_ini, $data_fim]);
$top_produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Totais
$stmt = $pdo->prepare("SELECT COALESCE(SUM(valor_total),0) as total, COUNT(*) as qtd FROM loja_vendas WHERE (estornada IS NULL OR estornada = 0) AND DATE(data_venda) BETWEEN ? AND ?");
$stmt->execute([$data_ini, $data_fim]);
$totais = $stmt->fetch(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="page-hero mb-4">
        <h1><i class="bi bi-file-earmark-bar-graph me-2"></i> Relatórios</h1>
        <p>Análise de vendas por período</p>
    </div>

    <!-- Filtro -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">De</label>
                    <input type="date" name="data_ini" class="form-control" value="<?= $data_ini ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Até</label>
                    <input type="date" name="data_fim" class="form-control" value="<?= $data_fim ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-loja-secondary w-100"><i class="bi bi-search"></i> Gerar</button>
                    <a href="relatorios_export.php?data_ini=<?= urlencode($data_ini) ?>&data_fim=<?= urlencode($data_fim) ?>" class="btn btn-outline-secondary w-100 mt-2"><i class="bi bi-download"></i> Exportar CSV</a>
                </div>
            </form>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="kpi-label">Total de Receita</div>
                <div class="kpi-valor" style="color:var(--loja-gold-dark);">R$ <?= number_format($totais['total'], 2, ',', '.') ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="kpi-label">Número de Vendas</div>
                <div class="kpi-valor"><?= $totais['qtd'] ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="kpi-label">Ticket Médio</div>
                <div class="kpi-valor">R$ <?= $totais['qtd'] > 0 ? number_format($totais['total'] / $totais['qtd'], 2, ',', '.') : '0,00' ?></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Por tipo de pagamento -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold" style="background:var(--loja-dark);color:var(--loja-gold);">
                    <i class="bi bi-credit-card"></i> Por Tipo de Pagamento
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead style="background:var(--loja-cream);"><tr><th>Tipo</th><th class="text-center">Qtd</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        <?php if (empty($por_tipo)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">Nenhuma venda no período.</td></tr>
                        <?php else: ?>
                        <?php foreach ($por_tipo as $t): ?>
                            <tr>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($t['Tipo_venda'] ?? 'N/D') ?></span></td>
                                <td class="text-center"><?= $t['qtd'] ?></td>
                                <td class="text-end fw-bold">R$ <?= number_format($t['total'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Top Produtos -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold" style="background:var(--loja-dark);color:var(--loja-gold);">
                    <i class="bi bi-trophy"></i> Top 10 Produtos
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead style="background:var(--loja-cream);"><tr><th>Produto</th><th class="text-center">Qtd</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        <?php if (empty($top_produtos)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">Nenhum produto vendido.</td></tr>
                        <?php else: ?>
                        <?php foreach ($top_produtos as $i => $p): ?>
                            <tr>
                                <td>
                                    <?php if ($i < 3): ?>
                                    <span class="badge bg-warning text-dark me-1"><?= $i+1 ?>º</span>
                                    <?php else: ?>
                                    <span class="text-muted me-1"><?= $i+1 ?>.</span>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($p['nome_produto']) ?>
                                </td>
                                <td class="text-center"><?= $p['qtd'] ?></td>
                                <td class="text-end fw-bold">R$ <?= number_format($p['total'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php if (temPermissao('gerenciar_produtos')): ?>
    <div class="row g-3 mb-4" style="margin-top: 00px !important;">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="border-left:4px solid #C9A84C !important; ">
                <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <strong style="color:var(--loja-dark);"><i class="bi bi-truck me-1" style="color:#C9A84C;"></i> Compras / estoque</strong>
                        <div class="small text-muted mb-0">Entradas de compra (motivo com «Compra» + fornecedor no ajuste)</div>
                    </div>
                    <a href="relatorio_compras_fornecedor.php" class="btn btn-sm btn-outline-secondary">Entradas por fornecedor</a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

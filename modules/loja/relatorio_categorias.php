<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('visualizar_relatorios');

$data_ini = $_GET['data_ini'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');

$stmt = $pdo->prepare("
    SELECT c.nome as categoria, COUNT(DISTINCT iv.id_item) as qtd_itens,
           SUM(iv.quantidade) as qtd_unidades,
           SUM(iv.quantidade * iv.valor_unitario) as total
    FROM loja_itens_venda iv
    JOIN loja_produtos p ON iv.id_produto = p.id
    LEFT JOIN loja_categorias c ON p.categoria_id = c.id
    JOIN loja_vendas v ON iv.id_venda = v.id_venda
    WHERE (v.estornada IS NULL OR v.estornada = 0) AND DATE(v.data_venda) BETWEEN ? AND ?
    GROUP BY c.id ORDER BY total DESC
");
$stmt->execute([$data_ini, $data_fim]);
$cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_geral = array_sum(array_column($cats, 'total'));

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="relatorios.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-pie-chart" style="color:var(--loja-gold);"></i> Relatório por categoria
        </h1>
    </div>

    <div class="card mb-3 shadow-sm">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">De</label>
                    <input type="date" name="data_ini" class="form-control" value="<?= htmlspecialchars($data_ini) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Até</label>
                    <input type="date" name="data_fim" class="form-control" value="<?= htmlspecialchars($data_fim) ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-loja-secondary w-100"><i class="bi bi-search"></i> Gerar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-loja mb-0">
                <thead>
                    <tr><th>Categoria</th><th class="text-center">Unidades</th><th class="text-end">Total</th><th class="text-end">% do Total</th></tr>
                </thead>
                <tbody>
                <?php if (empty($cats)): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Nenhum dado no período.</td></tr>
                <?php else: ?>
                <?php foreach ($cats as $c): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($c['categoria'] ?? 'Sem categoria') ?></strong></td>
                    <td class="text-center"><?= $c['qtd_unidades'] ?></td>
                    <td class="text-end fw-bold">R$ <?= number_format((float) $c['total'], 2, ',', '.') ?></td>
                    <td class="text-end">
                        <?php $pct = $total_geral > 0 ? ((float) $c['total'] / (float) $total_geral * 100) : 0; ?>
                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <div class="progress flex-grow-1" style="height:8px;max-width:100px;">
                                <div class="progress-bar" style="width:<?= $pct ?>%;background:var(--loja-gold);"></div>
                            </div>
                            <span><?= number_format($pct, 1) ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr class="table-active fw-bold">
                    <td>TOTAL</td>
                    <td></td>
                    <td class="text-end">R$ <?= number_format((float) $total_geral, 2, ',', '.') ?></td>
                    <td class="text-end">100%</td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

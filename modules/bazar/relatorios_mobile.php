<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('visualizar_relatorios');

$hoje = date('Y-m-d');

$whereLiquidoMobile = '(estornada IS NULL OR estornada = 0)
    AND DATE(data_venda) = ?
    AND LOWER(TRIM(COALESCE(Tipo_venda, \'\'))) NOT IN (\'sobras\',\'cortesia\')';

$stmt = $pdo->prepare("SELECT COALESCE(SUM(valor_total),0) as total, COUNT(*) as qtd FROM bazar_vendas WHERE {$whereLiquidoMobile}");
$stmt->execute([$hoje]);
$hoje_dados = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT Tipo_venda, COALESCE(SUM(valor_total),0) as total FROM bazar_vendas WHERE {$whereLiquidoMobile} GROUP BY Tipo_venda ORDER BY total DESC");
$stmt->execute([$hoje]);
$por_tipo = $stmt->fetchAll(PDO::FETCH_ASSOC);


include 'includes/header_mobile.php';
?>

<h5 class="fw-bold mb-3" style="color:var(--bazar-dark);">
    <i class="bi bi-file-earmark-bar-graph" style="color:var(--bazar-gold);"></i> Relatório de Hoje
</h5>

<div class="bazar-mobile-summary">
    <div class="bazar-summary-kicker">Total de Hoje</div>
    <div class="bazar-summary-big">R$ <?= number_format($hoje_dados['total'], 2, ',', '.') ?></div>
    <div class="bazar-summary-muted"><?= $hoje_dados['qtd'] ?> venda(s)</div>
</div>

<?php if (!empty($por_tipo)): ?>
<div class="card shadow-sm mb-3">
    <div class="card-header fw-bold small bazar-panel-header">Por Tipo de Pagamento</div>
    <div class="list-group list-group-flush">
    <?php foreach ($por_tipo as $t): ?>
        <div class="list-group-item d-flex justify-content-between">
            <span><?= htmlspecialchars($t['Tipo_venda'] ?? 'N/D') ?></span>
            <strong style="color:var(--bazar-gold-dark);">R$ <?= number_format($t['total'], 2, ',', '.') ?></strong>
        </div>
    <?php endforeach; ?>
    </div>
</div>
<?php else: ?>
<p class="text-muted text-center">Nenhuma venda hoje.</p>
<?php endif; ?>

<div class="d-grid gap-2">
    <a href="relatorios.php" class="btn btn-bazar-secondary"><i class="bi bi-bar-chart"></i> Relatório Completo</a>
    <a href="relatorio_categorias.php" class="btn btn-outline-secondary"><i class="bi bi-pie-chart"></i> Por Categoria</a>
</div>

<?php include 'includes/footer.php'; ?>

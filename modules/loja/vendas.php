<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_vendas');

$caixa_id = intval($_GET['caixa_id'] ?? 0);

$caixaFiltro = null;
if ($caixa_id > 0) {
    $stCx = $pdo->prepare('SELECT id, data_abertura, data_fechamento, status, usuario_abertura_nome FROM loja_caixas WHERE id = ? LIMIT 1');
    $stCx->execute([$caixa_id]);
    $caixaFiltro = $stCx->fetch(PDO::FETCH_ASSOC);
    if (!$caixaFiltro) {
        $caixa_id = 0;
    }
}

$modoCaixa = ($caixa_id > 0 && $caixaFiltro);
$qsDetalheCaixa = $modoCaixa ? ('&caixa_id=' . (int) $caixa_id) : '';

if ($modoCaixa) {
    $where  = '(v.estornada IS NULL OR v.estornada = 0) AND v.caixa_id = :caixa_id';
    $params = [':caixa_id' => $caixa_id];
} else {
    $data_ini = $_GET['data_ini'] ?? date('Y-m-d');
    $data_fim = $_GET['data_fim'] ?? date('Y-m-d');
    $tipo     = $_GET['tipo'] ?? '';
    $where    = "(v.estornada IS NULL OR v.estornada = 0) AND DATE(v.data_venda) BETWEEN :di AND :df";
    $params   = [':di' => $data_ini, ':df' => $data_fim];
    if ($tipo) {
        $where .= ' AND v.Tipo_venda = :tipo';
        $params[':tipo'] = $tipo;
    }
}

$stmt = $pdo->prepare("SELECT v.*, p.nome as nome_pessoa FROM loja_vendas v JOIN loja_pessoas p ON v.id_pessoa = p.id_pessoa WHERE $where ORDER BY v.data_venda DESC LIMIT 500");
$stmt->execute($params);
$vendas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt_total = $pdo->prepare("SELECT COALESCE(SUM(valor_total),0) as total, COUNT(*) as qtd FROM loja_vendas v WHERE $where");
$stmt_total->execute($params);
$totais = $stmt_total->fetch(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-cart-check" style="color:var(--loja-gold);"></i> Vendas
        </h1>
        <?php if ($modoCaixa): ?>
        <a href="caixa.php#historico-caixas" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Voltar ao caixa
        </a>
        <?php endif; ?>
    </div>

    <?php if ($modoCaixa): ?>
    <div class="card border border-primary border-opacity-25 shadow-sm mb-4" style="border-left-width:4px !important;border-left-color:var(--loja-gold) !important;">
        <div class="card-body">
            <h2 class="h5 mb-3" style="color:var(--loja-dark);">
                <i class="bi bi-cash-stack" style="color:var(--loja-gold);"></i>
                Análise do <strong>caixa #<?= (int) $caixaFiltro['id'] ?></strong>
            </h2>
            <div class="row g-3 small text-md-base">
                <div class="col-md-4">
                    <div class="text-muted text-uppercase fw-semibold" style="font-size:0.72rem;letter-spacing:.06em;">Abertura</div>
                    <div><?= date('d/m/Y H:i', strtotime($caixaFiltro['data_abertura'])) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted text-uppercase fw-semibold" style="font-size:0.72rem;letter-spacing:.06em;">Fechamento / status</div>
                    <div>
                        <?php if (!empty($caixaFiltro['data_fechamento'])): ?>
                            <?= date('d/m/Y H:i', strtotime($caixaFiltro['data_fechamento'])) ?>
                        <?php else: ?>
                            <span class="badge bg-success">Caixa ainda aberto</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted text-uppercase fw-semibold" style="font-size:0.72rem;letter-spacing:.06em;">Operador (abertura)</div>
                    <div><?= htmlspecialchars($caixaFiltro['usuario_abertura_nome'] ?? '—') ?></div>
                </div>
            </div>
            <p class="text-muted small mb-0 mt-3">Lista abaixo: todas as vendas não estornadas vinculadas a este caixa.</p>
        </div>
    </div>
    <?php else: ?>
    <div class="card mb-3 shadow-sm">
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
                    <label class="form-label small fw-bold">Tipo de Pagamento</label>
                    <select name="tipo" class="form-select">
                        <option value="">Todos</option>
                        <?php foreach (['dinheiro','credito','debito','pix','cortesia','cartao'] as $t): ?>
                        <option value="<?= $t ?>" <?= ($tipo === $t) ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-loja-secondary w-100"><i class="bi bi-search"></i> Filtrar</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="kpi-label"><?= $modoCaixa ? 'Total no caixa' : 'Total do Período' ?></div>
                <div class="kpi-valor" style="color:var(--loja-gold-dark);">R$ <?= number_format($totais['total'], 2, ',', '.') ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="kpi-label">Número de Vendas</div>
                <div class="kpi-valor"><?= $totais['qtd'] ?></div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-loja mb-0">
                    <thead>
                        <tr><th>#</th><th>Data/Hora</th><th>Cliente</th><th>Tipo</th><th>Atendente</th><th class="text-end">Valor</th><th class="text-center">Ações</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($vendas)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4"><?= $modoCaixa ? 'Nenhuma venda neste caixa.' : 'Nenhuma venda no período.' ?></td></tr>
                    <?php else: ?>
                    <?php foreach ($vendas as $v): ?>
                        <tr>
                            <td>#<?= $v['id_venda'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($v['data_venda'])) ?></td>
                            <td><?= htmlspecialchars($v['nome_pessoa']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($v['Tipo_venda'] ?? '-') ?></span></td>
                            <td><?= htmlspecialchars($v['Atendente'] ?? '-') ?></td>
                            <td class="text-end fw-bold">R$ <?= number_format($v['valor_total'], 2, ',', '.') ?></td>
                            <td class="text-center">
                                <a href="vendas_detalhes.php?id=<?= $v['id_venda'] ?><?= $qsDetalheCaixa ?>" class="btn btn-sm btn-outline-info" title="Detalhes">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if (temPermissao('estornar_vendas')): ?>
                                <button class="btn btn-sm btn-outline-danger" onclick="estornar(<?= $v['id_venda'] ?>)" title="Estornar">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function estornar(id) {
    if (!confirm('Estornar a venda #' + id + '? Esta ação não pode ser desfeita.')) return;
    fetch('api/estornar_venda.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id_venda: id})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) location.reload();
        else alert('Erro: ' + data.message);
    });
}
</script>

<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_vendas');

$caixa_filtro = isset($_GET['caixa_id']) ? (int)$_GET['caixa_id'] : 0;
$query_caixa_detalhes = $caixa_filtro > 0 ? '&caixa_id=' . $caixa_filtro : '';

$caixa_info = null;
if ($caixa_filtro > 0) {
    $stCx = $pdo->prepare('SELECT * FROM vw_bazar_caixas_resumo WHERE id = ? LIMIT 1');
    $stCx->execute([$caixa_filtro]);
    $caixa_info = $stCx->fetch(PDO::FETCH_ASSOC);
}

$data_ini = $_GET['data_ini'] ?? date('Y-m-d');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');
$tipo     = $_GET['tipo'] ?? '';

if ($caixa_filtro > 0) {
    $where  = '(v.estornada IS NULL OR v.estornada = 0) AND v.caixa_id = :caixa_id';
    $params = [':caixa_id' => $caixa_filtro];
} else {
    $where  = "(v.estornada IS NULL OR v.estornada = 0) AND DATE(v.data_venda) BETWEEN :di AND :df";
    $params = [':di' => $data_ini, ':df' => $data_fim];
    if ($tipo) {
        $where .= ' AND v.Tipo_venda = :tipo';
        $params[':tipo'] = $tipo;
    }
}

$stmt = $pdo->prepare("SELECT v.*, COALESCE(v.comprador_opcional, '—') as nome_pessoa FROM bazar_vendas v WHERE $where ORDER BY v.data_venda DESC LIMIT 500");
$stmt->execute($params);
$vendas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt_total = $pdo->prepare("SELECT COALESCE(SUM(valor_total),0) as total, COUNT(*) as qtd FROM bazar_vendas v WHERE $where");
$stmt_total->execute($params);
$totais = $stmt_total->fetch(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <h1 class="h2 mb-4" style="color:var(--bazar-dark);">
        <i class="bi bi-cart-check" style="color:var(--bazar-gold);"></i>
        <?php if ($caixa_filtro > 0): ?>
            Vendas do caixa #<?= $caixa_filtro ?>
        <?php else: ?>
            Vendas
        <?php endif; ?>
    </h1>

    <?php if ($caixa_filtro > 0): ?>
    <div class="card mb-3 shadow-sm border-primary border-opacity-25">
        <div class="card-body">
            <div class="row align-items-center g-3">
                <div class="col-lg">
                    <?php if ($caixa_info): ?>
                    <dl class="row small mb-0 gy-1">
                        <dt class="col-sm-4 col-md-3 text-muted">Caixa</dt>
                        <dd class="col-sm-8 col-md-9 mb-0"><strong>#<?= (int)$caixa_info['id'] ?></strong>
                            <?php if (($caixa_info['status'] ?? '') === 'aberto'): ?>
                                <span class="badge bg-success ms-1">Aberto</span>
                            <?php else: ?>
                                <span class="badge bg-secondary ms-1">Fechado</span>
                            <?php endif; ?>
                        </dd>
                        <dt class="col-sm-4 col-md-3 text-muted">Abertura</dt>
                        <dd class="col-sm-8 col-md-9 mb-0"><?= date('d/m/Y H:i', strtotime($caixa_info['data_abertura'])) ?></dd>
                        <dt class="col-sm-4 col-md-3 text-muted">Fechamento</dt>
                        <dd class="col-sm-8 col-md-9 mb-0"><?= !empty($caixa_info['data_fechamento'])
                            ? date('d/m/Y H:i', strtotime($caixa_info['data_fechamento']))
                            : '— <span class="text-muted">(turno em aberto)</span>' ?></dd>
                        <dt class="col-sm-4 col-md-3 text-muted">Operador (abertura)</dt>
                        <dd class="col-sm-8 col-md-9 mb-0"><?= htmlspecialchars($caixa_info['usuario_abertura_nome'] ?? '—') ?></dd>
                        <dt class="col-sm-4 col-md-3 text-muted">Resumo do turno</dt>
                        <dd class="col-sm-8 col-md-9 mb-0">
                            Dinheiro R$ <?= number_format((float)($caixa_info['total_dinheiro'] ?? 0), 2, ',', '.') ?>
                            · Crédito R$ <?= number_format((float)($caixa_info['total_credito'] ?? 0), 2, ',', '.') ?>
                            · Débito R$ <?= number_format((float)($caixa_info['total_debito'] ?? 0), 2, ',', '.') ?>
                            · Pix R$ <?= number_format((float)($caixa_info['total_pix'] ?? 0), 2, ',', '.') ?>
                            · Cortesia R$ <?= number_format((float)($caixa_info['total_cortesia'] ?? 0), 2, ',', '.') ?>
                            <span class="fw-bold">· Total R$ <?= number_format((float)($caixa_info['total_geral'] ?? 0), 2, ',', '.') ?></span>
                        </dd>
                    </dl>
                    <?php else: ?>
                    <p class="mb-0 text-warning"><i class="bi bi-exclamation-triangle"></i> Caixa #<?= $caixa_filtro ?> não encontrado no resumo; listando vendas vinculadas a este ID.</p>
                    <?php endif; ?>
                </div>
                <div class="col-lg-auto d-flex flex-wrap gap-2 justify-content-lg-end">
                    <?php if (temPermissao('visualizar_caixa')): ?>
                    <a href="caixa.php" class="btn btn-bazar-secondary">
                        <i class="bi bi-cash-stack"></i> Voltar ao Caixa
                    </a>

                    <?php endif; ?>
                </div>
            </div>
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
                        <?php foreach (['dinheiro','credito','debito','pix','cortesia'] as $t): ?>
                        <option value="<?= $t ?>" <?= $tipo === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-bazar-secondary w-100"><i class="bi bi-search"></i> Filtrar</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="kpi-card">
                <div class="kpi-label"><?= $caixa_filtro > 0 ? 'Total no caixa (vendas listadas)' : 'Total do Período' ?></div>
                <div class="kpi-valor" style="color:var(--bazar-gold-dark);">R$ <?= number_format($totais['total'], 2, ',', '.') ?></div>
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
                        <tr><td colspan="7" class="text-center text-muted py-4"><?= $caixa_filtro > 0 ? 'Nenhuma venda registrada neste caixa.' : 'Nenhuma venda no período.' ?></td></tr>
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
                                <a href="vendas_detalhes.php?id=<?= $v['id_venda'] ?><?= htmlspecialchars($query_caixa_detalhes, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-info" title="Detalhes">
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

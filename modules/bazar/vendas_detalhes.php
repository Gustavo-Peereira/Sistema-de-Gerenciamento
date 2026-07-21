<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_vendas');

$caixa_contexto = isset($_GET['caixa_id']) ? max(0, (int) $_GET['caixa_id']) : 0;

$id = (int) ($_GET['id'] ?? 0);
$url_lista_vendas = $caixa_contexto > 0
    ? ('vendas.php?caixa_id=' . $caixa_contexto)
    : 'vendas.php';

if ($id <= 0) {
    header('Location: ' . $url_lista_vendas);
    exit;
}

$stmt = $pdo->prepare(
    'SELECT v.*, COALESCE(v.comprador_opcional, \'—\') AS nome_pessoa FROM bazar_vendas v WHERE v.id_venda = ?'
);
$stmt->execute([$id]);
$venda = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$venda) {
    header('Location: ' . $url_lista_vendas);
    exit;
}

if ($caixa_contexto > 0 && (int) ($venda['caixa_id'] ?? 0) !== $caixa_contexto) {
    $caixa_contexto = (int) ($venda['caixa_id'] ?? 0);
    $url_lista_vendas = $caixa_contexto > 0
        ? ('vendas.php?caixa_id=' . $caixa_contexto)
        : 'vendas.php';
}

$stmt_itens = $pdo->prepare(
    'SELECT iv.*, pr.nome_produto
     FROM bazar_itens_venda iv
     JOIN bazar_produtos pr ON iv.id_produto = pr.id
     WHERE iv.id_venda = ?'
);
$stmt_itens->execute([$id]);
$itens = $stmt_itens->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:700px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?= htmlspecialchars($url_lista_vendas, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-secondary" title="Voltar à lista">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1 class="h3 mb-0" style="color:var(--bazar-dark);">Venda #<?= (int) $venda['id_venda'] ?></h1>
        <?php if (!empty($venda['estornada'])): ?>
        <span class="badge bg-danger ms-auto">ESTORNADA</span>
        <?php endif; ?>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header bazar-panel-header">Informações da Venda</div>
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-6"><strong>Data/Hora:</strong> <?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></div>
                <div class="col-md-6"><strong>Cliente / obs.:</strong> <?= htmlspecialchars($venda['nome_pessoa']) ?></div>
                <div class="col-md-6"><strong>Tipo de pagamento:</strong> <?= htmlspecialchars($venda['Tipo_venda'] ?? '-') ?></div>
                <div class="col-md-6"><strong>Atendente:</strong> <?= htmlspecialchars($venda['Atendente'] ?? '-') ?></div>
                <?php if (!empty($venda['caixa_id'])): ?>
                <div class="col-md-6"><strong>Caixa:</strong> #<?= (int) $venda['caixa_id'] ?></div>
                <?php endif; ?>
                <?php
                $troco = (float) ($venda['troco_dado'] ?? 0);
                if ($troco > 0 && strtolower(trim((string) ($venda['Tipo_venda'] ?? ''))) === 'dinheiro'):
                ?>
                <div class="col-md-6"><strong>Troco dado:</strong> R$ <?= number_format($troco, 2, ',', '.') ?></div>
                <?php endif; ?>
                <div class="col-12">
                    <strong class="text-success" style="font-size:1.3rem;">
                        Total: R$ <?= number_format((float) $venda['valor_total'], 2, ',', '.') ?>
                    </strong>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header fw-bold bazar-panel-header">Itens da Venda</div>
        <div class="card-body p-0">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th class="text-center">Qtd</th>
                        <th class="text-end">Unit.</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($itens)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">Nenhum item registrado.</td></tr>
                <?php else: ?>
                <?php foreach ($itens as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['nome_produto']) ?></td>
                    <td class="text-center"><?= (int) $item['quantidade'] ?></td>
                    <td class="text-end">R$ <?= number_format((float) $item['valor_unitario'], 2, ',', '.') ?></td>
                    <td class="text-end fw-bold">R$ <?= number_format((int) $item['quantidade'] * (float) $item['valor_unitario'], 2, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-active">
                        <td colspan="3" class="text-end fw-bold">Total:</td>
                        <td class="text-end fw-bold">R$ <?= number_format((float) $venda['valor_total'], 2, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <?php if (empty($venda['estornada']) && temPermissao('estornar_vendas')): ?>
    <div class="mt-3">
        <button type="button" class="btn btn-danger" onclick="estornar()">
            <i class="bi bi-arrow-counterclockwise"></i> Estornar venda
        </button>
    </div>
    <?php endif; ?>
</div>

<script>
function estornar() {
    if (!confirm('Estornar esta venda? Esta ação não pode ser desfeita.')) return;
    fetch('api/estornar_venda.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ id_venda: <?= (int) $id ?> })
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.success) {
            window.location.href = <?= json_encode($url_lista_vendas) ?>;
        } else {
            alert('Erro: ' + (data.message || 'Não foi possível estornar.'));
        }
    })
    .catch(function () {
        alert('Erro de comunicação com o servidor.');
    });
}
</script>

<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_vendas');

$caixa_contexto = intval($_GET['caixa_id'] ?? 0);

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: vendas.php' . ($caixa_contexto > 0 ? '?caixa_id=' . $caixa_contexto : ''));
    exit;
}

$stmt = $pdo->prepare("SELECT v.*, p.nome as nome_pessoa FROM loja_vendas v JOIN loja_pessoas p ON v.id_pessoa = p.id_pessoa WHERE v.id_venda = ?");
$stmt->execute([$id]);
$venda = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$venda) {
    header('Location: vendas.php' . ($caixa_contexto > 0 ? '?caixa_id=' . $caixa_contexto : ''));
    exit;
}

if ($caixa_contexto > 0 && (int) ($venda['caixa_id'] ?? 0) !== $caixa_contexto) {
    $caixa_contexto = (int) ($venda['caixa_id'] ?? 0);
}

$url_voltar_vendas = 'vendas.php' . ($caixa_contexto > 0 ? '?caixa_id=' . $caixa_contexto : '');

$stmt_itens = $pdo->prepare("SELECT iv.*, pr.nome_produto FROM loja_itens_venda iv JOIN loja_produtos pr ON iv.id_produto = pr.id WHERE iv.id_venda = ?");
$stmt_itens->execute([$id]);
$itens = $stmt_itens->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:700px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?= htmlspecialchars($url_voltar_vendas) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--loja-dark);">Venda #<?= $venda['id_venda'] ?></h1>
        <?php if ($venda['estornada']): ?>
        <span class="badge bg-danger ms-auto">ESTORNADA</span>
        <?php endif; ?>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header" style="background:var(--loja-dark);color:var(--loja-gold);">Informações da Venda</div>
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-6"><strong>Data/Hora:</strong> <?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></div>
                <div class="col-md-6"><strong>Cliente:</strong> <?= htmlspecialchars($venda['nome_pessoa']) ?></div>
                <div class="col-md-6"><strong>Tipo de Pagamento:</strong> <?= htmlspecialchars($venda['Tipo_venda'] ?? '-') ?></div>
                <div class="col-md-6"><strong>Atendente:</strong> <?= htmlspecialchars($venda['Atendente'] ?? '-') ?></div>
                <div class="col-12"><strong class="text-success" style="font-size:1.3rem;">Total: R$ <?= number_format($venda['valor_total'], 2, ',', '.') ?></strong></div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header fw-bold" style="background:var(--loja-dark);color:var(--loja-gold);">Itens da Venda</div>
        <div class="card-body p-0">
            <table class="table mb-0">
                <thead><tr><th>Produto</th><th class="text-center">Qtd</th><th class="text-end">Unit.</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php foreach ($itens as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['nome_produto']) ?></td>
                    <td class="text-center"><?= $item['quantidade'] ?></td>
                    <td class="text-end">R$ <?= number_format($item['valor_unitario'], 2, ',', '.') ?></td>
                    <td class="text-end fw-bold">R$ <?= number_format($item['quantidade'] * $item['valor_unitario'], 2, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-active">
                        <td colspan="3" class="text-end fw-bold">Total:</td>
                        <td class="text-end fw-bold">R$ <?= number_format($venda['valor_total'], 2, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <?php if (!$venda['estornada'] && temPermissao('estornar_vendas')): ?>
    <div class="mt-3">
        <button class="btn btn-danger" onclick="estornar()">
            <i class="bi bi-arrow-counterclockwise"></i> Estornar Venda
        </button>
    </div>
    <?php endif; ?>
</div>

<script>
function estornar() {
    if (!confirm('Estornar esta venda? Esta ação não pode ser desfeita.')) return;
    fetch('api/estornar_venda.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id_venda: <?= $id ?>})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) location.reload();
        else alert('Erro: ' + data.message);
    });
}
</script>

<?php include 'includes/footer.php'; ?>

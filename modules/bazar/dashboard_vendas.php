<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('visualizar_dashboard');

$stmt_cats = $pdo->query("SELECT id, nome FROM bazar_categorias ORDER BY nome");
$categorias = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<style>
.filtro-card { background:#fff; border-radius:16px; padding:1.5rem; margin-bottom:1.5rem; box-shadow:0 4px 12px rgba(27,42,74,0.08); }
.kpi-dash { background:#fff; border-radius:14px; padding:1.2rem 1.5rem; border-left:4px solid var(--bazar-gold); box-shadow:0 2px 8px rgba(27,42,74,0.07); }
.kpi-dash .val { font-size:1.8rem; font-weight:700; color:var(--bazar-dark); }
.kpi-dash .lbl { font-size:0.78rem; color:#666; text-transform:uppercase; letter-spacing:.7px; font-weight:600; }
.prod-row { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid var(--bazar-cream-dark); }
.prod-row:last-child { border-bottom:none; }
</style>

<div class="container-fluid py-4">
    <div class="page-hero mb-4">
        <h1><i class="bi bi-graph-up me-2"></i> Dashboard de Vendas</h1>
        <p>Análise detalhada do desempenho de vendas</p>
    </div>

    <!-- Filtros -->
    <div class="filtro-card">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Data Inicial</label>
                <input type="date" id="dataInicial" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Data Final</label>
                <input type="date" id="dataFinal" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Categoria</label>
                <select id="filtroCategoria" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button onclick="carregarDados()" class="btn btn-bazar-primary w-100"><i class="bi bi-search"></i> Carregar</button>
            </div>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4" id="kpisArea">
        <div class="col-12 text-center text-muted py-4">Selecione um período e clique em Carregar.</div>
    </div>

    <!-- Tabela de produtos -->
    <div class="card shadow-sm" id="produtosCard" style="display:none;">
        <div class="card-header fw-bold bazar-panel-header">
            <i class="bi bi-trophy"></i> Produtos Mais Vendidos
        </div>
        <div class="card-body" id="produtosArea"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', carregarDados);

function carregarDados() {
    const payload = {
        data_inicial: document.getElementById('dataInicial').value,
        data_final:   document.getElementById('dataFinal').value,
        categoria:    document.getElementById('filtroCategoria').value
    };

    document.getElementById('kpisArea').innerHTML = '<div class="col-12 text-center py-4"><div class="spinner-border text-primary"></div></div>';

    fetch('ajax/get_dashboard_data.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) { document.getElementById('kpisArea').innerHTML = `<div class="col-12"><div class="alert alert-danger">${data.message}</div></div>`; return; }

        const r = data.resumo;
        const fmt = v => 'R$ ' + parseFloat(v||0).toFixed(2).replace('.',',');

        document.getElementById('kpisArea').innerHTML = `
            <div class="col-6 col-md-3"><div class="kpi-dash"><div class="lbl">Receita</div><div class="val">${fmt(r.total_vendas)}</div></div></div>
            <div class="col-6 col-md-3"><div class="kpi-dash"><div class="lbl">Itens Vendidos</div><div class="val">${r.quantidade_vendida||0}</div></div></div>
            <div class="col-6 col-md-3"><div class="kpi-dash"><div class="lbl">Produtos</div><div class="val">${r.produtos_diferentes||0}</div></div></div>
            <div class="col-6 col-md-3"><div class="kpi-dash"><div class="lbl">Ticket Médio</div><div class="val">${fmt(r.ticket_medio)}</div></div></div>
        `;

        if (data.produtos && data.produtos.length) {
            let html = '';
            data.produtos.forEach((p, i) => {
                html += `<div class="prod-row">
                    <div>
                        <span class="badge bg-secondary me-1">${i+1}</span>
                        <strong>${p.nome_produto}</strong>
                        <small class="text-muted ms-1">(${p.categoria||'Sem cat.'})</small>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold" style="color:var(--bazar-gold-dark);">${fmt(p.valor_vendido)}</div>
                        <small class="text-muted">${p.quantidade_vendida} un.</small>
                    </div>
                </div>`;
            });
            document.getElementById('produtosArea').innerHTML = html;
            document.getElementById('produtosCard').style.display = 'block';
        } else {
            document.getElementById('produtosCard').style.display = 'none';
        }
    })
    .catch(err => {
        document.getElementById('kpisArea').innerHTML = `<div class="col-12"><div class="alert alert-danger">Erro: ${err.message}</div></div>`;
    });
}
</script>

<?php include 'includes/footer.php'; ?>

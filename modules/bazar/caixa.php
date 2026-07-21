<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('visualizar_caixa');

$stmt = $pdo->query("SELECT * FROM vw_bazar_caixas_resumo WHERE status = 'aberto' ORDER BY data_abertura DESC LIMIT 1");
$caixaAberto = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->query("SELECT * FROM vw_bazar_caixas_resumo ORDER BY data_abertura DESC LIMIT 30");
$historicoCaixas = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<style>
    .caixa-status-card { border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); margin-bottom: 30px; }
    .status-badge { font-size: 1.1rem; padding: 8px 18px; border-radius: 50px; }
    .valor-destaque { font-size: 2.2rem; font-weight: 700; color: var(--bazar-gold-dark); }
    .kpi-card { background: #fff; border-radius: 12px; padding: 18px; border-left: 4px solid var(--bazar-gold); box-shadow: 0 2px 8px rgba(0,0,0,0.07); transition: transform 0.2s; }
    .kpi-card:hover { transform: translateY(-4px); }
    .kpi-valor { font-size: 1.7rem; font-weight: 700; color: #333; }
    .kpi-label { font-size: 0.82rem; color: #666; text-transform: uppercase; letter-spacing: 1px; }
    .btn-caixa { padding: 12px 28px; font-size: 1rem; font-weight: 600; border-radius: 50px; transition: all 0.3s; }
    .btn-caixa:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.18); }
</style>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h1 class="h2 mb-1" style="color:var(--bazar-dark);">
                <i class="bi bi-cash-stack" style="color:var(--bazar-gold);"></i> Gerenciamento de Caixa
            </h1>
            <p class="text-muted mb-0 small">Turno em aberto, fechamento e histórico de caixas</p>
        </div>
        <a href="#historico-caixas" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-clock-history"></i> Ver histórico
        </a>
    </div>

    <?php if ($caixaAberto): ?>
    <div class="card caixa-status-card border-success">
        <div class="card-header bg-success text-white">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="bi bi-cash-stack me-2"></i>Caixa aberto</h4>
                <span class="status-badge bg-white text-success"><i class="bi bi-circle-fill" style="font-size:0.8rem;"></i> Ativo</span>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <p class="mb-2"><strong><i class="bi bi-calendar"></i> Abertura:</strong>
                        <?= date('d/m/Y H:i', strtotime($caixaAberto['data_abertura'])) ?></p>
                    <p class="mb-2"><strong><i class="bi bi-person"></i> Aberto por:</strong>
                        <?= htmlspecialchars($caixaAberto['usuario_abertura_nome']) ?></p>
                    <p class="mb-0"><strong><i class="bi bi-clock"></i> Tempo aberto:</strong>
                        <?= floor($caixaAberto['horas_abertas']) ?>h <?= (int)(($caixaAberto['horas_abertas'] % 1) * 60) ?>min</p>
                </div>
                <div class="col-md-6 text-end">
                    <div class="row">
                        <div class="col-6">
                            <small class="text-muted d-block">Troco Inicial</small>
                            <div class="h4 text-primary mb-0">R$ <?= number_format($caixaAberto['valor_troco_inicial'], 2, ',', '.') ?></div>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Trocos Dados</small>
                            <div class="h4 text-warning mb-0">R$ <?= number_format($caixaAberto['total_trocos_dados'], 2, ',', '.') ?></div>
                        </div>
                    </div>
                    <hr>
                    <small class="text-muted d-block">Troco Disponível</small>
                    <div class="valor-destaque">R$ <?= number_format($caixaAberto['troco_atual'], 2, ',', '.') ?></div>
                </div>
            </div>

            <!-- KPIs -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="kpi-card">
                        <div class="kpi-label"><i class="bi bi-cart-fill"></i> Total de Vendas</div>
                        <div class="kpi-valor"><?= $caixaAberto['total_vendas'] ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="kpi-card" style="border-left-color:#28a745;">
                        <div class="kpi-label"><i class="bi bi-cash-stack"></i> Dinheiro</div>
                        <div class="kpi-valor text-success">R$ <?= number_format($caixaAberto['total_dinheiro'], 2, ',', '.') ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="kpi-card" style="border-left-color:#17a2b8;">
                        <div class="kpi-label"><i class="bi bi-credit-card"></i> Crédito</div>
                        <div class="kpi-valor text-info">R$ <?= number_format($caixaAberto['total_credito'], 2, ',', '.') ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="kpi-card" style="border-left-color:#6f42c1;">
                        <div class="kpi-label"><i class="bi bi-phone"></i> Pix</div>
                        <div class="kpi-valor text-purple">R$ <?= number_format($caixaAberto['total_pix'], 2, ',', '.') ?></div>
                    </div>
                </div>
            </div>

            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1"><i class="bi bi-calculator"></i> Total Geral</h5>
                    <h3 class="mb-0 text-primary">R$ <?= number_format($caixaAberto['total_geral'], 2, ',', '.') ?></h3>
                </div>
                <?php if (temPermissao('fechar_caixa')): ?>
                <button class="btn btn-danger btn-caixa" onclick="abrirModalFecharCaixa()">
                    <i class="bi bi-lock-fill"></i> Fechar Caixa
                </button>
                <?php endif; ?>
            </div>

            <?php if ($caixaAberto['observacao_abertura']): ?>
            <div class="alert alert-secondary">
                <strong><i class="bi bi-chat-left-text"></i> Observação da Abertura:</strong><br>
                <?= nl2br(htmlspecialchars($caixaAberto['observacao_abertura'])) ?>
            </div>
            <?php endif; ?>

            <h5 class="mt-4 mb-3"><i class="bi bi-list-ul"></i> Vendas Realizadas</h5>
            <div id="vendasCaixa"></div>
        </div>
    </div>
    <?php else: ?>
    <div class="card caixa-status-card border-warning">
        <div class="card-header bg-warning text-dark">
            <h4 class="mb-0"><i class="bi bi-exclamation-triangle-fill"></i> Nenhum Caixa Aberto</h4>
        </div>
        <div class="card-body text-center py-5">
            <i class="bi bi-cash-stack" style="font-size:4rem; color:#ffc107;"></i>
            <h4 class="mt-3 mb-4">Não há caixa aberto no momento</h4>
            <p class="text-muted mb-4">Abra um caixa para realizar vendas</p>
            <?php if (temPermissao('abrir_caixa')): ?>
            <button class="btn btn-success btn-caixa" onclick="abrirModalAbrirCaixa()">
                <i class="bi bi-unlock-fill"></i> Abrir Novo Caixa
            </button>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Histórico de caixas (abertos e fechados) -->
    <div class="card mt-4" id="historico-caixas">
        <div class="card-header d-flex justify-content-between align-items-center bazar-panel-header">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Histórico de Caixas</h5>
            <span class="small text-muted">Últimos 30 turnos</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bazar-thead">
                        <tr>
                            <th>#</th>
                            <th>Status</th>
                            <th>Abertura</th>
                            <th>Fechamento</th>
                            <th>Operador</th>
                            <th>Dinheiro</th>
                            <th>Crédito</th>
                            <th>Débito</th>
                            <th>Pix</th>
                            <th>Cortesia</th>
                            <th class="text-end">Total</th>
                            <?php if (temPermissao('gerenciar_vendas')): ?>
                            <th class="text-center" style="width:1%">Ações</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($historicoCaixas)): ?>
                        <tr><td colspan="<?= temPermissao('gerenciar_vendas') ? '12' : '11' ?>" class="text-center text-muted py-4">Nenhum caixa encontrado.</td></tr>
                    <?php else: ?>
                    <?php foreach ($historicoCaixas as $cx): ?>
                        <?php $hrefVendas = 'vendas.php?caixa_id=' . (int)$cx['id']; ?>
                        <tr class="<?= ($caixaAberto && (int)$caixaAberto['id'] === (int)$cx['id']) ? 'table-success' : '' ?>">
                            <td><?= (int)$cx['id'] ?></td>
                            <td>
                                <?php if ($cx['status'] === 'aberto'): ?>
                                    <span class="badge bg-success">Aberto</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Fechado</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($cx['data_abertura'])) ?></td>
                            <td><?= $cx['data_fechamento'] ? date('d/m/Y H:i', strtotime($cx['data_fechamento'])) : '—' ?></td>
                            <td><?= htmlspecialchars($cx['usuario_abertura_nome']) ?></td>
                            <td class="text-success">R$ <?= number_format($cx['total_dinheiro'], 2, ',', '.') ?></td>
                            <td class="text-info">R$ <?= number_format($cx['total_credito'], 2, ',', '.') ?></td>
                            <td class="text-warning">R$ <?= number_format($cx['total_debito'], 2, ',', '.') ?></td>
                            <td class="text-primary">R$ <?= number_format($cx['total_pix'], 2, ',', '.') ?></td>
                            <td class="text-muted">R$ <?= number_format($cx['total_cortesia'], 2, ',', '.') ?></td>
                            <td class="text-end fw-bold">R$ <?= number_format($cx['total_geral'], 2, ',', '.') ?></td>
                            <?php if (temPermissao('gerenciar_vendas')): ?>
                            <td class="text-center">
                                <a href="<?= htmlspecialchars($hrefVendas, ENT_QUOTES, 'UTF-8') ?>"
                                   class="btn btn-sm btn-outline-primary"
                                   title="Ver vendas deste caixa">
                                    <i class="bi bi-eye"></i> Ver
                                </a>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Abrir Caixa -->
<div class="modal fade" id="modalAbrirCaixa" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="bi bi-unlock-fill"></i> Abrir Novo Caixa</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Valor de Troco Inicial (R$)</label>
                    <input type="text" id="valorTrocoInicial" class="form-control form-control-lg" placeholder="0,00">
                    <small class="text-muted">Dinheiro em caixa para dar troco</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Observação (opcional)</label>
                    <textarea id="observacaoAbertura" class="form-control" rows="2" placeholder="Observações sobre a abertura..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" onclick="confirmarAbrirCaixa()">
                    <i class="bi bi-unlock-fill"></i> Abrir Caixa
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Fechar Caixa -->
<div class="modal fade" id="modalFecharCaixa" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-lock-fill"></i> Fechar Caixa</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Esta ação não pode ser desfeita.</div>
                <div class="row g-3 mb-3">
                    <div class="col-6"><div class="card text-center p-3"><small class="text-muted">Dinheiro</small><div class="h5 mb-0 text-success" id="resumoDinheiro">0,00</div></div></div>
                    <div class="col-6"><div class="card text-center p-3"><small class="text-muted">Crédito</small><div class="h5 mb-0 text-info" id="resumoCredito">0,00</div></div></div>
                    <div class="col-6"><div class="card text-center p-3"><small class="text-muted">Débito</small><div class="h5 mb-0 text-warning" id="resumoDebito">0,00</div></div></div>
                    <div class="col-6"><div class="card text-center p-3"><small class="text-muted">Pix</small><div class="h5 mb-0 text-primary" id="resumoPix">0,00</div></div></div>
                </div>
                <div class="card bg-primary text-white text-center p-3 mb-3">
                    <small>Total Geral</small>
                    <div class="h3 mb-0" id="resumoTotal">0,00</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Observação do Fechamento (opcional)</label>
                    <textarea id="observacaoFechamento" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" onclick="confirmarFecharCaixa()">
                    <i class="bi bi-lock-fill"></i> Fechar Caixa
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash === '#historico-caixas' || new URLSearchParams(window.location.search).get('historico') === '1') {
        const hist = document.getElementById('historico-caixas');
        if (hist) {
            setTimeout(function () { hist.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 150);
        }
    }

    // Máscara para valor
    const inputTroco = document.getElementById('valorTrocoInicial');
    if (inputTroco) {
        inputTroco.addEventListener('input', function(e) {
            let v = e.target.value.replace(/\D/g, '');
            if (v.length > 0) {
                v = (parseInt(v) / 100).toFixed(2).replace('.', ',');
                e.target.value = v;
            } else {
                e.target.value = '';
            }
        });
    }

    <?php if ($caixaAberto): ?>
    carregarVendasCaixa();
    setInterval(carregarVendasCaixa, 30000);
    <?php endif; ?>
});

function abrirModalAbrirCaixa() {
    document.getElementById('valorTrocoInicial').value = '';
    document.getElementById('observacaoAbertura').value = '';
    new bootstrap.Modal(document.getElementById('modalAbrirCaixa')).show();
}

function confirmarAbrirCaixa() {
    const valorStr = document.getElementById('valorTrocoInicial').value.replace(',', '.');
    const valor = parseFloat(valorStr);
    const observacao = document.getElementById('observacaoAbertura').value;

    if (isNaN(valor) || valor < 0) { alert('Informe um valor válido'); return; }

    fetch('api/caixa_abrir.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({valor_troco_inicial: valor, observacao: observacao})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) { alert('Caixa aberto com sucesso!'); location.reload(); }
        else { alert('Erro: ' + data.message); }
    });
}

function abrirModalFecharCaixa() {
    <?php if ($caixaAberto): ?>
    document.getElementById('resumoDinheiro').textContent = '<?= number_format($caixaAberto['total_dinheiro'] ?? 0, 2, ',', '.') ?>';
    document.getElementById('resumoCredito').textContent  = '<?= number_format($caixaAberto['total_credito'] ?? 0, 2, ',', '.') ?>';
    document.getElementById('resumoDebito').textContent   = '<?= number_format($caixaAberto['total_debito'] ?? 0, 2, ',', '.') ?>';
    document.getElementById('resumoPix').textContent      = '<?= number_format($caixaAberto['total_pix'] ?? 0, 2, ',', '.') ?>';
    document.getElementById('resumoTotal').textContent    = 'R$ <?= number_format($caixaAberto['total_geral'] ?? 0, 2, ',', '.') ?>';
    <?php endif; ?>
    document.getElementById('observacaoFechamento').value = '';
    new bootstrap.Modal(document.getElementById('modalFecharCaixa')).show();
}

function confirmarFecharCaixa() {
    const observacao = document.getElementById('observacaoFechamento').value;
    if (!confirm('Tem certeza que deseja fechar o caixa? Esta ação não pode ser desfeita.')) return;

    fetch('api/caixa_fechar.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({observacao: observacao})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) { alert('Caixa fechado com sucesso!'); location.reload(); }
        else { alert('Erro: ' + data.message); }
    });
}

function carregarVendasCaixa() {
    <?php if ($caixaAberto): ?>
    fetch('api/caixa_vendas.php?caixa_id=<?= $caixaAberto['id'] ?>')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.vendas) {
                const container = document.getElementById('vendasCaixa');
                if (!container) return;
                if (data.vendas.length === 0) {
                    container.innerHTML = '<p class="text-muted text-center">Nenhuma venda realizada ainda.</p>';
                    return;
                }
                let html = '<div class="table-responsive"><table class="table table-sm table-hover"><thead class="bazar-thead"><tr><th>#</th><th>Hora</th><th>Atendente</th><th>Tipo</th><th>Valor</th></tr></thead><tbody>';
                data.vendas.forEach(v => {
                    const hora = new Date(v.data_venda).toLocaleTimeString('pt-BR', {hour:'2-digit',minute:'2-digit'});
                    html += `<tr><td>#${v.id_venda}</td><td>${hora}</td><td>${v.Atendente||'-'}</td><td>${v.Tipo_venda||'-'}</td><td>R$ ${parseFloat(v.valor_total).toFixed(2).replace('.',',')}</td></tr>`;
                });
                html += '</tbody></table></div>';
                container.innerHTML = html;
            }
        });
    <?php endif; ?>
}
</script>

<?php include 'includes/footer.php'; ?>

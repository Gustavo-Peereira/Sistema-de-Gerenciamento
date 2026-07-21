<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('visualizar_caixa');

$stmt = $pdo->query("SELECT * FROM vw_loja_caixas_resumo WHERE status = 'aberto' ORDER BY data_abertura DESC LIMIT 1");
$caixaAberto = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->query("SELECT * FROM vw_loja_caixas_resumo ORDER BY data_abertura DESC LIMIT 30");
$caixasHistorico = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>


<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-cash-stack" style="color:var(--loja-gold);"></i> Gerenciamento de Caixa
        </h1>
    </div>

    <?php if ($caixaAberto): ?>
    <div class="card caixa-status-card border-success">
        <div class="card-header bg-success text-white">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="bi bi-cash-stack me-2"></i>Caixa aberto</h4>
                <span class="status-badge bg-white text-success"><i class="bi bi-circle-fill" style="font-size:0.8rem;"></i> Ativo</span>
            </div>
        </div>
        <div class="card-body caixa-dashboard">
            <div class="row g-3 mb-4 caixa-hero-metrics">
                <div class="col-md-5">
                    <div class="caixa-metric-card caixa-metric-card--primary">
                        <span class="caixa-metric-label"><i class="bi bi-calculator"></i> Total geral do turno</span>
                        <span class="caixa-metric-valor">R$ <?= number_format($caixaAberto['total_geral'], 2, ',', '.') ?></span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="caixa-metric-card caixa-metric-card--troco">
                        <span class="caixa-metric-label"><i class="bi bi-cash-coin"></i> Troco disponível</span>
                        <span class="caixa-metric-valor">R$ <?= number_format($caixaAberto['troco_atual'], 2, ',', '.') ?></span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="caixa-metric-card caixa-metric-card--vendas">
                        <span class="caixa-metric-label"><i class="bi bi-cart-check"></i> Vendas realizadas</span>
                        <span class="caixa-metric-valor caixa-metric-valor--count"><?= (int) $caixaAberto['total_vendas'] ?></span>
                    </div>
                </div>
            </div>

            <div class="caixa-meta-bar mb-4">
                <div class="caixa-meta-item">
                    <i class="bi bi-calendar3"></i>
                    <span class="caixa-meta-label">Abertura</span>
                    <strong><?= date('d/m/Y H:i', strtotime($caixaAberto['data_abertura'])) ?></strong>
                </div>
                <div class="caixa-meta-item">
                    <i class="bi bi-person"></i>
                    <span class="caixa-meta-label">Operador</span>
                    <strong><?= htmlspecialchars($caixaAberto['usuario_abertura_nome']) ?></strong>
                </div>
                <div class="caixa-meta-item">
                    <i class="bi bi-clock"></i>
                    <span class="caixa-meta-label">Tempo aberto</span>
                    <strong id="caixaTempoAberto"
                            data-abertura="<?= escapar($caixaAberto['data_abertura']) ?>">
                        <?= loja_formatar_tempo_caixa_aberto($caixaAberto['data_abertura']) ?>
                    </strong>
                </div>
                <div class="caixa-meta-item">
                    <i class="bi bi-wallet2"></i>
                    <span class="caixa-meta-label">Troco inicial</span>
                    <strong>R$ <?= number_format($caixaAberto['valor_troco_inicial'], 2, ',', '.') ?></strong>
                </div>
                <div class="caixa-meta-item">
                    <i class="bi bi-arrow-left-right"></i>
                    <span class="caixa-meta-label">Trocos dados</span>
                    <strong>R$ <?= number_format($caixaAberto['total_trocos_dados'], 2, ',', '.') ?></strong>
                </div>
            </div>

            <h5 class="caixa-section-title"><i class="bi bi-credit-card-2-front"></i> Recebimentos por forma de pagamento</h5>
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-4">
                    <div class="caixa-pay-card" data-accent="green">
                        <div class="caixa-pay-icon"><i class="bi bi-cash-stack"></i></div>
                        <div class="caixa-pay-body">
                            <span class="caixa-pay-label">Dinheiro</span>
                            <span class="caixa-pay-valor">R$ <?= number_format($caixaAberto['total_dinheiro'], 2, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-4">
                    <div class="caixa-pay-card" data-accent="cyan">
                        <div class="caixa-pay-icon"><i class="bi bi-credit-card"></i></div>
                        <div class="caixa-pay-body">
                            <span class="caixa-pay-label">Crédito</span>
                            <span class="caixa-pay-valor">R$ <?= number_format($caixaAberto['total_credito'], 2, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-4">
                    <div class="caixa-pay-card" data-accent="orange">
                        <div class="caixa-pay-icon"><i class="bi bi-credit-card-2-front"></i></div>
                        <div class="caixa-pay-body">
                            <span class="caixa-pay-label">Débito</span>
                            <span class="caixa-pay-valor">R$ <?= number_format((float) ($caixaAberto['total_debito'] ?? 0), 2, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-4">
                    <div class="caixa-pay-card" data-accent="purple">
                        <div class="caixa-pay-icon"><i class="bi bi-phone"></i></div>
                        <div class="caixa-pay-body">
                            <span class="caixa-pay-label">Pix</span>
                            <span class="caixa-pay-valor">R$ <?= number_format($caixaAberto['total_pix'], 2, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-4">
                    <div class="caixa-pay-card" data-accent="gray">
                        <div class="caixa-pay-icon"><i class="bi bi-gift"></i></div>
                        <div class="caixa-pay-body">
                            <span class="caixa-pay-label">Cortesia</span>
                            <span class="caixa-pay-valor">R$ <?= number_format((float) ($caixaAberto['total_cortesia'] ?? 0), 2, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-4">
                    <div class="caixa-pay-card" data-accent="indigo">
                        <div class="caixa-pay-icon"><i class="bi bi-wallet2"></i></div>
                        <div class="caixa-pay-body">
                            <span class="caixa-pay-label">Cartão / saldo</span>
                            <span class="caixa-pay-valor">R$ <?= number_format((float) ($caixaAberto['total_cartao'] ?? 0), 2, ',', '.') ?></span>
                            <small class="caixa-pay-hint">Não é espécie no caixa</small>
                        </div>
                    </div>
                </div>
            </div>

            <h5 class="caixa-section-title"><i class="bi bi-arrow-down-up"></i> Movimentação do caixa</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="caixa-mov-card caixa-mov-card--sangria">
                        <span class="caixa-mov-label"><i class="bi bi-dash-circle"></i> Sangrias</span>
                        <span class="caixa-mov-valor">R$ <?= number_format((float) ($caixaAberto['total_sangrias'] ?? 0), 2, ',', '.') ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="caixa-mov-card caixa-mov-card--suprimento">
                        <span class="caixa-mov-label"><i class="bi bi-plus-circle"></i> Suprimentos</span>
                        <span class="caixa-mov-valor">R$ <?= number_format((float) ($caixaAberto['total_suprimentos'] ?? 0), 2, ',', '.') ?></span>
                    </div>
                </div>
            </div>

            <?php if ((float) ($caixaAberto['total_outros'] ?? 0) > 0.001): ?>
            <div class="alert alert-warning py-2 small mb-3">
                <strong>Outros tipos de pagamento:</strong> R$ <?= number_format((float) $caixaAberto['total_outros'], 2, ',', '.') ?>
                — revise cadastros em <code>Tipo_venda</code> ou dados legados.
            </div>
            <?php endif; ?>

            <div class="caixa-actions-bar">
                <div class="caixa-actions-info">
                    <i class="bi bi-info-circle"></i>
                    <span>Ao <strong>fechar</strong> o caixa, os totais deste turno são <strong>congelados</strong>. Use <strong>sangria</strong> se retirou dinheiro do caixa.</span>
                </div>
                <div class="caixa-actions-buttons">
                    <?php if (temPermissao('gerenciar_caixa')): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="abrirModalMovimento('sangria')">
                        <i class="bi bi-dash-lg"></i> Sangria
                    </button>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="abrirModalMovimento('suprimento')">
                        <i class="bi bi-plus-lg"></i> Suprimento
                    </button>
                    <?php endif; ?>
                    <?php if (temPermissao('fechar_caixa')): ?>
                    <button class="btn btn-danger btn-caixa" onclick="abrirModalFecharCaixa()">
                        <i class="bi bi-lock-fill"></i> Fechar caixa
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($caixaAberto['observacao_abertura']): ?>
            <div class="alert alert-secondary">
                <strong><i class="bi bi-chat-left-text"></i> Observação da Abertura:</strong><br>
                <?= nl2br(htmlspecialchars($caixaAberto['observacao_abertura'])) ?>
            </div>
            <?php endif; ?>

            <h5 class="mt-4 mb-3"><i class="bi bi-list-ul"></i> Vendas Realizadas</h5>
            <div id="vendasCaixa"></div>

            <h5 class="mt-4 mb-3"><i class="bi bi-arrow-left-right"></i> Sangrias e suprimentos</h5>
            <div id="movimentosCaixa"><p class="text-muted small">Carregando...</p></div>
        </div>
    </div>
    <?php else: ?>
    <div class="card caixa-status-card border-warning">
        <div class="card-header bg-warning text-dark">
            <h4 class="mb-0"  style="color:white;"><i class="bi bi-exclamation-triangle-fill"></i> Nenhum Caixa Aberto</h4>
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

    <div class="card mt-4" id="historico-caixas">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"
             style="background:var(--loja-dark);color:var(--loja-gold);">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Histórico de Caixas</h5>
            <small class="text-light opacity-75">Últimos 30 por data de abertura</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead style="background:var(--loja-dark);color:var(--loja-gold);">
                        <tr>
                            <th>#</th>
                            <th>Status</th>
                            <th>Abertura</th>
                            <th>Fechamento</th>
                            <th>Operador</th>
                            <th class="text-end">Total</th>
                            <th class="text-center text-nowrap">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($caixasHistorico)): ?>
                        <tr><td colspan="11" class="text-center text-muted py-4">Nenhum caixa encontrado.</td></tr>
                    <?php else: ?>
                    <?php foreach ($caixasHistorico as $cx): ?>
                        <?php $urlVendasCx = 'vendas.php?caixa_id=' . (int) $cx['id']; ?>
                        <tr>
                            <td><?= (int) $cx['id'] ?></td>
                            <td>
                                <?php if (($cx['status'] ?? '') === 'aberto'): ?>
                                    <span class="badge bg-success">Aberto</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Fechado</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($cx['data_abertura'])) ?></td>
                            <td><?= !empty($cx['data_fechamento']) ? date('d/m/Y H:i', strtotime($cx['data_fechamento'])) : '-' ?></td>
                            <td><?= htmlspecialchars($cx['usuario_abertura_nome'] ?? '') ?></td>
                            <td class="text-end fw-bold">R$ <?= number_format((float) ($cx['total_geral'] ?? 0), 2, ',', '.') ?></td>
                            <td class="text-center">
                                <?php if (temPermissaoParaPaginaLoja('vendas.php')): ?>
                                <a href="<?= htmlspecialchars($urlVendasCx) ?>" class="btn btn-sm btn-outline-primary" title="Ver vendas deste caixa">
                                    <i class="bi bi-card-text"></i> Ver descrição
                                </a>
                                <?php else: ?>
                                <span class="text-muted small">—</span>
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

<!-- Modal Sangria / Suprimento -->
<div class="modal fade" id="modalMovimentoCaixa" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" id="movModalHeader">
                <h5 class="modal-title" id="movModalTitle">Movimento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="movTipo" value="">
                <div class="mb-3">
                    <label class="form-label fw-bold">Valor (R$)</label>
                    <input type="number" id="movValor" class="form-control" min="0.01" step="0.01" placeholder="0,00">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Motivo</label>
                    <textarea id="movMotivo" class="form-control" rows="2" placeholder="Obrigatório"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="confirmarMovimentoCaixa()">Salvar</button>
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
                <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Esta ação não pode ser desfeita. Os totais serão <strong>congelados</strong> neste fechamento.</div>
                <div class="row g-3 mb-3">
                    <div class="col-6 col-md-4"><div class="card text-center p-3"><small class="text-muted">Dinheiro</small><div class="h5 mb-0 text-success" id="resumoDinheiro">0,00</div></div></div>
                    <div class="col-6 col-md-4"><div class="card text-center p-3"><small class="text-muted">Crédito</small><div class="h5 mb-0 text-info" id="resumoCredito">0,00</div></div></div>
                    <div class="col-6 col-md-4"><div class="card text-center p-3"><small class="text-muted">Débito</small><div class="h5 mb-0 text-warning" id="resumoDebito">0,00</div></div></div>
                    <div class="col-6 col-md-4"><div class="card text-center p-3"><small class="text-muted">Pix</small><div class="h5 mb-0 text-primary" id="resumoPix">0,00</div></div></div>
                    <div class="col-6 col-md-4"><div class="card text-center p-3"><small class="text-muted">Cortesia</small><div class="h5 mb-0 text-secondary" id="resumoCortesia">0,00</div></div></div>
                    <div class="col-6 col-md-4"><div class="card text-center p-3"><small class="text-muted">Cartão / saldo</small><div class="h5 mb-0" style="color:#6610f2" id="resumoCartao">0,00</div></div></div>
                    <div class="col-12 col-md-4" id="wrapResumoOutros" style="display:none;"><div class="card text-center p-3 border-warning"><small class="text-muted">Outros</small><div class="h5 mb-0 text-warning" id="resumoOutros">0,00</div></div></div>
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
function formatarTempoAbertoCaixa(dataAbertura) {
    if (!dataAbertura) return '—';
    var inicio = new Date(String(dataAbertura).replace(' ', 'T'));
    if (isNaN(inicio.getTime())) return '—';
    var diffMs = Date.now() - inicio.getTime();
    if (diffMs < 0) return '—';
    var totalMin = Math.floor(diffMs / 60000);
    var horas = Math.floor(totalMin / 60);
    var minutos = totalMin % 60;
    if (horas > 0) return horas + 'h ' + minutos + 'min';
    return minutos + 'min';
}

function atualizarTempoAbertoCaixa() {
    var el = document.getElementById('caixaTempoAberto');
    if (!el || !el.dataset.abertura) return;
    el.textContent = formatarTempoAbertoCaixa(el.dataset.abertura);
}

document.addEventListener('DOMContentLoaded', function() {
    atualizarTempoAbertoCaixa();
    setInterval(atualizarTempoAbertoCaixa, 60000);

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
    carregarMovimentosCaixa();
    setInterval(function() { carregarVendasCaixa(); carregarMovimentosCaixa(); }, 30000);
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
    document.getElementById('resumoCortesia').textContent = '<?= number_format($caixaAberto['total_cortesia'] ?? 0, 2, ',', '.') ?>';
    document.getElementById('resumoCartao').textContent  = '<?= number_format($caixaAberto['total_cartao'] ?? 0, 2, ',', '.') ?>';
    var outrosFech = <?= json_encode((float) ($caixaAberto['total_outros'] ?? 0)) ?>;
    document.getElementById('resumoOutros').textContent = outrosFech.toFixed(2).replace('.', ',');
    document.getElementById('wrapResumoOutros').style.display = outrosFech > 0.001 ? 'block' : 'none';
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

function carregarMovimentosCaixa() {
    <?php if ($caixaAberto): ?>
    fetch('api/caixa_movimentos_listar.php?caixa_id=<?= $caixaAberto['id'] ?>')
        .then(r => r.json())
        .then(data => {
            const el = document.getElementById('movimentosCaixa');
            if (!el) return;
            if (!data.success || !data.movimentos || data.movimentos.length === 0) {
                el.innerHTML = '<p class="text-muted small">Nenhuma sangria ou suprimento neste caixa.</p>';
                return;
            }
            let h = '<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Data</th><th>Tipo</th><th>Valor</th><th>Usuário</th><th>Motivo</th></tr></thead><tbody>';
            data.movimentos.forEach(m => {
                const d = m.created_at ? new Date(m.created_at).toLocaleString('pt-BR') : '';
                const tipo = m.tipo === 'sangria' ? '<span class="badge bg-danger">Sangria</span>' : '<span class="badge bg-success">Suprimento</span>';
                const v = parseFloat(m.valor||0).toFixed(2).replace('.',',');
                h += `<tr><td>${d}</td><td>${tipo}</td><td>R$ ${v}</td><td>${m.usuario_nome||'-'}</td><td><small>${(m.motivo||'').replace(/</g,'')}</small></td></tr>`;
            });
            h += '</tbody></table></div>';
            el.innerHTML = h;
        }).catch(() => {
            const el = document.getElementById('movimentosCaixa');
            if (el) el.innerHTML = '<p class="text-warning small">Não foi possível carregar movimentos (migração aplicada?).</p>';
        });
    <?php endif; ?>
}

function abrirModalMovimento(tipo) {
    document.getElementById('movTipo').value = tipo;
    document.getElementById('movValor').value = '';
    document.getElementById('movMotivo').value = '';
    document.getElementById('movModalTitle').textContent = tipo === 'sangria' ? 'Registrar sangria' : 'Registrar suprimento';
    const h = document.getElementById('movModalHeader');
    h.classList.remove('bg-danger', 'bg-success', 'text-white');
    if (tipo === 'sangria') {
        h.classList.add('bg-danger', 'text-white');
    } else {
        h.classList.add('bg-success', 'text-white');
    }
    new bootstrap.Modal(document.getElementById('modalMovimentoCaixa')).show();
}

function confirmarMovimentoCaixa() {
    const tipo = document.getElementById('movTipo').value;
    const valor = parseFloat(document.getElementById('movValor').value);
    const motivo = document.getElementById('movMotivo').value.trim();
    if (!tipo || !valor || valor <= 0) { alert('Informe um valor válido'); return; }
    if (motivo.length < 3) { alert('Informe o motivo'); return; }
    fetch('api/caixa_movimento_registrar.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ tipo, valor, motivo })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalMovimentoCaixa')).hide();
            alert(data.message);
            location.reload();
        } else alert('Erro: ' + data.message);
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
                let html = '<div class="table-responsive"><table class="table table-sm table-hover"><thead style="background:var(--loja-dark);color:var(--loja-gold);"><tr><th>#</th><th>Hora</th><th>Atendente</th><th>Tipo</th><th>Valor</th></tr></thead><tbody>';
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

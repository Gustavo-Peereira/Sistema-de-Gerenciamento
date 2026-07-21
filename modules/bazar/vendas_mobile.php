<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarLogin();

if (!temPermissao('vendas_mobile') && !temPermissao('gerenciar_vendas')) {
    $_SESSION['alerta'] = [
        'tipo' => 'danger',
        'mensagem' => 'Você não tem permissão para usar o PDV.',
    ];
    header('Location: index.php');
    exit;
}

$stmt_caixa = $pdo->query("SELECT id FROM bazar_caixas WHERE status = 'aberto' LIMIT 1");
$caixaAberto = $stmt_caixa->fetch(PDO::FETCH_ASSOC);

$stmt_cats = $pdo->query("SELECT * FROM bazar_categorias ORDER BY ordem, nome");
$categorias = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

$bazar_pdv_layout = true;
$bazar_pdv_page_title = 'Vender';
include 'includes/header_mobile.php';
?>

<?php if (!$caixaAberto): ?>
<div id="pdvCaixaFechadoOverlay"
     class="pdv-caixa-popup-overlay"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pdvCaixaFechadoTitulo"
     onclick="if(event.target===this) fecharPopupCaixaFechado();">
    <div class="pdv-caixa-popup" onclick="event.stopPropagation();">
        <div class="pdv-caixa-popup-icon-wrap">
            <i class="bi bi-cash-stack pdv-caixa-popup-icon-main"></i>
            <span class="pdv-caixa-popup-badge"><i class="bi bi-exclamation-lg"></i></span>
        </div>
        <h2 id="pdvCaixaFechadoTitulo" class="pdv-caixa-popup-title">Caixa fechado</h2>
        <p class="pdv-caixa-popup-text">Não é possível finalizar vendas enquanto não houver um caixa aberto.</p>
        <div class="pdv-caixa-popup-actions">
            <a href="caixa.php" class="pdv-caixa-popup-btn pdv-caixa-popup-btn-primary">
                <i class="bi bi-unlock me-1"></i> Abrir caixa
            </a>
            <button type="button" class="pdv-caixa-popup-btn pdv-caixa-popup-btn-secondary" onclick="fecharPopupCaixaFechado();">
                Continuar
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="pdv-layout pdv-layout--v2">
    <div class="pdv-v2-scroll">
        <div class="pdv-cat-header-v2">
            <div class="pdv-cat-pill-v2" id="pdvCatPill">
                <i class="bi bi-grid-fill" id="catHeaderIcon"></i>
                <span id="catHeaderNome">Todos</span>
                <span class="pdv-cat-count-v2" id="catHeaderCount">0 produtos</span>
            </div>
            <button type="button" class="pdv-btn-limpar-v2" onclick="limparCarrinho()" title="Limpar pedido">
                <i class="bi bi-trash3"></i>
            </button>
        </div>

        <div class="pdv-cat-tabs pdv-cat-tabs--v2">
            <div class="pdv-cat-tab active" data-cat-nome="Todos" data-cat-icone="grid"
                 onclick="filtrarCategoria(0, this)">Todos</div>
            <?php foreach ($categorias as $cat):
                $iconeCat = normalizarIcone($cat['icone'] ?? 'tag');
            ?>
            <div class="pdv-cat-tab"
                 data-cat-nome="<?= htmlspecialchars($cat['nome'], ENT_QUOTES) ?>"
                 data-cat-icone="<?= htmlspecialchars($iconeCat, ENT_QUOTES) ?>"
                 onclick="filtrarCategoria(<?= (int) $cat['id'] ?>, this)">
                <?= htmlspecialchars($cat['nome']) ?>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="pdv-products-scroll" id="produtosGrid">
            <p class="pdv-v2-loading">Carregando produtos…</p>
        </div>
    </div>

    <div class="pdv-v2-checkout">
        <div class="pdv-v2-total-row">
            <span class="pdv-v2-total-label">Total do pedido</span>
            <span id="totalDisplay" class="pdv-v2-total-valor">R$ 0,00</span>
        </div>

        <div class="pdv-pagamento-card-v2">
            <div class="pdv-pagamento-title-v2">
                <i class="bi bi-wallet2"></i> Como deseja pagar?
            </div>
            <div class="pdv-pagamento-row-v2">
                <div class="pdv-payment-grid-v2">
                    <button type="button" class="pdv-payment-tile-v2" data-tipo="dinheiro" onclick="selecionarPagamento('dinheiro', this)">
                        <i class="bi bi-cash-stack"></i>
                        <span>Dinheiro</span>
                    </button>
                    <button type="button" class="pdv-payment-tile-v2" data-tipo="credito" onclick="selecionarPagamento('credito', this)">
                        <i class="bi bi-credit-card"></i>
                        <span>Crédito</span>
                    </button>
                    <button type="button" class="pdv-payment-tile-v2" data-tipo="debito" onclick="selecionarPagamento('debito', this)">
                        <i class="bi bi-credit-card-2-front"></i>
                        <span>Débito</span>
                    </button>
                    <button type="button" class="pdv-payment-tile-v2" data-tipo="pix" onclick="selecionarPagamento('pix', this)">
                        <i class="bi bi-qr-code"></i>
                        <span>Pix</span>
                    </button>
                    <button type="button" class="pdv-payment-tile-v2" data-tipo="cortesia" onclick="selecionarPagamento('cortesia', this)">
                        <i class="bi bi-gift"></i>
                        <span>Cortesia</span>
                    </button>
                </div>
                <button type="button"
                        class="pdv-btn-finalizar-v2 pdv-btn-finalizar-v2--inline<?= !$caixaAberto ? ' pdv-btn-finalizar-v2--blocked' : '' ?>"
                        onclick="confirmarPagamento()"
                        id="btnFinalizar"
                        disabled
                        <?= !$caixaAberto ? 'title="Caixa fechado — abra o caixa para vender"' : '' ?>>
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Concluir</span>
                </button>
            </div>
            <div class="pdv-troco-area pdv-troco-area--v2" id="trocoArea">
                <div class="pdv-troco-inner-v2">
                    <div class="pdv-troco-field">
                        <label class="form-label small mb-1" for="valorRecebido">Valor recebido (R$)</label>
                        <input type="text" id="valorRecebido" class="form-control form-control-sm" placeholder="0,00"
                               inputmode="decimal" autocomplete="off" oninput="calcularTroco()">
                    </div>
                    <div class="pdv-troco-resumo" id="trocoResumo">
                        <span class="pdv-troco-resumo-label">Troco</span>
                        <span class="pdv-troco-resumo-valor" id="trocoInfo">R$ 0,00</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let carrinho = [];
let produtosTodos = [];
let listaAtual = [];
let tipoPagamentoSelecionado = null;

<?php
$defaultPessoa = null;
try {
    $stmt_default = $pdo->prepare("SELECT id_pessoa FROM bazar_pessoas ORDER BY id_pessoa ASC LIMIT 1");
    $stmt_default->execute();
    $defaultPessoa = $stmt_default->fetchColumn();
} catch (Exception $e) {}
?>
const PESSOA_DEFAULT_ID = <?= $defaultPessoa ?? 1 ?>;
const CAIXA_ABERTO = <?= $caixaAberto ? 'true' : 'false' ?>;

function fecharPopupCaixaFechado() {
    var ov = document.getElementById('pdvCaixaFechadoOverlay');
    if (!ov) return;
    ov.style.display = 'none';
    document.body.style.overflow = '';
}

document.addEventListener('DOMContentLoaded', function() {
    carregarProdutos();
});

function carregarProdutos() {
    fetch('api/produtos_listar.php?ativo=1', { credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                produtosTodos = data.produtos;
                listaAtual = produtosTodos.slice();
                var tabAtiva = document.querySelector('.pdv-cat-tab.active');
                if (tabAtiva) atualizarCabecalhoCategoria(tabAtiva);
                renderizarProdutos(listaAtual);
            }
        })
        .catch(function() {
            var grid = document.getElementById('produtosGrid');
            if (grid) grid.innerHTML = '<p class="pdv-v2-empty text-danger">Erro ao carregar produtos.</p>';
        });
}

function filtrarCategoria(catId, el) {
    document.querySelectorAll('.pdv-cat-tab').forEach(function(t) { t.classList.remove('active'); });
    el.classList.add('active');
    var cid = catId ? Number(catId) : 0;
    listaAtual = cid
        ? produtosTodos.filter(function(p) {
            var pid = p.categoria_id != null ? Number(p.categoria_id) : NaN;
            return !Number.isNaN(pid) && pid === cid;
        })
        : produtosTodos.slice();
    atualizarCabecalhoCategoria(el);
    renderizarProdutos(listaAtual);
}

function atualizarCabecalhoCategoria(el) {
    var nomeEl = document.getElementById('catHeaderNome');
    var countEl = document.getElementById('catHeaderCount');
    var iconEl = document.getElementById('catHeaderIcon');
    if (!nomeEl || !countEl) return;
    var nome = el && el.dataset.catNome ? el.dataset.catNome : 'Todos';
    var n = listaAtual.length;
    nomeEl.textContent = nome;
    countEl.textContent = n + (n === 1 ? ' produto' : ' produtos');
    if (iconEl && el && el.dataset.catIcone) {
        iconEl.className = 'bi bi-' + el.dataset.catIcone;
    }
}

function getQtdProduto(id) {
    var pid = Number(id);
    var item = carrinho.find(function(i) { return Number(i.id) === pid; });
    return item ? item.qtd : 0;
}

function renderizarProdutos(lista) {
    var grid = document.getElementById('produtosGrid');
    if (!lista.length) {
        grid.innerHTML = '<p class="pdv-v2-empty">Nenhum produto nesta categoria.</p>';
        return;
    }
    grid.innerHTML = lista.map(function(p) {
        var semEstoque = p.estoque <= 0 || p.bloqueado == 1;
        var qtd = getQtdProduto(p.id);
        var nomeJs = String(p.nome_produto).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
        return '<div class="pdv-prod-card-v2 ' + (semEstoque ? 'no-stock' : '') + '">' +
            '<div class="prod-nome-v2">' + escapeHtml(p.nome_produto) + '</div>' +
            '<div class="prod-preco-v2">R$ ' + parseFloat(p.preco).toFixed(2).replace('.', ',') + '</div>' +
            '<div class="prod-disponivel-v2"><span class="dot-v2"></span> Disponível: ' + p.estoque + '</div>' +
            '<div class="prod-qty-row-v2">' +
            '<button type="button" class="pdv-qty-btn-v2 minus"' + (semEstoque ? ' disabled' : '') +
            ' onclick="alterarQtdProduto(' + p.id + ', -1, \'' + nomeJs + '\', ' + p.preco + ', ' + p.estoque + ')">−</button>' +
            '<span class="pdv-qty-val-v2" id="qtd-prod-' + p.id + '">' + qtd + '</span>' +
            '<button type="button" class="pdv-qty-btn-v2 plus"' + (semEstoque ? ' disabled' : '') +
            ' onclick="alterarQtdProduto(' + p.id + ', 1, \'' + nomeJs + '\', ' + p.preco + ', ' + p.estoque + ')">+</button>' +
            '</div></div>';
    }).join('');
}

function escapeHtml(s) {
    var d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}

function alterarQtdProduto(id, delta, nome, preco, estoque) {
    var pid = Number(id);
    var exist = carrinho.find(function(i) { return Number(i.id) === pid; });
    if (!exist && delta > 0) {
        carrinho.push({ id: pid, nome: nome, preco: parseFloat(preco), qtd: 1, estoque: parseInt(estoque, 10) });
    } else if (exist) {
        var nova = exist.qtd + delta;
        if (nova <= 0) {
            carrinho = carrinho.filter(function(i) { return Number(i.id) !== pid; });
        } else if (nova > exist.estoque) {
            alert('Limite de estoque atingido');
            return;
        } else {
            exist.qtd = nova;
        }
    }
    renderizarProdutos(listaAtual);
    atualizarTotal();
}

function parseMoeda(str) {
    var s = String(str || '').trim();
    if (!s) return 0;
    s = s.replace(/\s/g, '').replace(/^R\$\s?/i, '');
    if (s.indexOf(',') >= 0) {
        s = s.replace(/\./g, '').replace(',', '.');
    }
    var n = parseFloat(s);
    return isNaN(n) ? 0 : Math.round(n * 100) / 100;
}

function totalCarrinho() {
    return carrinho.reduce(function(s, i) { return s + i.preco * i.qtd; }, 0);
}

function atualizarTotal() {
    var total = totalCarrinho();
    var el = document.getElementById('totalDisplay');
    if (el) el.textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
    if (tipoPagamentoSelecionado === 'dinheiro') {
        calcularTroco();
    } else {
        atualizarBotaoFinalizar();
    }
}

function atualizarBotaoFinalizar() {
    var btn = document.getElementById('btnFinalizar');
    if (!btn) return;
    var pode = CAIXA_ABERTO && carrinho.length > 0 && tipoPagamentoSelecionado;
    if (pode && tipoPagamentoSelecionado === 'dinheiro') {
        var total = totalCarrinho();
        var recebido = parseMoeda(document.getElementById('valorRecebido').value);
        pode = recebido >= total && total > 0;
    }
    btn.disabled = !pode;
}

function limparCarrinho() {
    if (carrinho.length && !confirm('Limpar pedido?')) return;
    carrinho = [];
    renderizarProdutos(listaAtual);
    atualizarTotal();
}

function selecionarPagamento(tipo, btn) {
    tipoPagamentoSelecionado = tipo;
    document.querySelectorAll('.pdv-payment-tile-v2').forEach(function(b) { b.classList.remove('selected'); });
    btn.classList.add('selected');

    var trocoArea = document.getElementById('trocoArea');
    var valorInput = document.getElementById('valorRecebido');
    if (tipo === 'dinheiro') {
        trocoArea.classList.add('show');
        calcularTroco();
        if (valorInput) {
            setTimeout(function() { valorInput.focus(); }, 80);
        }
    } else {
        trocoArea.classList.remove('show');
        if (valorInput) valorInput.value = '';
        var trocoEl = document.getElementById('trocoInfo');
        if (trocoEl) {
            trocoEl.textContent = 'R$ 0,00';
            trocoEl.classList.remove('insuficiente');
        }
    }
    atualizarBotaoFinalizar();
}

function calcularTroco() {
    var total = totalCarrinho();
    var recebido = parseMoeda(document.getElementById('valorRecebido').value);
    var troco = Math.round((recebido - total) * 100) / 100;
    var el = document.getElementById('trocoInfo');
    if (!el) return;

    if (recebido <= 0) {
        el.textContent = 'R$ 0,00';
        el.classList.remove('insuficiente');
    } else if (troco >= 0) {
        el.textContent = 'R$ ' + troco.toFixed(2).replace('.', ',');
        el.classList.remove('insuficiente');
    } else {
        el.textContent = 'Insuficiente';
        el.classList.add('insuficiente');
    }
    atualizarBotaoFinalizar();
}

function confirmarPagamento() {
    if (!CAIXA_ABERTO) {
        var ov = document.getElementById('pdvCaixaFechadoOverlay');
        if (ov) {
            ov.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        } else {
            alert('Caixa fechado. Abra o caixa para vender.');
        }
        return;
    }
    if (!tipoPagamentoSelecionado) { alert('Selecione a forma de pagamento'); return; }
    if (!carrinho.length) { alert('Adicione itens ao pedido'); return; }

    var total = totalCarrinho();
    var troco_dado = 0;

    if (tipoPagamentoSelecionado === 'dinheiro') {
        var recebido = parseMoeda(document.getElementById('valorRecebido').value);
        if (recebido < total) { alert('Valor recebido insuficiente'); return; }
        troco_dado = Math.round((recebido - total) * 100) / 100;
    }

    var btn = document.getElementById('btnFinalizar');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processando…';

    var payload = {
        pessoa_id: PESSOA_DEFAULT_ID,
        itens: carrinho.map(function(i) { return { id_produto: i.id, quantidade: i.qtd }; }),
        tipo_venda: tipoPagamentoSelecionado,
        troco_dado: troco_dado
    };

    fetch('api/finalizar_venda.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(payload)
    })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                var msg = 'Venda #' + data.id_venda + ' finalizada!\nTotal: R$ ' + data.valor_total;
                if (troco_dado > 0) msg += '\nTroco: R$ ' + troco_dado.toFixed(2).replace('.', ',');
                alert(msg);
                carrinho = [];
                tipoPagamentoSelecionado = null;
                document.querySelectorAll('.pdv-payment-tile-v2').forEach(function(b) { b.classList.remove('selected'); });
                document.getElementById('trocoArea').classList.remove('show');
                document.getElementById('valorRecebido').value = '';
                var trocoEl = document.getElementById('trocoInfo');
                if (trocoEl) {
                    trocoEl.textContent = 'R$ 0,00';
                    trocoEl.classList.remove('insuficiente');
                }
                atualizarTotal();
                carregarProdutos();
            } else {
                alert('Erro: ' + data.message);
            }
        })
        .catch(function() {
            alert('Erro de comunicação com o servidor');
        })
        .finally(function() {
            btn.innerHTML = '<i class="bi bi-check-circle-fill"></i><span>Concluir</span>';
            atualizarBotaoFinalizar();
        });
}
</script>

<?php include 'includes/footer.php'; ?>

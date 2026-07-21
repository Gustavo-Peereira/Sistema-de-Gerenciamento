<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('vendas_mobile');

$stmt_caixa = $pdo->query("SELECT id FROM loja_caixas WHERE status = 'aberto' LIMIT 1");
$caixaAberto = $stmt_caixa->fetch(PDO::FETCH_ASSOC);

$stmt_cats = $pdo->query("SELECT * FROM loja_categorias ORDER BY ordem, nome");
$categorias = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

$loja_pdv_layout = true;
$loja_pdv_page_title = 'Vender';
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
        <div class="pdv-ean-row pdv-ean-row--compact">
            <label class="visually-hidden" for="pdvEanInput">Código de barras (EAN)</label>
            <div class="pdv-ean-inner">
                <i class="bi bi-upc-scan pdv-ean-icon" aria-hidden="true"></i>
                <input type="text" id="pdvEanInput" class="pdv-ean-input" inputmode="numeric" autocomplete="off"
                       placeholder="Leitor de código de barras ativo — escaneie ou digite o EAN"
                       aria-describedby="pdvEanHint" autofocus>
                <button type="button" class="pdv-ean-btn" onclick="processarEanScan()" title="Adicionar"><i class="bi bi-plus-lg"></i></button>
            </div>
        </div>

        <div class="pdv-cat-header-v2">
            <div class="pdv-cat-pill-v2" id="pdvCatPill">
                <i class="bi bi-basket2-fill"></i>
                <span id="catHeaderNome">Todos</span>
                <span class="pdv-cat-count-v2" id="catHeaderCount">0 produtos</span>
            </div>
            <button type="button" class="pdv-btn-limpar-v2" onclick="limparCarrinho()" title="Limpar pedido">
                <i class="bi bi-trash3"></i>
            </button>
        </div>

        <div class="pdv-cat-tabs pdv-cat-tabs--v2">
            <div class="pdv-cat-tab active" data-cat-nome="Todos" onclick="filtrarCategoria(0, this)">Todos</div>
            <?php foreach ($categorias as $cat): ?>
            <div class="pdv-cat-tab" data-cat-nome="<?= htmlspecialchars($cat['nome'], ENT_QUOTES) ?>"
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
        <div class="pdv-v2-checkout-inner">
            <div class="pdv-carrinho-log" id="pdvCarrinhoLog">
                <div class="pdv-carrinho-log-head">
                    <span class="pdv-carrinho-log-title"><i class="bi bi-receipt"></i> Itens do pedido</span>
                    <span class="pdv-carrinho-log-badge" id="pdvCarrinhoBadge">0</span>
                </div>
                <div class="pdv-carrinho-log-list" id="pdvCarrinhoLogList">
                    <p class="pdv-carrinho-log-empty">Nenhum item no carrinho.</p>
                </div>
            </div>

            <div class="pdv-v2-checkout-finalizar">
        <div class="pdv-v2-total-row">
            <span class="pdv-v2-total-label">Total do pedido</span>
            <span id="totalDisplay" class="pdv-v2-total-valor">R$ 0,00</span>
        </div>

        <div class="pdv-pagamento-card-v2">
            <div class="pdv-pagamento-title-v2">
                <i class="bi bi-wallet2"></i> Como deseja pagar?
            </div>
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
            <div class="pdv-troco-area pdv-troco-area--v2" id="trocoArea">
                <label class="form-label small mb-1">Valor recebido (R$)</label>
                <input type="text" id="valorRecebido" class="form-control form-control-sm" placeholder="0,00"
                       inputmode="decimal" autocomplete="off" oninput="calcularTroco()">
                <div id="trocoInfo" class="small fw-bold mt-2"></div>
            </div>
        </div>

        <button type="button"
                class="pdv-btn-finalizar-v2<?= !$caixaAberto ? ' pdv-btn-finalizar-v2--blocked' : '' ?>"
                onclick="confirmarPagamento()"
                id="btnFinalizar"
                disabled
                <?= !$caixaAberto ? 'title="Caixa fechado — abra o caixa para vender"' : '' ?>>
            <i class="bi bi-check-circle-fill"></i> Finalizar Pedido
        </button>
            </div><!-- /.pdv-v2-checkout-finalizar -->
        </div><!-- /.pdv-v2-checkout-inner -->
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
    $stmt_default = $pdo->prepare("SELECT id_pessoa FROM loja_pessoas ORDER BY id_pessoa ASC LIMIT 1");
    $stmt_default->execute();
    $defaultPessoa = $stmt_default->fetchColumn();
} catch (Exception $e) {}
?>
const PESSOA_DEFAULT_ID = <?= $defaultPessoa ?? 1 ?>;
const CAIXA_ABERTO = <?= $caixaAberto ? 'true' : 'false' ?>;
const SCAN_MAX_GAP_MS = 120;
let scanBufferGlobal = '';
let scanUltimaTecla = 0;
let processandoScan = false;

function fecharPopupCaixaFechado() {
    var ov = document.getElementById('pdvCaixaFechadoOverlay');
    if (!ov) return;
    ov.style.display = 'none';
    document.body.style.overflow = '';
    focarLeitorCodigoBarras();
}

document.addEventListener('DOMContentLoaded', function() {
    carregarProdutos();
    iniciarLeitorCodigoBarras();
});

function isCampoEntradaManual(el) {
    if (!el) return false;
    if (el.id === 'valorRecebido') return true;
    return !!(el.closest && el.closest('.pdv-troco-area'));
}

function focarLeitorCodigoBarras() {
    var eanIn = document.getElementById('pdvEanInput');
    if (!eanIn || isCampoEntradaManual(document.activeElement)) return;
    try {
        eanIn.focus({ preventScroll: true });
    } catch (e) {
        eanIn.focus();
    }
}

function iniciarLeitorCodigoBarras() {
    var eanIn = document.getElementById('pdvEanInput');
    if (!eanIn) return;

    eanIn.addEventListener('keydown', function(ev) {
        if (ev.key === 'Enter') {
            ev.preventDefault();
            processarEanScan();
        }
    });

    eanIn.addEventListener('blur', function() {
        window.setTimeout(function() {
            if (!isCampoEntradaManual(document.activeElement)) {
                focarLeitorCodigoBarras();
            }
        }, 120);
    });

    document.addEventListener('keydown', function(ev) {
        if (ev.ctrlKey || ev.altKey || ev.metaKey || processandoScan) return;

        var active = document.activeElement;
        if (isCampoEntradaManual(active)) return;
        if (active && active.id === 'pdvEanInput') return;

        var agora = Date.now();
        if (agora - scanUltimaTecla > SCAN_MAX_GAP_MS) {
            scanBufferGlobal = '';
        }
        scanUltimaTecla = agora;

        if (ev.key === 'Enter') {
            if (scanBufferGlobal.length >= 2) {
                ev.preventDefault();
                eanIn.value = scanBufferGlobal;
                scanBufferGlobal = '';
                processarEanScan();
            }
            return;
        }

        if (ev.key.length !== 1) return;
        if (active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA') && active.id !== 'pdvEanInput') {
            return;
        }

        scanBufferGlobal += ev.key;
        ev.preventDefault();
    });

    document.addEventListener('click', function(ev) {
        if (isCampoEntradaManual(ev.target) || (ev.target.closest && ev.target.closest('.pdv-troco-area'))) {
            return;
        }
        window.setTimeout(focarLeitorCodigoBarras, 0);
    });

    focarLeitorCodigoBarras();
}

function normalizarCodigoBarras(raw) {
    return String(raw || '').trim();
}

function codigosBarrasEquivalentes(a, b) {
    var sa = normalizarCodigoBarras(a);
    var sb = normalizarCodigoBarras(b);
    if (!sa || !sb) return false;
    if (sa === sb) return true;
    var na = sa.replace(/\D/g, '');
    var nb = sb.replace(/\D/g, '');
    if (na && nb && na === nb) return true;
    if (na && nb && na.replace(/^0+/, '') === nb.replace(/^0+/, '')) return true;
    return false;
}

function encontrarProdutoPorCodigoBarras(busca) {
    var termo = normalizarCodigoBarras(busca);
    if (!termo || !produtosTodos.length) return null;

    var exato = null;
    var parcial = null;
    for (var i = 0; i < produtosTodos.length; i++) {
        var p = produtosTodos[i];
        var cb = normalizarCodigoBarras(p.codigo_barras);
        if (!cb) continue;
        if (codigosBarrasEquivalentes(cb, termo)) {
            return p;
        }
        if (!parcial && (cb.indexOf(termo) !== -1 || termo.indexOf(cb) !== -1)) {
            parcial = p;
        }
    }
    return parcial;
}

function adicionarProdutoEscaneado(p, input) {
    var semEstoque = p.estoque <= 0 || p.bloqueado == 1;
    if (semEstoque) {
        alert('Produto sem estoque ou bloqueado para venda.');
        if (input) {
            input.value = '';
            focarLeitorCodigoBarras();
        }
        return false;
    }
    adicionarAoCarrinho(p.id, p.nome_produto, p.preco, p.estoque);
    if (input) {
        input.value = '';
        focarLeitorCodigoBarras();
    }
    return true;
}

function carregarProdutos() {
    fetch('api/produtos_listar.php?ativo=1')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                produtosTodos = data.produtos;
                listaAtual = produtosTodos.slice();
                var tabAtiva = document.querySelector('.pdv-cat-tab.active');
                if (tabAtiva) atualizarCabecalhoCategoria(tabAtiva);
                renderizarProdutos(listaAtual);
            }
        })
        .catch(() => {
            const grid = document.getElementById('produtosGrid');
            if (grid) grid.innerHTML = '<p class="pdv-v2-empty text-danger">Erro ao carregar produtos.</p>';
        });
}

function filtrarCategoria(catId, el) {
    document.querySelectorAll('.pdv-cat-tab').forEach(function(t) { t.classList.remove('active'); });
    el.classList.add('active');
    listaAtual = catId ? produtosTodos.filter(function(p) { return Number(p.categoria_id) === Number(catId); }) : produtosTodos.slice();
    atualizarCabecalhoCategoria(el);
    renderizarProdutos(listaAtual);
}

function atualizarCabecalhoCategoria(el) {
    var nomeEl = document.getElementById('catHeaderNome');
    var countEl = document.getElementById('catHeaderCount');
    if (!nomeEl || !countEl) return;
    var nome = el && el.dataset.catNome ? el.dataset.catNome : 'Todos';
    var n = listaAtual.length;
    nomeEl.textContent = nome;
    countEl.textContent = n + (n === 1 ? ' produto' : ' produtos');
}

function getQtdProduto(id) {
    var item = carrinho.find(function(i) { return i.id === id; });
    return item ? item.qtd : 0;
}

function renderizarProdutos(lista) {
    const grid = document.getElementById('produtosGrid');
    if (!lista.length) {
        grid.innerHTML = '<p class="pdv-v2-empty">Nenhum produto nesta categoria.</p>';
        return;
    }
    grid.innerHTML = lista.map(function(p) {
        const semEstoque = p.estoque <= 0 || p.bloqueado == 1;
        const qtd = getQtdProduto(p.id);
        const nomeJs = String(p.nome_produto).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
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
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}

function resolverProdutoDaBusca(lista, busca, numeros) {
    if (!lista.length) return null;
    if (lista.length === 1) return lista[0];

    for (var i = 0; i < lista.length; i++) {
        if (codigosBarrasEquivalentes(lista[i].codigo_barras, busca) || codigosBarrasEquivalentes(lista[i].codigo_barras, numeros)) {
            return lista[i];
        }
    }
    return lista[0];
}

function processarEanScan() {
    if (processandoScan) return;

    var input = document.getElementById('pdvEanInput');
    if (!input) return;

    var raw = normalizarCodigoBarras(input.value || scanBufferGlobal);
    scanBufferGlobal = '';
    if (raw.length < 2) return;

    var numeros = raw.replace(/\D/g, '');
    var busca = numeros.length >= 8 ? numeros : raw;

    var local = encontrarProdutoPorCodigoBarras(busca);
    if (local) {
        adicionarProdutoEscaneado(local, input);
        return;
    }

    processandoScan = true;
    fetch('api/produtos_listar.php?ativo=1&busca=' + encodeURIComponent(busca))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                alert('Erro: ' + (data.message || 'Busca falhou'));
                return;
            }
            var lista = data.produtos || [];
            var p = resolverProdutoDaBusca(lista, busca, numeros);
            if (!p) {
                alert('Nenhum produto encontrado para o código: ' + raw);
                input.value = '';
                focarLeitorCodigoBarras();
                return;
            }
            adicionarProdutoEscaneado(p, input);
        })
        .catch(function() {
            alert('Erro ao buscar produto.');
            focarLeitorCodigoBarras();
        })
        .finally(function() {
            processandoScan = false;
        });
}

function adicionarAoCarrinho(id, nome, preco, estoque) {
    alterarQtdProduto(id, 1, nome, preco, estoque);
}

function alterarQtdProduto(id, delta, nome, preco, estoque) {
    var exist = carrinho.find(function(i) { return i.id === id; });
    if (!exist && delta > 0) {
        carrinho.push({ id: id, nome: nome, preco: parseFloat(preco), qtd: 1, estoque: parseInt(estoque, 10) });
    } else if (exist) {
        var nova = exist.qtd + delta;
        if (nova <= 0) {
            carrinho = carrinho.filter(function(i) { return i.id !== id; });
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

function formatarMoeda(valor) {
    return 'R$ ' + parseFloat(valor).toFixed(2).replace('.', ',');
}

function atualizarLogCarrinho() {
    var listaEl = document.getElementById('pdvCarrinhoLogList');
    var badgeEl = document.getElementById('pdvCarrinhoBadge');
    if (!listaEl) return;

    var qtdItens = carrinho.reduce(function(s, i) { return s + i.qtd; }, 0);
    if (badgeEl) badgeEl.textContent = String(qtdItens);

    if (!carrinho.length) {
        listaEl.innerHTML = '<p class="pdv-carrinho-log-empty">Nenhum item no carrinho.</p>';
        return;
    }

    listaEl.innerHTML = carrinho.map(function(item) {
        var subtotal = item.preco * item.qtd;
        return '<div class="pdv-carrinho-log-item">' +
            '<div class="pdv-carrinho-log-item-top">' +
            '<span class="pdv-carrinho-log-nome">' + escapeHtml(item.nome) + '</span>' +
            '<span class="pdv-carrinho-log-valor">' + formatarMoeda(subtotal) + '</span>' +
            '</div>' +
            '<div class="pdv-carrinho-log-item-meta">' +
            '<span class="pdv-carrinho-log-qtd">' + item.qtd + ' un.</span>' +
            '<span class="pdv-carrinho-log-unit">' + formatarMoeda(item.preco) + ' cada</span>' +
            '</div>' +
            '</div>';
    }).join('');
}

function atualizarTotal() {
    var total = carrinho.reduce(function(s, i) { return s + i.preco * i.qtd; }, 0);
    var el = document.getElementById('totalDisplay');
    if (el) el.textContent = formatarMoeda(total);
    atualizarLogCarrinho();
    atualizarBotaoFinalizar();
}

function atualizarBotaoFinalizar() {
    var btn = document.getElementById('btnFinalizar');
    if (!btn) return;
    var pode = CAIXA_ABERTO && carrinho.length > 0 && tipoPagamentoSelecionado;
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
    if (tipo === 'dinheiro') {
        trocoArea.classList.add('show');
    } else {
        trocoArea.classList.remove('show');
        document.getElementById('valorRecebido').value = '';
        document.getElementById('trocoInfo').textContent = '';
    }
    atualizarBotaoFinalizar();
}

function calcularTroco() {
    const total = carrinho.reduce((s, i) => s + i.preco * i.qtd, 0);
    const recebido = parseFloat(String(document.getElementById('valorRecebido').value).replace(',', '.')) || 0;
    const troco = recebido - total;
    const el = document.getElementById('trocoInfo');
    if (recebido > 0) {
        el.textContent = troco >= 0 ? 'Troco: R$ ' + troco.toFixed(2).replace('.', ',') : 'Valor insuficiente';
        el.style.color = troco >= 0 ? '#198754' : '#dc3545';
    } else {
        el.textContent = '';
    }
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

    const total = carrinho.reduce((s, i) => s + i.preco * i.qtd, 0);
    let troco_dado = 0;

    if (tipoPagamentoSelecionado === 'dinheiro') {
        const recebido = parseFloat(String(document.getElementById('valorRecebido').value).replace(',', '.')) || 0;
        if (recebido < total) { alert('Valor recebido insuficiente'); return; }
        troco_dado = recebido - total;
    }

    const btn = document.getElementById('btnFinalizar');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processando…';

    const payload = {
        pessoa_id: PESSOA_DEFAULT_ID,
        itens: carrinho.map(i => ({ id_produto: i.id, quantidade: i.qtd })),
        tipo_venda: tipoPagamentoSelecionado,
        troco_dado: troco_dado
    };

    fetch('api/finalizar_venda.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                let msg = 'Venda #' + data.id_venda + ' finalizada!\nTotal: R$ ' + data.valor_total;
                if (troco_dado > 0) msg += '\nTroco: R$ ' + troco_dado.toFixed(2).replace('.', ',');
                alert(msg);
                carrinho = [];
                tipoPagamentoSelecionado = null;
                document.querySelectorAll('.pdv-payment-tile-v2').forEach(function(b) { b.classList.remove('selected'); });
                document.getElementById('trocoArea').classList.remove('show');
                document.getElementById('valorRecebido').value = '';
                document.getElementById('trocoInfo').textContent = '';
                atualizarTotal();
                carregarProdutos();
                focarLeitorCodigoBarras();
            } else {
                alert('Erro: ' + data.message);
            }
        })
        .catch(function() {
            alert('Erro de comunicação com o servidor');
        })
        .finally(function() {
            btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Finalizar Pedido';
            atualizarBotaoFinalizar();
        });
}
</script>

<?php include 'includes/footer.php'; ?>

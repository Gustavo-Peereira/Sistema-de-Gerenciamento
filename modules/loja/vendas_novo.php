<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_vendas');

$stmt_cats = $pdo->query("SELECT * FROM loja_categorias ORDER BY ordem, nome");
$categorias = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="vendas.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">Nova Venda (Cartão/QR)</h1>
    </div>

    <div class="row g-3">
        <!-- Busca de cliente -->
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold" style="background:var(--loja-dark);color:var(--loja-gold);">
                    <i class="bi bi-person"></i> Cliente
                </div>
                <div class="card-body">
                    <div id="scannerContainer" class="mb-2">
                        <div id="reader" style="width:100%;border-radius:8px;overflow:hidden;"></div>
                    </div>
                    <div class="input-group mb-2">
                        <input type="text" id="codigoBusca" class="form-control" placeholder="Código do cartão ou nome...">
                        <button class="btn btn-loja-secondary" onclick="buscarPessoa()"><i class="bi bi-search"></i></button>
                    </div>
                    <div id="clienteInfo" style="display:none;" class="alert alert-success p-2">
                        <strong id="clienteNome"></strong><br>
                        <small>Saldo: <span id="clienteSaldo" class="fw-bold"></span></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Produtos -->
        <div class="col-md-5">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold" style="background:var(--loja-dark);color:var(--loja-gold);">
                    <i class="bi bi-box-seam"></i> Produtos
                </div>
                <div class="card-body">
                    <select class="form-select mb-2" id="filtroCategoria" onchange="filtrarProdutos()">
                        <option value="">Todas as categorias</option>
                        <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div id="produtosList" class="row g-2"></div>
                </div>
            </div>
        </div>

        <!-- Carrinho -->
        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold" style="background:var(--loja-dark);color:var(--loja-gold);">
                    <i class="bi bi-cart"></i> Carrinho
                </div>
                <div class="card-body d-flex flex-column">
                    <div id="carrinhoItens" class="flex-grow-1 mb-3" style="min-height:150px;"></div>
                    <div class="cart-total mb-3" id="totalDisplay">R$ 0,00</div>
                    <button class="btn btn-loja-primary w-100" onclick="finalizarVenda()">
                        <i class="bi bi-check-circle"></i> Finalizar (Cartão)
                    </button>
                    <button class="btn btn-outline-secondary mt-2 w-100" onclick="limparCarrinho()">
                        <i class="bi bi-trash"></i> Limpar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let carrinho = [];
let produtosTodos = [];
let clienteAtual = null;

document.addEventListener('DOMContentLoaded', function() {
    carregarProdutos();

    const html5QrCode = new Html5Qrcode("reader");
    html5QrCode.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: { width: 200, height: 200 } },
        (decoded) => { document.getElementById('codigoBusca').value = decoded; buscarPessoa(); html5QrCode.stop(); },
        () => {}
    ).catch(() => { document.getElementById('scannerContainer').innerHTML = '<p class="text-muted small text-center">Câmera não disponível.</p>'; });
});

function carregarProdutos() {
    fetch('api/produtos_listar.php?ativo=1')
        .then(r => r.json())
        .then(data => {
            if (data.success) { produtosTodos = data.produtos; renderizarProdutos(produtosTodos); }
        });
}

function filtrarProdutos() {
    const cat = document.getElementById('filtroCategoria').value;
    const filtrados = cat ? produtosTodos.filter(p => p.categoria_id == cat) : produtosTodos;
    renderizarProdutos(filtrados);
}

function renderizarProdutos(produtos) {
    const cont = document.getElementById('produtosList');
    if (!produtos.length) { cont.innerHTML = '<p class="text-muted text-center col-12">Nenhum produto.</p>'; return; }
    cont.innerHTML = produtos.map(p => `
        <div class="col-6">
            <div class="pdv-produto-card" onclick="adicionarAoCarrinho(${p.id},'${p.nome_produto.replace(/'/g,"\\'")}',${p.preco},${p.estoque})">
                <div class="produto-nome">${p.nome_produto}</div>
                <div class="produto-preco">R$ ${parseFloat(p.preco).toFixed(2).replace('.',',')}</div>
                <small class="text-muted">Est: ${p.estoque}</small>
            </div>
        </div>
    `).join('');
}

function adicionarAoCarrinho(id, nome, preco, estoque) {
    const exist = carrinho.find(i => i.id === id);
    if (exist) {
        if (exist.qtd >= estoque) { alert('Estoque insuficiente'); return; }
        exist.qtd++;
    } else {
        if (estoque < 1) { alert('Produto sem estoque'); return; }
        carrinho.push({id, nome, preco, qtd: 1, estoque});
    }
    renderizarCarrinho();
}

function renderizarCarrinho() {
    const cont = document.getElementById('carrinhoItens');
    const total = carrinho.reduce((s, i) => s + i.preco * i.qtd, 0);
    if (!carrinho.length) { cont.innerHTML = '<p class="text-muted text-center">Carrinho vazio</p>'; }
    else cont.innerHTML = carrinho.map((item,idx) => `
        <div class="cart-item">
            <div>
                <div style="font-weight:600;font-size:0.85rem;">${item.nome}</div>
                <div style="font-size:0.8rem;color:var(--loja-gold-dark);">R$ ${(item.preco*item.qtd).toFixed(2).replace('.',',')}</div>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button class="btn btn-sm btn-outline-secondary p-0 px-1" onclick="ajustarQtd(${idx},-1)">-</button>
                <span>${item.qtd}</span>
                <button class="btn btn-sm btn-outline-secondary p-0 px-1" onclick="ajustarQtd(${idx},1)">+</button>
                <button class="btn btn-sm btn-outline-danger p-0 px-1" onclick="removerItem(${idx})"><i class="bi bi-x"></i></button>
            </div>
        </div>
    `).join('');
    document.getElementById('totalDisplay').textContent = 'R$ ' + total.toFixed(2).replace('.',',');
}

function ajustarQtd(idx, delta) {
    const item = carrinho[idx];
    const nova = item.qtd + delta;
    if (nova <= 0) { carrinho.splice(idx,1); }
    else if (nova > item.estoque) { alert('Limite de estoque'); return; }
    else { item.qtd = nova; }
    renderizarCarrinho();
}

function removerItem(idx) { carrinho.splice(idx,1); renderizarCarrinho(); }
function limparCarrinho() { carrinho = []; renderizarCarrinho(); }

function buscarPessoa() {
    const codigo = document.getElementById('codigoBusca').value.trim();
    if (!codigo) return;

    fetch('api/buscar_participante.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({codigo})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            clienteAtual = data.participante;
            document.getElementById('clienteInfo').style.display = 'block';
            document.getElementById('clienteNome').textContent = data.participante.nome;
            document.getElementById('clienteSaldo').textContent = 'R$ ' + parseFloat(data.participante.saldo).toFixed(2).replace('.',',');
        } else {
            fetch('api/buscar_membros.php?q=' + encodeURIComponent(codigo))
                .then(r => r.json())
                .then(d => {
                    if (d.success && d.membros.length) {
                        const m = d.membros[0];
                        clienteAtual = {id: m.id, nome: m.nome, saldo: m.saldo};
                        document.getElementById('clienteInfo').style.display = 'block';
                        document.getElementById('clienteNome').textContent = m.nome;
                        document.getElementById('clienteSaldo').textContent = 'R$ ' + parseFloat(m.saldo).toFixed(2).replace('.',',');
                    } else {
                        alert('Cliente não encontrado: ' + data.message);
                    }
                });
        }
    });
}

function finalizarVenda() {
    if (!clienteAtual) { alert('Selecione um cliente'); return; }
    if (!carrinho.length) { alert('Adicione produtos ao carrinho'); return; }

    const total = carrinho.reduce((s, i) => s + i.preco * i.qtd, 0);
    if (clienteAtual.saldo < total) { alert('Saldo insuficiente. Disponível: R$ ' + parseFloat(clienteAtual.saldo).toFixed(2).replace('.',',')); return; }

    if (!confirm(`Confirmar venda de R$ ${total.toFixed(2).replace('.',',')} para ${clienteAtual.nome}?`)) return;

    fetch('api/processar_venda.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            pessoa_id: clienteAtual.id,
            itens: carrinho.map(i => ({id_produto: i.id, quantidade: i.qtd}))
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Venda finalizada! Novo saldo: R$ ' + parseFloat(data.novo_saldo).toFixed(2).replace('.',','));
            carrinho = []; clienteAtual = null;
            document.getElementById('carrinhoItens').innerHTML = '';
            document.getElementById('clienteInfo').style.display = 'none';
            renderizarCarrinho();
        } else {
            alert('Erro: ' + data.message);
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>

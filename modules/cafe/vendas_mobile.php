<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('vendas_mobile');

// Buscar produtos disponíveis agrupados por categoria
// Todos os usuários com permissão vendas_mobile podem ver todos os produtos

    $stmt = $pdo->prepare("SELECT p.id, p.nome_produto, p.preco, p.estoque, p.bloqueado,
                           c.id as id_categoria, c.nome as nome_categoria, c.icone
                    FROM cafe_produtos p
                    LEFT JOIN cafe_categorias c ON p.categoria_id = c.id
                    WHERE p.estoque > 0 AND p.bloqueado = 0 
                    ORDER BY c.nome, p.nome_produto");
                    $stmt->execute();

    
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupar produtos por categoria
$categorias = [];
foreach ($produtos as $produto) {
    $idCategoria = $produto['id_categoria'] ?? 0;
    $nomeCategoria = $produto['nome_categoria'] ?? 'Sem Categoria';
    
    if (!isset($categorias[$idCategoria])) {
        $categorias[$idCategoria] = [
            'nome' => $nomeCategoria,
            'icone' => $produto['icone'],
            'produtos' => []
        ];
    }
    $categorias[$idCategoria]['produtos'][] = $produto;
}

$totalProdutos = count($produtos);

include 'includes/header.php';
?>
<link rel="stylesheet" href="css/vendas_mobile.css">
<script>document.body.classList.add('vendas-mobile-page');</script>
<style>
    #modalCaixaFechado .modal-header { background: #dc3545 !important; color: #fff !important; }
</style>

<div class="vendas-pdv">
    <div class="vendas-pdv-grid">
        <div class="pdv-produtos-col">
            <div class="pdv-toolbar">
                <div class="pdv-categorias-scroll" id="filtro-categorias">
                    <button type="button" class="categoria-chip active" data-categoria="all" onclick="filtrarCategoria('all', this)">
                        <i class="bi bi-basket"></i>
                        Todos
                        <span class="chip-badge"><?php echo $totalProdutos; ?> produtos</span>
                    </button>
                    <?php foreach ($categorias as $idCategoria => $categoria): ?>
                        <?php if (!empty($categoria['produtos'])): ?>
                    <button type="button" class="categoria-chip" data-categoria="<?php echo (int) $idCategoria; ?>" onclick="filtrarCategoria('<?php echo (int) $idCategoria; ?>', this)">
                        <?php if ($categoria['icone']): ?>
                        <i class="bi bi-<?php echo htmlspecialchars($categoria['icone']); ?>"></i>
                        <?php else: ?>
                        <i class="bi bi-box"></i>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($categoria['nome']); ?>
                        <span class="chip-badge"><?php echo count($categoria['produtos']); ?> produtos</span>
                    </button>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn-limpar-toolbar" onclick="limparCarrinho()" title="Limpar carrinho">
                    <i class="bi bi-trash"></i>
                </button>
            </div>

            <div class="pdv-view-toggle">
                <button type="button" class="view-btn active" data-view="lista" onclick="alternarVisualizacao('lista', this)">Todos</button>
                <button type="button" class="view-btn" data-view="imagens" onclick="alternarVisualizacao('imagens', this)">Imagens</button>
            </div>

            <?php if (empty($produtos)): ?>
            <div class="alert alert-warning text-center">
                <i class="bi bi-exclamation-triangle"></i> Nenhum produto disponível no momento.
            </div>
            <?php else: ?>
            <div class="pdv-produtos-grid" id="lista-produtos">
                <?php foreach ($produtos as $produto): ?>
                <div class="produto-card-pdv" data-categoria="<?php echo (int) ($produto['id_categoria'] ?? 0); ?>" onclick="cardClick(event, <?php echo $produto['id']; ?>)">
                    <div class="produto-thumb">
                        <i class="bi bi-<?php echo htmlspecialchars($produto['icone'] ?? 'cup-straw'); ?>"></i>
                    </div>
                    <div class="produto-nome"><?php echo htmlspecialchars($produto['nome_produto']); ?></div>
                    <div class="produto-preco">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></div>
                    <div class="produto-estoque">Disponível: <?php echo $produto['estoque']; ?></div>
                    <div class="quantidade-controls">
                        <button type="button" class="btn-quantidade" onclick="event.stopPropagation(); diminuirQuantidade(<?php echo $produto['id']; ?>)" title="Diminuir">-</button>
                        <input type="number" id="qtd_<?php echo $produto['id']; ?>" class="quantidade-input" value="0" min="0" max="<?php echo $produto['estoque']; ?>" data-max="<?php echo $produto['estoque']; ?>" onchange="validarQuantidade(this)" onclick="event.stopPropagation();">
                        <button type="button" class="btn-quantidade" onclick="event.stopPropagation(); aumentarQuantidade(<?php echo $produto['id']; ?>)" title="Aumentar">+</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="pdv-checkout-col">
            <div class="pdv-total-header">
                <span class="total-label">TOTAL DO PEDIDO</span>
                <span class="total-valor" id="total-pedido">R$ 0,00</span>
            </div>

            <div class="pdv-checkout-panels">
                <div class="pdv-panel pdv-carrinho-panel">
                    <div class="pdv-panel-header">
                        <i class="bi bi-bag"></i>
                        ITENS DO PEDIDO
                        <span class="panel-badge" id="carrinho-count">0</span>
                    </div>
                    <div class="pdv-panel-body" id="carrinho-itens">
                        <p class="pdv-carrinho-vazio">Nenhum item no carrinho.</p>
                    </div>
                </div>

                <div class="pdv-panel pdv-pagamento-panel">
                    <div class="pdv-panel-header">
                        <i class="bi bi-wallet2"></i>
                        Como deseja pagar?
                    </div>
                    <div class="pdv-panel-body">
                        <div class="payment-types">
                            <button type="button" class="btn-payment" data-tipo="dinheiro" onclick="selecionarTipoPagamento('dinheiro')">
                                <i class="bi bi-cash-stack"></i>
                                <span>Dinheiro</span>
                            </button>
                            <button type="button" class="btn-payment" data-tipo="credito" onclick="selecionarTipoPagamento('credito')">
                                <i class="bi bi-credit-card"></i>
                                <span>Crédito</span>
                            </button>
                            <button type="button" class="btn-payment" data-tipo="debito" onclick="selecionarTipoPagamento('debito')">
                                <i class="bi bi-credit-card-2-front"></i>
                                <span>Débito</span>
                            </button>
                            <button type="button" class="btn-payment" data-tipo="pix" onclick="selecionarTipoPagamento('pix')">
                                <i class="bi bi-qr-code"></i>
                                <span>Pix</span>
                            </button>
                            <button type="button" class="btn-payment" data-tipo="cortesia" onclick="selecionarTipoPagamento('cortesia')">
                                <i class="bi bi-gift"></i>
                                <span>Cortesia</span>
                            </button>
                        </div>
                        <div id="observacao-cortesia-container" class="mt-2" style="display: none;">
                            <label for="observacao-cortesia" class="form-label fw-bold">
                                <i class="bi bi-chat-left-text"></i> Observação (Obrigatória)
                            </label>
                            <textarea id="observacao-cortesia" class="form-control" rows="2" placeholder="Digite o motivo da cortesia..." oninput="validarObservacaoCortesia()"></textarea>
                            <small class="text-danger mt-1" id="observacao-erro" style="display: none;">
                                <i class="bi bi-exclamation-circle"></i> A observação é obrigatória para cortesias.
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <button type="button" id="btn-finalizar" onclick="finalizarVenda()" disabled>
                <i class="bi bi-check-circle-fill"></i> Finalizar Pedido
            </button>
            <div id="finalizar-msg" style="display:none;"></div>
        </div>
    </div>
</div>

<!-- Modal: Caixa Fechado -->
<div class="modal fade" id="modalCaixaFechado" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="modalCaixaFechadoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalCaixaFechadoLabel">
                    <i class="bi bi-exclamation-triangle-fill"></i> Caixa Fechado
                </h5>
            </div>
            <div class="modal-body bg-white">
                <div class="text-center mb-3">
                    <i class="bi bi-lock-fill text-danger" style="font-size: 4rem;"></i>
                </div>
                <p class="text-center mb-0">
                    <strong>Não é possível realizar vendas sem um caixa aberto.</strong><br>
                    Por favor, abra um caixa antes de continuar.
                </p>
            </div>
            <div class="modal-footer bg-white">
                <a href="caixa.php" class="btn btn-warning w-100">
                    <i class="bi bi-cash-stack"></i> Ir para Página de Caixa
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Troco (para pagamento em dinheiro) -->
<div class="modal fade" id="modalTroco" tabindex="-1" aria-labelledby="modalTrocoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalTrocoLabel">
                    <i class="bi bi-cash-stack"></i> Pagamento em Dinheiro
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-4 text-center">
                    <h4 class="text-muted mb-2">Total da Venda</h4>
                    <h2 class="text-success fw-bold" id="totalVendaModal">R$ 0,00</h2>
                </div>
                
                <div class="mb-3">
                    <label for="valorRecebido" class="form-label fw-bold">
                        <i class="bi bi-currency-dollar"></i> Valor Recebido
                    </label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text">R$</span>
                        <input type="text" 
                               class="form-control form-control-lg" 
                               id="valorRecebido" 
                               placeholder="0,00"
                               autofocus
                               oninput="calcularTroco()">
                    </div>
                    <small class="text-muted">Digite o valor recebido do cliente</small>
                </div>
                
                <div class="alert alert-info mb-0" id="trocoInfo" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="bi bi-calculator"></i> <strong>Troco:</strong>
                        </div>
                        <div>
                            <span class="h4 mb-0 text-primary fw-bold" id="valorTroco">R$ 0,00</span>
                        </div>
                    </div>
                </div>
                
                <div class="alert alert-warning mt-3" id="trocoNegativo" style="display: none;">
                    <i class="bi bi-exclamation-triangle"></i> 
                    <strong>Atenção!</strong> O valor recebido é menor que o total da venda.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="cancelarVenda()">
                    <i class="bi bi-x-circle"></i> Cancelar
                </button>
                <button type="button" class="btn btn-success" id="btnConfirmarTroco" onclick="confirmarVendaDinheiro()" disabled>
                    <i class="bi bi-check-circle"></i> Confirmar Venda
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let tipoPagamentoSelecionado = null;
    let carrinho = [];
    const produtos = <?php echo json_encode($produtos); ?>;
    const ID_PESSOA_DEFAULT = 1; // ID da pessoa "Default"

    function selecionarTipoPagamento(tipo) {
        if (!caixaAberto) {
            alert('Não é possível selecionar forma de pagamento sem um caixa aberto.');
            return;
        }
        
        // Remover classe active de todos os botões
        document.querySelectorAll('.btn-payment').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Adicionar classe active ao botão selecionado
        const btnSelecionado = document.querySelector(`.btn-payment[data-tipo="${tipo}"]`);
        if (btnSelecionado) {
            btnSelecionado.classList.add('active');
        }
        
        // Armazenar tipo selecionado
        tipoPagamentoSelecionado = tipo;
        
        // Mostrar/esconder campo de observação para cortesia
        const observacaoContainer = document.getElementById('observacao-cortesia-container');
        const observacaoInput = document.getElementById('observacao-cortesia');
        const observacaoErro = document.getElementById('observacao-erro');
        
        if (tipo === 'cortesia') {
            observacaoContainer.style.display = 'block';
            observacaoInput.focus();
        } else {
            observacaoContainer.style.display = 'none';
            observacaoInput.value = '';
            observacaoErro.style.display = 'none';
        }
        
        // Habilitar botão finalizar se houver itens no carrinho
        atualizarCarrinho();
    }
    
    // Função para validar observação de cortesia
    function validarObservacaoCortesia() {
        const observacaoInput = document.getElementById('observacao-cortesia');
        const observacaoErro = document.getElementById('observacao-erro');
        const valor = observacaoInput.value.trim();
        
        if (valor.length === 0) {
            observacaoErro.style.display = 'block';
            observacaoInput.style.borderColor = '#dc3545';
        } else {
            observacaoErro.style.display = 'none';
            observacaoInput.style.borderColor = '#28a745';
        }
        
        // Atualizar estado do botão finalizar
        atualizarCarrinho();
    }

    // Variável global para controlar se há caixa aberto
    let caixaAberto = false;

    // Função para verificar status do caixa
    function verificarStatusCaixa() {
        fetch('api/caixa_status_vendas.php')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                    caixaAberto = data.caixa_aberto;
                    
                    if (!caixaAberto) {
                        // Mostrar modal centralizado
                        const modal = new bootstrap.Modal(document.getElementById('modalCaixaFechado'));
                        modal.show();
                        
                        // Desabilitar interações
                        desabilitarInteracoes();
                            } else {
                        // Ocultar modal
                        const modalElement = document.getElementById('modalCaixaFechado');
                        const modal = bootstrap.Modal.getInstance(modalElement);
                        if (modal) {
                            modal.hide();
                        }
                        
                        // Reabilitar interações
                        habilitarInteracoes();
                    }
                } else {
                    console.error('Erro ao verificar status do caixa:', data.message);
                    // Em caso de erro, assumir que não há caixa aberto por segurança
                    caixaAberto = false;
                    const modal = new bootstrap.Modal(document.getElementById('modalCaixaFechado'));
                    modal.show();
                    desabilitarInteracoes();
                            }
                        })
                        .catch(error => {
                console.error('Erro ao verificar status do caixa:', error);
                // Em caso de erro, assumir que não há caixa aberto por segurança
                caixaAberto = false;
                const modal = new bootstrap.Modal(document.getElementById('modalCaixaFechado'));
                modal.show();
                desabilitarInteracoes();
            });
    }

    // Função para desabilitar interações quando caixa fechado
    function filtrarCategoria(categoriaId, btn) {
        document.querySelectorAll('.categoria-chip').forEach(chip => chip.classList.remove('active'));
        btn.classList.add('active');

        document.querySelectorAll('.produto-card-pdv').forEach(card => {
            const cat = card.getAttribute('data-categoria');
            const visivel = categoriaId === 'all' || cat === String(categoriaId);
            card.style.display = visivel ? '' : 'none';
        });
    }

    function alternarVisualizacao(modo, btn) {
        document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const grid = document.getElementById('lista-produtos');
        if (grid) {
            grid.classList.toggle('modo-imagens', modo === 'imagens');
        }
    }

    function desabilitarInteracoes() {
        document.querySelectorAll('.produto-card-pdv, .produto-card').forEach(card => {
            card.style.pointerEvents = 'none';
            card.style.opacity = '0.5';
        });
        
        // Desabilitar botões de quantidade
        document.querySelectorAll('.btn-quantidade').forEach(btn => {
            btn.disabled = true;
        });
        
        // Desabilitar inputs de quantidade
        document.querySelectorAll('.quantidade-input').forEach(input => {
            input.disabled = true;
        });
        
        // Desabilitar botões de pagamento
        document.querySelectorAll('.btn-payment').forEach(btn => {
            btn.disabled = true;
        });
        
        // Desabilitar botão finalizar
        const btnFinalizar = document.getElementById('btn-finalizar');
        if (btnFinalizar) {
            btnFinalizar.disabled = true;
        }
    }

    // Função para reabilitar interações quando caixa aberto
    function habilitarInteracoes() {
        document.querySelectorAll('.produto-card-pdv, .produto-card').forEach(card => {
            card.style.pointerEvents = 'auto';
            card.style.opacity = '1';
        });
        
        // Reabilitar botões de quantidade
        document.querySelectorAll('.btn-quantidade').forEach(btn => {
            btn.disabled = false;
        });
        
        // Reabilitar inputs de quantidade
        document.querySelectorAll('.quantidade-input').forEach(input => {
            input.disabled = false;
        });
        
        // Reabilitar botões de pagamento
        document.querySelectorAll('.btn-payment').forEach(btn => {
            btn.disabled = false;
        });
        
        // Reabilitar botão finalizar (se houver itens no carrinho)
        atualizarCarrinho();
    }

    // Inicialização
    document.addEventListener('DOMContentLoaded', function() {
        atualizarCarrinho();
        verificarStatusCaixa();
        
        // Verificar status do caixa a cada 30 segundos
        setInterval(verificarStatusCaixa, 30000);
        
        // Formatar campo de valor recebido como moeda
        const valorRecebidoInput = document.getElementById('valorRecebido');
        if (valorRecebidoInput) {
            valorRecebidoInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 0) {
                    value = (parseInt(value) / 100).toFixed(2);
                    value = value.replace('.', ',');
                    e.target.value = value;
                } else {
                    e.target.value = '';
                }
                calcularTroco();
            });
            
            // Permitir Enter para confirmar
            valorRecebidoInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    const btnConfirmar = document.getElementById('btnConfirmarTroco');
                    if (!btnConfirmar.disabled) {
                        confirmarVendaDinheiro();
                    }
                }
            });
        }
    });
    
    function validarQuantidade(input) {
        let valor = parseInt(input.value) || 0;
        const max = parseInt(input.dataset.max);
        
        if (valor < 0) valor = 0;
        if (valor > max) valor = max;
        
        input.value = valor;
        atualizarCarrinho();
    }

    function aumentarQuantidade(idProduto) {
        if (!caixaAberto) {
            return; // Não permitir se caixa fechado
        }
        
        const input = document.getElementById(`qtd_${idProduto}`);
        const atual = parseInt(input.value) || 0;
        const max = parseInt(input.dataset.max);
        
        if (atual < max) {
            input.value = atual + 1;
            atualizarCarrinho();
        }
    }

    function diminuirQuantidade(idProduto) {
        if (!caixaAberto) {
            return; // Não permitir se caixa fechado
        }
        
        const input = document.getElementById(`qtd_${idProduto}`);
        const atual = parseInt(input.value) || 0;
        
        if (atual > 0) {
            input.value = atual - 1;
            atualizarCarrinho();
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function atualizarCarrinho() {
        carrinho = [];
        let totalItens = 0;
        let totalValor = 0;
        produtos.forEach(produto => {
            const inputElement = document.getElementById(`qtd_${produto.id}`);
            if (inputElement) {
                const qtd = parseInt(inputElement.value) || 0;
            if (qtd > 0) {
                const valorUnitario = parseFloat(produto.preco);
                const total = qtd * valorUnitario;
                totalItens += qtd;
                totalValor += total;
                carrinho.push({
                    id_produto: parseInt(produto.id),
                    quantidade: parseInt(qtd),
                    preco: Number(valorUnitario.toFixed(2)),
                    nome_produto: produto.nome_produto,
                    total: Number(total.toFixed(2))
                });
                }
            }
        });
        
        const carrinhoItens = document.getElementById('carrinho-itens');
        const carrinhoCount = document.getElementById('carrinho-count');
        const totalPedido = document.getElementById('total-pedido');
        const btnFinalizar = document.getElementById('btn-finalizar');
        const finalizarMsg = document.getElementById('finalizar-msg');

        document.querySelectorAll('.quantidade-input').forEach(input => {
            const card = input.closest('.produto-card-pdv') || input.closest('.produto-card-horizontal') || input.closest('.produto-card');
            const valor = parseInt(input.value) || 0;

            if (card) {
                if (valor > 0) {
                    card.classList.add('tem-quantidade');
                    input.classList.add('tem-valor');
                } else {
                    card.classList.remove('tem-quantidade');
                    input.classList.remove('tem-valor');
                }
            }
        });

        if (totalPedido) {
            totalPedido.textContent = 'R$ ' + totalValor.toFixed(2).replace('.', ',');
        }
        if (carrinhoCount) {
            carrinhoCount.textContent = totalItens;
        }

        if (carrinhoItens) {
            if (carrinho.length > 0) {
                carrinhoItens.innerHTML = carrinho.map(item => `
                    <div class="carrinho-item-pdv">
                        <div>
                            <div class="item-nome">${escapeHtml(item.nome_produto)}</div>
                            <div class="item-detalhe">${item.quantidade}x R$ ${item.preco.toFixed(2).replace('.', ',')}</div>
                        </div>
                        <div class="item-total">R$ ${item.total.toFixed(2).replace('.', ',')}</div>
                    </div>
                `).join('');
            } else {
                carrinhoItens.innerHTML = '<p class="pdv-carrinho-vazio">Nenhum item no carrinho.</p>';
            }
        }
        // Validar observação de cortesia se necessário
        let observacaoValida = true;
        if (tipoPagamentoSelecionado === 'cortesia') {
            const observacaoInput = document.getElementById('observacao-cortesia');
            const observacao = observacaoInput ? observacaoInput.value.trim() : '';
            observacaoValida = observacao.length > 0;
        }
        
        // Atualizar botão finalizar (só habilita se houver caixa aberto, produtos, tipo de pagamento e observação válida se for cortesia)
        const podeFinalizar = caixaAberto && carrinho.length > 0 && tipoPagamentoSelecionado && observacaoValida;
        btnFinalizar.disabled = !podeFinalizar;
        if (!podeFinalizar) {
            if (!tipoPagamentoSelecionado && carrinho.length === 0) {
                finalizarMsg.textContent = 'Selecione o tipo de pagamento e adicione produtos para finalizar a venda.';
            } else if (!tipoPagamentoSelecionado) {
                finalizarMsg.textContent = 'Selecione o tipo de pagamento para finalizar a venda.';
            } else if (carrinho.length === 0) {
                finalizarMsg.textContent = 'Adicione produtos ao carrinho para finalizar a venda.';
            } else if (tipoPagamentoSelecionado === 'cortesia' && !observacaoValida) {
                finalizarMsg.textContent = 'Por favor, preencha a observação obrigatória para cortesias.';
            }
            finalizarMsg.style.display = 'block';
        } else {
            finalizarMsg.style.display = 'none';
        }
    }

    function desabilita(){
        var button = document.getElementById('btn-finalizar');
        button.disabled = true;
        button.innerHTML = '<i class="bi bi-hourglass-split"></i> Processando...';
    }

    function habilita(){
        var button = document.getElementById('btn-finalizar');
        button.disabled = false;
        button.innerHTML = '<i class="bi bi-check-circle-fill"></i> Finalizar Pedido';
    }

    function finalizarVenda() {
        if (!caixaAberto) {
            alert('Não é possível finalizar venda sem um caixa aberto. Por favor, abra um caixa primeiro.');
            return;
        }
        
        if (!tipoPagamentoSelecionado) {
            alert('Por favor, selecione o tipo de pagamento antes de finalizar a venda.');
            return;
        }

        if (carrinho.length === 0) {
            alert('O carrinho está vazio.');
            return;
        }

        // Calcular total da venda
        let totalVenda = 0;
        carrinho.forEach(item => {
            totalVenda += item.total;
        });

        // Validar observação se for cortesia
        if (tipoPagamentoSelecionado === 'cortesia') {
            const observacaoInput = document.getElementById('observacao-cortesia');
            const observacao = observacaoInput ? observacaoInput.value.trim() : '';
            if (!observacao || observacao.length === 0) {
                alert('Por favor, preencha a observação obrigatória para cortesias.');
                observacaoInput.focus();
                return;
            }
        }
        
        // Se for pagamento em dinheiro, mostrar modal de troco
        if (tipoPagamentoSelecionado === 'dinheiro') {
            mostrarModalTroco(totalVenda);
        } else {
            // Para crédito/débito/pix/cortesia, usar confirmação simples
            const tipoTexto = {
                'credito': 'Cartão de Crédito',
                'debito': 'Cartão de Débito',
                'pix': 'Pix',
                'cortesia': 'Cortesia'
            };

            if (confirm(`Confirmar venda no ${tipoTexto[tipoPagamentoSelecionado]}?`)) {
                processarVenda();
            }
        }
    }

    function mostrarModalTroco(totalVenda) {
        // Formatar total para exibição
        const totalFormatado = totalVenda.toFixed(2).replace('.', ',');
        document.getElementById('totalVendaModal').textContent = `R$ ${totalFormatado}`;
        
        // Limpar campo de valor recebido
        document.getElementById('valorRecebido').value = '';
        document.getElementById('trocoInfo').style.display = 'none';
        document.getElementById('trocoNegativo').style.display = 'none';
        document.getElementById('btnConfirmarTroco').disabled = true;
        
        // Armazenar total da venda para uso posterior
        window.totalVendaAtual = totalVenda;
        
        // Mostrar modal
        const modal = new bootstrap.Modal(document.getElementById('modalTroco'));
        modal.show();
        
        // Focar no campo de valor recebido
        setTimeout(() => {
            document.getElementById('valorRecebido').focus();
        }, 300);
    }

    function calcularTroco() {
        const valorRecebidoInput = document.getElementById('valorRecebido');
        const valorRecebidoStr = valorRecebidoInput.value.replace(/[^\d,]/g, '').replace(',', '.');
        const valorRecebido = parseFloat(valorRecebidoStr) || 0;
        const totalVenda = window.totalVendaAtual || 0;
        
        const trocoInfo = document.getElementById('trocoInfo');
        const trocoNegativo = document.getElementById('trocoNegativo');
        const valorTrocoSpan = document.getElementById('valorTroco');
        const btnConfirmar = document.getElementById('btnConfirmarTroco');
        
        if (valorRecebido > 0) {
            const troco = valorRecebido - totalVenda;
            
            if (troco >= 0) {
                // Troco positivo ou zero
                trocoInfo.style.display = 'block';
                trocoNegativo.style.display = 'none';
                valorTrocoSpan.textContent = `R$ ${troco.toFixed(2).replace('.', ',')}`;
                valorTrocoSpan.className = 'h4 mb-0 text-success fw-bold';
                btnConfirmar.disabled = false;
            } else {
                // Valor insuficiente
                trocoInfo.style.display = 'block';
                trocoNegativo.style.display = 'block';
                valorTrocoSpan.textContent = `R$ ${Math.abs(troco).toFixed(2).replace('.', ',')}`;
                valorTrocoSpan.className = 'h4 mb-0 text-danger fw-bold';
                btnConfirmar.disabled = true;
            }
        } else {
            trocoInfo.style.display = 'none';
            trocoNegativo.style.display = 'none';
            btnConfirmar.disabled = true;
        }
    }

    function confirmarVendaDinheiro() {
        const valorRecebidoInput = document.getElementById('valorRecebido');
        const valorRecebidoStr = valorRecebidoInput.value.replace(/[^\d,]/g, '').replace(',', '.');
        const valorRecebido = parseFloat(valorRecebidoStr) || 0;
        const totalVenda = window.totalVendaAtual || 0;
        
        if (valorRecebido < totalVenda) {
            alert('O valor recebido deve ser maior ou igual ao total da venda!');
            return;
        }
        
        // Calcular troco dado
        const trocoDado = valorRecebido - totalVenda;
        
        // Armazenar troco para uso no processarVenda
        window.trocoDadoAtual = trocoDado;
        
        // Fechar modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('modalTroco'));
        modal.hide();
        
        // Processar venda
        processarVenda();
    }

    function cancelarVenda() {
        // Reabilitar botão finalizar
        habilita();
    }

    function processarVenda() {
        desabilita();
        
            const dados = {
            pessoa_id: ID_PESSOA_DEFAULT, // Usar pessoa "Default" (ID 1)
            tipo_venda: tipoPagamentoSelecionado,
                itens: carrinho
            };
        
        // Se for venda em dinheiro, incluir o troco dado
        if (tipoPagamentoSelecionado === 'dinheiro' && window.trocoDadoAtual !== undefined) {
            dados.troco_dado = window.trocoDadoAtual;
        }
        
        // Se for cortesia, incluir a observação
        if (tipoPagamentoSelecionado === 'cortesia') {
            const observacaoInput = document.getElementById('observacao-cortesia');
            const observacao = observacaoInput ? observacaoInput.value.trim() : '';
            dados.observacao = observacao;
        }
        
            fetch('api/finalizar_venda.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(dados)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Venda finalizada com sucesso!');
                // Limpar variáveis temporárias
                window.totalVendaAtual = undefined;
                window.trocoDadoAtual = undefined;
                    limparCarrinho(true);
                // Limpar seleção de tipo de pagamento
                tipoPagamentoSelecionado = null;
                document.querySelectorAll('.btn-payment').forEach(btn => btn.classList.remove('active'));
                
                // Limpar campo de observação se existir
                const observacaoInput = document.getElementById('observacao-cortesia');
                if (observacaoInput) {
                    observacaoInput.value = '';
                    const observacaoContainer = document.getElementById('observacao-cortesia-container');
                    if (observacaoContainer) {
                        observacaoContainer.style.display = 'none';
                    }
                }
                
                // Atualizar página para recarregar estoque
                    location.reload();
                } else {
                    alert('Erro: ' + data.message);
                    habilita();
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro ao finalizar a venda');
                habilita();
            });
    }

    function limparCarrinho(silencioso) {
        if (!silencioso && !confirm('Tem certeza que deseja limpar o carrinho?')) {
            return;
        }
        carrinho = [];
        produtos.forEach(produto => {
            const input = document.getElementById(`qtd_${produto.id}`);
            if (input) input.value = 0;
        });
        
        // Limpar campo de observação se existir
        const observacaoInput = document.getElementById('observacao-cortesia');
        if (observacaoInput) {
            observacaoInput.value = '';
            const observacaoContainer = document.getElementById('observacao-cortesia-container');
            if (observacaoContainer) {
                observacaoContainer.style.display = 'none';
            }
        }
        
        atualizarCarrinho();
    }

    function cardClick(event, idProduto) {
        if (!caixaAberto) {
            return; // Não permitir se caixa fechado
        }
        
        // Evita conflito se clicar nos controles de quantidade
        if (
            event.target.closest('.quantidade-controls') ||
            event.target.classList.contains('quantidade-input') ||
            event.target.tagName === 'BUTTON'
        ) {
            return;
        }
        aumentarQuantidade(idProduto);
    }
</script>

<?php include 'includes/footer.php'; ?>
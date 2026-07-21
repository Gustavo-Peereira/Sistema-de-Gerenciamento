<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_produtos');

$stmt = $pdo->query("
    SELECT id, nome_produto, codigo_barras, preco
    FROM loja_produtos
    WHERE codigo_barras IS NOT NULL
      AND TRIM(codigo_barras) <> ''
    ORDER BY nome_produto
");
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selecionados = [];
$etiquetas = [];
$totalEtiquetas = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['limpar_preview'])) {
        $_SESSION['alerta'] = [
            'tipo' => 'info',
            'mensagem' => 'Pré-visualização limpa.'
        ];
    } else {
        $qtdMap = $_POST['qtd'] ?? [];
        foreach ($produtos as $produto) {
            $id = (int) $produto['id'];
            $qtd = isset($qtdMap[$id]) ? (int) $qtdMap[$id] : 0;
            if ($qtd <= 0) {
                continue;
            }

            if ($qtd > 500) {
                $qtd = 500;
            }

            $selecionados[$id] = $qtd;
            for ($i = 0; $i < $qtd; $i++) {
                $etiquetas[] = $produto;
            }
            $totalEtiquetas += $qtd;
        }

        if ($totalEtiquetas === 0) {
            $_SESSION['alerta'] = [
                'tipo' => 'warning',
                'mensagem' => 'Informe a quantidade de etiquetas para ao menos um produto.'
            ];
        } elseif ($totalEtiquetas > 3000) {
            $_SESSION['alerta'] = [
                'tipo' => 'danger',
                'mensagem' => 'Limite máximo de 3000 etiquetas por geração.'
            ];
            $etiquetas = [];
            $totalEtiquetas = 0;
        } else {
            $_SESSION['alerta'] = [
                'tipo' => 'success',
                'mensagem' => "Pré-visualização gerada com {$totalEtiquetas} etiqueta(s)."
            ];
        }
    }
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 etiquetas-page-header no-print">
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-upc-scan" style="color:var(--loja-gold);"></i> Etiquetas de Código de Barras
        </h1>
    </div>

    <p class="text-muted mb-4 etiquetas-page-subtitle no-print"    ">
        Selecione os produtos com código de barras, informe a quantidade de etiquetas e gere a pré-visualização para impressão.
    </p>

    <?php mostrarAlerta(); ?>

    <form method="POST" class="card shadow-sm mb-4 no-print">
        <div class="card-body">
            <div class="row g-3 mb-3" style="align-items: center !important; margin-bottom: 0 !important;">
                <div class="col-md-8">
                    <label class="form-label small fw-bold">Colar quantidades em lote</label>
                    <textarea id="qtdLoteInput" class="form-control" rows="3" placeholder="Exemplo (1 por linha):&#10;7891234567890;2&#10;7890000000001;10&#10;15;3"></textarea>
                    <small class="text-muted">
                        Formatos aceitos: (<code>codigo;quantidade</code>), (<code>codigo=quantidade</code>), (<code>id;quantidade</code>).
                    </small>
                </div>
                <div class="col-md-4 d-grid gap-2">
                    <button type="button" class="btn btn-outline-secondary" id="btnAplicarLote">
                        <i class="bi bi-clipboard-check"></i> Aplicar lote
                    </button>
                    <button type="button" class="btn btn-outline-danger" id="btnLimparQtd">
                        <i class="bi bi-eraser"></i> Limpar quantidades
                    </button>
                </div>
            </div>

            <div class="table-responsive border rounded">
                <table class="table table-loja mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width:80px;">#</th>
                            <th>Produto</th>
                            <th style="width:210px;">Código de barras</th>
                            <th class="text-end" style="width:130px;">Preço</th>
                            <th style="width:170px;">Qtd. etiquetas</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($produtos)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Nenhum produto com código de barras cadastrado.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produtos as $produto): ?>
                            <?php
                            $id = (int) $produto['id'];
                            $qtdAtual = (int) ($selecionados[$id] ?? 0);
                            ?>
                            <tr data-produto-id="<?= $id ?>" data-codigo="<?= htmlspecialchars((string) $produto['codigo_barras']) ?>">
                                <td>#<?= $id ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($produto['nome_produto']) ?></strong>
                                </td>
                                <td><code><?= htmlspecialchars($produto['codigo_barras']) ?></code></td>
                                <td class="text-end fw-bold">R$ <?= number_format((float) $produto['preco'], 2, ',', '.') ?></td>
                                <td>
                                    <input
                                        type="number"
                                        min="0"
                                        max="500"
                                        step="1"
                                        class="form-control form-control-sm etiqueta-qtd-input"
                                        name="qtd[<?= $id ?>]"
                                        value="<?= $qtdAtual ?>"
                                    >
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
          
            <button type="submit" class="btn btn-loja-primary">
                <i class="bi bi-eye"></i> Gerar pré-visualização
            </button>
        </div>
    </form>

    <section class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="h6 mb-0" style="color: #e4c97a !important; ">Pré-visualização para impressão</h2>
            <div class="d-flex align-items-center gap-2 no-print">
                <form method="POST" class="mb-0">
                    <input type="hidden" name="limpar_preview" value="1">
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-trash3"></i> Limpar pré-visualização
                    </button>
                </form>
                <button type="button" class="btn btn-sm btn-loja-secondary" onclick="window.print()">
                    <i class="bi bi-printer"></i> Imprimir
                </button>
            </div>
            <span class="badge text-bg-secondary"><?= (int) $totalEtiquetas ?> etiqueta(s)</span>
        </div>
        <div class="card-body">
            <?php if (empty($etiquetas)): ?>
                <p class="text-muted mb-0">Preencha as quantidades e clique em <strong>Gerar pré-visualização</strong>.</p>
            <?php else: ?>
                <div class="etiquetas-grid" id="etiquetasGrid">
                    <?php foreach ($etiquetas as $etq): ?>
                        <article class="etiqueta-item">
                            <div class="etiqueta-nome"><?= htmlspecialchars($etq['nome_produto']) ?></div>
                            <svg class="barcode-svg" data-code="<?= htmlspecialchars((string) $etq['codigo_barras']) ?>"></svg>
                            <div class="etiqueta-preco">R$ <?= number_format((float) $etq['preco'], 2, ',', '.') ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<style>
.etiquetas-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 10px;
}

.etiqueta-item {
    border: 1px dashed #b6bdc8;
    border-radius: 10px;
    background: #fff;
    padding: 8px;
    min-height: 118px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.etiqueta-nome {
    font-size: 0.72rem;
    font-weight: 700;
    color: #1b2a4a;
    line-height: 1.2;
    min-height: 1.8em;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.barcode-svg {
    width: 100%;
    height: 44px;
}

.etiqueta-preco {
    font-size: 0.84rem;
    font-weight: 700;
    color: #1b2a4a;
    text-align: center;
}

@media print {
    .no-print,
    .etiquetas-page-header,
    .etiquetas-page-subtitle,
    .loja-sidebar,
    .loja-sidebar-backdrop,
    .loja-mobile-topbar,
    .card-header,
    .card-header .badge,
    .card-header h2,
    .user-menu,
    .user-menu-dropdown,
    .main-wrapper > .alert {
        display: none !important;
    }

    body {
        background: #fff !important;
    }

    .loja-main {
        margin-left: 0 !important;
    }

    .main-wrapper {
        padding: 0 !important;
    }

    .container-fluid {
        padding: 0 !important;
    }

    .card {
        border: none !important;
        box-shadow: none !important;
    }

    .card-body {
        padding: 0 !important;
    }

    .etiquetas-grid {
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
    }

    .etiqueta-item {
        border: 1px solid #dfe3e8;
        border-radius: 0;
        min-height: 98px;
        break-inside: avoid;
        page-break-inside: avoid;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
function normalizarCodigo(valor) {
    return String(valor || '').trim();
}

function renderizarCodigos() {
    document.querySelectorAll('.barcode-svg').forEach(function(svg) {
        var codigo = normalizarCodigo(svg.dataset.code);
        if (!codigo) {
            svg.outerHTML = '<div class="text-danger small">Sem código</div>';
            return;
        }
        try {
            JsBarcode(svg, codigo, {
                format: 'CODE128',
                lineColor: '#000',
                width: 1.55,
                height: 40,
                displayValue: true,
                fontSize: 12,
                margin: 0
            });
        } catch (err) {
            svg.outerHTML = '<div class="text-danger small">Código inválido: ' + codigo + '</div>';
        }
    });
}

function aplicarLoteQuantidades() {
    var textarea = document.getElementById('qtdLoteInput');
    if (!textarea) return;
    var linhas = textarea.value.split(/\r?\n/);
    var aplicadas = 0;
    var naoEncontradas = [];

    linhas.forEach(function(linha) {
        var bruto = String(linha || '').trim();
        if (!bruto) return;

        var m = bruto.match(/^(.+?)[;,\t|=:\-xX]+(\d+)$/);
        if (!m) return;

        var chave = m[1].trim();
        var qtd = parseInt(m[2], 10);
        if (!Number.isFinite(qtd) || qtd < 0) return;
        if (qtd > 500) qtd = 500;

        var row = document.querySelector('tr[data-produto-id="' + chave + '"]');
        if (!row) {
            row = document.querySelector('tr[data-codigo="' + chave.replace(/"/g, '\\"') + '"]');
        }

        if (!row) {
            naoEncontradas.push(chave);
            return;
        }

        var input = row.querySelector('.etiqueta-qtd-input');
        if (input) {
            input.value = String(qtd);
            aplicadas++;
        }
    });

    if (naoEncontradas.length) {
        alert('Alguns códigos/ids não foram encontrados: ' + naoEncontradas.slice(0, 8).join(', '));
    } else if (aplicadas > 0) {
        alert('Quantidades aplicadas em ' + aplicadas + ' produto(s).');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    renderizarCodigos();

    var btnAplicar = document.getElementById('btnAplicarLote');
    if (btnAplicar) {
        btnAplicar.addEventListener('click', aplicarLoteQuantidades);
    }

    var btnLimpar = document.getElementById('btnLimparQtd');
    if (btnLimpar) {
        btnLimpar.addEventListener('click', function() {
            document.querySelectorAll('.etiqueta-qtd-input').forEach(function(input) {
                input.value = '0';
            });
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>

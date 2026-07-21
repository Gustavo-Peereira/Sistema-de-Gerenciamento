<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';
require_once 'includes/loja_produto_imagem.php';
require_once 'includes/loja_auditoria.php';

verificarPermissao('gerenciar_produtos');

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: produtos.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM loja_produtos WHERE id = ?");
$stmt->execute([$id]);
$prod = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$prod) {
    header('Location: produtos.php');
    exit;
}

$stmt_cats = $pdo->query("SELECT * FROM loja_categorias ORDER BY nome");
$categorias = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erro = '';
    $nome           = trim($_POST['nome_produto'] ?? '');
    $codigo_barras  = trim($_POST['codigo_barras'] ?? '') ?: null;
    $descricao      = trim($_POST['descricao'] ?? '');
    $preco          = floatval(str_replace(',', '.', $_POST['preco'] ?? '0'));
    $preco_custo    = trim($_POST['preco_custo'] ?? '');
    $preco_custo    = $preco_custo !== '' ? floatval(str_replace(',', '.', $preco_custo)) : null;
    $estoque_minimo = intval($_POST['estoque_minimo'] ?? 0);
    $estoque_maximo = trim($_POST['estoque_maximo'] ?? '');
    $estoque_maximo = $estoque_maximo !== '' ? intval($estoque_maximo) : null;
    $categoria      = intval($_POST['categoria_id'] ?? 0) ?: null;
    if (array_key_exists('fornecedor_id', $_POST)) {
        $fornecedor_id = intval($_POST['fornecedor_id'] ?? 0) ?: null;
    } else {
        $rawF = $prod['fornecedor_id'] ?? null;
        $fornecedor_id = ($rawF !== null && $rawF !== '') ? (int) $rawF : null;
        if ($fornecedor_id === 0) {
            $fornecedor_id = null;
        }
    }
    $ativo          = intval($_POST['ativo'] ?? 1);
    $bloqueado      = intval($_POST['bloqueado'] ?? 0);

    $oldFornecedor = isset($prod['fornecedor_id']) ? ($prod['fornecedor_id'] !== null ? (int) $prod['fornecedor_id'] : null) : null;
    if (empty($nome) || $preco <= 0) {
        $erro = 'Nome e preço são obrigatórios.';
    }
    if (!$erro && $codigo_barras) {
        $chk = $pdo->prepare('SELECT id FROM loja_produtos WHERE codigo_barras = ? AND id != ? LIMIT 1');
        $chk->execute([$codigo_barras, $id]);
        if ($chk->fetch()) {
            $erro = 'Já existe outro produto com este código de barras.';
        }
    }

    if ($erro) {
        exibirAlerta($erro, 'danger');
    } else {
        try {
            $imgPath = $prod['imagem_path'] ?? null;
            $newImg = loja_produto_salvar_imagem($_FILES['imagem'] ?? null, $id);
            if ($newImg) {
                if ($imgPath) {
                    loja_produto_remover_imagem($imgPath);
                }
                $imgPath = $newImg;
            }
            $stmt = $pdo->prepare("
                UPDATE loja_produtos SET
                    nome_produto = ?, codigo_barras = ?, descricao = ?, imagem_path = ?,
                    preco = ?, preco_custo = ?, estoque_minimo = ?, estoque_maximo = ?,
                    categoria_id = ?, fornecedor_id = ?, ativo = ?, bloqueado = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $nome,
                $codigo_barras,
                $descricao ?: null,
                $imgPath,
                $preco,
                $preco_custo,
                $estoque_minimo,
                $estoque_maximo,
                $categoria,
                $fornecedor_id,
                $ativo,
                $bloqueado,
                $id,
            ]);
            if ($oldFornecedor !== $fornecedor_id) {
                loja_auditoria_registrar($pdo, 'atualizar', 'produto_fornecedor', (string) $id, [
                    'de' => $oldFornecedor,
                    'para' => $fornecedor_id,
                ]);
            }
            exibirAlerta('Produto atualizado!', 'success');
            header('Location: produtos.php');
            exit;
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Unknown column') !== false && strpos($e->getMessage(), 'fornecedor_id') !== false) {
                exibirAlerta('Execute database/migracao_loja_fornecedores_encomendas_compras.sql para o campo fornecedor.', 'danger');
            } elseif (strpos($e->getMessage(), 'Unknown column') !== false) {
                exibirAlerta('Execute database/migracao_loja_sp_store_plano.sql para novos campos de produto.', 'danger');
            } else {
                exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
            }
        }
    }
    $stmt = $pdo->prepare("SELECT * FROM loja_produtos WHERE id = ?");
    $stmt->execute([$id]);
    $prod = $stmt->fetch(PDO::FETCH_ASSOC);
}

$fornecedores = [];
$fornecedores_tabela_ok = false;
try {
    $fornecedores = $pdo->query(
        "SELECT id, nome, nome_fantasia, ativo FROM loja_fornecedores WHERE ativo = 1 ORDER BY nome"
    )->fetchAll(PDO::FETCH_ASSOC);
    $fornecedores_tabela_ok = true;
} catch (PDOException $e) {
    $fornecedores = [];
}
if ($fornecedores_tabela_ok) {
    $pfidMerge = (int) ($prod['fornecedor_id'] ?? 0);
    if ($pfidMerge > 0) {
        $idsMerge = array_map('intval', array_column($fornecedores, 'id'));
        if (!in_array($pfidMerge, $idsMerge, true)) {
            try {
                $stF = $pdo->prepare('SELECT id, nome, nome_fantasia, ativo FROM loja_fornecedores WHERE id = ?');
                $stF->execute([$pfidMerge]);
                $extraForn = $stF->fetch(PDO::FETCH_ASSOC);
                if ($extraForn) {
                    array_unshift($fornecedores, $extraForn);
                }
            } catch (PDOException $e) {
            }
        }
    }
}

include 'includes/header.php';
$imagemUrl = !empty($prod['imagem_path']) ? htmlspecialchars($prod['imagem_path'], ENT_QUOTES, 'UTF-8') : '';

$categoriaNomeSidebar = 'Sem categoria';
foreach ($categorias as $cat) {
    if ((string) ($prod['categoria_id'] ?? '') === (string) $cat['id']) {
        $categoriaNomeSidebar = $cat['nome'];
        break;
    }
}
$precoExibir = number_format((float) $prod['preco'], 2, ',', '.');
$precoCustoExibir = '';
if (isset($prod['preco_custo']) && $prod['preco_custo'] !== null && $prod['preco_custo'] !== '') {
    $precoCustoExibir = number_format((float) $prod['preco_custo'], 2, ',', '.');
}
?>

<style>
.produto-edit-page .produto-edit-card,
.produto-edit-page .produto-info-card {
    border-radius: 14px;
    border: 1px solid rgba(27, 42, 74, 0.08);
}
.produto-edit-page .form-label {
    color: var(--loja-dark);
    font-weight: 700;
    font-size: 0.9rem;
    margin-bottom: 0.35rem;
}
.produto-edit-page .form-control,
.produto-edit-page .form-select {
    border-radius: 10px;
    border-color: #dee2e6;
    padding: 0.55rem 0.85rem;
}
.produto-edit-page .input-group-text.preco-prefix {
    background: #f3e6b8;
    border-color: #dee2e6;
    color: var(--loja-dark);
    font-weight: 600;
    border-radius: 10px 0 0 10px;
}
.produto-edit-page .produto-info-header {
    background: #f3e6b8;
    border-bottom: none;
    border-radius: 14px 14px 0 0;
    padding: 0.85rem 1.25rem;
    color: var(--loja-dark);
    font-size: 1.05rem;
}
.produto-edit-page .produto-info-card .card-body {
    padding: 1.25rem;
}
.produto-edit-page .info-label {
    color: var(--loja-dark);
    font-weight: 700;
    font-size: 0.88rem;
    margin-bottom: 0.15rem;
}
.produto-edit-page .info-value {
    color: #4a5568;
    font-size: 0.95rem;
}
.produto-edit-page .btn-voltar-produto {
    border-radius: 10px;
    padding: 0.45rem 1.1rem;
    font-weight: 500;
}
.produto-edit-page .btn-salvar-produto {
    border-radius: 10px;
    padding: 0.55rem 1.75rem;
    font-weight: 600;
}
.produto-edit-page .secao-detalhes {
    border-top: 1px solid rgba(27, 42, 74, 0.1);
    margin-top: 1.5rem;
    padding-top: 1.25rem;
}
</style>

<div class="container-fluid py-4 produto-edit-page">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h2 mb-0 fw-bold" style="color:var(--loja-dark);">Editar Produto</h1>
        <a href="produtos.php" class="btn btn-outline-secondary btn-voltar-produto">
            <i class="bi bi-arrow-left"></i> Voltar
        </a>
    </div>

    <?php mostrarAlerta(); ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="card shadow-sm produto-edit-card">
                <div class="card-body p-4">
                    <form method="POST" enctype="multipart/form-data" id="formProdutoEdit">
                        <div class="row g-3 mb-3">
                            <div class="col-lg-6">
                                <label class="form-label" for="fldNome">Nome do Produto <span class="text-danger">*</span></label>
                                <input type="text" name="nome_produto" id="fldNome" class="form-control" required
                                       value="<?= htmlspecialchars($prod['nome_produto']) ?>">
                            </div>
                            <div class="col-lg-3">
                                <label class="form-label" for="fldCategoria">Categoria</label>
                                <select name="categoria_id" id="fldCategoria" class="form-select">
                                    <option value="">Sem categoria</option>
                                    <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (string) $prod['categoria_id'] === (string) $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['nome']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-3">
                                <label class="form-label" for="fldPreco">Preço <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text preco-prefix">R$</span>
                                    <input type="text" name="preco" id="fldPreco" class="form-control" required
                                           inputmode="decimal" autocomplete="off"
                                           value="<?= htmlspecialchars($precoExibir) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-2">
                            <div class="col-lg-4">
                                <label class="form-label" for="fldEstoque">Estoque</label>
                                <input type="text" id="fldEstoque" class="form-control bg-light" readonly
                                       value="<?= (int) $prod['estoque'] ?>">
                                <div class="form-text">
                                    <a href="produtos_ajuste_estoque.php?id=<?= $id ?>">Ajustar estoque</a>
                                </div>
                            </div>
                        </div>

                        <div class="secao-detalhes">
                            <h6 class="fw-bold mb-3" style="color:var(--loja-dark);">Detalhes adicionais</h6>
                            <div class="mb-3">
                                <label class="form-label">Código de barras (EAN)</label>
                                <input type="text" name="codigo_barras" class="form-control" maxlength="32"
                                       value="<?= htmlspecialchars($prod['codigo_barras'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Descrição</label>
                                <textarea name="descricao" class="form-control" rows="3"><?= htmlspecialchars($prod['descricao'] ?? '') ?></textarea>
                            </div>
                            <?php if ($imagemUrl): ?>
                            <div class="mb-3">
                                <label class="form-label">Imagem atual</label><br>
                                <img src="<?= $imagemUrl ?>" alt="" class="img-thumbnail" style="max-height:120px;">
                            </div>
                            <?php endif; ?>
                            <div class="mb-3">
                                <label class="form-label">Nova imagem</label>
                                <input type="file" name="imagem" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Preço custo (R$)</label>
                                    <div class="input-group">
                                        <span class="input-group-text preco-prefix">R$</span>
                                        <input type="text" name="preco_custo" class="form-control" inputmode="decimal"
                                               value="<?= htmlspecialchars($precoCustoExibir) ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Estoque mínimo</label>
                                    <input type="number" name="estoque_minimo" class="form-control" min="0"
                                           value="<?= (int) ($prod['estoque_minimo'] ?? 0) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Estoque máximo</label>
                                    <input type="number" name="estoque_maximo" class="form-control" min="0"
                                           value="<?= isset($prod['estoque_maximo']) && $prod['estoque_maximo'] !== null ? (int) $prod['estoque_maximo'] : '' ?>"
                                           placeholder="Opcional">
                                </div>
                                <?php if ($fornecedores_tabela_ok): ?>
                                <div class="col-md-6">
                                    <label class="form-label">Fornecedor</label>
                                    <select name="fornecedor_id" class="form-select">
                                        <option value="">—</option>
                                        <?php
                                        $pfid = (int) ($prod['fornecedor_id'] ?? 0);
                                        foreach ($fornecedores as $f):
                                            $suf = (isset($f['ativo']) && !(int) $f['ativo']) ? ' (inativo)' : '';
                                        ?>
                                        <option value="<?= (int) $f['id'] ?>" <?= $pfid === (int) $f['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($f['nome']) ?><?= !empty($f['nome_fantasia']) ? ' (' . htmlspecialchars($f['nome_fantasia']) . ')' : '' ?><?= $suf ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php endif; ?>
                                <div class="col-md-6">
                                    <label class="form-label">Status</label>
                                    <select name="ativo" class="form-select">
                                        <option value="1" <?= $prod['ativo'] ? 'selected' : '' ?>>Ativo</option>
                                        <option value="0" <?= !$prod['ativo'] ? 'selected' : '' ?>>Inativo</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Bloqueado</label>
                                    <select name="bloqueado" class="form-select">
                                        <option value="0" <?= !$prod['bloqueado'] ? 'selected' : '' ?>>Não</option>
                                        <option value="1" <?= $prod['bloqueado'] ? 'selected' : '' ?>>Sim</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4 pt-2">
                            <button type="submit" class="btn btn-loja-primary btn-salvar-produto">
                                <i class="bi bi-check-lg"></i> Salvar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm produto-info-card">
                <div class="card-header produto-info-header border-0">
                    Informações
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="info-label">Categoria</div>
                        <div class="info-value" id="infoCategoria">
                            <i class="bi bi-basket me-1"></i><span><?= htmlspecialchars($categoriaNomeSidebar) ?></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Preço</div>
                        <div class="info-value" id="infoPreco">R$ <?= htmlspecialchars($precoExibir) ?></div>
                    </div>
                    <div class="mb-0">
                        <div class="info-label">Estoque</div>
                        <div class="info-value" id="infoEstoque"><?= (int) $prod['estoque'] ?> unidade(s)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var fldNome = document.getElementById('fldNome');
    var fldCategoria = document.getElementById('fldCategoria');
    var fldPreco = document.getElementById('fldPreco');
    var infoCategoria = document.getElementById('infoCategoria');
    var infoPreco = document.getElementById('infoPreco');

    function textoCategoria() {
        if (!fldCategoria || !fldCategoria.options.length) return 'Sem categoria';
        var opt = fldCategoria.options[fldCategoria.selectedIndex];
        return opt && opt.value ? opt.textContent.trim() : 'Sem categoria';
    }

    function textoPreco() {
        var v = (fldPreco && fldPreco.value) ? fldPreco.value.trim() : '0,00';
        if (v.indexOf(',') === -1 && v.indexOf('.') !== -1) {
            v = v.replace('.', ',');
        }
        return 'R$ ' + v;
    }

    function atualizarPainel() {
        if (infoCategoria) {
            infoCategoria.innerHTML = '<i class="bi bi-basket me-1"></i><span>' + textoCategoria() + '</span>';
        }
        if (infoPreco) {
            infoPreco.textContent = textoPreco();
        }
    }

    fldCategoria?.addEventListener('change', atualizarPainel);
    fldPreco?.addEventListener('input', atualizarPainel);
    fldNome?.addEventListener('input', atualizarPainel);
})();
</script>

<?php include 'includes/footer.php'; ?>

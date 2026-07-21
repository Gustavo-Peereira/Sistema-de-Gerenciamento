<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_produtos');

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: produtos.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM bazar_produtos WHERE id = ?');
$stmt->execute([$id]);
$prod = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$prod) {
    header('Location: produtos.php');
    exit;
}

$stmt_cats = $pdo->query('SELECT * FROM bazar_categorias ORDER BY nome');
$categorias = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome      = trim($_POST['nome_produto'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $preco     = floatval(str_replace(',', '.', $_POST['preco'] ?? '0'));
    $categoria = intval($_POST['categoria_id'] ?? 0) ?: null;
    $ativo     = intval($_POST['ativo'] ?? 1);
    $bloqueado = intval($_POST['bloqueado'] ?? 0);

    if (empty($nome) || $preco <= 0) {
        exibirAlerta('Nome e preço são obrigatórios.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare(
                'UPDATE bazar_produtos SET nome_produto=?, descricao=?, preco=?, categoria_id=?, ativo=?, bloqueado=? WHERE id=?'
            );
            $stmt->execute([$nome, $descricao ?: null, $preco, $categoria, $ativo, $bloqueado, $id]);
            exibirAlerta('Produto atualizado!', 'success');
            header('Location: produtos.php');
            exit;
        } catch (PDOException $e) {
            exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
        }
    }
    $stmt = $pdo->prepare('SELECT * FROM bazar_produtos WHERE id = ?');
    $stmt->execute([$id]);
    $prod = $stmt->fetch(PDO::FETCH_ASSOC);
}

$categoriaNomeSidebar = 'Sem categoria';
foreach ($categorias as $cat) {
    if ((string) ($prod['categoria_id'] ?? '') === (string) $cat['id']) {
        $categoriaNomeSidebar = $cat['nome'];
        break;
    }
}
$precoExibir = number_format((float) $prod['preco'], 2, ',', '.');

include 'includes/header.php';
?>

<div class="container-fluid py-4 bazar-edit-page">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h2 mb-0 fw-bold" style="color:var(--bazar-dark);">Editar Produto</h1>
        <a href="produtos.php" class="btn btn-outline-secondary btn-voltar-edit">
            <i class="bi bi-arrow-left"></i> Voltar
        </a>
    </div>

    <?php mostrarAlerta(); ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="card shadow-sm bazar-edit-card">
                <div class="card-body p-4">
                    <form method="POST" id="formProdutoEdit">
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
                                    <option value="<?= (int) $cat['id'] ?>" <?= (string) $prod['categoria_id'] === (string) $cat['id'] ? 'selected' : '' ?>>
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
                                    <a href="produtos_ajuste_estoque.php?id=<?= (int) $id ?>">Ajustar estoque</a>
                                </div>
                            </div>
                        </div>

                        <div class="secao-detalhes">
                            <h6 class="fw-bold mb-3" style="color:var(--bazar-dark);">Detalhes adicionais</h6>
                            <div class="mb-3">
                                <label class="form-label">Descrição</label>
                                <textarea name="descricao" class="form-control" rows="3"><?= htmlspecialchars($prod['descricao'] ?? '') ?></textarea>
                            </div>
                            <div class="row g-3">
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
                            <button type="submit" class="btn btn-bazar-primary btn-salvar-edit">
                                <i class="bi bi-check-lg"></i> Salvar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm bazar-info-card">
                <div class="card-header bazar-info-header border-0">Informações</div>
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
(function () {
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
})();
</script>

<?php include 'includes/footer.php'; ?>

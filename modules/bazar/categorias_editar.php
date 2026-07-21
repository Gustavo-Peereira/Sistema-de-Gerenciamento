<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_categorias');

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: categorias.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM bazar_categorias WHERE id = ?');
$stmt->execute([$id]);
$cat = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$cat) {
    header('Location: categorias.php');
    exit;
}

$stmtCount = $pdo->prepare('SELECT COUNT(*) FROM bazar_produtos WHERE categoria_id = ?');
$stmtCount->execute([$id]);
$qtdProdutos = (int) $stmtCount->fetchColumn();

$iconeAtual = normalizarIcone($cat['icone'] ?? 'tag');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = trim($_POST['nome'] ?? '');
    $icone = trim($_POST['icone'] ?? 'tag');
    $ordem = intval($_POST['ordem'] ?? 0);

    if (empty($nome)) {
        exibirAlerta('Nome é obrigatório.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE bazar_categorias SET nome = ?, icone = ?, ordem = ? WHERE id = ?');
            $stmt->execute([$nome, normalizarIcone($icone), $ordem, $id]);
            exibirAlerta('Categoria atualizada!', 'success');
            header('Location: categorias.php');
            exit;
        } catch (PDOException $e) {
            exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
        }
    }
    $stmt = $pdo->prepare('SELECT * FROM bazar_categorias WHERE id = ?');
    $stmt->execute([$id]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);
    $iconeAtual = normalizarIcone($cat['icone'] ?? 'tag');
}

include 'includes/header.php';
?>

<div class="container-fluid py-4 bazar-edit-page">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h2 mb-0 fw-bold" style="color:var(--bazar-dark);">Editar Categoria</h1>
        <a href="categorias.php" class="btn btn-outline-secondary btn-voltar-edit">
            <i class="bi bi-arrow-left"></i> Voltar
        </a>
    </div>

    <?php mostrarAlerta(); ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="card shadow-sm bazar-edit-card">
                <div class="card-body p-4">
                    <form method="POST" id="formCategoriaEdit">
                        <div class="row g-3 mb-3">
                            <div class="col-lg-8">
                                <label class="form-label" for="fldNome">Nome da categoria <span class="text-danger">*</span></label>
                                <input type="text" name="nome" id="fldNome" class="form-control" required
                                       value="<?= htmlspecialchars($cat['nome']) ?>">
                            </div>
                            <div class="col-lg-4">
                                <label class="form-label" for="fldOrdem">Ordem</label>
                                <input type="number" name="ordem" id="fldOrdem" class="form-control"
                                       value="<?= (int) $cat['ordem'] ?>" min="0">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="fldIcone">Ícone Bootstrap Icons</label>
                            <div class="input-group">
                                <span class="input-group-text preco-prefix"><i id="previewIcon" class="bi bi-<?= htmlspecialchars($iconeAtual) ?>"></i></span>
                                <input type="text" name="icone" id="fldIcone" class="form-control"
                                       value="<?= htmlspecialchars($iconeAtual) ?>" placeholder="ex.: basket">
                            </div>
                            <div class="form-text">Nome sem o prefixo <code>bi-</code></div>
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
                        <div class="info-label">Nome</div>
                        <div class="info-value" id="infoNome"><?= htmlspecialchars($cat['nome']) ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Ícone</div>
                        <div class="info-value" id="infoIcone">
                            <i class="bi bi-<?= htmlspecialchars($iconeAtual) ?> me-1" id="infoIconeGlyph"></i>
                            <span id="infoIconeNome"><?= htmlspecialchars($iconeAtual) ?></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Ordem</div>
                        <div class="info-value" id="infoOrdem"><?= (int) $cat['ordem'] ?></div>
                    </div>
                    <div class="mb-0">
                        <div class="info-label">Produtos vinculados</div>
                        <div class="info-value"><?= $qtdProdutos ?> produto(s)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var fldNome = document.getElementById('fldNome');
    var fldOrdem = document.getElementById('fldOrdem');
    var fldIcone = document.getElementById('fldIcone');
    var previewIcon = document.getElementById('previewIcon');
    var infoNome = document.getElementById('infoNome');
    var infoOrdem = document.getElementById('infoOrdem');
    var infoIconeNome = document.getElementById('infoIconeNome');
    var infoIconeGlyph = document.getElementById('infoIconeGlyph');

    function syncIcone() {
        var val = (fldIcone && fldIcone.value) ? fldIcone.value.trim() : 'tag';
        if (previewIcon) previewIcon.className = 'bi bi-' + val;
        if (infoIconeGlyph) infoIconeGlyph.className = 'bi bi-' + val + ' me-1';
        if (infoIconeNome) infoIconeNome.textContent = val;
    }

    fldNome?.addEventListener('input', function () {
        if (infoNome) infoNome.textContent = fldNome.value;
    });
    fldOrdem?.addEventListener('input', function () {
        if (infoOrdem) infoOrdem.textContent = fldOrdem.value;
    });
    fldIcone?.addEventListener('input', syncIcone);
})();
</script>

<?php include 'includes/footer.php'; ?>

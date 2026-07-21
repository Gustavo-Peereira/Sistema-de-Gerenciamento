<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_categorias');

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: categorias.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM loja_categorias WHERE id = ?");
$stmt->execute([$id]);
$cat = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$cat) { header('Location: categorias.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = trim($_POST['nome'] ?? '');
    $icone = trim($_POST['icone'] ?? 'tag');
    $ordem = intval($_POST['ordem'] ?? 0);

    if (empty($nome)) {
        exibirAlerta('Nome é obrigatório.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE loja_categorias SET nome = ?, icone = ?, ordem = ? WHERE id = ?");
            $stmt->execute([$nome, normalizarIcone($icone), $ordem, $id]);
            exibirAlerta('Categoria atualizada!', 'success');
            header('Location: categorias.php');
            exit;
        } catch (PDOException $e) {
            exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
        }
    }
}

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:600px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="categorias.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--loja-dark);">Editar Categoria</h1>
    </div>

    <?php mostrarAlerta(); ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nome <span class="text-danger">*</span></label>
                    <input type="text" name="nome" class="form-control" required value="<?= htmlspecialchars($cat['nome']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Ícone Bootstrap Icons</label>
                    <div class="input-group">
                        <span class="input-group-text"><i id="previewIcon" class="bi bi-<?= htmlspecialchars(normalizarIcone($cat['icone'])) ?>"></i></span>
                        <input type="text" name="icone" id="iconeInput" class="form-control" value="<?= htmlspecialchars(normalizarIcone($cat['icone'])) ?>">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">Ordem</label>
                    <input type="number" name="ordem" class="form-control" value="<?= $cat['ordem'] ?>" min="0">
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-loja-primary"><i class="bi bi-save"></i> Salvar</button>
                    <a href="categorias.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('iconeInput')?.addEventListener('input', function() {
    document.getElementById('previewIcon').className = 'bi bi-' + this.value;
});
</script>

<?php include 'includes/footer.php'; ?>

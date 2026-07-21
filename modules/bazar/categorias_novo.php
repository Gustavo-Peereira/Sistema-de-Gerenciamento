<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_categorias');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = trim($_POST['nome'] ?? '');
    $icone = trim($_POST['icone'] ?? 'tag');
    $ordem = intval($_POST['ordem'] ?? 0);

    if (empty($nome)) {
        exibirAlerta('Nome da categoria é obrigatório.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO bazar_categorias (nome, icone, ordem) VALUES (?, ?, ?)");
            $stmt->execute([$nome, normalizarIcone($icone), $ordem]);
            exibirAlerta('Categoria criada com sucesso!', 'success');
            header('Location: categorias.php');
            exit;
        } catch (PDOException $e) {
            exibirAlerta('Erro ao criar categoria: ' . $e->getMessage(), 'danger');
        }
    }
}

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:600px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="categorias.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--bazar-dark);">Nova Categoria</h1>
    </div>

    <?php mostrarAlerta(); ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nome da Categoria <span class="text-danger">*</span></label>
                    <input type="text" name="nome" class="form-control" required placeholder="Ex: Santos, Bíblias, Terços...">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Ícone Bootstrap Icons</label>
                    <input type="text" name="icone" class="form-control" value="tag" placeholder="Ex: bookmark, star, heart">
                    <small class="text-muted">Nome do ícone do Bootstrap Icons (sem o prefixo bi-)</small>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">Ordem de exibição</label>
                    <input type="number" name="ordem" class="form-control" value="0" min="0">
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-bazar-primary"><i class="bi bi-save"></i> Salvar</button>
                    <a href="categorias.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

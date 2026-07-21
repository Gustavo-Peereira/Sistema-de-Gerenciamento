<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_produtos');

$stmt_cats = $pdo->query("SELECT * FROM bazar_categorias ORDER BY nome");
$categorias = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome        = trim($_POST['nome_produto'] ?? '');
    $descricao   = trim($_POST['descricao'] ?? '');
    $preco       = floatval(str_replace(',', '.', $_POST['preco'] ?? '0'));
    $estoque     = intval($_POST['estoque'] ?? 0);
    $categoria   = intval($_POST['categoria_id'] ?? 0) ?: null;
    $ativo       = intval($_POST['ativo'] ?? 1);

    if (empty($nome) || $preco <= 0) {
        exibirAlerta('Nome e preço são obrigatórios.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO bazar_produtos (nome_produto, descricao, preco, estoque, categoria_id, ativo) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nome, $descricao ?: null, $preco, $estoque, $categoria, $ativo]);
            exibirAlerta('Produto criado com sucesso!', 'success');
            header('Location: produtos.php');
            exit;
        } catch (PDOException $e) {
            exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
        }
    }
}

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:700px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="produtos.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--bazar-dark);">Novo Produto</h1>
    </div>
    <?php mostrarAlerta(); ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nome do Produto <span class="text-danger">*</span></label>
                    <input type="text" name="nome_produto" class="form-control" required placeholder="Ex: Terço de Nossa Senhora, Bíblia Sagrada...">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Descrição</label>
                    <textarea name="descricao" class="form-control" rows="3" placeholder="Descrição do produto (opcional)"></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Preço (R$) <span class="text-danger">*</span></label>
                        <input type="number" name="preco" class="form-control" required min="0.01" step="0.01" placeholder="0,00">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Estoque inicial</label>
                        <input type="number" name="estoque" class="form-control" value="0" min="0">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label fw-bold">Categoria</label>
                        <select name="categoria_id" class="form-select">
                            <option value="">Sem categoria</option>
                            <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Status</label>
                        <select name="ativo" class="form-select">
                            <option value="1">Ativo</option>
                            <option value="0">Inativo</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-2">
                    <button type="submit" class="btn btn-bazar-primary"><i class="bi bi-save"></i> Salvar</button>
                    <a href="produtos.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

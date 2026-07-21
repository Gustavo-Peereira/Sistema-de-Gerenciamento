<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';
require_once 'includes/loja_produto_imagem.php';

verificarPermissao('gerenciar_produtos');

$stmt_cats = $pdo->query("SELECT * FROM loja_categorias ORDER BY nome");
$categorias = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

$fornecedores = [];
try {
    $fornecedores = $pdo->query("SELECT id, nome, nome_fantasia FROM loja_fornecedores WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $fornecedores = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome           = trim($_POST['nome_produto'] ?? '');
    $codigo_barras  = trim($_POST['codigo_barras'] ?? '') ?: null;
    $descricao      = trim($_POST['descricao'] ?? '');
    $preco          = floatval(str_replace(',', '.', $_POST['preco'] ?? '0'));
    $preco_custo    = trim($_POST['preco_custo'] ?? '');
    $preco_custo    = $preco_custo !== '' ? floatval(str_replace(',', '.', $preco_custo)) : null;
    $estoque        = intval($_POST['estoque'] ?? 0);
    $estoque_minimo = intval($_POST['estoque_minimo'] ?? 0);
    $estoque_maximo = trim($_POST['estoque_maximo'] ?? '');
    $estoque_maximo = $estoque_maximo !== '' ? intval($estoque_maximo) : null;
    $categoria      = intval($_POST['categoria_id'] ?? 0) ?: null;
    $fornecedor_id  = intval($_POST['fornecedor_id'] ?? 0) ?: null;
    $ativo          = intval($_POST['ativo'] ?? 1);

    $erro = '';
    if (empty($nome) || $preco <= 0) {
        $erro = 'Nome e preço são obrigatórios.';
    }
    if (!$erro && $codigo_barras) {
        $chk = $pdo->prepare('SELECT id FROM loja_produtos WHERE codigo_barras = ? LIMIT 1');
        $chk->execute([$codigo_barras]);
        if ($chk->fetch()) {
            $erro = 'Já existe produto com este código de barras.';
        }
    }

    if ($erro) {
        exibirAlerta($erro, 'danger');
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO loja_produtos (
                    nome_produto, codigo_barras, descricao, preco, preco_custo,
                    estoque, estoque_minimo, estoque_maximo, categoria_id, fornecedor_id, ativo
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $nome,
                $codigo_barras,
                $descricao ?: null,
                $preco,
                $preco_custo,
                $estoque,
                $estoque_minimo,
                $estoque_maximo,
                $categoria,
                $fornecedor_id,
                $ativo,
            ]);
            $newId = (int) $pdo->lastInsertId();
            $imgPath = loja_produto_salvar_imagem($_FILES['imagem'] ?? null, $newId);
            if ($imgPath) {
                $pdo->prepare('UPDATE loja_produtos SET imagem_path = ? WHERE id = ?')->execute([$imgPath, $newId]);
            }
            exibirAlerta('Produto criado com sucesso!', 'success');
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
}

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:700px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="produtos.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--loja-dark);">Novo Produto</h1>
    </div>
    <?php mostrarAlerta(); ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nome do Produto <span class="text-danger">*</span></label>
                    <input type="text" name="nome_produto" class="form-control" required placeholder="Ex: Terço de Nossa Senhora...">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Código de barras (EAN)</label>
                    <input type="text" name="codigo_barras" class="form-control" maxlength="32" placeholder="Opcional — leitura no PDV">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Descrição</label>
                    <textarea name="descricao" class="form-control" rows="3"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Imagem do produto</label>
                    <input type="file" name="imagem" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Preço venda (R$) <span class="text-danger">*</span></label>
                        <input type="number" name="preco" class="form-control" required min="0.01" step="0.01">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Preço custo (R$)</label>
                        <input type="number" name="preco_custo" class="form-control" min="0" step="0.01" placeholder="Opcional">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Estoque inicial</label>
                        <input type="number" name="estoque" class="form-control" value="0" min="0">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Estoque mínimo (alerta)</label>
                        <input type="number" name="estoque_minimo" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Estoque máximo</label>
                        <input type="number" name="estoque_maximo" class="form-control" min="0" placeholder="Opcional">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Categoria</label>
                        <select name="categoria_id" class="form-select">
                            <option value="">Sem categoria</option>
                            <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if (!empty($fornecedores)): ?>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Fornecedor</label>
                        <select name="fornecedor_id" class="form-select">
                            <option value="">—</option>
                            <?php foreach ($fornecedores as $f): ?>
                            <option value="<?= (int) $f['id'] ?>"><?= htmlspecialchars($f['nome']) ?><?= !empty($f['nome_fantasia']) ? ' (' . htmlspecialchars($f['nome_fantasia']) . ')' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Status</label>
                        <select name="ativo" class="form-select">
                            <option value="1">Ativo</option>
                            <option value="0">Inativo</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-2">
                    <button type="submit" class="btn btn-loja-primary"><i class="bi bi-save"></i> Salvar</button>
                    <a href="produtos.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

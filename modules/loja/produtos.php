<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_produtos');

$busca      = trim($_GET['busca'] ?? '');
$categoria  = intval($_GET['categoria'] ?? 0);
$status     = $_GET['status'] ?? 'todos';

$temColunasSp = false;
try {
    $temColunasSp = (bool) $pdo->query("SHOW COLUMNS FROM loja_produtos LIKE 'codigo_barras'")->fetch();
} catch (PDOException $e) {
    $temColunasSp = false;
}

$where  = ['1=1'];
$params = [];

if ($busca) {
    if ($temColunasSp) {
        $where[] = '(p.nome_produto LIKE ? OR (p.codigo_barras IS NOT NULL AND p.codigo_barras LIKE ?))';
        $params[] = "%$busca%";
        $params[] = "%$busca%";
    } else {
        $where[] = 'p.nome_produto LIKE ?';
        $params[] = "%$busca%";
    }
}
if ($categoria) { $where[] = 'p.categoria_id = ?';    $params[] = $categoria; }
if ($status === 'ativo')     { $where[] = 'p.ativo = 1'; }
if ($status === 'inativo')   { $where[] = 'p.ativo = 0'; }
if ($status === 'bloqueado') { $where[] = 'p.bloqueado = 1'; }

$sql = "SELECT p.*, c.nome as categoria_nome
        FROM loja_produtos p
        LEFT JOIN loja_categorias c ON p.categoria_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY c.nome, p.nome_produto";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt_cats = $pdo->query("SELECT * FROM loja_categorias ORDER BY nome");
$categorias = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-box-seam" style="color:var(--loja-gold);"></i> Produtos
        </h1>
        <div class="d-flex gap-2">
            <a href="produtos_etiquetas.php" class="btn btn-outline-secondary">
                <i class="bi bi-upc-scan"></i> Etiquetas
            </a>
            <a href="produtos_novo.php" class="btn btn-loja-primary"><i class="bi bi-plus-circle"></i> Novo Produto</a>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Buscar</label>
                    <input type="text" name="busca" class="form-control" placeholder="Nome ou código de barras..." value="<?= htmlspecialchars($busca) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Categoria</label>
                    <select name="categoria" class="form-select">
                        <option value="">Todas</option>
                        <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $categoria == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nome']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Status</label>
                    <select name="status" class="form-select">
                        <option value="todos"    <?= $status == 'todos'    ? 'selected':'' ?>>Todos</option>
                        <option value="ativo"    <?= $status == 'ativo'    ? 'selected':'' ?>>Ativos</option>
                        <option value="inativo"  <?= $status == 'inativo'  ? 'selected':'' ?>>Inativos</option>
                        <option value="bloqueado"<?= $status == 'bloqueado'? 'selected':'' ?>>Bloqueados</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-loja-secondary w-100"><i class="bi bi-search"></i> Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <?php mostrarAlerta(); ?>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-loja mb-0">
                    <thead>
                        <tr>
                            <th>#</th><th>Produto</th>
                            <?php if ($temColunasSp): ?><th>EAN</th><th class="text-end">Custo</th><?php endif; ?>
                            <th>Categoria</th>
                            <th class="text-end">Preço</th><th class="text-center">Estoque</th>
                            <th class="text-center">Status</th><th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($produtos)): ?>
                        <tr><td colspan="<?= $temColunasSp ? 9 : 7 ?>" class="text-center text-muted py-4">Nenhum produto encontrado.</td></tr>
                    <?php else: ?>
                    <?php foreach ($produtos as $p): ?>
                        <tr>
                            <td><?= $p['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($p['nome_produto']) ?></strong>
                                <?php if ($p['descricao']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars(mb_substr($p['descricao'], 0, 60)) ?>...</small>
                                <?php endif; ?>
                            </td>
                            <?php if ($temColunasSp): ?>
                            <td><small class="text-muted"><?= htmlspecialchars($p['codigo_barras'] ?? '') ?></small></td>
                            <td class="text-end small"><?= isset($p['preco_custo']) && $p['preco_custo'] !== null && $p['preco_custo'] !== '' ? 'R$ ' . number_format((float) $p['preco_custo'], 2, ',', '.') : '—' ?></td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars($p['categoria_nome'] ?? '-') ?></td>
                            <td class="text-end fw-bold" style="color:var(--loja-gold-dark);">
                                R$ <?= number_format($p['preco'], 2, ',', '.') ?>
                            </td>
                            <td class="text-center">
                                <?php
                                $min = (int) ($p['estoque_minimo'] ?? 0);
                                $est = (int) $p['estoque'];
                                $classeEstoque = $est > 10 ? 'success' : ($est > 0 ? 'warning' : 'danger');
                                if ($temColunasSp && $min > 0 && $est <= $min) {
                                    $classeEstoque = 'danger';
                                }
                                ?>
                                <span class="badge bg-<?= $classeEstoque ?>" title="<?= $min > 0 ? 'Mín: ' . $min : '' ?>"><?= $est ?></span>
                            </td>
                            <td class="text-center">
                                <?php if ($p['bloqueado']): ?>
                                    <span class="badge bg-danger">Bloqueado</span>
                                <?php elseif ($p['ativo']): ?>
                                    <span class="badge bg-success">Ativo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="produtos_editar.php?id=<?= $p['id'] ?>" class="btn btn-outline-warning" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="produtos_ajuste_estoque.php?id=<?= $p['id'] ?>" class="btn btn-outline-info" title="Ajustar Estoque">
                                        <i class="bi bi-boxes"></i>
                                    </a>
                                    <button class="btn btn-outline-danger" onclick="excluirProduto(<?= $p['id'] ?>, '<?= addslashes($p['nome_produto']) ?>')" title="Excluir">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function excluirProduto(id, nome) {
    if (!confirm(`Excluir o produto "${nome}"? Esta ação não pode ser desfeita.`)) return;
    fetch('api/excluir_produto.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id: id})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) location.reload();
        else alert('Erro: ' + data.message);
    });
}
</script>

<?php include 'includes/footer.php'; ?>

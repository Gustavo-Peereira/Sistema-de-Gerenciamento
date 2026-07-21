<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_produtos');

$stmt = $pdo->query("SELECT p.*, c.nome as categoria_nome FROM loja_produtos p LEFT JOIN loja_categorias c ON p.categoria_id = c.id WHERE p.ativo = 1 ORDER BY p.estoque ASC, p.nome_produto");
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <h1 class="h2 mb-4" style="color:var(--loja-dark);">
        <i class="bi bi-boxes" style="color:var(--loja-gold);"></i> Estoque de Produtos
    </h1>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div></div>
        <a href="produtos_alertas_estoque.php" class="btn btn-sm btn-outline-warning"><i class="bi bi-exclamation-triangle"></i> Alertas (estoque mínimo)</a>
    </div>

    <div class="row g-3 mb-4">
        <?php
        $critico  = array_filter($produtos, fn($p) => $p['estoque'] == 0);
        $baixo    = array_filter($produtos, fn($p) => $p['estoque'] > 0 && $p['estoque'] <= 5);
        $normal   = array_filter($produtos, fn($p) => $p['estoque'] > 5);
        ?>
        <div class="col-md-4">
            <div class="card text-center" style="border-top:4px solid #dc3545;">
                <div class="card-body">
                    <div class="display-5 text-danger fw-bold"><?= count($critico) ?></div>
                    <div class="text-muted">Sem estoque</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center" style="border-top:4px solid #ffc107;">
                <div class="card-body">
                    <div class="display-5 text-warning fw-bold"><?= count($baixo) ?></div>
                    <div class="text-muted">Estoque baixo (1–5)</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center" style="border-top:4px solid #28a745;">
                <div class="card-body">
                    <div class="display-5 text-success fw-bold"><?= count($normal) ?></div>
                    <div class="text-muted">Estoque normal</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-loja mb-0">
                    <thead>
                        <tr><th>Produto</th><th>Categoria</th><th class="text-center">Estoque</th><th>Ações</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($produtos as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['nome_produto']) ?></strong></td>
                        <td><?= htmlspecialchars($p['categoria_nome'] ?? '-') ?></td>
                        <td class="text-center">
                            <?php $cls = $p['estoque'] == 0 ? 'danger' : ($p['estoque'] <= 5 ? 'warning' : 'success'); ?>
                            <span class="badge bg-<?= $cls ?> fs-6"><?= $p['estoque'] ?></span>
                        </td>
                        <td>
                            <a href="produtos_ajuste_estoque.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-info">
                                <i class="bi bi-arrow-up-down"></i> Ajustar
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

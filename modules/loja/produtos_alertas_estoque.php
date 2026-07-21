<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_produtos');

$produtos = [];
$erro_lista = null;
try {
    $stmt = $pdo->query("
        SELECT p.*, c.nome AS categoria_nome
        FROM loja_produtos p
        LEFT JOIN loja_categorias c ON p.categoria_id = c.id
        WHERE p.ativo = 1 AND p.estoque_minimo > 0 AND p.estoque <= p.estoque_minimo
        ORDER BY (p.estoque - p.estoque_minimo) ASC, p.nome_produto
    ");
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erro_lista = $e->getMessage();
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-exclamation-triangle" style="color:var(--loja-gold);"></i> Alertas de estoque (mínimo)
        </h1>
        <div class="d-flex gap-2">
            <a href="produtos_estoque.php" class="btn btn-outline-secondary"><i class="bi bi-boxes"></i> Visão geral</a>
            <a href="produtos.php" class="btn btn-outline-secondary"><i class="bi bi-box-seam"></i> Produtos</a>
        </div>
    </div>

    <?php if ($erro_lista !== null): ?>
    <div class="alert alert-danger shadow-sm">
        <strong>Não foi possível carregar a lista.</strong> Verifique se as migrações foram aplicadas (campo <code>estoque_minimo</code> em <code>loja_produtos</code>).
        <div class="small mt-1 text-break"><?= htmlspecialchars($erro_lista) ?></div>
        <div class="small mt-2">Sugestão: execute <code>modules/loja/database/migracao_loja_sp_store_plano.sql</code> se ainda não rodou.</div>
    </div>
    <?php elseif (empty($produtos)): ?>
    <div class="alert alert-success shadow-sm">
        <i class="bi bi-check-circle"></i> Nenhum produto ativo está com estoque igual ou abaixo do mínimo configurado (considerando apenas itens com estoque mínimo &gt; 0).
    </div>
    <?php else: ?>
    <div class="alert alert-warning shadow-sm mb-4">
        <strong><?= count($produtos) ?></strong> produto(s) precisam de atenção: estoque atual ≤ estoque mínimo.
    </div>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-loja mb-0">
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th>Categoria</th>
                            <th class="text-center">Atual</th>
                            <th class="text-center">Mínimo</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($produtos as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['nome_produto']) ?></strong></td>
                        <td><?= htmlspecialchars($p['categoria_nome'] ?? '-') ?></td>
                        <td class="text-center"><span class="badge bg-danger fs-6"><?= (int) $p['estoque'] ?></span></td>
                        <td class="text-center"><span class="badge bg-secondary"><?= (int) $p['estoque_minimo'] ?></span></td>
                        <td>
                            <a href="produtos_ajuste_estoque.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-loja-primary">
                                <i class="bi bi-arrow-up-down"></i> Ajustar estoque
                            </a>
                            <a href="produtos_editar.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-secondary">Editar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

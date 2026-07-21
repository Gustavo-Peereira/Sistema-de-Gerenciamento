<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_categorias');

$stmt = $pdo->query("SELECT * FROM bazar_categorias ORDER BY ordem, nome");
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header_mobile.php';
?>

<style>
    .cat-card { background:#fff; border-radius:12px; padding:16px; margin-bottom:12px; border-left:4px solid var(--bazar-gold); box-shadow:0 2px 8px rgba(0,0,0,0.07); display:flex; align-items:center; gap:12px; }
    .cat-card i { font-size:2rem; color:var(--bazar-gold); min-width:40px; text-align:center; }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold" style="color:var(--bazar-dark);">Categorias</h5>
    <a href="categorias_novo.php" class="btn btn-sm btn-bazar-primary"><i class="bi bi-plus"></i> Nova</a>
</div>

<?php if (empty($categorias)): ?>
<p class="text-muted text-center">Nenhuma categoria.</p>
<?php else: ?>
<?php foreach ($categorias as $cat): ?>
<div class="cat-card">
    <i class="bi bi-<?= htmlspecialchars(normalizarIcone($cat['icone'])) ?>"></i>
    <div class="flex-grow-1">
        <strong><?= htmlspecialchars($cat['nome']) ?></strong>
        <small class="text-muted d-block">Ordem: <?= $cat['ordem'] ?></small>
    </div>
    <a href="categorias_editar.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-warning">
        <i class="bi bi-pencil"></i>
    </a>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

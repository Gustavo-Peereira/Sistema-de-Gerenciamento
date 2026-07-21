<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_categorias');

$stmt = $pdo->query("SELECT c.*, COUNT(p.id) as total_produtos FROM bazar_categorias c LEFT JOIN bazar_produtos p ON p.categoria_id = c.id GROUP BY c.id ORDER BY c.ordem, c.nome");
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0" style="color:var(--bazar-dark);">
            <i class="bi bi-tags" style="color:var(--bazar-gold);"></i> Categorias
        </h1>
        <a href="categorias_novo.php" class="btn btn-bazar-primary">
            <i class="bi bi-plus-circle"></i> Nova Categoria
        </a>
    </div>

    <?php mostrarAlerta(); ?>

    <?php if (empty($categorias)): ?>
    <div class="alert alert-info">Nenhuma categoria cadastrada. <a href="categorias_novo.php">Cadastrar agora</a>.</div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($categorias as $cat): ?>
        <div class="col-md-4 col-lg-3">
            <div class="card h-100" style="border-left:4px solid var(--bazar-gold);">
                <div class="card-body d-flex align-items-center gap-3">
                    <div style="font-size:2.5rem; color:var(--bazar-gold);">
                        <i class="bi bi-<?= htmlspecialchars(normalizarIcone($cat['icone'])) ?>"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="mb-1 fw-bold"><?= htmlspecialchars($cat['nome']) ?></h6>
                        <small class="text-muted"><?= $cat['total_produtos'] ?> produto(s) &bull; Ordem: <?= $cat['ordem'] ?></small>
                    </div>
                    <div class="d-flex flex-column gap-1">
                        <a href="categorias_editar.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-warning">
                            <i class="bi bi-pencil"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_grupos');

$grupo_id = intval($_GET['grupo_id'] ?? 0);
if (!$grupo_id) { header('Location: gerenciar_grupos.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM bazar_grupos WHERE id = ?");
$stmt->execute([$grupo_id]);
$grupo = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$grupo) { header('Location: gerenciar_grupos.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $permissoes = $_POST['permissoes'] ?? [];
    $pdo->prepare("DELETE FROM bazar_grupos_permissoes WHERE grupo_id = ?")->execute([$grupo_id]);
    $stmt = $pdo->prepare("INSERT IGNORE INTO bazar_grupos_permissoes (grupo_id, permissao_id) VALUES (?, ?)");
    foreach ($permissoes as $perm_id) {
        $stmt->execute([$grupo_id, intval($perm_id)]);
    }
    exibirAlerta('Permissões atualizadas!', 'success');
    header('Location: grupo_permissao.php?grupo_id=' . $grupo_id); exit;
}

$stmt = $pdo->query("SELECT * FROM bazar_permissoes ORDER BY nome");
$permissoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT permissao_id FROM bazar_grupos_permissoes WHERE grupo_id = ?");
$stmt->execute([$grupo_id]);
$atuais = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'permissao_id');

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:700px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="gerenciar_grupos.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--bazar-dark);">Permissões: <?= htmlspecialchars($grupo['nome']) ?></h1>
    </div>
    <?php mostrarAlerta(); ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="row g-2 mb-3">
                <?php foreach ($permissoes as $p): ?>
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissoes[]"
                               value="<?= $p['id'] ?>" id="p<?= $p['id'] ?>"
                               <?= in_array($p['id'], $atuais) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="p<?= $p['id'] ?>">
                            <strong><?= htmlspecialchars($p['nome']) ?></strong>
                            <?php if ($p['descricao']): ?><br><small class="text-muted"><?= htmlspecialchars($p['descricao']) ?></small><?php endif; ?>
                        </label>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-bazar-primary"><i class="bi bi-save"></i> Salvar Permissões</button>
                    <a href="gerenciar_grupos.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

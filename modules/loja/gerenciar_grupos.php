<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_grupos');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'criar') {
        $nome = trim($_POST['nome'] ?? '');
        if ($nome) { $pdo->prepare("INSERT INTO loja_grupos (nome) VALUES (?)")->execute([$nome]); exibirAlerta('Grupo criado!', 'success'); }
    } elseif ($acao === 'excluir') {
        $id = intval($_POST['id'] ?? 0);
        if ($id) { $pdo->prepare("DELETE FROM loja_grupos WHERE id = ?")->execute([$id]); exibirAlerta('Grupo excluído.', 'success'); }
    }
    header('Location: gerenciar_grupos.php'); exit;
}

$stmt = $pdo->query("SELECT g.*, COUNT(u.id) as total_usuarios FROM loja_grupos g LEFT JOIN loja_usuarios u ON u.grupo_id = g.id GROUP BY g.id ORDER BY g.nome");
$grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:700px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-diagram-3" style="color:var(--loja-gold);"></i> Grupos
        </h1>
    </div>
    <?php mostrarAlerta(); ?>

    <div class="card mb-4 shadow-sm">
        <div class="card-header fw-bold" style="background:var(--loja-dark);color:var(--loja-gold);">Novo Grupo</div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="acao" value="criar">
                <div class="input-group">
                    <input type="text" name="nome" class="form-control" placeholder="Nome do grupo" required>
                    <button type="submit" class="btn btn-loja-primary"><i class="bi bi-plus"></i> Criar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table mb-0">
                <thead style="background:var(--loja-dark);color:var(--loja-gold);"><tr><th>#</th><th>Nome</th><th class="text-center">Usuários</th><th class="text-center">Permissões</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($grupos as $g): ?>
                <tr>
                    <td><?= $g['id'] ?></td>
                    <td><strong><?= htmlspecialchars($g['nome']) ?></strong></td>
                    <td class="text-center"><?= $g['total_usuarios'] ?></td>
                    <td class="text-center"><a href="grupo_permissao.php?grupo_id=<?= $g['id'] ?>" class="btn btn-sm btn-outline-info"><i class="bi bi-shield"></i></a></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="id" value="<?= $g['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Excluir grupo?')"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

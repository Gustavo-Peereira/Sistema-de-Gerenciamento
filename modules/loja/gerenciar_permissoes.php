<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_permissoes');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'criar') {
        $nome  = trim($_POST['nome'] ?? '');
        $descr = trim($_POST['descricao'] ?? '');
        if ($nome) {
            try {
                $pdo->prepare("INSERT INTO loja_permissoes (nome, descricao) VALUES (?, ?)")->execute([$nome, $descr]);
                exibirAlerta('Permissão criada!', 'success');
            } catch (PDOException $e) {
                exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
            }
        }
    } elseif ($acao === 'excluir') {
        $id = intval($_POST['id'] ?? 0);
        if ($id) {
            $pdo->prepare("DELETE FROM loja_permissoes WHERE id = ?")->execute([$id]);
            exibirAlerta('Permissão excluída.', 'success');
        }
    }
    header('Location: gerenciar_permissoes.php'); exit;
}

$stmt = $pdo->query("SELECT p.*, COUNT(gp.grupo_id) as total_grupos FROM loja_permissoes p LEFT JOIN loja_grupos_permissoes gp ON gp.permissao_id = p.id GROUP BY p.id ORDER BY p.nome");
$permissoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:800px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-shield-lock" style="color:var(--loja-gold);"></i> Permissões
        </h1>
    </div>
    <?php mostrarAlerta(); ?>

    <div class="card mb-4 shadow-sm">
        <div class="card-header fw-bold" style="background:var(--loja-dark);color:var(--loja-gold);">Nova Permissão</div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="acao" value="criar">
                <div class="row g-2">
                    <div class="col-md-5"><input type="text" name="nome" class="form-control" placeholder="Identificador (ex: ver_relatorios)" required></div>
                    <div class="col-md-5"><input type="text" name="descricao" class="form-control" placeholder="Descrição (opcional)"></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-loja-primary w-100"><i class="bi bi-plus"></i></button></div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table mb-0">
                <thead style="background:var(--loja-dark);color:var(--loja-gold);"><tr><th>Nome</th><th>Descrição</th><th class="text-center">Grupos</th><th></th></tr></thead>
                <tbody>
                <?php if (empty($permissoes)): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Nenhuma permissão cadastrada.</td></tr>
                <?php else: ?>
                <?php foreach ($permissoes as $p): ?>
                <tr>
                    <td><code><?= htmlspecialchars($p['nome']) ?></code></td>
                    <td><small class="text-muted"><?= htmlspecialchars($p['descricao'] ?? '') ?></small></td>
                    <td class="text-center"><?= $p['total_grupos'] ?></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Excluir permissão?')"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

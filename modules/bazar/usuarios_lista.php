<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

require_once 'includes/bazar_usuario_membro.php';

verificarPermissao('gerenciar_usuarios');

$temColunaMembro = bazar_usuarios_tem_coluna_membro($pdo);
if ($temColunaMembro) {
    $stmt = $pdo->query("
        SELECT u.*, g.nome AS grupo_nome, m.nome_completo AS membro_nome
        FROM bazar_usuarios u
        LEFT JOIN bazar_grupos g ON u.grupo_id = g.id
        LEFT JOIN membros_membros m ON u.membro_id = m.id
        ORDER BY u.nome
    ");
} else {
    $stmt = $pdo->query('SELECT u.*, g.nome as grupo_nome FROM bazar_usuarios u LEFT JOIN bazar_grupos g ON u.grupo_id = g.id ORDER BY u.nome');
}
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0" style="color:var(--bazar-dark);">
            <i class="bi bi-people-fill" style="color:var(--bazar-gold);"></i> Usuários
        </h1>
        <a href="usuarios_novo.php" class="btn btn-bazar-primary"><i class="bi bi-person-plus"></i> Novo Usuário</a>
    </div>

    <?php mostrarAlerta(); ?>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-loja mb-0">
                    <thead>
                        <tr><th>#</th><th>Nome</th><?php if ($temColunaMembro): ?><th>Membro</th><?php endif; ?><th>E-mail</th><th>Grupo</th><th>Status</th><th class="text-center">Ações</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($usuarios)): ?>
                        <tr><td colspan="<?= $temColunaMembro ? 7 : 6 ?>" class="text-center text-muted py-4">Nenhum usuário cadastrado.</td></tr>
                    <?php else: ?>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td><strong><?= htmlspecialchars($u['nome']) ?></strong></td>
                            <?php if ($temColunaMembro): ?>
                            <td class="small text-muted"><?= htmlspecialchars($u['membro_nome'] ?? '—') ?></td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['grupo_nome'] ?? '-') ?></td>
                            <td><span class="badge bg-<?= $u['ativo'] ? 'success' : 'secondary' ?>"><?= $u['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="usuarios_editar.php?id=<?= $u['id'] ?>" class="btn btn-outline-warning"><i class="bi bi-pencil"></i></a>
                                    <a href="usuarios_excluir.php?id=<?= $u['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Excluir este usuário?')"><i class="bi bi-trash"></i></a>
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

<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_pessoas');

$busca = trim($_GET['busca'] ?? '');
$params = [];
$where = '1=1';
if ($busca) {
    $where = '(p.nome LIKE ? OR p.cpf LIKE ? OR p.telefone LIKE ?)';
    $params = ["%$busca%", "%$busca%", "%$busca%"];
}

$stmt = $pdo->prepare("
    SELECT p.*, COALESCE(s.saldo, 0) as saldo
    FROM loja_pessoas p
    LEFT JOIN loja_saldos_cartao s ON s.id_pessoa = p.id_pessoa
    WHERE $where
    ORDER BY p.nome
");
$stmt->execute($params);
$pessoas = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-person-lines-fill" style="color:var(--loja-gold);"></i> Clientes
        </h1>
        <a href="pessoas_novo.php" class="btn btn-loja-primary"><i class="bi bi-person-plus"></i> Novo Cliente</a>
    </div>

    <form method="GET" class="mb-3">
        <div class="input-group" style="max-width:400px;">
            <input type="text" name="busca" class="form-control" placeholder="Buscar por nome, CPF ou telefone..." value="<?= htmlspecialchars($busca) ?>">
            <button class="btn btn-loja-secondary" type="submit"><i class="bi bi-search"></i></button>
        </div>
    </form>

    <?php mostrarAlerta(); ?>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-loja mb-0">
                    <thead>
                        <tr><th>#</th><th>Nome</th><th>CPF</th><th>Telefone</th><th class="text-end">Saldo</th><th>Cadastro</th><th class="text-center">Ações</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($pessoas)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Nenhum cliente encontrado.</td></tr>
                    <?php else: ?>
                    <?php foreach ($pessoas as $p): ?>
                        <tr>
                            <td><?= $p['id_pessoa'] ?></td>
                            <td><strong><?= htmlspecialchars($p['nome']) ?></strong></td>
                            <td><?= htmlspecialchars($p['cpf']) ?></td>
                            <td><?= htmlspecialchars($p['telefone'] ?? '-') ?></td>
                            <td class="text-end fw-bold <?= $p['saldo'] > 0 ? 'text-success' : 'text-muted' ?>">
                                R$ <?= number_format($p['saldo'], 2, ',', '.') ?>
                            </td>
                            <td><small><?= date('d/m/Y', strtotime($p['data_cadastro'])) ?></small></td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="pessoas_editar.php?id=<?= $p['id_pessoa'] ?>" class="btn btn-outline-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                                    <a href="saldos_adicionar.php?id=<?= $p['id_pessoa'] ?>" class="btn btn-outline-success" title="Adicionar Saldo"><i class="bi bi-wallet-plus"></i></a>
                                    <a href="saldos_historico.php?id=<?= $p['id_pessoa'] ?>" class="btn btn-outline-info" title="Histórico"><i class="bi bi-clock-history"></i></a>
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

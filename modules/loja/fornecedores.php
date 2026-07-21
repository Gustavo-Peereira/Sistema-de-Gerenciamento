<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_fornecedores');

$todos = isset($_GET['inativos']);

$sql = 'SELECT f.*, (SELECT COUNT(*) FROM loja_produtos p WHERE p.fornecedor_id = f.id) AS total_produtos
        FROM loja_fornecedores f';
if (!$todos) {
    $sql .= ' WHERE f.ativo = 1';
}
$sql .= ' ORDER BY f.nome';

try {
    $stmt = $pdo->query($sql);
    $lista = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $sqlSimple = str_replace(
        ', (SELECT COUNT(*) FROM loja_produtos p WHERE p.fornecedor_id = f.id) AS total_produtos',
        ', 0 AS total_produtos',
        $sql
    );
    $lista = $pdo->query($sqlSimple)->fetchAll(PDO::FETCH_ASSOC);
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-truck" style="color:var(--loja-gold);"></i> Fornecedores
        </h1>
        <div class="d-flex gap-2 align-items-center">
            <a href="fornecedores.php?inativos=1" class="btn btn-sm btn-outline-secondary"><?= $todos ? 'Só ativos' : 'Incluir inativos' ?></a>
            <a href="fornecedores_novo.php" class="btn btn-loja-primary"><i class="bi bi-plus-circle"></i> Novo</a>
        </div>
    </div>

    <?php mostrarAlerta(); ?>

    <?php if (empty($lista)): ?>
    <div class="alert alert-info">Nenhum fornecedor cadastrado. <a href="fornecedores_novo.php">Cadastrar</a>.</div>
    <?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-loja mb-0">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>CNPJ</th>
                            <th>Contato</th>
                            <th>Produtos</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lista as $row): ?>
                    <tr class="<?= !empty($row['ativo']) ? '' : 'table-secondary' ?>">
                        <td><strong><?= htmlspecialchars($row['nome']) ?></strong></td>
                        <td><?= htmlspecialchars($row['nome_fantasia'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['cnpj'] ?? '') ?></td>
                        <td class="small"><?= htmlspecialchars($row['contato'] ?? '') ?> <?= htmlspecialchars($row['telefone'] ?? '') ?></td>
                        <td><?= (int) $row['total_produtos'] ?></td>
                        <td class="text-nowrap">
                            <a href="fornecedores_editar.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-warning"><i class="bi bi-pencil"></i></a>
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

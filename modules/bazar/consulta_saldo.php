<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('consultar_saldo');

$resultado = null;
$busca = trim($_POST['busca'] ?? $_GET['busca'] ?? '');

if ($busca) {
    $stmt = $pdo->prepare("
        SELECT p.id_pessoa, p.nome, p.cpf, COALESCE(s.saldo,0) as saldo,
               c.codigo as cartao_codigo
        FROM bazar_pessoas p
        LEFT JOIN bazar_saldos_cartao s ON s.id_pessoa = p.id_pessoa
        LEFT JOIN bazar_cartoes c ON c.id_pessoa = p.id_pessoa AND c.usado = 1
        WHERE p.nome LIKE ? OR p.cpf LIKE ? OR c.codigo = ?
        LIMIT 10
    ");
    $stmt->execute(["%$busca%", "%$busca%", $busca]);
    $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include 'includes/header.php';
?>

<div class="container py-5" style="max-width:600px;">
    <div class="page-hero mb-4">
        <h1><i class="bi bi-search me-2"></i> Consulta de Saldo</h1>
        <p>Busque por nome, CPF ou código do cartão</p>
    </div>

    <form method="POST" class="mb-4">
        <div class="input-group">
            <input type="text" name="busca" class="form-control form-control-lg" placeholder="Nome, CPF ou código do cartão..." value="<?= htmlspecialchars($busca) ?>">
            <button class="btn btn-bazar-primary" type="submit"><i class="bi bi-search"></i></button>
        </div>
    </form>

    <?php if ($resultado !== null): ?>
    <?php if (empty($resultado)): ?>
        <div class="alert alert-warning"><i class="bi bi-exclamation-circle"></i> Nenhum cliente encontrado.</div>
    <?php else: ?>
    <?php foreach ($resultado as $r): ?>
        <div class="card mb-3 shadow-sm" style="border-left:4px solid var(--bazar-gold);">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1 fw-bold"><?= htmlspecialchars($r['nome']) ?></h5>
                    <small class="text-muted">CPF: <?= htmlspecialchars($r['cpf']) ?></small>
                    <?php if ($r['cartao_codigo']): ?>
                    <br><small class="text-muted">Cartão: <?= htmlspecialchars($r['cartao_codigo']) ?></small>
                    <?php endif; ?>
                </div>
                <div class="text-end">
                    <div class="h3 mb-0 fw-bold <?= $r['saldo'] > 0 ? 'text-success' : 'text-muted' ?>">
                        R$ <?= number_format($r['saldo'], 2, ',', '.') ?>
                    </div>
                    <small class="text-muted">saldo disponível</small>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('visualizar_auditoria');

$tem = false;
try {
    $tem = (bool) $pdo->query("SHOW TABLES LIKE 'loja_auditoria'")->fetch();
} catch (PDOException $e) {
    $tem = false;
}

$limite = 200;
$logs = [];
if ($tem) {
    $logs = $pdo->query("
        SELECT * FROM loja_auditoria
        ORDER BY id DESC
        LIMIT " . (int) $limite . "
    ")->fetchAll(PDO::FETCH_ASSOC);
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-journal-text" style="color:var(--loja-gold);"></i> Auditoria
        </h1>
    </div>

    <?php if (!$tem): ?>
        <div class="alert alert-warning">Execute <code>database/migracao_loja_sp_store_plano.sql</code> para criar a tabela <code>loja_auditoria</code>.</div>
    <?php elseif (empty($logs)): ?>
        <p class="text-muted">Nenhum registro ainda.</p>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead style="background:var(--loja-dark);color:var(--loja-gold);">
                            <tr>
                                <th>Data</th><th>Usuário</th><th>Ação</th><th>Entidade</th><th>ID</th><th>Detalhe</th><th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($logs as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
                                <td><?= htmlspecialchars($r['usuario_nome'] ?? '-') ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($r['acao']) ?></span></td>
                                <td><?= htmlspecialchars($r['entidade']) ?></td>
                                <td><?= htmlspecialchars($r['entidade_id'] ?? '') ?></td>
                                <td class="small text-break" style="max-width:280px;"><?= htmlspecialchars(mb_substr((string) ($r['detalhe'] ?? ''), 0, 200)) ?></td>
                                <td class="small"><?= htmlspecialchars($r['ip'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <p class="text-muted small mt-2">Últimos <?= count($logs) ?> registros.</p>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

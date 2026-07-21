<?php
$stmt = $pdo->query('SELECT 
    COUNT(*) as total_usuarios,
    SUM(CASE WHEN situacao = \'Ativo\' THEN 1 ELSE 0 END) as usuarios_ativos,
    SUM(CASE WHEN situacao = \'Inativo\' THEN 1 ELSE 0 END) as usuarios_inativos
FROM ' . ps_tbl('users'));
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->query('SELECT cidade, COUNT(*) as total FROM ' . ps_tbl('users') . " WHERE situacao = 'Ativo' GROUP BY cidade ORDER BY total DESC LIMIT 5");
$cidades = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="ps-page-header">
    <h2>Visão geral</h2>
    <p class="ps-lead">Resumo dos cadastros e atalhos para as tarefas do dia a dia.</p>
</div>

<div class="ps-stat-grid">
    <div class="ps-stat ps-stat--primary">
        <div class="ps-stat__label">Total de usuários</div>
        <div class="ps-stat__value"><?php echo (int) ($stats['total_usuarios'] ?? 0); ?></div>
    </div>
    <div class="ps-stat ps-stat--success">
        <div class="ps-stat__label">Usuários ativos</div>
        <div class="ps-stat__value"><?php echo (int) ($stats['usuarios_ativos'] ?? 0); ?></div>
    </div>
    <div class="ps-stat ps-stat--warning">
        <div class="ps-stat__label">Usuários inativos</div>
        <div class="ps-stat__value"><?php echo (int) ($stats['usuarios_inativos'] ?? 0); ?></div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-geo-alt text-primary"></i>
                <span>Usuários por cidade</span>
            </div>
            <div class="card-body">
                <?php if (empty($cidades)): ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle me-1"></i> Nenhum usuário cadastrado ainda.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Cidade</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cidades as $cidade): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cidade['cidade']); ?></td>
                                    <td class="text-end fw-semibold"><?php echo (int) $cidade['total']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-lightning-charge text-warning"></i>
                <span>Ações rápidas</span>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="index.php?page=usuarios_novo" class="btn btn-primary">
                        <i class="bi bi-person-plus me-1"></i> Novo usuário
                    </a>
                    <a href="index.php?page=usuarios" class="btn btn-outline-primary">
                        <i class="bi bi-search me-1"></i> Buscar usuários
                    </a>
                    <a href="index.php?page=calendario" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-event me-1"></i> Calendário de eventos
                    </a>
                    <a href="index.php?page=relatorios" class="btn btn-success">
                        <i class="bi bi-file-earmark-text me-1"></i> Gerar relatório
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarLogin();

$stats = [
    'total_usuarios' => 0,
    'total_produtos'  => 0,
    'total_vendas'    => 0,
];

try {
    if (temPermissao('gerenciar_usuarios')) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM bazar_usuarios WHERE ativo = 1");
        $stats['total_usuarios'] = $stmt->fetch()['total'];
    }
    if (temPermissao('gerenciar_produtos')) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM bazar_produtos WHERE ativo = 1");
        $stats['total_produtos'] = $stmt->fetch()['total'];
    }
    if (temPermissao('visualizar_relatorios')) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM bazar_vendas WHERE (estornada IS NULL OR estornada = 0)");
        $stats['total_vendas'] = $stmt->fetch()['total'];
    }
} catch(PDOException $e) {
    // Ignora caso as tabelas ainda não existam
}

include 'includes/header.php';
?>

<style>
    .dashboard-hero {
        background: var(--bazar-blue-deep);
        border-radius: 16px;
        padding: 2.5rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-md);
        border: 1px solid rgba(173, 219, 255, 0.22);
    }
    .dashboard-hero h1 { font-size: 2rem; font-weight: 700; color: var(--bazar-accent-light) !important; margin-bottom: 0.5rem; }
    .dashboard-hero p  { color: rgba(240,249,255,0.88); margin-bottom: 0; }

    .stat-card {
        background: #fff;
        border-radius: 16px;
        padding: 1.75rem;
        text-align: center;
        box-shadow: var(--shadow-sm);
        border-top: 4px solid var(--bazar-accent);
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .stat-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); }
    .stat-card .stat-value { font-size: 2.5rem; font-weight: 700; color: var(--bazar-blue-deep); }
    .stat-card .stat-label { font-size: 0.85rem; color: var(--bazar-gray); text-transform: uppercase; letter-spacing: 0.6px; font-weight: 600; }
    .stat-card .stat-icon  { font-size: 2rem; color: var(--bazar-accent); margin-bottom: 0.5rem; }

    .quick-link-card {
        background: #fff;
        border-radius: 12px;
        padding: 1.25rem;
        text-align: center;
        text-decoration: none;
        color: var(--bazar-blue-deep);
        box-shadow: var(--shadow-sm);
        border: 2px solid transparent;
        transition: all 0.2s;
        display: block;
    }
    .quick-link-card:hover { border-color: var(--bazar-accent); box-shadow: var(--shadow-md); color: var(--bazar-blue-deep); transform: translateY(-2px); }
    .quick-link-card i { font-size: 1.8rem; color: var(--bazar-accent); display: block; margin-bottom: 0.5rem; }
    .quick-link-card span { font-size: 0.85rem; font-weight: 600; }
</style>

<div class="dashboard-hero">
    <h1><i class="bi bi-shop-window me-2"></i> Bazar Paroquial</h1>
    <p>Bem-vindo, <?= escapar($_SESSION['usuario_nome'] ?? 'Usuário') ?>. Controle de produtos, vendas e caixa.</p>
</div>

<!-- KPIs -->
<div class="row g-3 mb-4">
    <?php if (temPermissao('gerenciar_usuarios')): ?>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-people"></i></div>
            <div class="stat-value"><?= $stats['total_usuarios'] ?></div>
            <div class="stat-label">Usuários Ativos</div>
        </div>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('gerenciar_produtos')): ?>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
            <div class="stat-value"><?= $stats['total_produtos'] ?></div>
            <div class="stat-label">Produtos Ativos</div>
        </div>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('visualizar_relatorios')): ?>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-cart-check"></i></div>
            <div class="stat-value"><?= $stats['total_vendas'] ?></div>
            <div class="stat-label">Vendas registradas</div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Acesso rápido (mesma ordem do menu principal) -->
<h5 class="fw-bold mb-3" style="color:var(--bazar-blue-deep);"><i class="bi bi-lightning-charge me-2" style="color:var(--bazar-accent);"></i>Acesso rápido</h5>
<div class="row g-3 mb-4">
    <?php if (temPermissao('visualizar_dashboard')): ?>
    <div class="col-6 col-md-2">
        <a href="dashboard_vendas.php" class="quick-link-card">
            <i class="bi bi-graph-up-arrow"></i><span>Dashboard</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('visualizar_relatorios')): ?>
    <div class="col-6 col-md-2">
        <a href="relatorios.php" class="quick-link-card">
            <i class="bi bi-file-earmark-bar-graph"></i><span>Relatório</span>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="relatorio_categorias.php" class="quick-link-card">
            <i class="bi bi-pie-chart"></i><span>Por categoria</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('visualizar_caixa')): ?>
    <div class="col-6 col-md-2">
        <a href="caixa.php" class="quick-link-card">
            <i class="bi bi-cash-stack"></i><span>Caixa</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('gerenciar_produtos')): ?>
    <div class="col-6 col-md-2">
        <a href="produtos.php" class="quick-link-card">
            <i class="bi bi-box-seam"></i><span>Produtos</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('gerenciar_categorias')): ?>
    <div class="col-6 col-md-2">
        <a href="categorias.php" class="quick-link-card">
            <i class="bi bi-tags"></i><span>Categorias</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('visualizar_calendario')): ?>
    <div class="col-6 col-md-2">
        <a href="calendario.php" class="quick-link-card">
            <i class="bi bi-calendar-event"></i><span>Calendário</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('gerenciar_vendas') || temPermissao('vendas_mobile')): ?>
    <div class="col-6 col-md-2">
        <a href="vendas_mobile.php" class="quick-link-card">
            <i class="bi bi-cart-plus"></i><span>Nova venda</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('gerenciar_usuarios')): ?>
    <div class="col-6 col-md-2">
        <a href="usuarios_lista.php" class="quick-link-card">
            <i class="bi bi-people-fill"></i><span>Usuários</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('gerenciar_grupos')): ?>
    <div class="col-6 col-md-2">
        <a href="gerenciar_grupos.php" class="quick-link-card">
            <i class="bi bi-diagram-3"></i><span>Grupos</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('gerenciar_permissoes')): ?>
    <div class="col-6 col-md-2">
        <a href="gerenciar_permissoes.php" class="quick-link-card">
            <i class="bi bi-shield-lock"></i><span>Permissões</span>
        </a>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

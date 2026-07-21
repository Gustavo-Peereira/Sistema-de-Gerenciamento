<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarLogin();

$stats = [
    'total_usuarios' => 0,
    'total_produtos'  => 0,
    'total_vendas'    => 0,
    'produtos_alerta_minimo' => 0,
];

try {
    if (temPermissao('gerenciar_usuarios')) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM loja_usuarios WHERE ativo = 1");
        $stats['total_usuarios'] = $stmt->fetch()['total'];
    }
    if (temPermissao('gerenciar_produtos')) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM loja_produtos WHERE ativo = 1");
        $stats['total_produtos'] = $stmt->fetch()['total'];
        $stmt = $pdo->query("
            SELECT COUNT(*) as n FROM loja_produtos
            WHERE ativo = 1 AND estoque_minimo > 0 AND estoque <= estoque_minimo
        ");
        $stats['produtos_alerta_minimo'] = (int) ($stmt->fetch()['n'] ?? 0);
    }
    if (temPermissao('visualizar_relatorios')) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM loja_vendas WHERE (estornada IS NULL OR estornada = 0)");
        $stats['total_vendas'] = $stmt->fetch()['total'];
    }
} catch(PDOException $e) {
    // Ignora caso as tabelas ainda não existam
}

include 'includes/header.php';
?>

<style>
    .dashboard-hero {
        background: linear-gradient(135deg, #1B2A4A 0%, #2E4270 100%);
        border-radius: 16px;
        padding: 2.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 8px 24px rgba(27,42,74,0.2);
    }
    .dashboard-hero h1 { font-size: 2rem; font-weight: 700; color: #C9A84C !important; margin-bottom: 0.5rem; }
    .dashboard-hero p  { color: rgba(255,255,255,0.85); margin-bottom: 0; }

    .stat-card {
        background: #fff;
        border-radius: 16px;
        padding: 1.75rem;
        text-align: center;
        box-shadow: 0 4px 16px rgba(27,42,74,0.08);
        border-top: 4px solid var(--loja-gold);
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 24px rgba(27,42,74,0.14); }
    .stat-card .stat-value { font-size: 2.5rem; font-weight: 700; color: #1B2A4A; }
    .stat-card .stat-label { font-size: 0.85rem; color: #5A5A6A; text-transform: uppercase; letter-spacing: 0.6px; font-weight: 600; }
    .stat-card .stat-icon  { font-size: 2rem; color: #C9A84C; margin-bottom: 0.5rem; }

    .quick-link-card {
        background: #fff;
        border-radius: 12px;
        padding: 1.25rem;
        text-align: center;
        text-decoration: none;
        color: #1B2A4A;
        box-shadow: 0 2px 8px rgba(27,42,74,0.06);
        border: 2px solid transparent;
        transition: all 0.2s;
        display: block;
    }
    .quick-link-card:hover { border-color: #C9A84C; box-shadow: 0 4px 16px rgba(201,168,76,0.2); color: #1B2A4A; transform: translateY(-3px); }
    .quick-link-card i { font-size: 1.8rem; color: #C9A84C; display: block; margin-bottom: 0.5rem; }
    .quick-link-card span { font-size: 0.85rem; font-weight: 600; }

    .alerta-estoque-banner {
        background: linear-gradient(90deg, #fff8e6 0%, #ffe8cc 100%);
        border: 1px solid #f0ad4e;
        border-radius: 12px;
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
    }
    .alerta-estoque-banner strong { color: #1B2A4A; }
    .alerta-estoque-banner .lead-count { font-size: 1.75rem; font-weight: 800; color: #c0392b; }
</style>

<div class="dashboard-hero">
    <h1><i class="bi bi-shop me-2"></i> São Pedro Store</h1>
    <p>Bem-vindo, <?= escapar($_SESSION['usuario_nome'] ?? 'Usuário') ?>. Gerencie sua loja de artigos religiosos.</p>
</div>

<?php if (temPermissao('gerenciar_produtos') && $stats['produtos_alerta_minimo'] > 0): ?>
<div class="alerta-estoque-banner">
    <div class="d-flex align-items-center gap-3">
        <span class="lead-count"><i class="bi bi-exclamation-triangle-fill"></i></span>
        <div>
            <strong>Estoque no mínimo ou abaixo</strong>
            <div class="small text-muted mb-0">
                <?= (int) $stats['produtos_alerta_minimo'] ?> produto(s) com estoque ≤ estoque mínimo (mínimo &gt; 0).
            </div>
        </div>
    </div>
    <a href="produtos_alertas_estoque.php" class="btn btn-warning fw-bold">
        <i class="bi bi-box-seam"></i> Ver lista e ajustar
    </a>
</div>
<?php endif; ?>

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
    <div class="col-6 col-md-3">
        <div class="stat-card" style="border-top-color: <?= $stats['produtos_alerta_minimo'] > 0 ? '#e67e22' : 'var(--loja-gold)' ?>;">
            <div class="stat-icon"><i class="bi bi-<?= $stats['produtos_alerta_minimo'] > 0 ? 'exclamation-octagon' : 'shield-check' ?>"></i></div>
            <div class="stat-value" style="color: <?= $stats['produtos_alerta_minimo'] > 0 ? '#c0392b' : '#1B2A4A' ?>;"><?= $stats['produtos_alerta_minimo'] ?></div>
            <div class="stat-label">Alertas de estoque</div>
            <?php if ($stats['produtos_alerta_minimo'] > 0): ?>
            <a href="produtos_alertas_estoque.php" class="small fw-semibold d-inline-block mt-1" style="color:#C9A84C;">Ver lista →</a>
            <?php endif; ?>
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
<h5 class="fw-bold mb-3" style="color:#1B2A4A;"><i class="bi bi-lightning-charge me-2" style="color:#C9A84C;"></i>Acesso rápido</h5>
<div class="row g-3 mb-4">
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
        <a href="caixa.php#historico-caixas" class="quick-link-card">
            <i class="bi bi-journal-check"></i><span>Histórico caixa</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('gerenciar_produtos')): ?>
    <div class="col-6 col-md-2">
        <a href="produtos.php" class="quick-link-card">
            <i class="bi bi-box-seam"></i><span>Produtos</span>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="produtos_alertas_estoque.php" class="quick-link-card">
            <i class="bi bi-exclamation-triangle"></i><span>Estoque mínimo</span>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="produtos_etiquetas.php" class="quick-link-card">
            <i class="bi bi-upc-scan"></i><span>Etiquetas</span>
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
    <?php if (temPermissao('gerenciar_fornecedores')): ?>
    <div class="col-6 col-md-2">
        <a href="fornecedores.php" class="quick-link-card">
            <i class="bi bi-truck"></i><span>Fornecedores</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissaoParaPaginaLoja('encomendas.php')): ?>
    <div class="col-6 col-md-2">
        <a href="encomendas.php" class="quick-link-card">
            <i class="bi bi-clipboard-check"></i><span>Encomendas</span>
        </a>
    </div>
    <?php endif; ?>
    <?php if (temPermissao('vendas_mobile')): ?>
    <div class="col-6 col-md-2">
        <a href="vendas_mobile.php" class="quick-link-card">
            <i class="bi bi-phone"></i><span>Vender</span>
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
    <?php if (temPermissao('gerenciar_contatos_whatsapp')): ?>
    <div class="col-6 col-md-2">
        <a href="contatos_whatsapp.php" class="quick-link-card">
            <i class="bi bi-whatsapp"></i><span>WhatsApp</span>
        </a>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

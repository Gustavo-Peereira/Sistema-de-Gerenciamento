<?php
/**
 * Links da barra de navegação do módulo Bazar (desktop e mobile).
 * Requer verifica_permissao.php + funcoes.php já carregados.
 */
?>
<a href="index.php" class="nav-tab-item" data-tooltip="Início">
    <i class="bi bi-house-door"></i>
    <span class="nav-label">Início</span>
</a>

<?php if (temPermissao('visualizar_dashboard')): ?>
<a href="dashboard_vendas.php" class="nav-tab-item" data-tooltip="Dashboard">
    <i class="bi bi-graph-up-arrow"></i>
    <span class="nav-label">Dashboard</span>
</a>
<?php endif; ?>

<?php if (temPermissao('visualizar_relatorios')): ?>
<a href="relatorios.php" class="nav-tab-item" data-tooltip="Relatório">
    <i class="bi bi-file-earmark-bar-graph"></i>
    <span class="nav-label">Relatório</span>
</a>
<a href="relatorio_categorias.php" class="nav-tab-item" data-tooltip="Por categoria">
    <i class="bi bi-pie-chart"></i>
    <span class="nav-label">Categoria</span>
</a>
<?php endif; ?>

<?php if (temPermissao('visualizar_calendario')): ?>
<a href="calendario.php" class="nav-tab-item" data-tooltip="Calendário">
    <i class="bi bi-calendar-event"></i>
    <span class="nav-label">Calendário</span>
</a>
<?php endif; ?>

<?php if (temPermissao('visualizar_caixa')): ?>
<a href="caixa.php" class="nav-tab-item" data-tooltip="Caixa e histórico">
    <i class="bi bi-cash-stack"></i>
    <span class="nav-label">Caixa</span>
</a>
<?php endif; ?>

<?php if (temPermissao('gerenciar_produtos')): ?>
<a href="produtos.php" class="nav-tab-item" data-tooltip="Produtos">
    <i class="bi bi-box-seam"></i>
    <span class="nav-label">Produtos</span>
</a>
<?php endif; ?>

<?php if (temPermissao('gerenciar_categorias')): ?>
<a href="categorias.php" class="nav-tab-item" data-tooltip="Categorias">
    <i class="bi bi-tags"></i>
    <span class="nav-label">Categorias</span>
</a>
<?php endif; ?>

<?php if (temPermissao('gerenciar_vendas') || temPermissao('vendas_mobile')): ?>
<a href="vendas_mobile.php" class="nav-tab-item" data-tooltip="PDV / Nova venda">
    <i class="bi bi-cart-plus"></i>
    <span class="nav-label">Nova venda</span>
</a>
<?php endif; ?>

<?php if (temPermissao('gerenciar_usuarios')): ?>
<a href="usuarios_lista.php" class="nav-tab-item" data-tooltip="Usuários">
    <i class="bi bi-people-fill"></i>
    <span class="nav-label">Usuários</span>
</a>
<?php endif; ?>

<?php if (temPermissao('gerenciar_grupos')): ?>
<a href="gerenciar_grupos.php" class="nav-tab-item" data-tooltip="Grupos">
    <i class="bi bi-diagram-3"></i>
    <span class="nav-label">Grupos</span>
</a>
<?php endif; ?>

<?php if (temPermissao('gerenciar_permissoes')): ?>
<a href="gerenciar_permissoes.php" class="nav-tab-item" data-tooltip="Permissões">
    <i class="bi bi-shield-lock"></i>
    <span class="nav-label">Permissões</span>
</a>
<?php endif; ?>

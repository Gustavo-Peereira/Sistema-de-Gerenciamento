<?php
session_start();
require_once __DIR__ . '/../../config/paths.php';
require_once 'config/database.php';
require_once __DIR__ . '/api/utils/Permissions.php';
Permissions::refreshModuleRoleFromSession();

$membros_login_url = gerencial_module_login_href('membros');

// Verificar se o usuário está logado no módulo específico
if (!isset($_SESSION['module_logged_in']) || $_SESSION['module_logged_in'] !== true) {
    header('Location: ' . $membros_login_url);
    exit;
}

// Verificar se o usuário tem acesso a este módulo específico
if (!isset($_SESSION['module_access']) || $_SESSION['module_access'] !== 'membros') {
    header('Location: ' . $membros_login_url);
    exit;
}

// Verificar timeout da sessão do módulo (2 horas)
if (isset($_SESSION['module_login_time']) && (time() - $_SESSION['module_login_time'] > 7200)) {
    session_unset();
    session_destroy();
    header('Location: ' . $membros_login_url);
    exit;
}

$module_name = 'Módulo de Membros';
$module_description = 'Sistema completo de gestão de membros paroquiais';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $module_name; ?> - Sistema de Gestão Paroquial</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <link rel="stylesheet" href="../../assets/css/module.css">
    <link rel="stylesheet" href="assets/css/membros.css">
    <link rel="stylesheet" href="assets/css/calendario_eventos.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        html.permissions-pending .module-nav,
        html.permissions-pending .module-main {
            visibility: hidden;
        }
    </style>
    <script>document.documentElement.classList.add('permissions-pending');</script>
</head>
<body>
    <div id="permissions-loading-overlay" class="permissions-loading-overlay" role="status" aria-live="polite" aria-busy="true">
        <div class="permissions-loading-card">
            <i class="fas fa-spinner fa-spin" aria-hidden="true"></i>
            <p>Carregando permissões…</p>
        </div>
    </div>
    <div class="module-container">
        <!-- Header do Módulo -->
        <header class="module-header">
            <div class="header-content">
                <div class="module-info">
                    <h1><i class="fas fa-users"></i> <?php echo $module_name; ?></h1>
                    <p><?php echo $module_description; ?></p>
                </div>
                <div class="user-info">
                    <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['module_username'] ?? 'Usuário'); ?>!</span>
                    <a href="../../auth/module_logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Sair
                    </a>
                </div>
            </div>
        </header>

        <!-- Navegação Principal -->
        <nav class="module-nav">
            <ul class="nav-menu">
                <li class="nav-item active" id="nav-item-dashboard">
                    <a href="#dashboard" class="nav-link" data-section="dashboard">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item" id="nav-item-membros-lista">
                    <a href="#membros" class="nav-link" data-section="membros">
                        <i class="fas fa-users"></i> Membros
                    </a>
                </li>
                <li class="nav-item" id="nav-item-pastorais">
                    <a href="#pastorais" class="nav-link" data-section="pastorais">
                        <i class="fas fa-church"></i> Pastorais
                    </a>
                </li>
                <li class="nav-item" id="nav-item-eventos">
                    <a href="#eventos" class="nav-link" data-section="eventos">
                        <i class="fas fa-calendar-alt"></i> Eventos
                    </a>
                </li>
                <li class="nav-item" id="nav-item-relatorios">
                    <a href="#relatorios" class="nav-link" data-section="relatorios">
                        <i class="fas fa-chart-bar"></i> Relatórios
                    </a>
                </li>
                <li class="nav-item" id="nav-item-acessos-modulo" style="display: none;">
                    <a href="#acessos-modulo" class="nav-link" data-section="acessos-modulo">
                        <i class="fas fa-user-shield"></i> Usuários do módulo
                    </a>
                </li>
                <li class="nav-item" id="nav-item-perfil">
                    <a href="#meu-perfil" class="nav-link" data-section="meu-perfil">
                        <i class="fas fa-id-card"></i> Perfil
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Conteúdo Principal -->
        <main class="module-main">
            <!-- Dashboard -->
            <section id="dashboard" class="content-section active">
                <div class="section-header">
                    <h2><i class="fas fa-tachometer-alt"></i> Dashboard</h2>
                    <div class="section-actions">
                        <button class="btn btn-primary" onclick="atualizarDashboard()">
                            <i class="fas fa-sync-alt"></i> Atualizar
                        </button>
                    </div>
                </div>

                <div class="dashboard-grid">
                    <!-- Cards de Estatísticas -->
                    <div class="stats-cards">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <h3 id="total-membros">-</h3>
                                <p>Total de Membros</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <div class="stat-content">
                                <h3 id="membros-ativos">-</h3>
                                <p>Membros Ativos</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-church"></i>
                            </div>
                            <div class="stat-content">
                                <h3 id="total-pastorais">-</h3>
                                <p>Pastorais</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="stat-content">
                                <h3 id="eventos-mes">-</h3>
                                <p>Eventos este Mês</p>
                            </div>
                        </div>
                    </div>

                    <!-- Gráficos -->
                    <div class="charts-grid">
                        <div class="chart-card">
                            <h3>Membros por Pastoral</h3>
                            <canvas id="chart-pastorais"></canvas>
                        </div>
                        <div class="chart-card">
                            <h3>Novas Adesões (Últimos 12 meses)</h3>
                            <canvas id="chart-adesoes"></canvas>
                        </div>
                    </div>

                    <!-- Alertas -->
                    <div class="alerts-card">
                        <h3><i class="fas fa-exclamation-triangle"></i> Alertas</h3>
                        <div id="alerts-list" class="alerts-list">
                            <div class="alert-item">
                                <i class="fas fa-spinner fa-spin"></i>
                                <span>Carregando alertas...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Membros -->
            <section id="membros" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-users"></i> Gestão de Membros</h2>
                    <div class="section-actions">
                        <button class="btn btn-info" onclick="importarMembros()" id="btn-importar-membros" style="display: none;">
                            <i class="fas fa-file-upload"></i> Importar
                        </button>
                        <button class="btn btn-secondary" onclick="exportarMembros()">
                            <i class="fas fa-download"></i> Exportar
                        </button>
                        <button class="btn btn-primary" id="btn-novo-membro" onclick="abrirModalMembro()" style="display: none;">
                            <i class="fas fa-plus"></i> Novo Membro
                        </button>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="filters-card">
                    <div class="filters-row">
                        <div class="filter-group">
                            <label for="filtro-busca">Buscar:</label>
                            <input type="text" id="filtro-busca" placeholder="Nome, email ou telefone...">
                        </div>
                        <div class="filter-group">
                            <label for="filtro-status">Status:</label>
                            <select id="filtro-status">
                                <option value="">Todos</option>
                                <option value="ativo">Ativo</option>
                                <option value="afastado">Afastado</option>
                                <option value="em_discernimento">Em Discernimento</option>
                                <option value="bloqueado">Bloqueado</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="filtro-pastoral">Pastoral:</label>
                            <select id="filtro-pastoral">
                                <option value="">Todas</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <button class="btn btn-primary" onclick="aplicarFiltros()">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                            <button class="btn btn-secondary" onclick="limparFiltros()" style="margin-left: 0.5rem;">
                                <i class="fas fa-times"></i> Limpar
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tabela de Membros -->
                <div class="table-card">
                    <div class="table-header">
                        <h3>Lista de Membros</h3>
                        <div class="table-actions">
                            <span id="total-registros">0 registros</span>
                        </div>
                    </div>
                    <div class="table-container">
                        <table id="tabela-membros" class="data-table">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Contato</th>
                                    <th>Pastorais</th>
                                    <th>Status</th>
                                    <th>Data Entrada</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <i class="fas fa-spinner fa-spin"></i> Carregando...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="table-pagination">
                        <button class="btn btn-secondary" onclick="paginarAnterior()" disabled>
                            <i class="fas fa-chevron-left"></i> Anterior
                        </button>
                        <span id="info-paginacao">Página 1 de 1</span>
                        <button class="btn btn-secondary" onclick="paginarProximo()" disabled>
                            Próximo <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </section>

            <!-- Pastorais -->
            <section id="pastorais" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-church"></i> Gestão de Pastorais</h2>
                    <div class="section-actions">
                        <button class="btn btn-primary" id="btn-nova-pastoral" onclick="abrirModalPastoral()" style="display: none;">
                            <i class="fas fa-plus"></i> Nova Pastoral
                        </button>
                    </div>
                </div>

                <div class="cards-grid" id="pastorais-grid">
                    <div class="loading-card">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Carregando pastorais...</p>
                    </div>
                </div>
            </section>

            <!-- Eventos -->
            <section id="eventos" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-calendar-alt"></i> Gestão de Eventos</h2>
                    <div class="section-actions">
                        <button type="button" id="btn-novo-evento" class="btn btn-primary" onclick="abrirModalEvento()">
                            <i class="fas fa-plus"></i> Novo Evento
                        </button>
                    </div>
                </div>

                <div class="events-calendar" id="calendario-eventos">
                    <div class="loading-card">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Carregando eventos...</p>
                    </div>
                </div>
            </section>

            <!-- Escalas -->
            <section id="escalas" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-clipboard-list"></i> Gestão de Escalas</h2>
                    <div class="section-actions">
                        <button class="btn btn-primary" onclick="abrirModalEscala()">
                            <i class="fas fa-plus"></i> Nova Escala
                        </button>
                    </div>
                </div>

                <div class="escalas-container" id="escalas-container">
                    <div class="loading-card">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Carregando escalas...</p>
                    </div>
                </div>
            </section>

            <!-- Relatórios -->
            <section id="relatorios" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-chart-bar"></i> Relatórios e Análises</h2>
                    <div class="section-actions">
                        <button class="btn btn-secondary" onclick="carregarRelatorios()">
                            <i class="fas fa-sync-alt"></i> Atualizar
                        </button>
                    </div>
                </div>

                <!-- Grid de Relatórios - 2 colunas por linha -->
                <div class="relatorios-dashboard-grid">


                                        <!-- R7: Aniversariantes do Mês -->
                                        <div class="relatorio-card">
                        <div class="relatorio-header">
                            <h3><i class="fas fa-birthday-cake"></i> Aniversariantes do Mês</h3>
                        </div>
                        <div class="relatorio-body">
                            <div class="relatorio-number-card">
                                <div class="number-display" id="numero-aniversariantes">-</div>
                                <div class="number-label">aniversariantes</div>
                            </div>
                            <div class="relatorio-list" id="lista-aniversariantes">
                                <div class="loading-item">
                                    <i class="fas fa-spinner fa-spin"></i> Carregando...
                                </div>
                            </div>
                        </div>
                    </div>

                    
                    <!-- R3: Membros por Gênero -->
                    <div class="relatorio-card">
                        <div class="relatorio-header">
                            <h3><i class="fas fa-venus-mars"></i> Membros por Gênero</h3>
                        </div>
                        <div class="relatorio-body">
                            <canvas id="chart-membros-genero"></canvas>
                            <div class="relatorio-footer">
                                <span id="total-genero" class="relatorio-total">-</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- R4: Faixa Etária -->
                    <div class="relatorio-card">
                        <div class="relatorio-header">
                            <h3><i class="fas fa-birthday-cake"></i> Faixa Etária</h3>
                        </div>
                        <div class="relatorio-body">
                            <canvas id="chart-faixa-etaria"></canvas>
                            <div class="relatorio-footer">
                                <span id="total-faixa-etaria" class="relatorio-total">-</span>
                            </div>
                        </div>
                    </div>
                    
                    
                    <!-- R2: Membros por Status -->
                    <div class="relatorio-card">
                        <div class="relatorio-header">
                            <h3><i class="fas fa-user-check"></i> Membros por Status</h3>
                        </div>
                        <div class="relatorio-body">
                            <canvas id="chart-membros-status"></canvas>
                            <div class="relatorio-footer">
                                <span id="total-status" class="relatorio-total">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- R6: Membros sem Pastoral -->
                    <div class="relatorio-card">
                        <div class="relatorio-header">
                            <h3><i class="fas fa-user-times"></i> Membros sem Pastoral</h3>
                        </div>
                        <div class="relatorio-body">
                            <div class="relatorio-number-card">
                                <div class="number-display" id="numero-sem-pastoral">-</div>
                                <div class="number-label">membros</div>
                            </div>
                            <div class="relatorio-list" id="lista-sem-pastoral">
                                <div class="loading-item">
                                    <i class="fas fa-spinner fa-spin"></i> Carregando...
                                </div>
                            </div>
                        </div>
                    </div>


                </div>
            </section>

            <!-- Usuários do módulo (somente administrador — nav via permissions.js) -->
            <section id="acessos-modulo" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-user-shield"></i> Usuários do módulo</h2>
                    <div class="section-actions">
                        <button type="button" class="btn btn-secondary" onclick="carregarModuloUsuariosLista()">
                            <i class="fas fa-sync-alt"></i> Atualizar
                        </button>
                    </div>
                </div>

                <div class="filters-card" style="margin-bottom: 1.5rem;">
                    <h3 style="margin-top:0;"><i class="fas fa-user-plus"></i> Nova conta de acesso</h3>
                    <p style="margin:0 0 1rem;font-size:0.9rem;color:#666;">
                        Contas do módulo (<strong>membros_modulo_usuarios</strong>). Opcionalmente vincule a um cadastro em Membros.
                    </p>
                    <div class="filters-row" style="flex-wrap:wrap; gap:0.75rem;">
                        <div class="filter-group">
                            <label for="mod-user-username">Usuário (login)</label>
                            <input type="text" id="mod-user-username" autocomplete="username">
                        </div>
                        <div class="filter-group">
                            <label for="mod-user-password">Senha inicial</label>
                            <input type="password" id="mod-user-password" autocomplete="new-password">
                        </div>
                        <div class="filter-group">
                            <label for="mod-user-papel">Papel</label>
                            <select id="mod-user-papel">
                                <option value="membro">Membro</option>
                                <option value="coordenador">Coordenador</option>
                                <option value="admin">Administrador</option>
                            </select>
                        </div>
                    </div>
                    <div class="filters-row" style="flex-wrap:wrap; gap:0.75rem; margin-top:0.75rem;">
                        <div class="filter-group" style="min-width:14rem;">
                            <label for="mod-user-nome">Nome para exibição</label>
                            <input type="text" id="mod-user-nome">
                        </div>
                        <div class="filter-group" style="min-width:14rem;">
                            <label for="mod-user-email">E-mail</label>
                            <input type="email" id="mod-user-email">
                        </div>
                    </div>
                    <div class="filters-row" style="flex-wrap:wrap; gap:0.75rem; margin-top:0.75rem; align-items:flex-end;">
                        <div class="filter-group" style="flex:1; min-width:12rem;">
                            <label>Membro vinculado</label>
                            <input type="hidden" id="mod-user-membro-id" value="">
                            <div id="mod-user-membro-label" style="padding:0.5rem 0;font-weight:500;">—</div>
                        </div>
                        <div class="filter-group" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                            <button type="button" class="btn btn-secondary" onclick="abrirModalVinculoMembroModulo()">
                                <i class="fas fa-search"></i> Escolher membro
                            </button>
                            <button type="button" class="btn btn-link" onclick="limparVinculoMembroModuloForm()">Limpar</button>
                        </div>
                        <div class="filter-group" style="margin-left:auto;">
                            <button type="button" class="btn btn-primary" onclick="criarModuloUsuario()">
                                <i class="fas fa-plus"></i> Criar conta
                            </button>
                        </div>
                    </div>
                </div>

                <div class="filters-card">
                    <h3 style="margin-top:0;"><i class="fas fa-list"></i> Contas cadastradas</h3>
                    <div class="table-wrapper" style="overflow-x:auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Login</th>
                                    <th>Papel</th>
                                    <th>Membro</th>
                                    <th>Ativo</th>
                                    <th>Último acesso</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-modulo-usuarios-body">
                                <tr><td colspan="6" class="text-center">Aguardando permissões…</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Meu perfil: conta + cadastro de membro vinculado -->
            <section id="meu-perfil" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-id-card"></i> Meu perfil</h2>
                    <div class="section-actions">
                        <button type="button" class="btn btn-secondary" onclick="carregarPerfilModulo()">
                            <i class="fas fa-sync-alt"></i> Atualizar
                        </button>
                    </div>
                </div>

                <div class="filters-card" style="margin-bottom: 1.5rem;">
                    <h3 style="margin-top:0;"><i class="fas fa-key"></i> Sua conta no módulo</h3>
                    <p id="perfil-last-access" style="margin:0 0 0.75rem;font-size:0.9rem;color:#666;"></p>
                    <div class="filters-row" style="flex-wrap:wrap; gap:1rem; align-items:flex-end;">
                        <div class="filter-group">
                            <label>Usuário (login)</label>
                            <div id="perfil-username" style="padding:0.5rem 0; font-weight:600;">—</div>
                        </div>
                        <div class="filter-group">
                            <label>Papel</label>
                            <div id="perfil-papel-label" style="padding:0.5rem 0;">—</div>
                        </div>
                        <div class="filter-group">
                            <label>Tipo de conta</label>
                            <div id="perfil-auth-source" style="padding:0.5rem 0;font-size:0.9rem;">—</div>
                        </div>
                    </div>
                    <div class="filters-row" style="flex-wrap:wrap; gap:0.75rem; margin-top:1rem;">
                        <div class="filter-group" style="min-width:14rem;">
                            <label for="perfil-nome-exibicao">Nome para exibição</label>
                            <input type="text" id="perfil-nome-exibicao" autocomplete="name">
                        </div>
                        <div class="filter-group" style="min-width:14rem;">
                            <label for="perfil-email-conta">E-mail da conta</label>
                            <input type="email" id="perfil-email-conta" autocomplete="email">
                        </div>
                    </div>
                    <div class="filters-row" style="flex-wrap:wrap; gap:0.75rem; margin-top:0.75rem;">
                        <div class="filter-group">
                            <label for="perfil-senha-atual">Senha atual (se for alterar)</label>
                            <input type="password" id="perfil-senha-atual" autocomplete="current-password">
                        </div>
                        <div class="filter-group">
                            <label for="perfil-senha-nova">Nova senha</label>
                            <input type="password" id="perfil-senha-nova" autocomplete="new-password">
                        </div>
                        <div class="filter-group" style="align-self:flex-end;">
                            <button type="button" class="btn btn-primary" onclick="salvarPerfilConta()">
                                <i class="fas fa-save"></i> Salvar conta
                            </button>
                        </div>
                    </div>
                </div>

                <div class="filters-card" id="perfil-membro-card">
                    <h3 style="margin-top:0;"><i class="fas fa-user"></i> Meu cadastro paroquial</h3>
                    <p id="perfil-membro-sem-vinculo" style="display:none; color:#666;">
                        Nenhum cadastro de membro está vinculado ao seu usuário. Peça a um administrador do sistema ou do módulo para vincular seu login a um registro em <strong>Membros</strong>.
                    </p>
                    <div id="perfil-membro-form" style="display:none;">
                        <p style="font-size:0.9rem;color:#555;margin-top:0;">Campos liberados para autoatualização. Status e data de entrada são apenas informativos.</p>
                        <div class="filters-row" style="flex-wrap:wrap; gap:0.75rem;">
                            <div class="filter-group">
                                <label for="pf-m-status">Status</label>
                                <input type="text" id="pf-m-status" readonly style="background:#f5f5f5;">
                            </div>
                            <div class="filter-group">
                                <label for="pf-m-data-entrada">Data de entrada</label>
                                <input type="text" id="pf-m-data-entrada" readonly style="background:#f5f5f5;">
                            </div>
                            <div class="filter-group" style="min-width:14rem;">
                                <label for="pf-m-comunidade">Comunidade / capelania</label>
                                <input type="text" id="pf-m-comunidade">
                            </div>
                        </div>
                        <div class="filters-row" style="flex-wrap:wrap; gap:0.75rem; margin-top:0.75rem;">
                            <div class="filter-group" style="min-width:14rem;">
                                <label for="pf-m-nome">Nome completo</label>
                                <input type="text" id="pf-m-nome" required>
                            </div>
                            <div class="filter-group">
                                <label for="pf-m-apelido">Apelido</label>
                                <input type="text" id="pf-m-apelido">
                            </div>
                        </div>
                        <div class="filters-row" style="flex-wrap:wrap; gap:0.75rem;">
                            <div class="filter-group">
                                <label for="pf-m-email">E-mail (cadastro)</label>
                                <input type="email" id="pf-m-email">
                            </div>
                            <div class="filter-group">
                                <label for="pf-m-celular">Celular / WhatsApp</label>
                                <input type="text" id="pf-m-celular">
                            </div>
                            <div class="filter-group">
                                <label for="pf-m-telefone">Telefone fixo</label>
                                <input type="text" id="pf-m-telefone">
                            </div>
                        </div>
                        <div  style="display: flex; justify-content: space-between;">
                            <div class="filter-group" style="min-width:12rem;">
                                <label for="pf-m-rua">Rua</label>
                                <input type="text" id="pf-m-rua">
                            </div>
                            <div class="filter-group" style="max-width:6rem;">
                                <label for="pf-m-numero">Nº</label>
                                <input type="text" id="pf-m-numero">
                            </div>
                            <div class="filter-group">
                                <label for="pf-m-bairro">Bairro</label>
                                <input type="text" id="pf-m-bairro">
                            </div>
                            <div class="filter-group">
                                <label for="pf-m-cidade">Cidade</label>
                                <input type="text" id="pf-m-cidade">
                            </div>
                            <div class="filter-group" style="max-width:5rem;">
                                <label for="pf-m-uf">UF</label>
                                <input type="text" id="pf-m-uf" maxlength="2">
                            </div>
                            <div class="filter-group">
                                <label for="pf-m-cep">CEP</label>
                                <input type="text" id="pf-m-cep">
                            </div>
                        </div>
                        <div class="filter-group" style="margin-top:0.75rem; ">
                            <label for="pf-m-obs">Observações pastorais</label>
                            <textarea id="pf-m-obs" rows="3" style="width:100%;max-width:40rem;border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    font-size: 0.9rem;
    transition: var(--transition);"></textarea>
                        </div>
                        <div style="margin-top:1rem;">
                            <button type="button" class="btn btn-primary" onclick="salvarPerfilMembro()">
                                <i class="fas fa-save"></i> Salvar cadastro
                            </button>
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </div>

    <!-- Modais -->
    <div id="modal-container"></div>

    <div id="modal-vincular-membro-modulo" class="member-selector-modal">
        <div class="member-selector-content">
            <div class="member-selector-header">
                <h3>Vincular a um membro</h3>
                <button type="button" class="btn btn-sm btn-secondary" onclick="fecharModalVinculoMembroModulo()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="member-selector-body">
                <input type="text" id="busca-membro-modulo-vinculo" class="member-search-input" placeholder="Buscar membro..." onkeyup="filtrarMembrosModuloVinculo()">
                <div id="lista-membros-modulo-vinculo" class="member-list"></div>
            </div>
            <div class="member-selector-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModalVinculoMembroModulo()">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="confirmarVinculoMembroModulo()">
                    <i class="fas fa-check"></i> Confirmar
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Utilitários devem ser carregados primeiro -->
    <script src="assets/js/sanitizer.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/validator.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/api.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/permissions.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/perfil_modulo.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/modals.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/table.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/importar.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/membros_modulo_usuarios.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/membros.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/relatorios.js?v=<?php echo time(); ?>"></script>
</body>
</html>


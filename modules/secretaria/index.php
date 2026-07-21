<?php
session_start();
require_once __DIR__ . '/../../config/paths.php';
require_once __DIR__ . '/config/database.php';

$secretaria_login_url = gerencial_module_login_href('secretaria');

if (!isset($_SESSION['module_logged_in']) || $_SESSION['module_logged_in'] !== true) {
    header('Location: ' . $secretaria_login_url);
    exit;
}

if (($_SESSION['module_access'] ?? '') !== 'secretaria') {
    header('Location: ' . $secretaria_login_url);
    exit;
}

if (isset($_SESSION['module_login_time']) && (time() - (int)$_SESSION['module_login_time'] > 7200)) {
    session_unset();
    session_destroy();
    header('Location: ' . $secretaria_login_url);
    exit;
}

$pdo = secretaria_db();
secretaria_ensure_schema($pdo);
$module_name = 'Gestão  da Secretaria';
$module_description = 'Arquivamento físico e digital, contas e notas fiscais';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($module_name); ?> - Sistema Paroquial</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <link rel="stylesheet" href="../../assets/css/module.css">
    <link rel="stylesheet" href="assets/css/secretaria.css?v=20260603l">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="module-container secretaria-module">
        <header class="module-header">
            <div class="header-content">
                <div class="module-info">
                    <h1><i class="fas fa-archive"></i> <?php echo htmlspecialchars($module_name); ?></h1>
                    <p><?php echo htmlspecialchars($module_description); ?></p>
                </div>
                <div class="user-info">
                    <button type="button" class="secretaria-header-settings" onclick="SecretariaApp.irParaConfiguracoes()" title="Configurações" aria-label="Abrir configurações">
                        <i class="fas fa-cog" aria-hidden="true"></i>
                    </button>
                    <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['module_username'] ?? 'Secretaria'); ?>!</span>
                    <a href="../../auth/module_logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Sair
                    </a>
                </div>
            </div>
        </header>

        <nav class="module-nav secretaria-nav">
            <ul class="nav-menu">
                <li class="nav-item active"><a href="#dashboard" class="nav-link" data-section="dashboard"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                <li class="nav-item"><a href="#arquivamentos" class="nav-link" data-section="arquivamentos"><i class="fas fa-folder-open"></i> Arquivamentos</a></li>
                <li class="nav-item"><a href="#inscricoes" class="nav-link" data-section="inscricoes"><i class="fas fa-calendar-check"></i> Inscrições do Mês</a></li>
                <li class="nav-item"><a href="#notas" class="nav-link" data-section="notas"><i class="fas fa-receipt"></i> Notas Fiscais</a></li>
                <li class="nav-item"><a href="#contas" class="nav-link" data-section="contas"><i class="fas fa-file-invoice-dollar"></i> Contas a Pagar</a></li>
            </ul>
        </nav>

        <main class="module-main">
            <section id="dashboard" class="content-section active">
                <div class="section-header" >
                    <h2 style="text-align: center;"><i class="fas fa-chart-line"></i> Dashboard da Secretaria</h2>
                </div>
                <div class="dashboard-panel dashboard-panel-criticos">
                    <h3 class="dashboard-panel-title"><i class="fas fa-triangle-exclamation"></i> Itens críticos</h3>
                    <div class="secretaria-kpis dashboard-kpis-criticos" id="dashboardKpisCriticos"></div>
                </div>

                <div class="dashboard-panel dashboard-panel-periodo">
                    <div class="dashboard-panel-periodo-top">
                        <div>
                            <h3 class="dashboard-panel-title"><i class="fas fa-calendar-alt"></i> <span id="dashboardPeriodoTitulo">Resumo do período</span></h3>
                            <p class="dashboard-panel-hint">Taxas e notas fiscais conforme o mês selecionado.</p>
                        </div>
                        <div class="filters-card secretaria-filters dashboard-filters">
                            <select id="dashboardMes" aria-label="Mês"></select>
                            <input type="number" id="dashboardAno" min="1900" max="2100" aria-label="Ano">
                            <button type="button" class="btn btn-primary dashboard-btn-filtrar" onclick="SecretariaApp.carregarDashboard()"><i class="fas fa-search"></i> Filtrar</button>
                        </div>
                    </div>
                    <div class="secretaria-kpis dashboard-kpis-periodo" id="dashboardKpisPeriodo"></div>
                    <div class="secretaria-grid dashboard-grid-periodo">
                        <div class="secretaria-card">
                            <h3 id="dashboardTaxasTitulo">Taxas cobradas no mês</h3>
                            <div id="dashboardTaxas" class="mini-list"></div>
                        </div>
                        <div class="secretaria-card">
                            <h3 id="dashboardNotasTitulo">Notas fiscais do mês</h3>
                            <div id="dashboardNotas" class="mini-list"></div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="arquivamentos" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-folder-open"></i> Arquivamentos</h2>
                    <div class="section-actions">
                        <button class="btn btn-secondary" onclick="SecretariaApp.exportarArquivamentos()"><i class="fas fa-file-excel"></i> Exportar Excel</button>
                        <button class="btn btn-primary" onclick="SecretariaApp.abrirArquivamento()"><i class="fas fa-plus"></i> Novo Arquivamento</button>
                    </div>
                </div>
                <div class="secretaria-kpis" id="arquivamentosKpisPorTipo"></div>
                <div class="filters-card secretaria-filters">
                    <input type="text" id="filtroNome" placeholder="Título, nome da pessoa...">
                    <select id="filtroTipo"></select>
                    <select id="filtroStatus"></select>
                    <input type="number" id="filtroAno" placeholder="Ano">
                    <select id="filtroLivro" aria-label="Filtrar por livro"><option value="">Todos os livros</option></select>
                    <input type="text" id="filtroPagina" placeholder="Página">
                    <button class="btn btn-primary" onclick="SecretariaApp.carregarArquivamentos()"><i class="fas fa-search"></i> Filtrar</button>
                    <button class="btn btn-secondary" onclick="SecretariaApp.limparFiltros()"><i class="fas fa-times"></i> Limpar</button>
                </div>
                <div class="table-responsive">
                    <table class="secretaria-table">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Tipo</th>
                                <th>Data</th>
                                <th>Status</th>
                                <th>Localização</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="arquivamentosTabela"></tbody>
                    </table>
                </div>
            </section>

            <section id="inscricoes" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-calendar-check"></i> Inscrições do Mês</h2>
                    <div class="section-actions">
                        <button type="button" class="btn btn-secondary" onclick="SecretariaApp.exportarInscricoes()"><i class="fas fa-file-excel"></i> Exportar Excel</button>
                        <button type="button" class="btn btn-primary" onclick="SecretariaApp.abrirInscricaoMes()"><i class="fas fa-plus"></i> Nova inscrição</button>
                    </div>
                </div>
                <div class="filters-card secretaria-filters">
                    <select id="inscricaoMes"></select>
                    <input type="number" id="inscricaoAno" min="1900" max="2100">
                    <select id="inscricaoTipo"></select>
                    <select id="inscricaoStatus"></select>
                    <input type="text" id="inscricaoNome" placeholder="Nome">
                    <button class="btn btn-primary" onclick="SecretariaApp.carregarInscricoes()"><i class="fas fa-search"></i> Buscar</button>
                </div>
                <div class="secretaria-kpis" id="inscricoesKpis"></div>
                <div class="table-responsive">
                    <table class="secretaria-table">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Tipo</th>
                                <th>Data da celebração</th>
                                <th>Status</th>
                                <th>Pendências</th>
                                <th>Localização</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="inscricoesTabela"></tbody>
                    </table>
                </div>
            </section>

            <section id="notas" class="content-section secretaria-section-notas">
                <div class="section-header section-header-notas">
                    <h2><i class="fas fa-receipt"></i> Notas Fiscais</h2>
                    <div class="section-actions">
                        <button type="button" class="btn btn-secondary" onclick="SecretariaApp.exportarNotas()"><i class="fas fa-file-excel"></i> Exportar Excel</button>
                        <button type="button" class="btn btn-primary" onclick="SecretariaApp.abrirNota()"><i class="fas fa-plus"></i> Nova Nota Fiscal</button>
                    </div>
                </div>
                <div class="secretaria-kpis notas-kpis" id="notasKpis"></div>
                <div class="filters-card secretaria-filters notas-filters">
                    <select id="notaMes" aria-label="Mês"></select>
                    <input type="number" id="notaAno" min="1900" max="2100" aria-label="Ano">
                    <select id="notaStatusFiltro" aria-label="Status"></select>
                    <input type="text" id="notaFornecedorFiltro" placeholder="Fornecedor" aria-label="Fornecedor">
                    <button type="button" class="btn btn-primary notas-btn-filtrar" onclick="SecretariaApp.carregarNotas()"><i class="fas fa-search"></i> Filtrar</button>
                </div>
                <div class="table-responsive table-responsive-notas">
                    <table class="secretaria-table secretaria-table-notas">
                        <thead>
                            <tr><th>Data</th><th>Fornecedor</th><th>Valor</th><th>Status</th><th>Comprador</th><th>Foto</th><th>Ações</th></tr>
                        </thead>
                        <tbody id="notasTabela"></tbody>
                    </table>
                </div>

                <article class="secretaria-card contas-vencidas-card">
                    <div class="card-header-inline">
                        <h3><i class="fas fa-triangle-exclamation"></i> Notas fiscais não Entregues</h3>
                        <span class="config-list-count" id="notasNaoPagasContagem"></span>
                    </div>
                    <div class="table-responsive">
                        <table class="secretaria-table contas-vencidas-table">
                            <thead>
                                <tr><th>Data</th><th>Fornecedor</th><th>Valor</th><th>Dias pendente</th><th>Comprador</th><th>Foto</th><th>Ações</th></tr>
                            </thead>
                            <tbody id="notasNaoPagasTabela"></tbody>
                        </table>
                    </div>
                </article>
            </section>

            <section id="contas" class="content-section secretaria-section-contas">
                <div class="section-header">
                    <h2><i class="fas fa-file-invoice-dollar"></i> Contas a Pagar</h2>
                </div>
                <div class="secretaria-kpis contas-kpis" id="contasKpis"></div>
                <div class="filters-card secretaria-filters contas-filters">
                    <select id="contaMes" aria-label="Mês"></select>
                    <input type="number" id="contaAno" min="1900" max="2100" aria-label="Ano">
                    <select id="contaStatusFiltro" aria-label="Status">
                        <option value="">Todos os status</option>
                        <option value="pendente">Pendentes</option>
                        <option value="paga">Pagas</option>
                    </select>
                    <select id="contaTipoFiltro" aria-label="Tipo">
                        <option value="">Fixas e variáveis</option>
                        <option value="fixa">Fixas</option>
                        <option value="variavel">Variáveis</option>
                    </select>
                    <input type="text" id="contaNomeFiltro" placeholder="Nome da conta" aria-label="Nome da conta">
                    <button type="button" class="btn btn-primary" onclick="SecretariaApp.carregarContas()"><i class="fas fa-search"></i> Filtrar</button>
                </div>
                <div class="table-responsive">
                    <table class="secretaria-table contas-table">
                        <thead>
                            <tr><th>Conta</th><th>Tipo</th><th>Valor</th><th>Vencimento</th><th>Mês referente</th><th>Status</th><th>Pagamento</th><th>Foto</th><th>Ações</th></tr>
                        </thead>
                        <tbody id="contasTabela"></tbody>
                    </table>
                </div>

                <article class="secretaria-card contas-vencidas-card">
                    <div class="card-header-inline">
                        <h3><i class="fas fa-triangle-exclamation"></i> Contas vencidas e não pagas</h3>
                        <span class="config-list-count" id="contasVencidasContagem"></span>
                    </div>
                    <p class="config-field-hint">Todas as ocorrências (fixas e parcelas de variáveis) com vencimento já passado e sem pagamento registrado, independente do mês filtrado acima.</p>
                    <div class="table-responsive">
                        <table class="secretaria-table contas-table contas-vencidas-table">
                            <thead>
                                <tr><th>Conta</th><th>Tipo</th><th>Valor</th><th>Vencimento</th><th>Mês referente</th><th>Dias em atraso</th><th>Ações</th></tr>
                            </thead>
                            <tbody id="contasVencidasTabela"></tbody>
                        </table>
                    </div>
                </article>

                <div class="contas-bottom-grid">
                    <article class="secretaria-card">
                        <div class="card-header-inline">
                            <h3>Informações cadastrais</h3>
                            <button type="button" class="btn btn-sm btn-primary" onclick="SecretariaApp.abrirConta()"><i class="fas fa-plus"></i> Adicionar</button>
                        </div>
                        <div class="contas-cadastros-grid">
                            <div>
                                <h4 class="contas-subtitle">Fixas</h4>
                                <div id="contasFixasLista" class="mini-list"></div>
                            </div>
                            <div>
                                <h4 class="contas-subtitle">Variáveis</h4>
                                <div id="contasVariaveisLista" class="mini-list"></div>
                            </div>
                        </div>
                    </article>
                    <article class="secretaria-card">
                        <h3>Logs de pagamentos</h3>
                        <div class="contas-logs-toolbar">
                            <input type="search" id="contaLogsBusca" class="contas-logs-search-input" placeholder="Pesquisar nos logs (conta, observação, usuário, valor…)" autocomplete="off" aria-label="Pesquisar nos logs de pagamento">
                        </div>
                        <div class="table-responsive contas-log-wrap">
                            <table class="secretaria-table contas-log-table">
                                <thead>
                                    <tr><th>Data</th><th>Conta</th><th>Valor</th><th>Mês</th><th>Observação</th><th>Foto</th><th>Usuário</th></tr>
                                </thead>
                                <tbody id="contasLogsTabela"></tbody>
                            </table>
                        </div>
                    </article>
                </div>
            </section>

            <section id="configuracoes" class="content-section">
                <div class="section-header section-header-stack">
                    <div>
                        <h2><i class="fas fa-cog"></i> Configurações</h2>
                        <p class="section-lead">Gerencie armários, livros, taxas por sacramento e o checklist de documentos obrigatórios.</p>
                    </div>
                </div>

                <div class="config-intro filters-card">
                    <h3 class="config-intro-title"><i class="fas fa-lightbulb"></i> Como usar esta aba</h3>
                    <ul class="config-intro-list">
                        <li><strong>Armários e livros físicos:</strong> cadastre armários e tomos/livros disponíveis na secretaria; aparecem no formulário de arquivamento para localização junto com a página.</li>
                        <li><strong>Documentos obrigatórios:</strong> cada linha vira um item no checklist dos processos. Escolha o <em>tipo</em> (Casamento, Crisma…) e se vale para sacramentos em geral ou só para arquivos da <em>categoria Paróquia</em>.</li>
                        <li><strong>Taxas por sacramento:</strong> valor por tipo (Casamento, Batismo…). Nos batismos (criança e adulto) há <strong>taxa individual</strong> e <strong>taxa coletiva</strong>; no formulário escolha a modalidade. Marque apenas se a taxa já foi paga.</li>
                    </ul>
                </div>

                <div class="config-layout">
                    <article class="config-panel secretaria-card" aria-labelledby="config-docs-title">
                        <header class="config-panel-head">
                            <div class="config-panel-title-wrap">
                                <span class="config-step" aria-hidden="true">1</span>
                                <div>
                                    <h3 id="config-docs-title">Checklist — documentos obrigatórios</h3>
                                    <p class="config-help">Itens que devem ser conferidos ou anexados por tipo de processo.</p>
                                </div>
                            </div>
                            <div class="config-panel-actions">
                                <button type="button" class="btn btn-secondary btn-sm" onclick="SecretariaApp.limparFormDocumento()"><i class="fas fa-eraser"></i> Novo documento</button>
                                <button type="button" class="btn btn-primary btn-sm" onclick="SecretariaApp.salvarDocumentoObrigatorio()"><i class="fas fa-save"></i> Salvar documento</button>
                            </div>
                        </header>
                        <div class="config-panel-body config-panel-body-docs">
                            <div class="config-form-side">
                                <input type="hidden" id="docObrigatorioId">
                                <fieldset class="config-fieldset">
                                    <legend class="config-legend">Escopo</legend>
                                    <label class="config-label">Tipo de sacramento / processo<span class="field-req" aria-hidden="true">*</span><select id="docTipo"></select></label>
                                    <label class="config-label">Este checklist vale para<select id="docCategoriaDoc"><option value="">Sacramentos / arquivo geral (mortos e dia a dia)</option></select></label>
                                    <p class="config-field-hint">Use «Documentos da paróquia» apenas para documentação institucional vinculada a essa categoria nos arquivamentos.</p>
                                </fieldset>
                                <fieldset class="config-fieldset">
                                    <legend class="config-legend">Nome do documento</legend>
                                    <div class="form-grid compact">
                                        <label class="config-label">Grupo<span class="field-req" aria-hidden="true">*</span><select id="docGrupo"><option value="">Selecione o sacramento…</option></select></label>
                                        <label class="config-label">Nome<span class="field-req" aria-hidden="true">*</span><input type="text" id="docNome" placeholder="Ex.: RG, Certidão de batismo"></label>
                                    </div>
                                    <label class="config-label">Formato esperado<span class="field-req" aria-hidden="true">*</span><select id="docTipoEsperado">
                                        <option>Cópia</option>
                                        <option>Original</option>
                                        <option>Foto</option>
                                        <option>Qualquer</option>
                                    </select></label>
                                </fieldset>
                                <fieldset class="config-fieldset">
                                    <legend class="config-legend">Regras</legend>
                                    <div class="config-check-row">
                                        <label class="inline-check"><input type="checkbox" id="docObrigatorio" checked> Documento obrigatório no checklist</label>
                                        <label class="inline-check"><input type="checkbox" id="docCondicional"> Só pedir em certas situações (condicional)</label>
                                    </div>
                                    <div id="docCondicionalCamposWrap" class="config-condicional-wrap" hidden>
                                        <div class="form-grid compact">
                                            <label class="config-label">Quando este campo…<select id="docCondicaoCampo">
                                                <option value="">Selecione…</option>
                                                <option value="estado_civil">Estado civil</option>
                                                <option value="status">Status do arquivamento</option>
                                                <option value="possui_taxa">Cobra taxa?</option>
                                            </select></label>
                                            <label class="config-label">…tiver este valor<select id="docCondicaoValor">
                                                <option value="">Selecione o campo primeiro…</option>
                                            </select></label>
                                        </div>
                                        <p class="config-field-hint config-condicao-preview" id="docCondicaoPreview"><i class="fas fa-circle-info"></i> Escolha o campo e o valor que tornam este documento necessário.</p>
                                    </div>
                                </fieldset>
                            </div>
                            <div class="config-list-side">
                                <div class="config-list-heading-row">
                                    <h4 class="config-list-heading"><i class="fas fa-file-lines"></i> Documentos cadastrados</h4>
                                    <span class="config-list-count" id="documentosObrigatoriosContagem"></span>
                                </div>
                                <div class="config-doc-filtro">
                                    <label class="config-label config-doc-filtro-label">Filtrar por sacramento
                                        <select id="filtroDocSacramento" onchange="SecretariaApp.filtrarDocumentosObrigatorios()">
                                            <option value="">Todos</option>
                                        </select>
                                    </label>
                                    <label class="config-label config-doc-filtro-label">Buscar por nome
                                        <input type="text" id="docBuscaNome" placeholder="Ex.: RG, certidão…" oninput="SecretariaApp.filtrarDocumentosObrigatorios()">
                                    </label>
                                </div>
                                <div id="documentosObrigatoriosLista" class="mini-list config-list-scroll"></div>
                            </div>
                        </div>
                    </article>

                    <article class="config-panel secretaria-card" aria-labelledby="config-armarios-title">
                        <header class="config-panel-head">
                            <div class="config-panel-title-wrap">
                                <span class="config-step" aria-hidden="true">2</span>
                                <div>
                                    <h3 id="config-armarios-title">Checklist — armários físicos</h3>
                                    <p class="config-help">Cadastro dos armários para seleção nos arquivamentos (localização física).</p>
                                </div>
                            </div>
                            <div class="config-panel-actions">
                                <button type="button" class="btn btn-secondary btn-sm" onclick="SecretariaApp.limparFormArmario()"><i class="fas fa-eraser"></i> Novo armário</button>
                                <button type="button" class="btn btn-primary btn-sm" onclick="SecretariaApp.salvarArmario()"><i class="fas fa-save"></i> Salvar armário</button>
                            </div>
                        </header>
                        <div class="config-panel-body config-panel-body-docs">
                            <div class="config-form-side">
                                <input type="hidden" id="armarioId">
                                <fieldset class="config-fieldset">
                                    <legend class="config-legend">Dados do armário</legend>
                                    <label class="config-label">Nome<span class="field-req" aria-hidden="true">*</span><input type="text" id="armarioNome" placeholder="Ex.: Armário 1 — sacramentos"></label>
                                    <label class="config-label config-label-full">Descrição / observação<textarea id="armarioDescricao" rows="2" placeholder="Local na secretaria, estante, observações internas…"></textarea></label>
                                    <label class="inline-check"><input type="checkbox" id="armarioAtivo" checked> Armário ativo (aparece na lista ao arquivar)</label>
                                </fieldset>
                            </div>
                            <div class="config-list-side">
                                <div class="config-list-heading-row">
                                    <h4 class="config-list-heading"><i class="fas fa-archive"></i> Armários cadastrados</h4>
                                    <span class="config-list-count" id="armariosContagem"></span>
                                </div>
                                <div class="config-list-filtro">
                                    <label class="config-label config-doc-filtro-label">Buscar por nome
                                        <input type="text" id="armarioBusca" placeholder="Ex.: Armário 1" oninput="SecretariaApp.filtrarArmarios()">
                                    </label>
                                </div>
                                <div id="armariosLista" class="mini-list config-list-scroll"></div>
                            </div>
                        </div>
                    </article>

                    <article class="config-panel secretaria-card" aria-labelledby="config-livros-title">
                        <header class="config-panel-head">
                            <div class="config-panel-title-wrap">
                                <span class="config-step" aria-hidden="true">3</span>
                                <div>
                                    <h3 id="config-livros-title">Checklist — livros / tomos</h3>
                                    <p class="config-help">Cadastro dos livros ou tomos para seleção nos arquivamentos (localização física).</p>
                                </div>
                            </div>
                            <div class="config-panel-actions">
                                <button type="button" class="btn btn-secondary btn-sm" onclick="SecretariaApp.limparFormLivro()"><i class="fas fa-eraser"></i> Novo livro</button>
                                <button type="button" class="btn btn-primary btn-sm" onclick="SecretariaApp.salvarLivro()"><i class="fas fa-save"></i> Salvar livro</button>
                            </div>
                        </header>
                        <div class="config-panel-body config-panel-body-docs">
                            <div class="config-form-side">
                                <input type="hidden" id="livroId">
                                <fieldset class="config-fieldset">
                                    <legend class="config-legend">Dados do livro</legend>
                                    <label class="config-label">Nome<span class="field-req" aria-hidden="true">*</span><input type="text" id="livroNome" placeholder="Ex.: Livro 1 — casamentos"></label>
                                    <label class="config-label config-label-full">Descrição / observação<textarea id="livroDescricao" rows="2" placeholder="Tomo, período, observações internas…"></textarea></label>
                                    <label class="inline-check"><input type="checkbox" id="livroAtivo" checked> Livro ativo (aparece na lista ao arquivar)</label>
                                </fieldset>
                            </div>
                            <div class="config-list-side">
                                <div class="config-list-heading-row">
                                    <h4 class="config-list-heading"><i class="fas fa-book"></i> Livros cadastrados</h4>
                                    <span class="config-list-count" id="livrosContagem"></span>
                                </div>
                                <div class="config-list-filtro">
                                    <label class="config-label config-doc-filtro-label">Buscar por nome
                                        <input type="text" id="livroBusca" placeholder="Ex.: Livro 1" oninput="SecretariaApp.filtrarLivros()">
                                    </label>
                                </div>
                                <div id="livrosLista" class="mini-list config-list-scroll"></div>
                            </div>
                        </div>
                    </article>

                    <article class="config-panel secretaria-card" aria-labelledby="config-taxas-title">
                        <header class="config-panel-head">
                            <div class="config-panel-title-wrap">
                                <span class="config-step" aria-hidden="true">4</span>
                                <div>
                                    <h3 id="config-taxas-title">Taxas por sacramento</h3>
                                    <p class="config-help">Valor cobrado por tipo de processo; usado automaticamente nos arquivamentos de sacramento.</p>
                                </div>
                            </div>
                            <div class="config-panel-actions">
                                <button type="button" class="btn btn-primary btn-sm" onclick="SecretariaApp.salvarTaxasSacramentos()"><i class="fas fa-save"></i> Salvar taxas</button>
                            </div>
                        </header>
                        <div class="config-panel-body">
                            <p class="config-field-hint">Informe o valor em reais para cada sacramento. Alterações passam a valer nos próximos salvamentos de arquivamento.</p>
                            <div id="taxasSacramentosLista" class="taxas-sacramentos-list"></div>
                        </div>
                    </article>
                </div>
            </section>
        </main>
    </div>

    <div class="secretaria-modal" id="arquivamentoModal" hidden>
        <div class="secretaria-modal-content large">
            <div class="modal-header">
                <h2 id="arquivamentoModalTitulo">Novo Arquivamento</h2>
                <button class="modal-close" onclick="SecretariaApp.fecharModal('arquivamentoModal')">&times;</button>
            </div>
            <form id="arquivamentoForm" class="modal-body">
                <input type="hidden" id="arquivamentoId">
                <div class="form-grid">
                    <label>Categoria<span class="field-req arq-req-mark" data-arq-req="categoria" hidden>*</span><select id="arqCategoria"></select></label>
                    <label class="arq-tipo-wrap">Tipo<span class="field-req arq-req-mark" data-arq-req="tipo" hidden>*</span><select id="arqTipo"></select></label>
                    <label>Título<span class="field-req arq-req-mark" data-arq-req="titulo" hidden>*</span><input type="text" id="arqNomePrincipal"></label>
                    <label class="arq-responsavel-wrap">
                        <span data-label-default="Nome da pessoa responsável" data-label-catequista="Catequista responsável">Nome da pessoa responsável</span><span class="field-req arq-req-mark" data-arq-req="responsavel" hidden>*</span>
                        <input type="text" id="arqResponsavel">
                    </label>
                    <label>Telefone<input type="text" id="arqTelefone"></label>
                    <label>E-mail<input type="email" id="arqEmail"></label>
                    <label>CPF<input type="text" id="arqCpf"></label>
                    <label>Data de cadastro<span class="field-req arq-req-mark" data-arq-req="dataCadastro" hidden>*</span><input type="date" id="arqDataCadastro" disabled></label>
                    <label class="arq-celebracao">
                        <span data-label-default="Data da celebração" data-label-paroquia="Data de conclusão">Data da celebração</span><span class="field-req arq-req-mark" data-arq-req="dataCelebracao" hidden>*</span>
                        <input type="date" id="arqDataCelebracao">
                    </label>
                    <input type="hidden" id="arqAnoReferencia">
                    <div id="arqStatusContainer" class="arq-status-container" hidden>
                        <span class="arq-status-label">Status</span>
                        <p id="arqStatusFixo" class="arq-status-fixo"></p>
                    </div>
                    <label class="arq-armario-wrap">Armário<span class="field-req arq-req-mark" data-arq-req="armario" hidden>*</span><select id="arqArmario"><option value="">Selecione...</option></select></label>
                    <label class="arq-livro-wrap">Livro<span class="field-req arq-req-mark" data-arq-req="livro" hidden>*</span><select id="arqLivro"><option value="">Selecione...</option></select></label>
                    <label>Página<span class="field-req arq-req-mark" data-arq-req="pagina" hidden>*</span><input type="text" id="arqPagina"></label>
                    <label class="arq-celebrante-wrap">
                        <span data-label-default="Celebrante" data-label-padre-cocelebrante="Padre co-celebrante">Celebrante</span><span class="field-req arq-req-mark" data-arq-req="celebrante" hidden>*</span>
                        <input type="text" id="arqCelebrante" placeholder="Pode informar mais de um">
                    </label>
                    <label class="arq-tip-crisma">Bispo celebrante<span class="field-req arq-req-mark" data-arq-req="bispo" hidden>*</span><input type="text" id="arqBispo"></label>
                    <label class="arq-tip-casamento">Estado civil<span class="field-req arq-req-mark" data-arq-req="estadoCivil" hidden>*</span><select id="arqEstadoCivil">
                        <option value="">Selecione...</option>
                        <option value="Casados">Casados</option>
                        <option value="Solteiros">Solteiros</option>
                    </select></label>
                    <label class="arq-tip-casamento" id="arqWrapDataCasamentoCivil">Data casamento civil<span class="field-req arq-req-mark" data-arq-req="dataCasamentoCivil" hidden>*</span><input type="date" id="arqDataCasamentoCivil"></label>
                    <div id="arqWrapTaxaSacramento" class="arq-tax-bloco full-label" hidden>
                        <div id="arqWrapBatismoModoTaxa" class="arq-batismo-modo-taxa" hidden>
                            <span class="arq-batismo-modo-label">Modalidade do batismo (taxa):</span>
                            <label class="inline-check"><input type="radio" name="arqBatismoModoTaxa" value="0" checked> Individual</label>
                            <label class="inline-check"><input type="radio" name="arqBatismoModoTaxa" value="1"> Coletivo</label>
                        </div>
                        <div class="arq-tax-top-row">
                            <p class="arq-taxa-valor-line"><strong>Taxa do sacramento:</strong> <span id="arqTaxaValorResumo">—</span></p>
                            <label class="inline-check arq-isencao-taxa-check"><input type="checkbox" id="arqIsencaoTaxa"> Isenção da taxa</label>
                            <label class="inline-check arq-tax-paga-check"><input type="checkbox" id="arqTaxaPaga"> Taxa paga</label>
                            <div id="arqWrapDataPagamento" class="arq-tax-inline-date" hidden>
                                <label class="arq-tax-date-field">Data pagamento<span class="field-req arq-req-mark" data-arq-req="dataPagamento" hidden>*</span>
                                    <input type="date" id="arqDataPagamento">
                                </label>
                            </div>
                        </div>
                        <div id="arqWrapObsPagamento" class="arq-tax-obs full-label" hidden>
                            <label>Observação pagamento<textarea id="arqObservacaoPagamento" rows="3" placeholder="Opcional"></textarea></label>
                        </div>
                    </div>
                </div>
                <label class="full-label">Observações<textarea id="arqObservacoes"></textarea></label>

                <div class="pessoas-panel arq-pessoas-sacramento">
                    <div class="card-header-inline">
                        <h3>Pessoas relacionadas<span class="field-req arq-req-mark" data-arq-req="pessoas" hidden>*</span></h3>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="SecretariaApp.adicionarPessoa()"><i class="fas fa-user-plus"></i> Adicionar Pessoa</button>
                    </div>
                    <div id="pessoasContainer"></div>
                </div>
            </form>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="SecretariaApp.fecharModal('arquivamentoModal')">Cancelar</button>
                <button class="btn btn-primary" onclick="SecretariaApp.salvarArquivamento()"><i class="fas fa-save"></i> Salvar</button>
            </div>
        </div>
    </div>

    <div class="secretaria-modal" id="visualizarModal" hidden>
        <div class="secretaria-modal-content large">
            <div class="modal-header">
                <h2>Visualizar Arquivamento</h2>
                <button class="modal-close" onclick="SecretariaApp.fecharModal('visualizarModal')">&times;</button>
            </div>
            <div class="modal-body" id="visualizarConteudo"></div>
        </div>
    </div>

    <div class="secretaria-modal" id="anexosModal" hidden>
        <div class="secretaria-modal-content">
            <div class="modal-header">
                <h2>Anexos do Documento</h2>
                <button class="modal-close" onclick="SecretariaApp.fecharModal('anexosModal')">&times;</button>
            </div>
            <div class="modal-body" id="anexosConteudo"></div>
        </div>
    </div>

    <div class="secretaria-modal" id="notaModal" hidden>
        <div class="secretaria-modal-content">
            <div class="modal-header">
                <h2>Nota Fiscal</h2>
                <button class="modal-close" onclick="SecretariaApp.fecharModal('notaModal')">&times;</button>
            </div>
            <form id="notaForm" class="modal-body">
                <input type="hidden" id="notaId">
                <div class="form-grid">
                    <label>Data<span class="field-req" aria-hidden="true">*</span><input type="date" id="notaData" required></label>
                    <label>Hora<span class="field-req" aria-hidden="true">*</span><input type="time" id="notaHora" required></label>
                    <label>Status<span class="field-req" aria-hidden="true">*</span><select id="notaStatus"></select></label>
                    <label>Quem fez a compra<span class="field-req" aria-hidden="true">*</span><input type="text" id="notaComprador" required></label>
                    <label>Quem entregou<input type="text" id="notaEntregou"></label>
                    <label>Fornecedor<span class="field-req" aria-hidden="true">*</span><input type="text" id="notaFornecedor" required></label>
                    <label>Valor<span class="field-req" aria-hidden="true">*</span><input type="number" id="notaValor" step="0.01" required></label>
                </div>
                <label class="full-label">Descrição<textarea id="notaDescricao"></textarea></label>
                <label class="full-label">Observação<textarea id="notaObservacao"></textarea></label>
                <label class="full-label file-field">Foto da nota fiscal<input type="file" id="notaFoto" accept="image/*" capture="environment"></label>
            </form>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="SecretariaApp.fecharModal('notaModal')">Cancelar</button>
                <button class="btn btn-primary" onclick="SecretariaApp.salvarNota()"><i class="fas fa-save"></i> Salvar</button>
            </div>
        </div>
    </div>

    <div class="secretaria-modal" id="contaModal" hidden>
        <div class="secretaria-modal-content">
            <div class="modal-header">
                <h2>Conta a Pagar</h2>
                <button class="modal-close" onclick="SecretariaApp.fecharModal('contaModal')">&times;</button>
            </div>
            <form id="contaForm" class="modal-body">
                <input type="hidden" id="contaId">
                <div class="form-grid">
                    <label>Nome<span class="field-req" aria-hidden="true">*</span><input type="text" id="contaNome" required></label>
                    <label>Valor<span class="field-req" aria-hidden="true">*</span><input type="number" id="contaValor" step="0.01" min="0" required></label>
                    <label>Data vencimento<span class="field-req" aria-hidden="true">*</span><input type="date" id="contaDataVencimento" required></label>
                    <label>Mês referente<span class="field-req" aria-hidden="true">*</span><input type="month" id="contaMesReferente" required></label>
                </div>
                <div class="conta-check-row">
                    <label class="inline-check"><input type="checkbox" id="contaFixa"> Conta fixa mensal</label>
                </div>
                <div id="contaParcelasWrap" class="conta-parcelas-wrap">
                    <label class="config-label">Repetir por quantas parcelas (meses)?
                        <input type="number" id="contaParcelas" min="1" max="60" step="1" value="1">
                    </label>
                    <p class="config-field-hint"><i class="fas fa-circle-info"></i> Ex.: 3 parcelas = esta conta variável aparece automaticamente neste mês e nos 2 seguintes, uma parcela por vez. Deixe 1 para uma conta variável única.</p>
                </div>
                <label class="full-label">Observações<textarea id="contaObservacoes" rows="3"></textarea></label>
            </form>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="SecretariaApp.fecharModal('contaModal')">Cancelar</button>
                <button class="btn btn-primary" onclick="SecretariaApp.salvarConta()"><i class="fas fa-save"></i> Salvar</button>
            </div>
        </div>
    </div>

    <div class="secretaria-modal" id="contaPagamentoModal" hidden>
        <div class="secretaria-modal-content">
            <div class="modal-header">
                <h2 id="contaPagamentoModalTitulo">Registrar Pagamento</h2>
                <button class="modal-close" onclick="SecretariaApp.fecharModal('contaPagamentoModal')">&times;</button>
            </div>
            <form id="contaPagamentoForm" class="modal-body">
                <input type="hidden" id="contaPagamentoContaId">
                <input type="hidden" id="contaPagamentoMesRef">
                <input type="hidden" id="contaPagamentoValor">
                <p class="conta-pagamento-resumo" id="contaPagamentoResumo"></p>
                <div class="form-grid conta-pagamento-campos">
                    <label class="full-label">Data pagamento<span class="field-req" aria-hidden="true">*</span><input type="date" id="contaPagamentoData" required></label>
                </div>
                <label class="full-label">Observações do pagamento<textarea id="contaPagamentoObs" rows="3"></textarea></label>
                <label class="full-label file-field">Foto / comprovante opcional<input type="file" id="contaPagamentoFoto" accept="image/*" capture="environment"></label>
            </form>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="SecretariaApp.fecharModal('contaPagamentoModal')">Cancelar</button>
                <button class="btn btn-primary" onclick="SecretariaApp.salvarPagamentoConta()"><i class="fas fa-check"></i> Registrar</button>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>
    <script src="assets/js/secretaria.js?v=20260603t"></script>
</body>
</html>

<?php
// Desabilitar exibição de erros na tela
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Limpar qualquer output anterior e iniciar buffer
while (ob_get_level() > 0) {
    ob_end_clean();
}
ob_start();

// Verificar se há output antes de incluir arquivos
$output_before = ob_get_contents();
if (!empty(trim($output_before))) {
    error_log("Output ANTES de session_start: " . substr($output_before, 0, 200));
    ob_clean();
}

session_start();
require_once __DIR__ . '/../../config/paths.php';

// Verificar se há output após session_start
$output_after_session = ob_get_contents();
if (!empty(trim($output_after_session))) {
    error_log("Output APÓS session_start: " . substr($output_after_session, 0, 200));
    ob_clean();
}

require_once 'config/database.php';
require_once __DIR__ . '/api/utils/Permissions.php';
Permissions::refreshModuleRoleFromSession();

// Verificar se há output após require_once
$output_after_require = ob_get_contents();
if (!empty(trim($output_after_require))) {
    error_log("Output APÓS require_once database.php: " . substr($output_after_require, 0, 200));
    ob_clean();
}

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

// Obter ID da pastoral da URL
$pastoral_id = isset($_GET['id']) ? $_GET['id'] : null;

if (!$pastoral_id) {
    header('Location: index.php');
    exit;
}

$module_name = 'Detalhes da Pastoral';
$module_description = 'Informações completas da pastoral';

// Garantir que não há output antes do HTML
if (ob_get_level() > 0) {
    $output = ob_get_contents();
    if (!empty(trim($output))) {
        error_log("Output detectado antes do HTML: " . substr($output, 0, 100));
    }
    ob_clean();
}

// Garantir que não há espaços ou quebras de linha antes do DOCTYPE
// Limpar qualquer output residual
if (ob_get_level() > 0) {
    ob_clean();
}

// Garantir que não há BOM (Byte Order Mark) ou espaços antes do HTML
// Enviar headers primeiro
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $module_name; ?> - Sistema de Gestão Paroquial</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="../../assets/css/base.css">
    <link rel="stylesheet" href="../../assets/css/module.css">
    <link rel="stylesheet" href="assets/css/membros.css">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer onerror="console.error('Erro ao carregar Chart.js')"></script>
    <style>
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
                    <a href="index.php" class="back-button">
                        <i class="fas fa-arrow-left"></i> Voltar para Dashboard
                    </a>
                    <h1 id="pastoral-nome">Carregando...</h1>
                    <p id="pastoral-descricao">Carregando informações da pastoral</p>
                </div>
                <div class="user-info">
                    <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['module_username'] ?? 'Usuário'); ?>!</span>
                    <a href="../../auth/module_logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Sair
                    </a>
                </div>
            </div>
        </header>

        <!-- Conteúdo Principal -->
        <main class="module-main">
            <div class="container">
            <!-- Métricas -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="total-membros">0</h3>
                        <p>Total de Membros</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="membros-ativos">0</h3>
                        <p>Membros Ativos</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="total-coordenadores">0</h3>
                        <p>Coordenadores</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a, #fee140);">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="total-eventos">0</h3>
                        <p>Próximos Eventos</p>
                    </div>
                </div>
            </div>

            <!-- Informações da Pastoral -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="info-grid" id="info-pastoral">
                        <!-- Informações serão preenchidas via JS -->
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
                        <div>
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 0.75rem;">
                                <h3 style="margin: 0;">Coordenadores</h3>
                                <button type="button" class="btn btn-sm btn-outline-primary btn-definir-coordenadores-pastoral" onclick="abrirModalCoordenadoresPastoral()" title="Definir coordenador e vice">
                                    <i class="fas fa-user-edit"></i> Definir coordenadores
                                </button>
                            </div>
                            <div class="coordinators-list" id="coordenadores">
                                <!-- Coordenadores serão preenchidos via JS -->
                            </div>
                        </div>
                        <div>
                            <h3>Distribuição por Idade</h3>
                            <div class="chart-card chart-card-compact" style="position: relative; height: auto; min-height: 200px;">
                                <canvas id="chart-faixa-etaria-pastoral"></canvas>
                            </div>
                        </div>
                    </div>

                </div>
            </div>



            <!-- Abas -->
            <div class="tabs">
                <button class="tab active" onclick="mostrarAba('membros')">
                    <i class="fas fa-users"></i> Membros
                </button>
                <button class="tab" onclick="mostrarAba('eventos')">
                    <i class="fas fa-calendar"></i> Eventos
                </button>
                <button class="tab" onclick="mostrarAba('escalas')">
                    <i class="fas fa-clipboard-list"></i> Escalas
                </button>
                <button class="tab btn-editar-pastoral-tab" onclick="mostrarAba('editar')">
                    <i class="fas fa-edit"></i> Editar Pastoral
                </button>
            </div>

            <!-- Conteúdo das Abas -->
            <!-- Aba Membros -->
            <div id="aba-membros" class="tab-content active">
                <div class="mb-3">
                    <button type="button" class="btn btn-primary btn-adicionar-membro-pastoral" onclick="adicionarMembroPastoral()">
                        <i class="fas fa-user-plus"></i> Adicionar Membro à Pastoral
                    </button>
                </div>
                <div class="table-card">
                    <div class="table-header">
                        <h3>Membros da Pastoral</h3>
                        <div class="table-actions">
                            <span id="total-membros-pastoral">0 membros</span>
                        </div>
                    </div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Email</th>
                                    <th>Telefone</th>
                                    <th>Função</th>
                                    <th>Status</th>
                                    <th class="col-acoes-pastoral-detalhes">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-membros">
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <i class="fas fa-spinner fa-spin"></i> Carregando...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Aba Eventos -->
            <div id="aba-eventos" class="tab-content">
                <div style="margin-bottom: 1rem;">
                    <button type="button" class="btn btn-primary btn-novo-evento-pastoral" onclick="abrirModalEvento()">
                        <i class="fas fa-plus"></i> Novo Evento
                    </button>
                </div>
                <div class="table-card">
                    <div class="table-header">
                        <h3>Eventos da Pastoral</h3>
                        <div class="table-actions">
                            <span id="total-eventos-pastoral">0 eventos</span>
                        </div>
                    </div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Nome</th>
                                    <th>Tipo</th>
                                    <th>Horário</th>
                                    <th>Local</th>
                                    <th class="col-acoes-pastoral-detalhes">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-eventos">
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <i class="fas fa-spinner fa-spin"></i> Carregando...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Aba Escalas -->
            <div id="aba-escalas" class="tab-content">
                <div class="escala-header" style="margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;">
                    <h3 style="margin:0;">Semana Corrente</h3>
                    <button type="button" class="btn btn-primary btn-nova-escala" onclick="escalasAbrirModalEvento()">
                        <i class="fas fa-plus"></i> Adicionar evento
                    </button>
                </div>
                <div id="escala-semana" class="calendar-week">
                    <!-- calendário semanal será preenchido via JS -->
                </div>
            </div>

            <!-- Aba Edição -->
            <div id="aba-editar" class="tab-content">
                <form id="form-editar-pastoral" class="pastoral-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit-nome">Nome da Pastoral *</label>
                            <input type="text" id="edit-nome" name="nome" required placeholder="Ex: Catequese de Adultos">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit-tipo">Tipo</label>
                            <input type="text" id="edit-tipo" name="tipo" maxlength="20" placeholder="Ex: Catequese, Social" autocomplete="off">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group full-width">
                            <label for="edit-finalidade">Finalidade / Descrição</label>
                            <textarea id="edit-finalidade" name="finalidade_descricao" rows="4" placeholder="Descreva a finalidade e objetivos desta pastoral..."></textarea>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit-whatsapp">Link do WhatsApp</label>
                            <input type="text" id="edit-whatsapp" name="whatsapp_grupo_link" placeholder="Link do grupo do WhatsApp">
                        </div>
                        <div class="form-group">
                            <label for="edit-email">E-mail do Grupo</label>
                            <input type="email" id="edit-email" name="email_grupo" placeholder="contato@pastoral.com">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit-ativo">Status</label>
                            <select id="edit-ativo" name="ativo" class="form-control">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="cancelarEdicao()">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Salvar Alterações
                        </button>
                    </div>
                </form>
            </div>
            </div>
        </main>
    </div>

    <!-- Container para Modais -->
    <div id="modal-container"></div>

    <!-- Modal de Seleção de Membro para Pastoral -->
    <div id="modal-adicionar-membro-pastoral" class="member-selector-modal">
        <div class="member-selector-content">
            <div class="member-selector-header">
                <h3>Adicionar Membro à Pastoral</h3>
                <button type="button" class="btn btn-sm btn-secondary" onclick="fecharModalAdicionarMembro()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="member-selector-body">
                <input type="text" id="busca-membro-pastoral" class="member-search-input" placeholder="Buscar membro..." onkeyup="filtrarMembrosPastoral()">
                <div id="lista-membros-pastoral" class="member-list">
                    <!-- Lista será preenchida via JS -->
                </div>
            </div>
            <div class="member-selector-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModalAdicionarMembro()">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="adicionarMembroSelecionado()">
                    <i class="fas fa-check"></i> Adicionar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal: definir função do membro na pastoral (mesmo padrão visual do seletor acima) -->
    <!-- Modal: coordenador e vice (membros vinculados) -->
    <div id="modal-coordenadores-pastoral" class="member-selector-modal">
        <div class="member-selector-content">
            <div class="member-selector-header">
                <h3>Coordenadores da pastoral</h3>
                <button type="button" class="btn btn-sm btn-secondary" onclick="fecharModalCoordenadoresPastoral()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="member-selector-body">
                <p class="text-muted" style="margin-top: 0;">Apenas membros já vinculados a esta pastoral podem ser escolhidos.</p>
                <div class="form-group">
                    <label for="select-coordenador-pastoral">Coordenador</label>
                    <select id="select-coordenador-pastoral" class="form-control"></select>
                </div>
                <div class="form-group">
                    <label for="select-vice-pastoral">Vice-coordenador</label>
                    <select id="select-vice-pastoral" class="form-control"></select>
                </div>
            </div>
            <div class="member-selector-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModalCoordenadoresPastoral()">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="salvarCoordenadoresPastoral()">
                    <i class="fas fa-check"></i> Salvar
                </button>
            </div>
        </div>
    </div>

    <div id="modal-definir-funcao-membro-pastoral" class="member-selector-modal">
        <div class="member-selector-content">
            <div class="member-selector-header">
                <h3>Definir função na pastoral</h3>
                <button type="button" class="btn btn-sm btn-secondary" onclick="fecharModalDefinirFuncaoMembro()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <p id="modal-definir-funcao-membro-subtitulo" class="text-muted" style="padding: 0 1.5rem; margin: 0 0 0.5rem;"></p>
            <div class="member-selector-body">
                <input type="text" id="busca-funcao-pastoral" class="member-search-input" placeholder="Buscar função..." onkeyup="filtrarFuncoesPastoral()">
                <div id="lista-funcoes-pastoral" class="member-list">
                    <!-- Lista preenchida via JS -->
                </div>
            </div>
            <div class="member-selector-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModalDefinirFuncaoMembro()">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="salvarFuncaoMembroModal()">
                    <i class="fas fa-check"></i> Salvar
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <!-- Utilitários devem ser carregados primeiro -->
    <script src="assets/js/sanitizer.js" type="text/javascript"></script>
    <script src="assets/js/validator.js" type="text/javascript"></script>
    <script src="assets/js/api.js" type="text/javascript"></script>
    <script src="assets/js/permissions.js?v=<?php echo time(); ?>" type="text/javascript"></script>
    <script src="assets/js/modals.js" type="text/javascript"></script>
    <script src="assets/js/pastoral_detalhes.js?v=<?php echo filemtime(__DIR__ . '/assets/js/pastoral_detalhes.js'); ?>" type="text/javascript"></script>
    <script src="assets/js/escalas.js" type="text/javascript"></script>
    <script>
        // Tratamento global de erros para identificar problemas de parse
        window.addEventListener('error', function(e) {
            if (e.message && e.message.includes('Unexpected end of input')) {
                console.error('=== ERRO DE PARSE DETECTADO ===');
                console.error('Mensagem:', e.message);
                console.error('Arquivo:', e.filename);
                console.error('Linha:', e.lineno);
                console.error('Coluna:', e.colno);
                console.error('Stack:', e.error ? e.error.stack : 'N/A');
            }
        });
        
        // Inicializar página
        <?php
        // Garantir que o ID da pastoral está definido e é válido
        if (isset($pastoral_id) && !empty($pastoral_id)) {
            $pastoral_id_js = json_encode($pastoral_id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            if ($pastoral_id_js === false) {
                error_log("Erro ao codificar pastoral_id: " . json_last_error_msg());
                $pastoral_id_js = 'null';
            }
        } else {
            $pastoral_id_js = 'null';
        }
        ?>
        const pastoralId = <?php echo $pastoral_id_js; ?>;
        // Disponibilizar no escopo global para outros scripts
        window.pastoralId = pastoralId;
        function aguardarPermissoesInicializadas(timeoutMs) {
            return new Promise(function(resolve) {
                const pm = window.PermissionsManager;
                if (!pm || pm.initialized) {
                    resolve();
                    return;
                }
                let done = false;
                const finish = function() {
                    if (done) return;
                    done = true;
                    window.removeEventListener('permissionsInitialized', onReady);
                    resolve();
                };
                const onReady = function() { finish(); };
                window.addEventListener('permissionsInitialized', onReady, { once: true });
                setTimeout(finish, timeoutMs || 2500);
            });
        }

        window.addEventListener('DOMContentLoaded', async function() {
            await aguardarPermissoesInicializadas(2500);

            if (pastoralId) {
                if (typeof carregarDadosPastoral === 'function') {
                    carregarDadosPastoral(pastoralId);
                }
                // carregar semana de escalas após permissões para evitar "piscadas"
                if (typeof escalasCarregarSemana === 'function') {
                    escalasCarregarSemana(pastoralId);
                }
            } else {
                console.error('ID da pastoral não encontrado');
            }

            if (window.PermissionsManager && typeof PermissionsManager.applyPermissionControls === 'function') {
                PermissionsManager.applyPermissionControls();
            }
            if (typeof atualizarTabelaMembros === 'function') {
                atualizarTabelaMembros();
            }
            if (typeof atualizarTabelaEventos === 'function') {
                atualizarTabelaEventos();
            }
        });
    </script>
</body>
</html>
<?php
// Finalizar output buffering e garantir que não há output após o HTML
if (ob_get_level() > 0) {
    $finalOutput = ob_get_contents();
    ob_end_clean();
    
    // Verificar se há conteúdo após </html>
    $afterHtml = substr($finalOutput, strrpos($finalOutput, '</html>') + 7);
    if (!empty(trim($afterHtml))) {
        error_log("Conteúdo após </html>: " . substr($afterHtml, 0, 200));
        // Remover qualquer conteúdo após </html>
        $finalOutput = substr($finalOutput, 0, strrpos($finalOutput, '</html>') + 7);
    }
    
    // Enviar apenas o conteúdo HTML, sem nada após
    echo $finalOutput;
    // Garantir que não há output após
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
}
exit;

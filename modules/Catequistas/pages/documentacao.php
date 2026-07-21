<?php
/**
 * Documentação Crismandos - Sistema de Catequistas
 * Página reformulada com modal
 */
session_start();

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit();
}

$usuario_nome = $_SESSION['usuario_nome'];
$usuario_tipo = $_SESSION['usuario_tipo'];

// Conecta ao banco de dados
require_once '../config/database.php';
require_once '../config/database_helper.php';
require_once '../config/configuracoes_helper.php';
$database = new Database();
$conn = $database->getConnection();
ensureSistemaDinamico($conn);
$area_usuario = getAreaUsuarioLogado();
$contexto_atual = ($area_usuario === 'geral' || ($_SESSION['usuario_tipo'] ?? '') === 'admin')
    ? ($_GET['contexto'] ?? 'crisma')
    : $area_usuario;
$contexto_atual = normalizarContexto($contexto_atual);
$tabela_alunos = getTabelaAlunos($contexto_atual);
$rotulo_alunos = $contexto_atual === 'catequese' ? 'Catequisandos' : 'Crismandos';

// Faltas agregadas (uma passagem) em vez de subquery correlacionada por linha.
$tPdoc = ctq_t('presencas');
$tEdoc = ctq_t('encontros');
$tTuDoc = ctq_t('turmas_encontros');
$faltas_join = "
    LEFT JOIN (
        SELECT c2.id AS cq_id,
               COUNT(DISTINCT p.encontro_id) AS total_faltas
        FROM `{$tabela_alunos}` c2
        INNER JOIN `{$tPdoc}` p ON p.catequizando_id = c2.id
        INNER JOIN `{$tEdoc}` e ON p.encontro_id = e.id AND e.turma_id = c2.turma_id
        WHERE p.presente = 0 AND e.concluido = 1
        GROUP BY c2.id
    ) faltas_doc ON faltas_doc.cq_id = c.id
";

// Verifica se deve mostrar o botão de importar
// Admin: sempre pode ver (a menos que ele mesmo tenha ocultado para si)
// Outros: só veem se o admin habilitou para eles
if ($_SESSION['usuario_tipo'] === 'admin') {
    $ocultar_config = deveOcultarImportar($conn, 'documentacao', $_SESSION['usuario_id']);
    $ocultar_importar = $ocultar_config;
} else {
    // Para outros usuários, verifica se o admin habilitou a visualização
    $mostrar_importar = temPermissao($conn, $_SESSION['usuario_id'], 'mostrar_importar_csv_documentacao', false);
    $ocultar_importar = !$mostrar_importar;
}

// Verifica permissões de CRUD
$pode_criar_crismando = temPermissao($conn, $_SESSION['usuario_id'], 'criar_crismando', true);
$pode_editar_crismando = temPermissao($conn, $_SESSION['usuario_id'], 'editar_crismando', true);
$pode_excluir_crismando = temPermissao($conn, $_SESSION['usuario_id'], 'excluir_crismando', false);

// Filtros
$filtro_turma = $_GET['turma'] ?? '';
$filtro_nome = $_GET['buscar'] ?? '';
$filtro_especial = $_GET['filtro'] ?? ''; // sem_faltas ou alerta (mantido para compatibilidade)
$filtro_faltas = $_GET['filtro_faltas'] ?? ''; // filtro por faltas

// Busca crismandos com filtros
$where_conditions = ["c.ativo = 1"];
$params = [];

// Processa filtros separados
$having_clause = "";

// Filtro de turma
if ($filtro_turma) {
    $where_conditions[] = "c.turma = ?";
    $params[] = $filtro_turma;
}

// Filtro de faltas (usa total_faltas do JOIN agregado)
if ($filtro_faltas) {
    if ($filtro_faltas === 'sem_falta' || $filtro_faltas === '0') {
        $having_clause = "HAVING total_faltas = 0";
    } elseif ($filtro_faltas === 'mais_2') {
        $having_clause = "HAVING total_faltas > 2";
    } elseif ($filtro_faltas === '3_mais' || $filtro_faltas === 'mais_3') {
        $having_clause = "HAVING total_faltas > 3";
    } elseif ($filtro_faltas === '1_3') {
        $having_clause = "HAVING total_faltas >= 1 AND total_faltas <= 3";
    } elseif ($filtro_faltas === 'mais_1') {
        $having_clause = "HAVING total_faltas > 0";
    }
} elseif ($filtro_especial) {
    if ($filtro_especial === 'sem_faltas') {
        $having_clause = "HAVING total_faltas = 0";
    } elseif ($filtro_especial === 'alerta') {
        $having_clause = "HAVING total_faltas > 2";
    }
}

$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 50;
$offset = ($pagina - 1) * $por_pagina;
$total_crismandos_listagem = 0;
$total_paginas = 1;

if ($filtro_nome) {
    $where_conditions[] = "c.nome_completo LIKE ?";
    $params[] = "%{$filtro_nome}%";
}

if ($contexto_atual !== 'geral') {
    $where_conditions[] = 'tu_doc.contexto = ?';
    $params[] = $contexto_atual;
}

$where_clause = implode(" AND ", $where_conditions);

$query_from = "
        FROM `{$tabela_alunos}` c
        INNER JOIN `{$tTuDoc}` tu_doc ON tu_doc.id = c.turma_id
        {$faltas_join}
        WHERE {$where_clause}
";

$query_select_core = "
        SELECT 
            c.id,
            c.nome_completo,
            c.data_nascimento,
            c.idade,
            c.turma,
            c.telefone_crismando,
            c.whatsapp_crismando,
            c.telefone_responsavel,
            c.whatsapp_responsavel,
            c.observacoes,
            c.tem_foto,
            c.cert_batismo,
            c.cert_primeira_comunhao,
            c.taxa_paga,
            c.nome_pai,
            c.nome_mae,
            c.padrinho_madrinha,
            c.rg_crismando,
            c.rg_pais,
            c.comp_endereco,
            c.valor_taxa,
            c.cert_crisma_padrinho_madrinha,
            COALESCE(faltas_doc.total_faltas, 0) AS total_faltas
        {$query_from}
        {$having_clause}
";

try {
    $stmtCnt = $conn->prepare("SELECT COUNT(*) FROM ({$query_select_core}) AS cnt_doc");
    $stmtCnt->execute($params);
    $total_crismandos_listagem = (int)$stmtCnt->fetchColumn();
    $total_paginas = max(1, (int)ceil($total_crismandos_listagem / $por_pagina));
    if ($pagina > $total_paginas) {
        $pagina = $total_paginas;
        $offset = ($pagina - 1) * $por_pagina;
    }

    $stmt = $conn->prepare("
        {$query_select_core}
        ORDER BY c.nome_completo ASC
        LIMIT {$por_pagina} OFFSET {$offset}
    ");
    $stmt->execute($params);
    $crismandos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $crismandos = [];
    $total_crismandos_listagem = 0;
    $total_paginas = 1;
    $pagina = 1;
    $erro = "Erro ao buscar dados: " . $e->getMessage();
    error_log("ERRO SQL: " . $e->getMessage());
}

// Função para formatar data
function formatarData($data) {
    if (!$data) return '';
    $date = new DateTime($data);
    return $date->format('d/m/Y');
}

// Função para calcular idade (fallback se não estiver no banco)
function calcularIdade($data_nascimento) {
    if (!$data_nascimento) return '';
    $nascimento = new DateTime($data_nascimento);
    $hoje = new DateTime();
    return $hoje->diff($nascimento)->y;
}

function ctqDocQueryPaginacao(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    unset($params['pagina']);
    $qs = http_build_query($params);
    return $qs !== '' ? '?' . $qs . '&' : '?';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentação <?php echo htmlspecialchars($rotulo_alunos); ?> - Sistema Catequistas</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/documentacao.css">
    <link rel="stylesheet" href="../assets/css/log_importacao.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="content-header">
            <div class="header-left">
                <button class="btn-mobile-menu" id="btnMobileMenu" title="Abrir menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h1>Documentação <?php echo htmlspecialchars($rotulo_alunos); ?></h1>
                    <p>
                        <?php 
                        if ($filtro_especial === 'sem_faltas') {
                            echo 'Crismandos sem faltas registradas';
                        } elseif ($filtro_especial === 'alerta') {
                            echo 'Crismandos em alerta (mais de 3 faltas)';
                        } else {
                            echo 'Visualize informações detalhadas dos crismandos';
                        }
                        ?>
                    </p>
                </div>
            </div>
            <div class="header-actions">
                <button class="btn-filter-icon" onclick="abrirModalFiltros()" title="Filtrar">
                    <i class="fas fa-filter"></i>
                </button>
                <?php if (!$ocultar_importar): ?>
                <button class="btn-secondary" onclick="abrirModalImportarCSV()" title="Importar CSV">
                    <i class="fas fa-file-csv"></i> Importar CSV
                </button>
                <?php endif; ?>
                <?php if ($pode_criar_crismando): ?>
                <?php if ($_SESSION['usuario_tipo'] === 'admin' && getAreaUsuarioLogado() === 'geral'): ?>
                    <a class="btn-secondary" href="?contexto=<?php echo $contexto_atual === 'crisma' ? 'catequese' : 'crisma'; ?>">
                        Ver <?php echo $contexto_atual === 'crisma' ? 'Catequese' : 'Crisma'; ?>
                    </a>
                <?php endif; ?>
                <button class="btn-primary" onclick="abrirModalAdicionar()">
                    <i class="fas fa-plus"></i> Adicionar <?php echo $contexto_atual === 'catequese' ? 'Catequisando' : 'Crismando'; ?>
                </button>
                <?php endif; ?>
            </div>
        </header>

        <?php if (isset($erro)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($erro); ?>
            </div>
        <?php endif; ?>

        <!-- Modal de Filtros -->
        <div class="modal-overlay" id="modalFiltros" style="display: none;">
            <div class="modal-container modal-filtros">
                <div class="modal-header">
                    <h2><i class="fas fa-filter"></i> Filtros</h2>
                    <button class="modal-close" onclick="fecharModalFiltros()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="formFiltros" method="GET">
                        <?php if ($filtro_especial): ?>
                            <input type="hidden" name="filtro" value="<?php echo htmlspecialchars($filtro_especial); ?>">
                        <?php endif; ?>
                        <?php if ($filtro_nome): ?>
                            <input type="hidden" name="buscar" value="<?php echo htmlspecialchars($filtro_nome); ?>">
                        <?php endif; ?>
                        
                        <div class="filter-group-modal">
                            <label for="filtro_turma_modal">Filtrar por Turma:</label>
                            <select id="filtro_turma_modal" name="turma" class="filter-select-modal">
                                <option value="">Todas as turmas</option>
                                <option value="Domingo A" <?php echo $filtro_turma === 'Domingo A' ? 'selected' : ''; ?>>Domingo A</option>
                                <option value="Domingo B" <?php echo $filtro_turma === 'Domingo B' ? 'selected' : ''; ?>>Domingo B</option>
                                <option value="Terça" <?php echo $filtro_turma === 'Terça' ? 'selected' : ''; ?>>Terça</option>
                            </select>
                        </div>
                        
                        <div class="filter-group-modal">
                            <label for="filtro_faltas_modal">Filtrar por Faltas:</label>
                            <select id="filtro_faltas_modal" name="filtro_faltas" class="filter-select-modal">
                                <option value="">Todas as faltas</option>
                                <option value="sem_falta" <?php echo $filtro_faltas === 'sem_falta' || $filtro_especial === 'sem_faltas' ? 'selected' : ''; ?>>Crismandos sem falta</option>
                                <option value="mais_2" <?php echo $filtro_faltas === 'mais_2' || $filtro_especial === 'alerta' ? 'selected' : ''; ?>>Mais de 2 faltas (Situação de perigo)</option>
                            </select>
                        </div>
                        
                        <div class="modal-footer-filtros">
                            <button type="button" class="btn-secondary-modal" onclick="limparFiltros()">
                                <i class="fas fa-times"></i> Limpar
                            </button>
                            <button type="submit" class="btn-primary-modal">
                                <i class="fas fa-filter"></i> Aplicar Filtros
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Busca de Crismando -->
        <div class="filters-section">
            <form method="GET" class="filters-form">
                <?php if ($filtro_especial): ?>
                    <input type="hidden" name="filtro" value="<?php echo htmlspecialchars($filtro_especial); ?>">
                <?php endif; ?>
                <div class="filter-group">
                    <label for="buscar">Buscar Crismando:</label>
                    <div class="search-input-group">
                        <i class="fas fa-search"></i>
                        <input type="text" 
                               id="buscar" 
                               name="buscar" 
                               placeholder="Digite o nome do crismando..." 
                               value="<?php echo htmlspecialchars($filtro_nome); ?>"
                               class="search-input"
                               onkeypress="if(event.key === 'Enter') { this.form.submit(); }">
                    </div>
                </div>
            </form>
        </div>

        <!-- Modal de Filtros -->
        <div class="modal-overlay" id="modalFiltros" style="display: none;">
            <div class="modal-container modal-medium">
                <div class="modal-header">
                    <h2><i class="fas fa-filter"></i> Filtros</h2>
                    <button class="modal-close" onclick="fecharModalFiltros()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="formFiltros" method="GET">
                        <?php if ($filtro_especial): ?>
                            <input type="hidden" name="filtro" value="<?php echo htmlspecialchars($filtro_especial); ?>">
                        <?php endif; ?>
                        <?php if ($filtro_nome): ?>
                            <input type="hidden" name="buscar" value="<?php echo htmlspecialchars($filtro_nome); ?>">
                        <?php endif; ?>
                        
                        <div class="modal-filter-group">
                            <label for="modalTurma">Filtrar por Turma:</label>
                            <select id="modalTurma" name="turma" class="filter-select">
                                <option value="">Todas as turmas</option>
                                <option value="Domingo A" <?php echo $filtro_turma === 'Domingo A' ? 'selected' : ''; ?>>Domingo A</option>
                                <option value="Domingo B" <?php echo $filtro_turma === 'Domingo B' ? 'selected' : ''; ?>>Domingo B</option>
                                <option value="Terça" <?php echo $filtro_turma === 'Terça' ? 'selected' : ''; ?>>Terça</option>
                            </select>
                        </div>
                        
                        <div class="modal-filter-group">
                            <label for="modalFaltas">Filtrar por Faltas:</label>
                            <select id="modalFaltas" name="filtro_faltas" class="filter-select">
                                <option value="">Todas as faltas</option>
                                <option value="sem_falta" <?php echo $filtro_faltas === 'sem_falta' || $filtro_especial === 'sem_faltas' ? 'selected' : ''; ?>>Crismandos sem falta</option>
                                <option value="mais_2" <?php echo $filtro_faltas === 'mais_2' ? 'selected' : ''; ?>>Mais de 2 faltas (Situação de perigo)</option>
                            </select>
                        </div>
                        
                        <div class="modal-footer">
                            <button type="button" class="btn-secondary" onclick="limparFiltros()">Limpar</button>
                            <button type="submit" class="btn-primary">Aplicar Filtros</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Lista de Crismandos -->
        <div class="crismandos-container">
            <div class="crismandos-header">
                <h2>Lista de <?php echo htmlspecialchars($rotulo_alunos); ?></h2>
                <div class="crismandos-count">
                    <span><?php echo (int)$total_crismandos_listagem; ?> <?php echo strtolower($rotulo_alunos); ?> encontrados</span>
                    <?php if ($total_paginas > 1): ?>
                        <span> · Página <?php echo (int)$pagina; ?> de <?php echo (int)$total_paginas; ?></span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="crismandos-grid">
                <?php if (empty($crismandos)): ?>
                    <div class="no-results">
                        <i class="fas fa-users"></i>
                        <h3>Nenhum <?php echo htmlspecialchars($rotulo_alunos); ?> encontrado</h3>
                        <p>Tente ajustar os filtros de busca</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($crismandos as $crismando): ?>
                        <?php
                        // Usa idade do banco de dados ou calcula se não estiver disponível
                        $idade = $crismando['idade'] ?: '';
                        if (!$idade && $crismando['data_nascimento']) {
                            $nascimento = new DateTime($crismando['data_nascimento']);
                            $hoje = new DateTime();
                            $idade = $hoje->diff($nascimento)->y;
                        }
                        ?>
                        <div class="crismando-card" onclick="abrirModalCrismando(<?php echo $crismando['id']; ?>)">
                            <div class="crismando-info">
                                <h3><?php echo htmlspecialchars($crismando['nome_completo']); ?></h3>
                                <div class="crismando-meta">
                                    <span class="turma-badge turma-<?php echo strtolower($crismando['turma']); ?>">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo htmlspecialchars($crismando['turma']); ?>
                                    </span>
                                    <?php if ($idade): ?>
                                        <span class="idade-badge">
                                            <i class="fas fa-birthday-cake"></i>
                                            <?php echo $idade; ?> anos
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="crismando-faltas">
                                <span class="faltas-count <?php echo $crismando['total_faltas'] > 0 ? 'has-faltas' : ''; ?>">
                                    <?php echo $crismando['total_faltas']; ?>
                                </span>
                                <small>faltas</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($total_paginas > 1): ?>
            <nav class="doc-pagination" aria-label="Paginação da listagem">
                <?php
                $basePag = ctqDocQueryPaginacao();
                if ($pagina > 1): ?>
                    <a class="doc-page-link" href="<?php echo htmlspecialchars($basePag . 'pagina=' . ($pagina - 1)); ?>">&laquo; Anterior</a>
                <?php endif; ?>
                <?php
                $inicio = max(1, $pagina - 2);
                $fim = min($total_paginas, $pagina + 2);
                for ($p = $inicio; $p <= $fim; $p++): ?>
                    <a class="doc-page-link<?php echo $p === $pagina ? ' is-active' : ''; ?>"
                       href="<?php echo htmlspecialchars($basePag . 'pagina=' . $p); ?>"><?php echo $p; ?></a>
                <?php endfor; ?>
                <?php if ($pagina < $total_paginas): ?>
                    <a class="doc-page-link" href="<?php echo htmlspecialchars($basePag . 'pagina=' . ($pagina + 1)); ?>">Próxima &raquo;</a>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal de Detalhes do Crismando -->
    <div id="modalCrismando" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2 id="modalTitle">Detalhes do Crismando</h2>
                <button class="btn-close" onclick="fecharModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="modalContent">
                    <!-- Conteúdo será preenchido via JavaScript -->
                </div>
            </div>
            <div class="modal-footer">
                <?php if ($pode_excluir_crismando): ?>
                <button type="button" class="btn-danger" id="btnExcluirCrismando" onclick="confirmarExclusao()">
                    <i class="fas fa-trash-alt"></i>
                </button>
                <?php endif; ?>
                <?php if ($pode_editar_crismando): ?>
                <button type="button" class="btn-primary" id="btnEditarCrismando" onclick="abrirModalEdicao()">
                    <i class="fas fa-edit"></i>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal de Detalhes das Faltas -->
    <div id="modalFaltas" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detalhes das Faltas</h2>
                <button class="btn-close" onclick="fecharModalFaltas()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="faltas-content">
                    <!-- Conteúdo será preenchido via JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Edição do Crismando -->
    <div id="modalEdicao" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2 id="modalEdicaoTitle">Editar Crismando</h2>
                <button class="btn-close" onclick="fecharModalEdicao()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="formEdicao" class="modal-body">
                <input type="hidden" id="crismando_id_edicao" name="id">
                
                <div class="form-sections">
                    <!-- 1. Informações Básicas -->
                    <div class="form-section">
                        <h3><i class="fas fa-user"></i> Informações Básicas</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nome_completo_edicao">Nome Completo *</label>
                                <input type="text" id="nome_completo_edicao" name="nome_completo" required>
                            </div>
                            <div class="form-group" id="campo_tem_foto_edicao">
                                <label for="tem_foto_edicao">Tem Foto?</label>
                                <select id="tem_foto_edicao" name="tem_foto">
                                    <option value="0">Não</option>
                                    <option value="1">Sim</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="data_nascimento_edicao">Data de Nascimento *</label>
                                <input type="date" id="data_nascimento_edicao" name="data_nascimento" required>
                            </div>
                            <div class="form-group">
                                <label for="idade_edicao">Idade</label>
                                <input type="number" id="idade_edicao" name="idade" placeholder="Ex: 14" min="0" max="150">
                                <small style="display: block; color: #888; font-size: 12px; margin-top: 4px;">Calculada automaticamente pela data de nascimento, mas pode ser informada manualmente</small>
                            </div>
                            <div class="form-group">
                                <label for="turma_edicao">Turma *</label>
                                <select id="turma_edicao" name="turma" required>
                                    <option value="">Selecione</option>
                                    <option value="Domingo A">Domingo A</option>
                                    <option value="Domingo B">Domingo B</option>
                                    <option value="Terça">Terça</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="telefone_crismando_edicao">Telefone do Crismando</label>
                                <input type="text" id="telefone_crismando_edicao" name="telefone_crismando" placeholder="(11) 99999-9999">
                            </div>
                        </div>
                    </div>

                    <!-- 2. Observações -->
                    <div class="form-section">
                        <h3><i class="fas fa-sticky-note"></i> Observações</h3>
                        <div class="form-grid">
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <label for="observacoes_edicao">Observações</label>
                                <textarea id="observacoes_edicao" name="observacoes" rows="4" placeholder="Observações gerais sobre o crismando"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Grupos WhatsApp -->
                    <div class="form-section">
                        <h3><i class="fab fa-whatsapp"></i> Grupos WhatsApp</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="whatsapp_crismando_edicao">Crismando no Grupo</label>
                                <select id="whatsapp_crismando_edicao" name="whatsapp_crismando">
                                    <option value="0">Não</option>
                                    <option value="1">Sim</option>
                                </select>
                            </div>
                            <div class="form-group" id="campo_whatsapp_responsavel_edicao">
                                <label for="whatsapp_responsavel_edicao">Responsável no Grupo</label>
                                <select id="whatsapp_responsavel_edicao" name="whatsapp_responsavel">
                                    <option value="0">Não</option>
                                    <option value="1">Sim</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Responsáveis -->
                    <div class="form-section">
                        <h3><i class="fas fa-users"></i> Responsáveis</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nome_pai_edicao">Nome do Pai</label>
                                <input type="text" id="nome_pai_edicao" name="nome_pai">
                            </div>
                            <div class="form-group">
                                <label for="nome_mae_edicao">Nome da Mãe</label>
                                <input type="text" id="nome_mae_edicao" name="nome_mae">
                            </div>
                            <div class="form-group">
                                <label for="telefone_responsavel_edicao">Telefone do Responsável</label>
                                <input type="text" id="telefone_responsavel_edicao" name="telefone_responsavel" placeholder="(11) 99999-9999">
                            </div>
                        </div>
                    </div>

                    <!-- 5. Documentação do Crismando -->
                    <div class="form-section">
                        <h3><i class="fas fa-file-alt"></i> Documentação do Crismando</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="rg_crismando_edicao">RG do Crismando</label>
                                <input type="text" id="rg_crismando_edicao" name="rg_crismando" placeholder="RG do crismando">
                            </div>
                            <div class="form-group">
                                <label for="rg_pais_edicao">RG dos Pais</label>
                                <input type="text" id="rg_pais_edicao" name="rg_pais" placeholder="RG dos pais">
                            </div>
                            <div class="form-group">
                                <label for="comp_endereco_edicao">Comprovante de Endereço</label>
                                <input type="text" id="comp_endereco_edicao" name="comp_endereco" placeholder="Comprovante de endereço">
                            </div>
                            <div class="form-group">
                                <label for="cert_batismo_edicao">Certidão de Batismo</label>
                                <input type="text" id="cert_batismo_edicao" name="cert_batismo" placeholder="Certidão de batismo">
                            </div>
                            <div class="form-group">
                                <label for="cert_primeira_comunhao_edicao">Certidão de 1ª Comunhão</label>
                                <input type="text" id="cert_primeira_comunhao_edicao" name="cert_primeira_comunhao" placeholder="Certidão de 1ª comunhão">
                            </div>
                        </div>
                    </div>

                    <!-- 6. Financeiro -->
                    <div class="form-section">
                        <h3><i class="fas fa-dollar-sign"></i> Financeiro</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="taxa_paga_edicao">Taxa Paga?</label>
                                <input type="text" id="taxa_paga_edicao" name="taxa_paga" list="taxa_paga_options" placeholder="Ex: Sim, Não, Pendente, ISENTO...">
                                <datalist id="taxa_paga_options">
                                    <option value="Pendente">
                                    <option value="Sim">
                                    <option value="Não">
                                    <option value="ISENTO - PADRE">
                                    <option value="Encontrar">
                                </datalist>
                            </div>
                            <div class="form-group">
                                <label for="valor_taxa_edicao">Valor da Taxa</label>
                                <input type="number" step="0.01" id="valor_taxa_edicao" name="valor_taxa" placeholder="Ex: 80.00">
                            </div>
                        </div>
                    </div>

                    <!-- 7. Padrinhos / Madrinhas -->
                    <div class="form-section">
                        <h3><i class="fas fa-hands-helping"></i> Padrinhos / Madrinhas</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="padrinho_madrinha_edicao">Padrinho / Madrinha</label>
                                <input type="text" id="padrinho_madrinha_edicao" name="padrinho_madrinha" placeholder="Nome do padrinho/madrinha">
                            </div>
                            <div class="form-group">
                                <label for="rg_padrinho_madrinha_edicao">RG Padrinho ou Madrinha</label>
                                <input type="text" id="rg_padrinho_madrinha_edicao" name="rg_padrinho_madrinha" placeholder="RG do padrinho/madrinha">
                            </div>
                            <div class="form-group">
                                <label for="comp_residencia_padrinho_madrinha_edicao">Comprovante Residência Padrinho/Madrinha</label>
                                <input type="text" id="comp_residencia_padrinho_madrinha_edicao" name="comp_residencia_padrinho_madrinha" placeholder="Comprovante de residência">
                            </div>
                            <div class="form-group">
                                <label for="cert_crisma_padrinho_madrinha_edicao">Certidão Crisma Padrinho/Madrinha</label>
                                <input type="text" id="cert_crisma_padrinho_madrinha_edicao" name="cert_crisma_padrinho_madrinha" placeholder="Certidão de crisma">
                            </div>
                        </div>
                    </div>

                </div>
            </form>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="fecharModalEdicao()">Cancelar</button>
                <button type="button" class="btn-primary" onclick="salvarEdicao()">
                    <i class="fas fa-save"></i> Salvar Alterações
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Adicionar Crismando -->
    <div id="modalAdicionar" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-plus"></i> Adicionar Novo Crismando</h2>
                <button class="btn-close" onclick="fecharModalAdicionar()">&times;</button>
            </div>
            <form id="formAdicionar" class="modal-body">
                <!-- Seletor de Tipo de Crismando -->
                <div class="tipo-crismando-selector">
                    <div class="tipo-crismando-group">
                        <label class="tipo-crismando-option">
                            <input type="radio" name="tipo_crismando" value="jovem" checked onchange="alternarTipoCrismando('jovem')">
                            <span>👦 Crismando Jovem</span>
                        </label>
                        <label class="tipo-crismando-option">
                            <input type="radio" name="tipo_crismando" value="adulto" onchange="alternarTipoCrismando('adulto')">
                            <span>👨 Crismando Adulto</span>
                        </label>
                    </div>
                </div>

                <div class="form-sections">
                    <!-- Informações Básicas -->
                    <div class="form-section">
                        <h3><i class="fas fa-user"></i> Informações Básicas</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nome_completo_adicionar">Nome Completo *</label>
                                <input type="text" id="nome_completo_adicionar" name="nome_completo" required>
                            </div>
                            <div class="form-group" id="campo_tem_foto_adicionar">
                                <label for="tem_foto_adicionar">Tem Foto?</label>
                                <select id="tem_foto_adicionar" name="tem_foto">
                                    <option value="0">Não</option>
                                    <option value="1">Sim</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="data_nascimento_adicionar">Data de Nascimento *</label>
                                <input type="date" id="data_nascimento_adicionar" name="data_nascimento" required>
                            </div>
                            <div class="form-group">
                                <label for="idade_adicionar">Idade</label>
                                <input type="number" id="idade_adicionar" name="idade" placeholder="Ex: 14" min="0" max="150">
                                <small style="display: block; color: #888; font-size: 12px; margin-top: 4px;">Calculada automaticamente pela data de nascimento, mas pode ser informada manualmente</small>
                            </div>
                            <div class="form-group">
                                <label for="turma_adicionar">Turma *</label>
                                <select id="turma_adicionar" name="turma" required>
                                    <option value="">Selecione</option>
                                    <option value="Domingo A">Domingo A</option>
                                    <option value="Domingo B">Domingo B</option>
                                    <option value="Terça">Terça</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Contatos -->
                    <div class="form-section">
                        <h3><i class="fas fa-phone"></i> Contatos</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="telefone_crismando_adicionar">Telefone do Crismando</label>
                                <input type="text" id="telefone_crismando_adicionar" name="telefone_crismando" placeholder="(11) 99999-9999">
                            </div>
                            <div class="form-group">
                                <label for="whatsapp_crismando_adicionar">Adicionado ao Grupo WhatsApp</label>
                                <select id="whatsapp_crismando_adicionar" name="whatsapp_crismando">
                                    <option value="0">Não</option>
                                    <option value="1">Sim</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="telefone_responsavel_adicionar">Telefone do Responsável</label>
                                <input type="text" id="telefone_responsavel_adicionar" name="telefone_responsavel" placeholder="(11) 99999-9999">
                            </div>
                            <div class="form-group" id="campo_whatsapp_responsavel_adicionar">
                                <label for="whatsapp_responsavel_adicionar">Responsável no Grupo WhatsApp</label>
                                <select id="whatsapp_responsavel_adicionar" name="whatsapp_responsavel">
                                    <option value="0">Não</option>
                                    <option value="1">Sim</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Responsáveis -->
                    <div class="form-section">
                        <h3><i class="fas fa-users"></i> Responsáveis</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nome_pai_adicionar">Nome do Pai</label>
                                <input type="text" id="nome_pai_adicionar" name="nome_pai">
                            </div>
                            <div class="form-group">
                                <label for="nome_mae_adicionar">Nome da Mãe</label>
                                <input type="text" id="nome_mae_adicionar" name="nome_mae">
                            </div>
                        </div>
                    </div>

                    <!-- Documentação -->
                    <div class="form-section">
                        <h3><i class="fas fa-file-alt"></i> Documentação</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="rg_crismando_adicionar">RG do Crismando</label>
                                <input type="text" id="rg_crismando_adicionar" name="rg_crismando" placeholder="RG do crismando">
                            </div>
                            <div class="form-group">
                                <label for="rg_pais_adicionar">RG dos Pais</label>
                                <input type="text" id="rg_pais_adicionar" name="rg_pais" placeholder="RG dos pais">
                            </div>
                            <div class="form-group">
                                <label for="comp_endereco_adicionar">Comprovante de Endereço do Crismando</label>
                                <input type="text" id="comp_endereco_adicionar" name="comp_endereco" placeholder="Comprovante de endereço">
                            </div>
                            <div class="form-group">
                                <label for="cert_batismo_adicionar">Certidão de Batismo do Crismando</label>
                                <input type="text" id="cert_batismo_adicionar" name="cert_batismo" placeholder="Certidão de batismo">
                            </div>
                            <div class="form-group">
                                <label for="cert_primeira_comunhao_adicionar">Certidão de 1ª Comunhão do Crismando</label>
                                <input type="text" id="cert_primeira_comunhao_adicionar" name="cert_primeira_comunhao" placeholder="Certidão de 1ª comunhão">
                            </div>
                        </div>
                    </div>

                    <!-- Financeiro -->
                    <div class="form-section">
                        <h3><i class="fas fa-dollar-sign"></i> Financeiro</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="taxa_paga_adicionar">Taxa Paga?</label>
                                <input type="text" id="taxa_paga_adicionar" name="taxa_paga" list="taxa_paga_options_add" placeholder="Ex: Sim, Não, Pendente, ISENTO...">
                                <datalist id="taxa_paga_options_add">
                                    <option value="Pendente">
                                    <option value="Sim">
                                    <option value="Não">
                                    <option value="ISENTO - PADRE">
                                    <option value="Encontrar">
                                </datalist>
                            </div>
                            <div class="form-group">
                                <label for="valor_taxa_adicionar">Valor da Taxa</label>
                                <input type="number" step="0.01" id="valor_taxa_adicionar" name="valor_taxa" placeholder="Ex: 80.00">
                            </div>
                        </div>
                    </div>

                    <!-- Padrinhos -->
                    <div class="form-section">
                        <h3><i class="fas fa-hands-helping"></i> Padrinhos</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="padrinho_madrinha_adicionar">Padrinho / Madrinha</label>
                                <input type="text" id="padrinho_madrinha_adicionar" name="padrinho_madrinha" placeholder="Nome do padrinho/madrinha">
                            </div>
                            <div class="form-group">
                                <label for="rg_padrinho_madrinha_adicionar">RG Padrinho ou Madrinha</label>
                                <input type="text" id="rg_padrinho_madrinha_adicionar" name="rg_padrinho_madrinha" placeholder="RG do padrinho/madrinha">
                            </div>
                            <div class="form-group">
                                <label for="comp_residencia_padrinho_madrinha_adicionar">Comprovante Residência Padrinho ou Madrinha</label>
                                <input type="text" id="comp_residencia_padrinho_madrinha_adicionar" name="comp_residencia_padrinho_madrinha" placeholder="Comprovante de residência">
                            </div>
                            <div class="form-group">
                                <label for="cert_crisma_padrinho_madrinha_adicionar">Certidão Crisma Padrinho ou Madrinha</label>
                                <input type="text" id="cert_crisma_padrinho_madrinha_adicionar" name="cert_crisma_padrinho_madrinha" placeholder="Certidão de crisma">
                            </div>
                        </div>
                    </div>

                    <!-- Observações -->
                    <div class="form-section">
                        <h3><i class="fas fa-sticky-note"></i> Observações</h3>
                        <div class="form-grid">
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <label for="observacoes_adicionar">Observação do Crismando</label>
                                <textarea id="observacoes_adicionar" name="observacoes" rows="4" placeholder="Observações gerais sobre o crismando"></textarea>
                            </div>
                        </div>
                    </div>

                </div>
            </form>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="fecharModalAdicionar()">Cancelar</button>
                <button type="button" class="btn-primary" onclick="salvarAdicionar()">
                    <i class="fas fa-save"></i> Salvar Crismando
                </button>
            </div>
        </div>
    </div>


    <!-- Modal de Sucesso -->
    <div id="modalSucesso" class="modal">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h2><i class="fas fa-check-circle"></i> Sucesso!</h2>
                <button class="btn-close" onclick="fecharModalSucesso()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="success-content">
                    <div class="success-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3 id="mensagemSucesso">Operação realizada com sucesso!</h3>
                    <p id="detalhesSucesso">As alterações foram salvas corretamente.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-primary" onclick="fecharModalSucesso()">
                    <i class="fas fa-check"></i> OK
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Erro -->
    <div id="modalErro" class="modal">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h2><i class="fas fa-exclamation-triangle"></i> Erro!</h2>
                <button class="btn-close" onclick="fecharModalErro()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="error-content">
                    <div class="error-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3 id="mensagemErro">Ocorreu um erro!</h3>
                    <p id="detalhesErro">Tente novamente ou entre em contato com o suporte.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="fecharModalErro()">
                    <i class="fas fa-times"></i> Fechar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Importação CSV -->
    <div id="modalImportarCSV" class="modal">
        <div class="modal-content modal-medium">
            <div class="modal-header">
                <h2><i class="fas fa-file-csv"></i> Importar Crismandos via CSV</h2>
                <button class="btn-close" onclick="fecharModalImportarCSV()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="formImportarCSV" enctype="multipart/form-data" class="modal-body">
                <div class="form-section">
                    <h3><i class="fas fa-info-circle"></i> Instruções</h3>
                    <p style="margin-bottom: 20px; color: #ccc; font-size: 14px;">
                        Selecione a turma e faça o upload do arquivo CSV. Os headers do CSV devem corresponder aos campos do banco de dados.
                    </p>
                    
                    <div class="form-group">
                        <label for="turma_importacao">Turma *</label>
                        <select id="turma_importacao" name="turma" required>
                            <option value="">Selecione a turma</option>
                            <option value="Domingo A">Domingo A</option>
                            <option value="Domingo B">Domingo B</option>
                            <option value="Terça">Terça</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="arquivo_csv">Arquivo CSV *</label>
                        <input type="file" id="arquivo_csv" name="arquivo_csv" accept=".csv" required>
                        <small style="display: block; color: #888; margin-top: 5px;">
                            Formato: CSV com separador ponto e vírgula (;)
                        </small>
                    </div>
                </div>
            </form>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="fecharModalImportarCSV()">Cancelar</button>
                <button type="button" class="btn-primary" onclick="processarImportacaoCSV()">
                    <i class="fas fa-upload"></i> Importar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Log de Importação CSV -->
    <div id="modalLogImportacao" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2><i class="fas fa-file-csv"></i> Log de Importação CSV</h2>
                <button class="btn-close" onclick="fecharModalLogImportacao()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="logImportacaoContent">
                    <!-- Conteúdo será preenchido via JavaScript -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-primary" onclick="fecharModalLogImportacao()">
                    <i class="fas fa-check"></i> Fechar e Recarregar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Confirmação de Exclusão -->
    <div id="modalConfirmarExclusao" class="modal">
        <div class="modal-content modal-small">
            <div class="modal-header modal-header-danger">
                <h2><i class="fas fa-exclamation-triangle"></i> Confirmar Exclusão</h2>
                <button class="btn-close" onclick="fecharModalConfirmarExclusao()">&times;</button>
            </div>
            <div class="modal-body">
                <p style="text-align: center; font-size: 16px; margin: 20px 0;">
                    Tem certeza que deseja excluir o crismando <strong id="nomeCrismandoExcluir"></strong>?
                </p>
                <p style="text-align: center; color: #e74c3c; font-size: 14px;">
                    <i class="fas fa-info-circle"></i> Esta ação não pode ser desfeita.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="fecharModalConfirmarExclusao()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn-danger" onclick="excluirCrismando()">
                    <i class="fas fa-trash-alt"></i> Sim, Excluir
                </button>
            </div>
        </div>
    </div>

    <script>
        window.contextoAtual = '<?php echo htmlspecialchars($contexto_atual); ?>';
        window.rotuloAlunoAtual = '<?php echo htmlspecialchars($contexto_atual === 'catequese' ? 'Catequisando' : 'Crismando'); ?>';
    </script>
    <script src="../assets/js/documentacao.js?v=1760553225"></script>
    <script>
        // Funções do modal de filtros
        function abrirModalFiltros() {
            const modal = document.getElementById('modalFiltros');
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }

        function fecharModalFiltros() {
            const modal = document.getElementById('modalFiltros');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            }
        }

        function limparFiltros() {
            // Redireciona para a página sem filtros, mantendo apenas a busca se houver
            const urlParams = new URLSearchParams(window.location.search);
            const buscar = urlParams.get('buscar');
            const filtro = urlParams.get('filtro');
            
            let url = 'documentacao.php';
            const params = [];
            if (buscar) params.push(`buscar=${encodeURIComponent(buscar)}`);
            if (filtro) params.push(`filtro=${encodeURIComponent(filtro)}`);
            
            if (params.length > 0) {
                url += '?' + params.join('&');
            }
            
            window.location.href = url;
        }

        // Fechar modal ao clicar no overlay
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('modalFiltros');
            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === this) {
                        fecharModalFiltros();
                    }
                });
            }
        });
    </script>
</body>
</html>
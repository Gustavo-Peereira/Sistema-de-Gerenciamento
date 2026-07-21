<?php
/**
 * Encontros Catequistas - Sistema de Catequistas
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

// Verifica permissões de CRUD
$pode_criar_encontro = temPermissao($conn, $_SESSION['usuario_id'], 'criar_encontro', true);
$pode_editar_encontro = temPermissao($conn, $_SESSION['usuario_id'], 'editar_encontro', true);
$pode_excluir_encontro = temPermissao($conn, $_SESSION['usuario_id'], 'excluir_encontro', false);

// Filtros dinâmicos
$area_usuario = getAreaUsuarioLogado();
$pode_filtrar_contexto = $usuario_tipo === 'admin';
$contexto_param = $_GET['contexto'] ?? 'crisma';
$filtro_contexto = $pode_filtrar_contexto && in_array($contexto_param, ['crisma', 'catequese'], true)
    ? $contexto_param
    : ($area_usuario === 'catequese' ? 'catequese' : 'crisma');
$filtro_contexto = normalizarContexto($filtro_contexto);
$rotulo_contexto = $filtro_contexto === 'catequese' ? 'Catequese' : 'Crisma';
$filtro_dia = isset($_GET['dia']) && $_GET['dia'] !== '' ? normalizarSlug($_GET['dia']) : null;
$filtro_turma = isset($_GET['turma']) && $_GET['turma'] !== '' ? strtolower($_GET['turma']) : null;

$turmas = [];
$dias_disponiveis = [];
$turmas_do_dia = [];
try {
    $turmas = listarTurmasDinamicas($conn, $filtro_contexto);
    foreach ($turmas as $turma) {
        $dias_disponiveis[$turma['dia_slug']] = $turma['dia_label'];
        if ($filtro_dia && $turma['dia_slug'] === $filtro_dia) {
            $turmas_do_dia[strtolower($turma['turma_letra'])] = $turma['turma_label'];
        }
    }
    $turmas_carregar = [];
    foreach ($turmas as $turma) {
        if (!usuarioPodeAcessarContexto($turma['contexto'])) {
            continue;
        }
        if ($filtro_dia && $turma['dia_slug'] !== $filtro_dia) {
            continue;
        }
        if ($filtro_turma && strtolower($turma['turma_letra']) !== $filtro_turma) {
            continue;
        }
        $turmas_carregar[] = $turma;
    }

    $encontros_raw = [];
    if ($turmas_carregar !== []) {
        $turma_row_ids = [];
        foreach ($turmas_carregar as $tr) {
            $rid = (int)($tr['id'] ?? 0);
            if ($rid > 0) {
                $turma_row_ids[$rid] = true;
            }
        }
        $turma_row_ids = array_keys($turma_row_ids);
        sort($turma_row_ids, SORT_NUMERIC);
        $tabela = ctq_t('encontros');
        $tabela_turmas = ctq_t('turmas_encontros');
        validarNomeTabela($tabela);
        validarNomeTabela($tabela_turmas);
        $ph = ctqInPlaceholders(count($turma_row_ids));
        $stmt = $conn->prepare("
            SELECT
                e.id AS id,
                e.data_encontro,
                e.tema_completo AS tema,
                e.tema_completo AS tema_completo_dup,
                e.data_cadastro,
                e.data_atualizacao,
                e.catequistas,
                e.cores_catequistas,
                e.tem_encontro,
                e.observacoes_encontro AS observacoes,
                COALESCE(e.concluido, 0) AS concluido,
                e.ativo,
                tu.contexto AS _tu_contexto,
                tu.dia_slug AS _tu_dia_slug,
                tu.dia_label AS _tu_dia_label,
                tu.turma_letra AS _tu_turma_letra,
                tu.turma_label AS _tu_turma_label
            FROM `{$tabela}` e
            INNER JOIN `{$tabela_turmas}` tu ON tu.id = e.turma_id
            WHERE e.ativo = 1 AND e.turma_id IN ({$ph})
        ");
        $stmt->execute($turma_row_ids);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $turmaLinha = [
                'contexto' => $row['_tu_contexto'],
                'dia_slug' => $row['_tu_dia_slug'],
                'dia_label' => $row['_tu_dia_label'],
                'turma_letra' => $row['_tu_turma_letra'],
            ];
            $fk = ctqFrontendKeyTurma($turmaLinha);
            $encontros_raw[] = [
                'id' => $row['id'],
                'data_encontro' => $row['data_encontro'],
                'tema' => $row['tema'],
                'tema_completo' => $row['tema_completo_dup'],
                'data_cadastro' => $row['data_cadastro'],
                'data_atualizacao' => $row['data_atualizacao'],
                'catequistas' => $row['catequistas'],
                'cores_catequistas' => $row['cores_catequistas'],
                'catequistas_terca' => $row['catequistas'],
                'cores_terca' => $row['cores_catequistas'],
                'tem_encontro' => $row['tem_encontro'],
                'observacoes' => $row['observacoes'],
                'concluido' => $row['concluido'],
                'ativo' => $row['ativo'],
                'origem' => $fk,
                'contexto' => $row['_tu_contexto'],
                'dia_label' => $row['_tu_dia_label'],
                'turma_label' => $row['_tu_turma_label'],
            ];
        }
    }

    $encontros = [];
    $encontros = $encontros_raw;
    usort($encontros, function($a, $b) {
        return strtotime($a['data_encontro']) <=> strtotime($b['data_encontro']);
    });
} catch(PDOException $e) {
    $encontros = [];
    $erro = "Erro ao buscar encontros: " . $e->getMessage();
} catch(Exception $e) {
    $encontros = [];
    $erro = "Erro ao buscar encontros: " . $e->getMessage();
}

function montarUrlEncontros($contexto, $dia = null, $turma = null) {
    $params = ['contexto' => $contexto];
    if ($dia !== null) {
        $params['dia'] = $dia;
    }
    if ($turma !== null) {
        $params['turma'] = $turma;
    }
    return '?' . http_build_query($params);
}

// Função para formatar data
function formatarData($data) {
    $date = new DateTime($data);
    return $date->format('d/m');
}

// Função para formatar data completa
function formatarDataCompleta($data) {
    $date = new DateTime($data);
    return $date->format('d/m/Y');
}

// Função para obter mês/ano
function obterMesAno($data) {
    $date = new DateTime($data);
    $meses = [
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
        5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
        9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
    ];
    return $meses[$date->format('n')] . ' / ' . $date->format('Y');
}

// Função para renderizar catequistas com cores
function renderizarCatequistas($catequistas_json, $cores_json) {
    if (empty($catequistas_json)) return '<span class="sem-catequista">Sem catequista</span>';
    
    $catequistas = json_decode($catequistas_json, true);
    $cores = json_decode($cores_json, true);
    
    if (!$catequistas) return '<span class="sem-catequista">Sem catequista</span>';
    
    $html = '';
    foreach ($catequistas as $index => $catequista) {
        $cor = isset($cores[$index]) ? $cores[$index] : '#f7e6b4';
        
        // Define cor do texto baseada na cor de fundo
        $corTexto = '#000'; // Padrão preto
        if ($cor === '#5f27cd') {
            $corTexto = '#fff'; // Branco para fundo roxo
        }
        
        $html .= '<span class="catequista-tag" style="background-color: ' . $cor . '; color: ' . $corTexto . ';">' . htmlspecialchars($catequista) . '</span>';
    }
    
    return $html;
}

// Função para renderizar catequistas por turma
function renderizarCatequistasPorTurma($encontro, $filtro_turma) {
    // Se o encontro tem origem específica (domingo_a ou domingo_b individual)
    if (isset($encontro['origem']) && $encontro['origem'] !== 'domingo') {
        if ($encontro['origem'] === 'domingo_a') {
            return renderizarCatequistas($encontro['catequistas_domingo_a'], $encontro['cores_domingo_a']);
        } elseif ($encontro['origem'] === 'domingo_b') {
            return renderizarCatequistas($encontro['catequistas_domingo_b'], $encontro['cores_domingo_b']);
        } elseif ($encontro['origem'] === 'terca') {
            return renderizarCatequistas($encontro['catequistas_terca'], $encontro['cores_terca']);
        }
    }
    
    if ($filtro_turma === 'A') {
        return renderizarCatequistas($encontro['catequistas_domingo_a'], $encontro['cores_domingo_a']);
    } elseif ($filtro_turma === 'B') {
        return renderizarCatequistas($encontro['catequistas_domingo_b'], $encontro['cores_domingo_b']);
    } else {
        // Mostrar ambas as turmas (quando filtro_turma é null ou origem é 'domingo' agrupado)
        $html = '';
        if (!empty($encontro['catequistas_domingo_a'])) {
            $html .= '<div class="turma-section-wrapper">';
            $html .= '<span class="turma-badge">Turma A</span>';
            $html .= '<div class="turma-catequistas">';
            $html .= renderizarCatequistas($encontro['catequistas_domingo_a'], $encontro['cores_domingo_a']);
            $html .= '</div>';
            $html .= '</div>';
        }
        if (!empty($encontro['catequistas_domingo_b'])) {
            $html .= '<div class="turma-section-wrapper">';
            $html .= '<span class="turma-badge">Turma B</span>';
            $html .= '<div class="turma-catequistas">';
            $html .= renderizarCatequistas($encontro['catequistas_domingo_b'], $encontro['cores_domingo_b']);
            $html .= '</div>';
            $html .= '</div>';
        }
        if (empty($html)) {
            $html = '<span class="sem-catequista">Sem catequista</span>';
        }
        return $html;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encontros Catequistas - Sistema Catequistas</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/encontros.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Overlay para fechar sidebar em mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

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
                    <h1>Encontros Catequistas</h1>
                    <p>Gerencie os encontros da <?php echo htmlspecialchars($rotulo_contexto); ?> e atribua catequistas responsáveis</p>
                </div>
            </div>
            <div class="header-actions">
                <?php if ($pode_filtrar_contexto): ?>
                <form method="GET" class="dashboard-context-filter">
                    <label for="contextoEncontros">Visualizar</label>
                    <select id="contextoEncontros" name="contexto" onchange="this.form.submit()">
                        <option value="crisma" <?php echo $filtro_contexto === 'crisma' ? 'selected' : ''; ?>>Crisma</option>
                        <option value="catequese" <?php echo $filtro_contexto === 'catequese' ? 'selected' : ''; ?>>Catequese</option>
                    </select>
                </form>
                <?php else: ?>
                <span class="dashboard-context-badge"><?php echo htmlspecialchars($rotulo_contexto); ?></span>
                <?php endif; ?>
                <?php if ($usuario_tipo === 'admin'): ?>
                <button type="button" class="btn-primary" onclick="abrirModalTurma()">
                    <i class="fas fa-layer-group"></i> Novo dia/turma
                </button>
                <?php endif; ?>
                <?php if ($pode_criar_encontro): ?>
                <button type="button" class="btn-primary" onclick="novoEncontro()">
                    <i class="fas fa-plus"></i> Novo encontro
                </button>
                <?php endif; ?>
            </div>
        </header>

        <!-- Filtros de Turma -->
        <div class="filtros-principais">
            <div class="filtros-container">
                <?php if ($filtro_dia === null): ?>
                    <button class="filtro-btn-principal active" onclick="window.location.href='<?php echo htmlspecialchars(montarUrlEncontros($filtro_contexto)); ?>'">
                        <i class="fas fa-list"></i>
                        Todos
                    </button>
                <?php else: ?>
                    <button class="filtro-btn-principal" onclick="window.location.href='<?php echo htmlspecialchars(montarUrlEncontros($filtro_contexto)); ?>'">
                        <i class="fas fa-list"></i>
                        Todos
                    </button>
                <?php endif; ?>
                <?php foreach ($dias_disponiveis as $dia_slug => $dia_label): ?>
                    <button class="filtro-btn-principal <?php echo $filtro_dia === $dia_slug ? 'active' : ''; ?>" onclick="window.location.href='<?php echo htmlspecialchars(montarUrlEncontros($filtro_contexto, $dia_slug)); ?>'">
                        <i class="fas fa-calendar-day"></i>
                        <?php echo htmlspecialchars($dia_label); ?>
                    </button>
                <?php endforeach; ?>
            </div>
            
            <!-- Sub-filtros por turma do dia selecionado -->
        <?php if ($filtro_dia !== null && !empty($turmas_do_dia)): ?>
            <div class="filtros-sub-container">
                <button class="filtro-btn-sub <?php echo $filtro_turma === null ? 'active' : ''; ?>" onclick="window.location.href='<?php echo htmlspecialchars(montarUrlEncontros($filtro_contexto, $filtro_dia)); ?>'">
                    Todas as Turmas
                </button>
                <?php foreach ($turmas_do_dia as $turma_letra => $turma_label): ?>
                    <button class="filtro-btn-sub <?php echo $filtro_turma === $turma_letra ? 'active' : ''; ?>" onclick="window.location.href='<?php echo htmlspecialchars(montarUrlEncontros($filtro_contexto, $filtro_dia, $turma_letra)); ?>'">
                        <?php echo htmlspecialchars($turma_label); ?>
                    </button>
                <?php endforeach; ?>
        </div>
        <?php endif; ?>
        </div>

        <?php if (isset($erro)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($erro); ?>
            </div>
        <?php endif; ?>

        <!-- Estatísticas -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Total de Encontros<?php 
                        if ($filtro_dia !== null) {
                            echo ' - ' . ($dias_disponiveis[$filtro_dia] ?? ucfirst($filtro_dia));
                            if ($filtro_turma !== null) echo ' - ' . ($turmas_do_dia[$filtro_turma] ?? ('Turma ' . strtoupper($filtro_turma)));
                        } else {
                            echo ' - Todos';
                        }
                    ?></span>
                    <span class="stat-value"><?php echo count(array_filter($encontros, function($e) { return isset($e['tem_encontro']) && $e['tem_encontro'] == 1; })); ?></span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Concluídos</span>
                    <span class="stat-value"><?php echo count(array_filter($encontros, function($e) { return $e['concluido'] == 1; })); ?></span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Sem Encontros</span>
                    <span class="stat-value"><?php echo count(array_filter($encontros, function($e) { 
                        return $e['tem_encontro'] == 0 && stripos($e['tema'], 'FÉRIAS') === false; 
                    })); ?></span>
                </div>
            </div>
        </div>

        <!-- Lista de Encontros por Mês -->
        <div class="encontros-container">
            <?php 
            $mes_atual = '';
            foreach ($encontros as $encontro): 
                $mes_ano = obterMesAno($encontro['data_encontro']);
                $is_novo_mes = $mes_atual !== $mes_ano;
                $mes_atual = $mes_ano;
            ?>
                <?php if ($is_novo_mes): ?>
                    <div class="mes-header">
                        <h2><?php echo $mes_ano; ?></h2>
                    </div>
                <?php endif; ?>
                
                <div class="encontro-item <?php echo $encontro['tem_encontro'] == 0 ? 'sem-encontro' : ''; ?>">
                    <div class="encontro-data">
                        <span class="dia"><?php echo formatarData($encontro['data_encontro']); ?></span>
                        <span class="data-completa"><?php echo formatarDataCompleta($encontro['data_encontro']); ?></span>
                    </div>
                    
                    <div class="encontro-conteudo">
                        <div class="encontro-tema">
                            <h3><?php echo htmlspecialchars($encontro['tema_completo'] ?: $encontro['tema']); ?></h3>
                        </div>
                        
                        <div class="encontro-catequistas">
                            <div class="turma-section-wrapper">
                                <span class="turma-badge">
                                    <?php echo htmlspecialchars(ucfirst($encontro['contexto'] ?? 'crisma') . ' - ' . ($encontro['turma_label'] ?? 'Turma')); ?>
                                </span>
                                <div class="turma-catequistas">
                                    <?php echo renderizarCatequistas($encontro['catequistas'] ?? null, $encontro['cores_catequistas'] ?? null); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                     <div class="encontro-acoes">
                         <button class="btn-icon btn-check <?php echo $encontro['concluido'] ? 'concluido' : ''; ?>" 
                                 data-encontro-id="<?php echo $encontro['id']; ?>"
                                 onclick="confirmarEncontro(<?php echo $encontro['id']; ?>, <?php echo $encontro['concluido'] ? 'true' : 'false'; ?>, '<?php echo htmlspecialchars($encontro['origem']); ?>')" 
                                 title="<?php echo $encontro['concluido'] ? 'Marcar como não concluído' : 'Marcar como concluído'; ?>">
                             <i class="fas fa-<?php echo $encontro['concluido'] ? 'check-circle' : 'circle'; ?>"></i>
                         </button>
                         <?php if ($pode_editar_encontro): ?>
                         <button class="btn-icon" onclick="editarEncontro(<?php echo $encontro['id']; ?>, '<?php echo htmlspecialchars($encontro['origem']); ?>')" title="Editar">
                             <i class="fas fa-edit"></i>
                         </button>
                         <?php endif; ?>
                         <?php if ($pode_excluir_encontro): ?>
                         <button class="btn-icon" onclick="excluirEncontro(<?php echo $encontro['id']; ?>, '<?php echo htmlspecialchars($encontro['origem']); ?>')" title="Excluir">
                             <i class="fas fa-trash"></i>
                         </button>
                         <?php endif; ?>
                     </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Modal para Editar Encontro -->
    <div id="modalEncontro" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Editar Encontro</h2>
                <button class="btn-close" onclick="fecharModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="formEncontro" class="modal-body">
                <input type="hidden" id="encontro_id" name="id">
                <input type="hidden" id="origem_tabela" name="origem">
                <input type="hidden" id="filtro_contexto_encontro" name="contexto" value="<?php echo htmlspecialchars($filtro_contexto, ENT_QUOTES, 'UTF-8'); ?>">
                
                <div class="form-section">
                    <h3>Informações do Encontro</h3>
                    <div class="form-group">
                        <label for="turma_encontro">Turma</label>
                        <select id="turma_encontro" name="turma_encontro" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($turmas as $turma): ?>
                                <?php if (usuarioPodeAcessarContexto($turma['contexto'])): ?>
                                <option value="<?php echo htmlspecialchars(ctqFrontendKeyTurma($turma)); ?>">
                                    <?php echo htmlspecialchars(ucfirst($turma['contexto']) . ' - ' . $turma['turma_label']); ?>
                                </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="data_encontro">Data do Encontro</label>
                        <input type="date" id="data_encontro" name="data_encontro" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="tema_completo">Tema Completo</label>
                        <textarea id="tema_completo" name="tema_completo" rows="3" placeholder="Digite o tema completo do encontro..."></textarea>
                    </div>
                    
                    <div class="form-group checkbox-group">
                        <label>
                            <input type="checkbox" id="tem_encontro" name="tem_encontro" value="1">
                            Tem encontro neste dia
                        </label>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Catequistas Responsáveis</h3>
                    
                    <!-- Seção de Turmas (apenas para domingo) -->
                    <div id="turmas-sections" style="display: none;">
                        <!-- Turma A -->
                        <div class="turma-section-container">
                            <h4><i class="fas fa-users"></i> Turma A (Jovens)</h4>
                            <div class="catequistas-predefinidos">
                                <label>Duplas e Trios Prontos:</label>
                                <div class="grupos-catequistas">
                                    <button type="button" class="btn-grupo-catequista" style="background: #5f27cd; color: #ebf2ff;" onclick="adicionarGrupoCatequistasTurmaA('Julio, Mariana, Gobato')">
                                        Julio, Mariana, Gobato
                                    </button>
                                    <button type="button" class="btn-grupo-catequista" style="background: #4ecdc4;" onclick="adicionarGrupoCatequistasTurmaA('Lila, Fran, Ceci')">
                                        Lila, Fran, Ceci
                                    </button>
                                    <button type="button" class="btn-grupo-catequista" style="background: #66bb6a;" onclick="adicionarGrupoCatequistasTurmaA('Rodrigo, Gobato')">
                                        Rodrigo, Gobato
                                    </button>
                                    <button type="button" class="btn-grupo-catequista" style="background: #ffa9f4;" onclick="adicionarGrupoCatequistasTurmaA('Silvia, Rodrigo')">
                                        Silvia, Rodrigo
                                    </button>
                                    <button type="button" class="btn-grupo-catequista" style="background: #ffa726;" onclick="adicionarGrupoCatequistasTurmaA('Felipe, Ana Paula')">
                                        Felipe, Ana Paula
                                    </button>
                                </div>
                            </div>
                            <div class="catequistas-container">
                                <div id="catequistas-lista-turma-a"></div>
                                <button type="button" class="btn-add-catequista" onclick="adicionarCatequistaTurmaA()">
                                    <i class="fas fa-plus"></i> Adicionar Catequista Individual
                                </button>
                            </div>
                        </div>
                        
                        <!-- Turma B -->
                        <div class="turma-section-container">
                            <h4><i class="fas fa-users"></i> Turma B (Adultos)</h4>
                            <div class="catequistas-predefinidos">
                                <label>Duplas e Trios Prontos:</label>
                                <div class="grupos-catequistas">
                                    <button type="button" class="btn-grupo-catequista" style="background: #5f27cd; color: #ebf2ff;" onclick="adicionarGrupoCatequistasTurmaB('Julio, Mariana, Gobato')">
                                        Julio, Mariana, Gobato
                                    </button>
                                    <button type="button" class="btn-grupo-catequista" style="background: #4ecdc4;" onclick="adicionarGrupoCatequistasTurmaB('Lila, Fran, Ceci')">
                                        Lila, Fran, Ceci
                                    </button>
                                    <button type="button" class="btn-grupo-catequista" style="background: #66bb6a;" onclick="adicionarGrupoCatequistasTurmaB('Rodrigo, Gobato')">
                                        Rodrigo, Gobato
                                    </button>
                                    <button type="button" class="btn-grupo-catequista" style="background: #ffa9f4;" onclick="adicionarGrupoCatequistasTurmaB('Silvia, Rodrigo')">
                                        Silvia, Rodrigo
                                    </button>
                                    <button type="button" class="btn-grupo-catequista" style="background: #ffa726;" onclick="adicionarGrupoCatequistasTurmaB('Felipe, Ana Paula')">
                                        Felipe, Ana Paula
                                    </button>
                                </div>
                            </div>
                            <div class="catequistas-container">
                                <div id="catequistas-lista-turma-b"></div>
                                <button type="button" class="btn-add-catequista" onclick="adicionarCatequistaTurmaB()">
                                    <i class="fas fa-plus"></i> Adicionar Catequista Individual
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Catequistas Pré-definidos (apenas para terça) -->
                    <div id="catequistas-predefinidos" class="catequistas-predefinidos">
                        <h4>Duplas e Trios Prontos:</h4>
                        <div class="grupos-catequistas">
                            <button type="button" class="btn-grupo-catequista" style="background: #5f27cd; color: #ebf2ff;" onclick="adicionarGrupoCatequistas('Julio, Mariana, Gobato')">
                                Julio, Mariana, Gobato
                            </button>
                            <button type="button" class="btn-grupo-catequista" style="background: #4ecdc4;" onclick="adicionarGrupoCatequistas('Lila, Fran, Ceci')">
                                Lila, Fran, Ceci
                            </button>
                            <button type="button" class="btn-grupo-catequista" style="background: #66bb6a;" onclick="adicionarGrupoCatequistas('Rodrigo, Gobato')">
                                Rodrigo, Gobato
                            </button>
                            <button type="button" class="btn-grupo-catequista" style="background: #ffa9f4;" onclick="adicionarGrupoCatequistas('Silvia, Rodrigo')">
                                Silvia, Rodrigo
                            </button>
                            <button type="button" class="btn-grupo-catequista" style="background: #ffa726;" onclick="adicionarGrupoCatequistas('Felipe, Ana Paula')">
                                Felipe, Ana Paula
                            </button>
                            <button type="button" class="btn-grupo-catequista" style="background: #ff6b6b;" onclick="adicionarGrupoCatequistas('Silvia, Welton')">
                                Silvia, Welton
                            </button>
                            <button type="button" class="btn-grupo-catequista" style="background: #3A66FF;" onclick="adicionarGrupoCatequistas('Juliana, Junior')">
                                Juliana, Junior
                            </button>
                        </div>
                    </div>
                    
                    <!-- Catequistas Manuais (apenas para terça) -->
                    <div id="catequistas-container" class="catequistas-container">
                        <div id="catequistas-lista"></div>
                        <button type="button" class="btn-add-catequista" onclick="adicionarCatequista()">
                            <i class="fas fa-plus"></i> Adicionar Catequista Individual
                        </button>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Observações</h3>
                    <div class="form-group">
                        <label for="observacoes_encontro">Observações</label>
                        <textarea id="observacoes_encontro" name="observacoes_encontro" rows="3" placeholder="Observações adicionais..."></textarea>
                    </div>
                </div>
            </form>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="fecharModal()">Cancelar</button>
                <button type="button" class="btn-primary" onclick="salvarEncontro()">
                    <i class="fas fa-save"></i> Salvar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal para Criar Dia/Turma -->
    <div id="modalTurma" class="modal">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h2>Novo dia/turma</h2>
                <button class="btn-close" onclick="fecharModalTurma()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="formTurma" class="modal-body">
                <div class="form-group">
                    <label for="turma_contexto">Sistema</label>
                    <select id="turma_contexto" name="contexto" required>
                        <option value="crisma" <?php echo $filtro_contexto === 'crisma' ? 'selected' : ''; ?>>Crisma</option>
                        <option value="catequese" <?php echo $filtro_contexto === 'catequese' ? 'selected' : ''; ?>>Catequese</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="turma_dia">Dia do encontro</label>
                    <input type="text" id="turma_dia" name="dia" placeholder="Ex.: Sábado" required>
                </div>
                <div class="form-group">
                    <label for="turma_quantidade">Quantidade de turmas</label>
                    <input type="number" id="turma_quantidade" name="quantidade" min="1" max="6" value="1" required>
                </div>
            </form>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="fecharModalTurma()">Cancelar</button>
                <button type="button" class="btn-primary" onclick="salvarTurmaDinamica()">
                    <i class="fas fa-save"></i> Criar
                </button>
            </div>
        </div>
    </div>

     <!-- Modal para Confirmar Conclusão do Encontro -->
     <div id="modalConfirmacao" class="modal">
         <div class="modal-content modal-small">
             <div class="modal-header">
                 <h2 id="modalConfirmacaoTitle">Confirmar Encontro</h2>
                 <button class="btn-close" onclick="fecharModalConfirmacao()">
                     <i class="fas fa-times"></i>
                 </button>
             </div>
             
             <div class="modal-body">
                 <div class="confirmacao-content">
                     <div class="confirmacao-icon">
                         <i id="confirmacaoIcon" class="fas fa-question-circle"></i>
                     </div>
                     <div class="confirmacao-text">
                         <h3 id="confirmacaoPergunta">Deseja marcar este encontro como concluído?</h3>
                         <p id="confirmacaoDetalhes">Esta ação irá atualizar as métricas da dashboard.</p>
                     </div>
                 </div>
                 
                 <div class="form-group">
                     <label for="observacoes_conclusao">Observações (opcional)</label>
                     <textarea id="observacoes_conclusao" rows="3" placeholder="Adicione observações sobre o encontro..."></textarea>
                 </div>
             </div>
             
             <div class="modal-footer">
                 <button type="button" class="btn-secondary" onclick="fecharModalConfirmacao()">Cancelar</button>
                 <button type="button" class="btn-primary" id="btnConfirmar">
                     <i class="fas fa-check"></i> Confirmar
                 </button>
             </div>
         </div>
     </div>

    <script src="../assets/js/dashboard.js?v=999"></script>
    <script src="../assets/js/encontros.js?v=999"></script>
    
    <script>
        // Variável global para armazenar a origem do encontro sendo editado
        window.origemEncontroAtual = null;
        
        // SOBRESCREVE A FUNÇÃO DO ARQUIVO EXTERNO - GARANTE QUE NOSSA VERSÃO SEJA USADA
        function editarEncontro(id, origem) {
            console.log('editarEncontro chamada com ID:', id, 'Origem:', origem);
            
            // Armazena a origem globalmente
            window.origemEncontroAtual = origem;
            
            const modal = document.getElementById('modalEncontro');
            const form = document.getElementById('formEncontro');
            const title = document.getElementById('modalTitle');
            
            console.log('Elementos encontrados:', {
                modal: !!modal,
                form: !!form,
                title: !!title
            });
            
            // Busca dados do encontro
            buscarDadosEncontro(id, origem)
                .then(dados => {
                    console.log('Dados do encontro recebidos:', dados);
                    
                    // Armazena a origem também nos dados para garantir
                    if (dados.origem) {
                        window.origemEncontroAtual = dados.origem;
                    }
                    
                    // Preenche o formulário
                    preencherFormularioEncontro(dados);
                    
                    // Atualiza título
                    title.textContent = 'Editar Encontro';
                    
                    // Controla exibição dos botões baseado no tipo de encontro
                    controlarExibicaoBotoesTurma(dados);
                    
                    // Mostra modal
                    modal.style.display = 'flex';
                    console.log('Modal exibido');
                    
                    // Foca no primeiro campo
                    setTimeout(() => {
                        document.getElementById('tema_completo').focus();
                    }, 100);
                })
                .catch(error => {
                    console.error('Erro ao buscar dados:', error);
                    mostrarMensagem('Erro ao carregar dados do encontro', 'error');
                });
        }
        
        // Função para buscar dados do encontro
        async function buscarDadosEncontro(id, origem) {
            console.log('Buscando dados do encontro ID:', id, 'Origem:', origem);
            
            // Monta URL com origem se disponível
            let url = `../controllers/buscar_encontro.php?id=${id}`;
            const ctxList = new URLSearchParams(window.location.search).get('contexto') || 'crisma';
            url += `&contexto=${encodeURIComponent(ctxList)}`;
            if (origem) {
                url += `&origem=${encodeURIComponent(origem)}`;
            }
            
            // Tenta primeiro com caminho relativo, depois com absoluto
            let response;
            try {
                response = await fetch(url);
                console.log('Tentativa 1 - Caminho relativo:', response.status);
            } catch (error) {
                console.log('Erro no caminho relativo, tentando absoluto:', error);
                url = `/sistemaCatequistas/controllers/buscar_encontro.php?id=${id}&contexto=${encodeURIComponent(ctxList)}`;
                if (origem) {
                    url += `&origem=${encodeURIComponent(origem)}`;
                }
                response = await fetch(url);
                console.log('Tentativa 2 - Caminho absoluto:', response.status);
            }
            
            console.log('Resposta final recebida:', response);
            
            if (!response.ok) {
                throw new Error(`Erro HTTP: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('Dados decodificados:', data);
            
            if (!data.success) {
                throw new Error(data.message);
            }
            
            return data.encontro;
        }
        
        // Função para preencher formulário
        function preencherFormularioEncontro(dados) {
            document.getElementById('encontro_id').value = dados.id || '';
            document.getElementById('origem_tabela').value = dados.origem || '';
            const selTurma = document.getElementById('turma_encontro');
            if (selTurma && dados.origem) {
                selTurma.value = dados.origem;
            }
            document.getElementById('data_encontro').value = dados.data_encontro || '';
            document.getElementById('tema_completo').value = dados.tema_completo || '';
            document.getElementById('tem_encontro').checked = dados.tem_encontro == 1;
            document.getElementById('observacoes_encontro').value = dados.observacoes_encontro || '';
            
            // Limpa catequistas existentes
            document.getElementById('catequistas-lista').innerHTML = '';
            
            // Determina se é encontro de domingo ou terça
            const dataEncontro = new Date(dados.data_encontro + 'T00:00:00');
            const diaSemana = dataEncontro.getDay(); // 0 = domingo, 2 = terça
            
            if (diaSemana === 2) {
                // Terça-feira - carrega catequistas_terca
                console.log('Carregando catequistas de TERÇA no formulário');
                
                if (dados.catequistas_terca) {
                    try {
                        const catequistas = JSON.parse(dados.catequistas_terca);
                        const cores = JSON.parse(dados.cores_terca || '[]');
                        
                        console.log('Catequistas de terça encontrados:', catequistas);
                        console.log('Cores de terça encontradas:', cores);
                        
                        catequistas.forEach((catequista, index) => {
                            adicionarCatequista(catequista, cores[index] || '#ff6b6b');
                        });
                    } catch (e) {
                        console.error('Erro ao parsear catequistas de terça:', e);
                    }
                } else {
                    console.log('Nenhum catequista de terça encontrado nos dados');
                    
                    // Fallback para campos antigos (catequistas e cores_catequistas)
                    if (dados.catequistas) {
                        try {
                            const catequistas = JSON.parse(dados.catequistas);
                            const cores = JSON.parse(dados.cores_catequistas || '[]');
                            
                            console.log('Usando campos antigos - Catequistas:', catequistas);
                            console.log('Usando campos antigos - Cores:', cores);
                            
                            catequistas.forEach((catequista, index) => {
                                adicionarCatequista(catequista, cores[index] || '#ff6b6b');
                            });
                        } catch (e) {
                            console.error('Erro ao parsear catequistas antigos:', e);
                        }
                    }
                }
            } else {
                // Domingo - não carrega catequistas aqui (será carregado nas turmas)
                console.log('Encontro de DOMINGO - catequistas serão carregados nas turmas');
            }
        }
        
        // Função para controlar exibição das seções de turma
        function controlarExibicaoBotoesTurma(dados) {
            console.log('controlarExibicaoBotoesTurma chamada com dados:', dados);
            
            const turmasSections = document.getElementById('turmas-sections');
            const catequistasPredefinidos = document.getElementById('catequistas-predefinidos');
            const catequistasContainer = document.getElementById('catequistas-container');
            
            console.log('Elementos encontrados:', {
                turmasSections: !!turmasSections,
                catequistasPredefinidos: !!catequistasPredefinidos,
                catequistasContainer: !!catequistasContainer
            });
            
            // Determinar se é encontro de domingo ou terça
            // Adiciona 'T00:00:00' para forçar interpretação local e evitar problemas de timezone
            const dataEncontro = new Date(dados.data_encontro + 'T00:00:00');
            const diaSemana = dataEncontro.getDay(); // 0 = domingo, 2 = terça
            
            console.log('Data do encontro:', dados.data_encontro, 'Dia da semana:', diaSemana);
            
            if (diaSemana === 0) {
                // Domingo - mostrar seções de turma
                console.log('Configurando para DOMINGO - mostrando seções de turma');
                if (turmasSections) turmasSections.style.display = 'block';
                if (catequistasPredefinidos) catequistasPredefinidos.style.display = 'none';
                if (catequistasContainer) catequistasContainer.style.display = 'none';
                
                // Carregar catequistas das turmas se existirem
                carregarCatequistasTurmas(dados);
            } else {
                // Terça - mostrar catequistas normais
                console.log('Configurando para TERÇA - mostrando catequistas normais');
                if (turmasSections) turmasSections.style.display = 'none';
                if (catequistasPredefinidos) catequistasPredefinidos.style.display = 'block';
                if (catequistasContainer) catequistasContainer.style.display = 'block';
            }
        }
        
        // Função para carregar catequistas das turmas
        function carregarCatequistasTurmas(dados) {
            // Limpar listas
            document.getElementById('catequistas-lista-turma-a').innerHTML = '';
            document.getElementById('catequistas-lista-turma-b').innerHTML = '';
            
            // Carregar Turma A
            if (dados.catequistas_domingo_a) {
                try {
                    const catequistas = JSON.parse(dados.catequistas_domingo_a);
                    const cores = JSON.parse(dados.cores_domingo_a || '[]');
                    
                    catequistas.forEach((nome, index) => {
                        const cor = cores[index] || '#ff6b6b';
                        adicionarCatequistaGenerico(nome, cor, 'catequistas-lista-turma-a');
                    });
                } catch (e) {
                    console.error('Erro ao carregar catequistas Turma A:', e);
                }
            }
            
            // Carregar Turma B
            if (dados.catequistas_domingo_b) {
                try {
                    const catequistas = JSON.parse(dados.catequistas_domingo_b);
                    const cores = JSON.parse(dados.cores_domingo_b || '[]');
                    
                    catequistas.forEach((nome, index) => {
                        const cor = cores[index] || '#ff6b6b';
                        adicionarCatequistaGenerico(nome, cor, 'catequistas-lista-turma-b');
                    });
                } catch (e) {
                    console.error('Erro ao carregar catequistas Turma B:', e);
                }
            }
        }
        
        // Função para mostrar mensagens
        function mostrarMensagem(mensagem, tipo) {
            // Remove mensagens anteriores
            const alertasAntigos = document.querySelectorAll('.alert');
            alertasAntigos.forEach(alerta => alerta.remove());
            
            // Cria nova mensagem
            const alert = document.createElement('div');
            alert.className = `alert alert-${tipo}`;
            
            const icon = tipo === 'success' ? 'check-circle' : 'exclamation-circle';
            alert.innerHTML = `<i class="fas fa-${icon}"></i> ${mensagem}`;
            
            // Insere após o header (com verificação de existência)
            const header = document.querySelector('.content-header');
            if (header) {
                header.insertAdjacentElement('afterend', alert);
            } else {
                // Se não encontrar o header, insere no body
                document.body.insertBefore(alert, document.body.firstChild);
            }
            
            // Remove após 5 segundos
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        }
        
        // Função para fechar modal
        function fecharModal() {
            const modal = document.getElementById('modalEncontro');
            if (modal) {
                modal.style.display = 'none';
            }
        }
        
        // GARANTE QUE NOSSA FUNÇÃO SEJA USADA APÓS O CARREGAMENTO
        window.addEventListener('load', function() {
            console.log('Página carregada - Sistema pronto');
        });
    </script>
</body>
</html>

<?php
/**
 * Dashboard - Sistema de Catequistas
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
$database = new Database();
$conn = $database->getConnection();
ensureSistemaDinamico($conn);

$area_usuario = getAreaUsuarioLogado();
$pode_filtrar_contexto = $usuario_tipo === 'admin';
$contexto_param = $_GET['contexto'] ?? 'crisma';
$contexto_dashboard = $pode_filtrar_contexto && in_array($contexto_param, ['crisma', 'catequese'], true)
    ? $contexto_param
    : ($area_usuario === 'catequese' ? 'catequese' : 'crisma');
$contexto_dashboard = normalizarContexto($contexto_dashboard);
$rotulo_contexto = $contexto_dashboard === 'catequese' ? 'Catequese' : 'Crisma';
$rotulo_alunos = $contexto_dashboard === 'catequese' ? 'Catequisandos' : 'Crismandos';
$documentacao_contexto_url = 'documentacao.php?contexto=' . urlencode($contexto_dashboard);

try {
    $turmas_dashboard = listarTurmasDinamicas($conn, $contexto_dashboard);
    $tAl = ctq_t('catequizandos');
    $tTu = ctq_t('turmas_encontros');
    $tEnc = ctq_t('encontros');
    $tPre = ctq_t('presencas');

    $stmtCnt = $conn->prepare(
        "SELECT COUNT(*) FROM `{$tAl}` c
         INNER JOIN `{$tTu}` tu ON tu.id = c.turma_id
         WHERE c.ativo = 1 AND tu.contexto = ? AND tu.ativo = 1"
    );
    $stmtCnt->execute([$contexto_dashboard]);
    $total_crismandos = (int)$stmtCnt->fetchColumn();

    $total_encontros_concluidos = 0;
    $total_encontros_programados = 0;
    $total_faltas = 0;
    $total_registros_presenca = 0;
    $total_presencas = 0;
    $crismandos_sem_faltas = 0;
    $crismandos_alerta = 0;
    $encontros_sem_presenca = 0;
    $encontros_nao_concluidos = 0;
    $crismandos_com_faltas = [];
    $comparativo_turmas = [];
    $data_atual = date('Y-m-d');

    validarNomeTabela($tAl);
    validarNomeTabela($tEnc);
    validarNomeTabela($tPre);
    validarNomeTabela($tTu);

    $turmas_row_ids = [];
    foreach ($turmas_dashboard as $tr) {
        $rid = (int)($tr['id'] ?? 0);
        if ($rid > 0) {
            $turmas_row_ids[$rid] = true;
        }
    }
    $turma_ids_list = array_keys($turmas_row_ids);

    if ($turma_ids_list !== []) {
        $ph = ctqInPlaceholders(count($turma_ids_list));

        $stmtF = $conn->prepare("
            SELECT c.nome_completo, c.turma, e.id AS encontro_id, e.data_encontro, e.tema_completo AS tema,
                   COUNT(p.id) AS faltas_no_encontro
            FROM `{$tAl}` c
            INNER JOIN `{$tPre}` p ON c.id = p.catequizando_id AND c.turma_id IN ({$ph})
            INNER JOIN `{$tEnc}` e ON p.encontro_id = e.id AND e.turma_id = c.turma_id
            WHERE c.ativo = 1
              AND p.presente = 0
              AND e.concluido = 1
            GROUP BY c.id, c.nome_completo, c.turma, e.id, e.data_encontro, e.tema_completo
            ORDER BY c.nome_completo, e.data_encontro DESC
        ");
        $stmtF->execute($turma_ids_list);
        $crismandos_com_faltas = $stmtF->fetchAll(PDO::FETCH_ASSOC);

        $encConcl = [];
        $encProg = [];
        $presRegistros = [];
        $presSomaPresentes = [];
        $presAusencias = [];
        $semFaltasPorTid = [];
        $alertaPorTid = [];
        $encSemPres = [];
        $encNaoConc = [];

        $stmt = $conn->prepare("
            SELECT e.turma_id,
                   COALESCE(SUM(e.concluido = 1), 0) AS enc_concl,
                   COALESCE(SUM(e.tem_encontro = 1), 0) AS enc_prog
            FROM `{$tEnc}` e
            WHERE e.ativo = 1 AND e.turma_id IN ({$ph})
            GROUP BY e.turma_id
        ");
        $stmt->execute($turma_ids_list);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tidR = (int)$row['turma_id'];
            $encConcl[$tidR] = (int)$row['enc_concl'];
            $encProg[$tidR] = (int)$row['enc_prog'];
        }

        $stmt = $conn->prepare("
            SELECT e.turma_id,
                   COUNT(*) AS total_registros,
                   COALESCE(SUM(p.presente), 0) AS total_presencas,
                   SUM(p.presente = 0) AS total_ausencias
            FROM `{$tPre}` p
            INNER JOIN `{$tEnc}` e ON p.encontro_id = e.id
            WHERE e.concluido = 1 AND e.turma_id IN ({$ph})
            GROUP BY e.turma_id
        ");
        $stmt->execute($turma_ids_list);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tidR = (int)$row['turma_id'];
            $presRegistros[$tidR] = (int)$row['total_registros'];
            $presSomaPresentes[$tidR] = (int)$row['total_presencas'];
            $presAusencias[$tidR] = (int)$row['total_ausencias'];
        }

        $stmt = $conn->prepare("
            SELECT c.turma_id, COUNT(DISTINCT c.id) AS total
            FROM `{$tAl}` c
            WHERE c.ativo = 1 AND c.turma_id IN ({$ph})
              AND NOT EXISTS (
                  SELECT 1
                  FROM `{$tPre}` p
                  INNER JOIN `{$tEnc}` e ON p.encontro_id = e.id
                  WHERE p.catequizando_id = c.id AND p.presente = 0 AND e.concluido = 1 AND e.turma_id = c.turma_id
              )
            GROUP BY c.turma_id
        ");
        $stmt->execute($turma_ids_list);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $semFaltasPorTid[(int)$row['turma_id']] = (int)$row['total'];
        }

        $stmt = $conn->prepare("
            SELECT c.turma_id, COUNT(DISTINCT c.id) AS total
            FROM `{$tAl}` c
            WHERE c.ativo = 1 AND c.turma_id IN ({$ph})
              AND (
                SELECT COUNT(DISTINCT p.encontro_id)
                FROM `{$tPre}` p
                INNER JOIN `{$tEnc}` e ON p.encontro_id = e.id
                WHERE p.catequizando_id = c.id AND p.presente = 0 AND e.concluido = 1 AND e.turma_id = c.turma_id
              ) > 3
            GROUP BY c.turma_id
        ");
        $stmt->execute($turma_ids_list);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $alertaPorTid[(int)$row['turma_id']] = (int)$row['total'];
        }

        $stmt = $conn->prepare("
            SELECT e.turma_id, COUNT(*) AS total
            FROM `{$tEnc}` e
            WHERE e.concluido = 1
              AND e.tem_encontro = 1
              AND e.ativo = 1
              AND e.turma_id IN ({$ph})
              AND NOT EXISTS (SELECT 1 FROM `{$tPre}` p WHERE p.encontro_id = e.id)
            GROUP BY e.turma_id
        ");
        $stmt->execute($turma_ids_list);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $encSemPres[(int)$row['turma_id']] = (int)$row['total'];
        }

        $stmt = $conn->prepare("
            SELECT e.turma_id, COUNT(*) AS total
            FROM `{$tEnc}` e
            WHERE e.concluido = 0
              AND e.tem_encontro = 1
              AND e.ativo = 1
              AND e.data_encontro < ?
              AND e.turma_id IN ({$ph})
            GROUP BY e.turma_id
        ");
        $stmt->execute(array_merge([$data_atual], $turma_ids_list));
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $encNaoConc[(int)$row['turma_id']] = (int)$row['total'];
        }

        foreach ($turma_ids_list as $tid) {
            $total_encontros_concluidos += ($encConcl[$tid] ?? 0);
            $total_encontros_programados += ($encProg[$tid] ?? 0);
            $total_faltas += ($presAusencias[$tid] ?? 0);
            $total_registros_presenca += ($presRegistros[$tid] ?? 0);
            $total_presencas += ($presSomaPresentes[$tid] ?? 0);
            $crismandos_sem_faltas += ($semFaltasPorTid[$tid] ?? 0);
            $crismandos_alerta += ($alertaPorTid[$tid] ?? 0);
            $encontros_sem_presenca += ($encSemPres[$tid] ?? 0);
            $encontros_nao_concluidos += ($encNaoConc[$tid] ?? 0);
        }

        foreach ($turmas_dashboard as $turma) {
            $tid = (int)$turma['id'];
            $comparativo_turmas[] = [
                'turma' => $turma['turma_label'],
                'faltas' => ($presAusencias[$tid] ?? 0),
                'encontros_concluidos' => ($encConcl[$tid] ?? 0),
                'sem_faltas' => ($semFaltasPorTid[$tid] ?? 0),
            ];
        }
    }


    $presenca_media = $total_registros_presenca > 0 ? round(($total_presencas / $total_registros_presenca) * 100) : 0;
} catch(Exception $e) {
    // Em caso de erro, usa valores padrão
    $total_crismandos = 0;
    $total_encontros_concluidos = 0;
    $total_encontros_programados = 0;
    $total_faltas = 0;
    $presenca_media = 0;
    $crismandos_sem_faltas = 0;
    $crismandos_alerta = 0;
    $encontros_sem_presenca = 0;
    $encontros_nao_concluidos = 0;
    $comparativo_turmas = [];
    $crismandos_com_faltas = [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema Catequistas</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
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
                <h1>Dashboard</h1>
                <p>Visão geral dos alunos da <?php echo htmlspecialchars($rotulo_contexto); ?></p>
                </div>
            </div>
            <div class="header-actions">
                <?php if ($pode_filtrar_contexto): ?>
                    <form method="GET" class="dashboard-context-filter">
                        <label for="contextoDashboard">Visualizar</label>
                        <select id="contextoDashboard" name="contexto" onchange="this.form.submit()">
                            <option value="crisma" <?php echo $contexto_dashboard === 'crisma' ? 'selected' : ''; ?>>Crisma</option>
                            <option value="catequese" <?php echo $contexto_dashboard === 'catequese' ? 'selected' : ''; ?>>Catequese</option>
                        </select>
                    </form>
                <?php else: ?>
                    <span class="dashboard-context-badge"><?php echo htmlspecialchars($rotulo_contexto); ?></span>
                <?php endif; ?>
            </div>
        </header>

        <!-- Métricas Principais -->
        <div class="metrics-section">
            <h2 class="section-title"><i class="fas fa-chart-pie"></i> Visão Geral</h2>
            <div class="metrics-grid metrics-primary">
                <a href="<?php echo htmlspecialchars($documentacao_contexto_url); ?>" class="metric-card metric-card-link">
                <div class="metric-icon blue">
                    <i class="fas fa-users"></i>
                </div>
                <div class="metric-info">
                    <span class="metric-label">Total de <?php echo htmlspecialchars($rotulo_alunos); ?></span>
                    <span class="metric-value" id="metricCrismandos"><?php echo $total_crismandos; ?></span>
                        <small class="metric-subtitle"><?php echo htmlspecialchars($rotulo_alunos); ?> ativos</small>
                </div>
                    <i class="fas fa-arrow-right metric-arrow"></i>
                </a>

                <div class="metric-card metric-card-clickable" id="encontrosConcluidosCard" title="Clique para ver encontros concluídos">
                <div class="metric-icon green">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="metric-info">
                    <span class="metric-label">Encontros Concluídos</span>
                    <span class="metric-value" id="metricEncontrosConcluidos"><?php echo $total_encontros_concluidos; ?></span>
                    <small class="metric-subtitle">de <span id="metricEncontrosProgramados"><?php echo $total_encontros_programados; ?></span> programados</small>
                </div>
                    <i class="fas fa-chevron-down metric-arrow"></i>
            </div>

                <div class="metric-card metric-card-clickable" id="faltasMetricCard" title="Clique para ver detalhes das faltas">
                <div class="metric-icon red">
                    <i class="fas fa-user-times"></i>
                </div>
                <div class="metric-info">
                    <span class="metric-label">Total de Faltas</span>
                    <span class="metric-value" id="metricFaltas"><?php echo $total_faltas; ?></span>
                    <small class="metric-subtitle">Clique para ver detalhes</small>
                </div>
                    <i class="fas fa-chevron-down metric-arrow"></i>
            </div>

            <div class="metric-card">
                <div class="metric-icon gold">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="metric-info">
                    <span class="metric-label">Presença Média</span>
                        <span class="metric-value" id="metricPresenca"><?php echo $presenca_media; ?><i class="fas fa-percent metric-percent-icon"></i></span>
                        <small class="metric-subtitle">Taxa de presença</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Métricas de Presença -->
        <div class="metrics-section">
            <h2 class="section-title"><i class="fas fa-clipboard-check"></i> Presenças e Faltas</h2>
            <div class="metrics-grid metrics-secondary">
                <a href="<?php echo htmlspecialchars($documentacao_contexto_url . '&filtro=sem_faltas'); ?>" class="metric-card metric-card-link" id="metricSemFaltasCard">
                    <div class="metric-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="metric-info">
                        <span class="metric-label">Sem Faltas</span>
                        <span class="metric-value" id="metricSemFaltas"><?php echo $crismandos_sem_faltas; ?></span>
                        <small class="metric-subtitle"><?php echo htmlspecialchars($rotulo_alunos); ?> sem faltas</small>
                    </div>
                    <i class="fas fa-arrow-right metric-arrow"></i>
                </a>

                <a href="<?php echo htmlspecialchars($documentacao_contexto_url . '&filtro=alerta'); ?>" class="metric-card metric-card-link" id="metricAlertaCard">
                    <div class="metric-icon orange">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="metric-info">
                        <span class="metric-label">Em Alerta</span>
                        <span class="metric-value" id="metricAlerta"><?php echo $crismandos_alerta; ?></span>
                        <small class="metric-subtitle">Mais de 3 faltas</small>
                    </div>
                    <i class="fas fa-arrow-right metric-arrow"></i>
                </a>

                <div class="metric-card metric-card-clickable" id="encontrosSemPresencaCard" title="Clique para ver encontros sem presença">
                    <div class="metric-icon purple">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <div class="metric-info">
                        <span class="metric-label">Sem Presença</span>
                        <span class="metric-value" id="metricEncontrosSemPresenca"><?php echo $encontros_sem_presenca; ?></span>
                        <small class="metric-subtitle">Encontros sem registro</small>
                    </div>
                    <i class="fas fa-chevron-down metric-arrow"></i>
                </div>

                <div class="metric-card metric-card-clickable" id="encontrosNaoConcluidosCard" title="Clique para ver encontros não concluídos">
                    <div class="metric-icon yellow">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="metric-info">
                        <span class="metric-label">Não Concluídos</span>
                        <span class="metric-value" id="metricEncontrosNaoConcluidos"><?php echo $encontros_nao_concluidos; ?></span>
                        <small class="metric-subtitle">Passados sem conclusão</small>
                    </div>
                    <i class="fas fa-chevron-down metric-arrow"></i>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <!-- Comparativo entre Turmas (só aparece quando filtro = todos) -->
            <div class="comparativo-section" id="comparativoSection">
                <div class="section-header">
                    <h3><i class="fas fa-chart-bar"></i> Comparativo entre Turmas</h3>
                </div>

                <div id="comparativoContent">
                    <?php if (empty($comparativo_turmas)): ?>
                        <div class="no-data-card">
                            <i class="fas fa-info-circle"></i>
                            <h4>Filtre por turma</h4>
                            <p>Selecione "Todos" no filtro para ver o comparativo entre turmas.</p>
                        </div>
                    <?php else: ?>
                        <div class="comparativo-grid">
                            <?php foreach ($comparativo_turmas as $comp): ?>
                                <div class="comparativo-card">
                                    <div class="comparativo-header">
                                        <h4><?php echo htmlspecialchars($comp['turma']); ?></h4>
                                        <span class="turma-badge turma-<?php echo strtolower(str_replace(' ', '-', $comp['turma'])); ?>">
                                            <?php echo htmlspecialchars($comp['turma']); ?>
                                        </span>
                                    </div>
                                    <div class="comparativo-metrics">
                                        <div class="comparativo-metric">
                                            <i class="fas fa-user-times"></i>
                                            <span class="comparativo-label">Faltas</span>
                                            <span class="comparativo-value"><?php echo $comp['faltas']; ?></span>
                                        </div>
                                        <div class="comparativo-metric">
                                            <i class="fas fa-calendar-check"></i>
                                            <span class="comparativo-label">Encontros Concluídos</span>
                                            <span class="comparativo-value"><?php echo $comp['encontros_concluidos']; ?></span>
                                    </div>
                                        <div class="comparativo-metric">
                                            <i class="fas fa-check-circle"></i>
                                            <span class="comparativo-label">Sem Faltas</span>
                                            <span class="comparativo-value"><?php echo $comp['sem_faltas']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <!-- Modal de Faltas -->
    <div class="modal-overlay" id="modalFaltas" style="display: none;">
        <div class="modal-container modal-large">
            <div class="modal-header">
                <h2><i class="fas fa-user-times"></i> Crismandos com Faltas</h2>
                <button class="modal-close" onclick="fecharModal('modalFaltas')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-filters" id="modalFaltasFilters">
                <div class="filter-group">
                    <label for="filtroTurmaFaltas">Filtrar por Turma:</label>
                    <select id="filtroTurmaFaltas" class="filter-select" onchange="filtrarModalFaltas()">
                        <option value="todos">Todos</option>
                        <option value="domingo_a">Domingo A</option>
                        <option value="domingo_b">Domingo B</option>
                        <option value="terca">Terça</option>
                    </select>
                </div>
            </div>
            <div class="modal-body" id="modalFaltasContent">
                <div class="modal-loading">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Carregando dados...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Encontros Concluídos -->
    <div class="modal-overlay" id="modalEncontrosConcluidos" style="display: none;">
        <div class="modal-container modal-large">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-check"></i> Encontros Concluídos</h2>
                <button class="modal-close" onclick="fecharModal('modalEncontrosConcluidos')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-filters" id="modalEncontrosFilters">
                <div class="filter-group">
                    <label for="filtroTurmaEncontros">Filtrar por Turma:</label>
                    <select id="filtroTurmaEncontros" class="filter-select" onchange="filtrarModalEncontros()">
                        <option value="todos">Todos</option>
                        <option value="domingo_a">Domingo A</option>
                        <option value="domingo_b">Domingo B</option>
                        <option value="terca">Terça</option>
                    </select>
                </div>
            </div>
            <div class="modal-body" id="modalEncontrosConcluidosContent">
                <div class="modal-loading">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Carregando dados...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Encontros sem Presença -->
    <div class="modal-overlay" id="modalEncontrosSemPresenca" style="display: none;">
        <div class="modal-container modal-large">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-times"></i> Encontros sem Presença</h2>
                <button class="modal-close" onclick="fecharModal('modalEncontrosSemPresenca')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-filters" id="modalEncontrosSemPresencaFilters">
                <div class="filter-group">
                    <label for="filtroTurmaEncontrosSemPresenca">Filtrar por Turma:</label>
                    <select id="filtroTurmaEncontrosSemPresenca" class="filter-select" onchange="filtrarModalEncontrosSemPresenca()">
                        <option value="todos">Todos</option>
                        <option value="domingo_a">Domingo A</option>
                        <option value="domingo_b">Domingo B</option>
                        <option value="terca">Terça</option>
                    </select>
                </div>
            </div>
            <div class="modal-body" id="modalEncontrosSemPresencaContent">
                <div class="modal-loading">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Carregando dados...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Encontros não Concluídos -->
    <div class="modal-overlay" id="modalEncontrosNaoConcluidos" style="display: none;">
        <div class="modal-container modal-large">
            <div class="modal-header">
                <h2><i class="fas fa-clock"></i> Encontros não Concluídos</h2>
                <button class="modal-close" onclick="fecharModal('modalEncontrosNaoConcluidos')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-filters" id="modalEncontrosNaoConcluidosFilters">
                <div class="filter-group">
                    <label for="filtroTurmaEncontrosNaoConcluidos">Filtrar por Turma:</label>
                    <select id="filtroTurmaEncontrosNaoConcluidos" class="filter-select" onchange="filtrarModalEncontrosNaoConcluidos()">
                        <option value="todos">Todos</option>
                        <option value="domingo_a">Domingo A</option>
                        <option value="domingo_b">Domingo B</option>
                        <option value="terca">Terça</option>
                    </select>
                </div>
            </div>
            <div class="modal-body" id="modalEncontrosNaoConcluidosContent">
                <div class="modal-loading">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Carregando dados...</p>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/dashboard.js"></script>
    <script>
        // Inicializa comparativo ao carregar a página
        // Aguarda o carregamento completo do dashboard.js
        window.addEventListener('load', function() {
            if (typeof atualizarComparativo === 'function') {
                const comparativoData = <?php echo json_encode($comparativo_turmas, JSON_UNESCAPED_UNICODE); ?>;
                atualizarComparativo(comparativoData, 'todos');
            }
        });
    </script>
</body>
</html>


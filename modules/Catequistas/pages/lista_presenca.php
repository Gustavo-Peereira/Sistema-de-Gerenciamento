<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit();
}
require_once '../config/database.php';
require_once '../config/database_helper.php';
require_once '../config/configuracoes_helper.php';
$database = new Database();
$conn = $database->getConnection();
ensureSistemaDinamico($conn);
$filtro_turma = $_GET['turma'] ?? '';
$area_usuario = getAreaUsuarioLogado();
$pode_filtrar_contexto = ($_SESSION['usuario_tipo'] ?? '') === 'admin';
$contexto_param = $_GET['contexto'] ?? 'crisma';
$filtro_contexto = $pode_filtrar_contexto && in_array($contexto_param, ['crisma', 'catequese'], true)
    ? $contexto_param
    : ($area_usuario === 'catequese' ? 'catequese' : 'crisma');
$filtro_contexto = normalizarContexto($filtro_contexto);
$rotulo_contexto = $filtro_contexto === 'catequese' ? 'Catequese' : 'Crisma';
$rotulo_alunos = $filtro_contexto === 'catequese' ? 'catequisandos' : 'crismandos';
$turmas_disponiveis = listarTurmasDinamicas($conn, $filtro_contexto);

// Verifica se deve mostrar o botão de importar
// Admin: sempre pode ver (a menos que ele mesmo tenha ocultado para si)
// Outros: só veem se o admin habilitou para eles
if ($_SESSION['usuario_tipo'] === 'admin') {
    $ocultar_config = deveOcultarImportar($conn, 'presenca', $_SESSION['usuario_id']);
    $ocultar_importar = $ocultar_config;
} else {
    // Para outros usuários, verifica se o admin habilitou a visualização
    $mostrar_importar = temPermissao($conn, $_SESSION['usuario_id'], 'mostrar_importar_csv_presenca', false);
    $ocultar_importar = !$mostrar_importar;
}
$encontros = [];
$encontros_por_ano = [];
try {
    if ($filtro_turma) {
        $meta_turma = ctqResolverTurmaFrontend($conn, $filtro_contexto, $filtro_turma);
        $turma_normalizada = normalizeTurma($meta_turma['turma_label'] ?? $filtro_turma);
        $turma_row_id = (int)$meta_turma['id'];
        $tabela_encontros = ctq_t('encontros');
        $fkOrigem = ctqFrontendKeyTurma($meta_turma);
        $stmt = $conn->prepare(
            "SELECT id AS id, data_encontro, tema_completo AS tema, concluido, tem_encontro, ativo
             FROM `{$tabela_encontros}` WHERE ativo = 1 AND turma_id = ? ORDER BY data_encontro ASC"
        );
        $stmt->execute([$turma_row_id]);
        $encontros_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($encontros_raw as $encontro) {
            $ano = date('Y', strtotime($encontro['data_encontro']));
            $encontros_por_ano[$ano][] = [
                'id' => $encontro['id'],
                'data_encontro' => $encontro['data_encontro'],
                'tema' => $encontro['tema'],
                'concluido' => $encontro['concluido'],
                'tem_encontro' => $encontro['tem_encontro'] ?? 1,
                'turma' => $turma_normalizada,
                'origem' => $fkOrigem,
            ];
        }
        ksort($encontros_por_ano);
    }
} catch(PDOException $e) {
    $encontros_por_ano = [];
    $erro = "Erro ao buscar encontros: " . $e->getMessage();
}
function formatarDataCurta($data) {
    if (!$data) return '';
    $date = new DateTime($data);
    return $date->format('d/m');
}
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Presença - Sistema Catequistas</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/lista_presenca.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    <main class="main-content">
        <?php if (!$filtro_turma): ?>
            <!-- TELA DE SELEÇÃO DE TURMA -->
            <header class="content-header">
                <div class="header-left">
                    <button class="btn-mobile-menu" id="btnMobileMenu" title="Abrir menu"><i class="fas fa-bars"></i></button>
                    <div>
                        <h1>Lista de Presença</h1>
                        <p>Selecione uma turma da <?php echo htmlspecialchars($rotulo_contexto); ?> para registrar presenças</p>
                    </div>
                </div>
                <div class="header-actions">
                    <?php if ($pode_filtrar_contexto): ?>
                    <form method="GET" class="dashboard-context-filter">
                        <label for="contextoPresenca">Visualizar</label>
                        <select id="contextoPresenca" name="contexto" onchange="this.form.submit()">
                            <option value="crisma" <?php echo $filtro_contexto === 'crisma' ? 'selected' : ''; ?>>Crisma</option>
                            <option value="catequese" <?php echo $filtro_contexto === 'catequese' ? 'selected' : ''; ?>>Catequese</option>
                        </select>
                    </form>
                    <?php else: ?>
                    <span class="dashboard-context-badge"><?php echo htmlspecialchars($rotulo_contexto); ?></span>
                    <?php endif; ?>
                </div>
            </header>
            <div class="turma-selection-section">
                <div class="turma-selection-header">
                    <h2><i class="fas fa-users"></i> Selecione a Turma</h2>
                    <p>Escolha a turma da <?php echo htmlspecialchars($rotulo_contexto); ?> para visualizar os encontros e registrar as presenças</p>
                </div>
                <div class="turma-cards">
                    <?php foreach ($turmas_disponiveis as $turma): ?>
                    <a href="lista_presenca.php?contexto=<?php echo urlencode($turma['contexto']); ?>&turma=<?php echo urlencode($turma['turma_label']); ?>" class="turma-card turma-domingo-a">
                        <div class="turma-card-icon">
                            <i class="fas fa-church"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($turma['turma_label']); ?></h3>
                        <p><?php echo htmlspecialchars(ucfirst($turma['contexto']) . ' - ' . $turma['dia_label']); ?></p>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <!-- TELA DE ENCONTROS DA TURMA SELECIONADA -->
            <header class="content-header">
                <div class="header-left">
                    <button class="btn-mobile-menu" id="btnMobileMenu" title="Abrir menu"><i class="fas fa-bars"></i></button>
                    <div>
                        <h1>Lista de Presença</h1>
                        <p>Gerencie as presenças dos <?php echo htmlspecialchars($rotulo_alunos); ?> nos encontros da <?php echo htmlspecialchars($rotulo_contexto); ?></p>
                    </div>
                </div>
                <div class="header-actions">
                    <?php if ($pode_filtrar_contexto): ?>
                    <span class="dashboard-context-badge"><?php echo htmlspecialchars($rotulo_contexto); ?></span>
                    <?php endif; ?>
                    <a href="lista_presenca.php?contexto=<?php echo urlencode($filtro_contexto); ?>" class="btn-change-turma" title="Voltar para seleção de turma">
                        <i class="fas fa-arrow-left"></i>
                        <span>Trocar Turma</span>
                    </a>
                    <button class="btn-imprimir-lista" onclick="abrirModalImprimirLista()" title="Imprimir lista de presença">
                        <i class="fas fa-print"></i>
                        <span>Imprimir Lista</span>
                    </button>
                    <?php if (!$ocultar_importar): ?>
                    <button class="btn-importar-csv" onclick="abrirModalImportarCSV()" title="Importar presenças via CSV">
                        <i class="fas fa-file-csv"></i>
                        <span>Importar CSV</span>
                    </button>
                    <?php endif; ?>
                </div>
            </header>
            <?php if (isset($erro)): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>
            <div class="encontros-section">
                <div class="section-header-encontros">
                    <div>
                        <h2><i class="fas fa-calendar-check"></i> Encontros - <?php echo htmlspecialchars($filtro_turma); ?></h2>
                        <p>Clique em um encontro para registrar as presenças</p>
                    </div>
                </div>
                
                <?php if (empty($encontros_por_ano)): ?>
                    <div class="empty-state-encontros">
                        <i class="fas fa-calendar-times"></i>
                        <h3>Nenhum encontro encontrado</h3>
                        <p>Não há encontros cadastrados para esta turma.</p>
                    </div>
                <?php else: ?>
                    <?php 
                    $hoje = date('Y-m-d');
                    foreach ($encontros_por_ano as $ano => $encontros_ano): 
                    ?>
                        <div class="ano-section">
                            <div class="ano-header">
                                <h3><i class="fas fa-calendar"></i> <?php echo $ano; ?></h3>
                                <span class="ano-count"><?php echo count($encontros_ano); ?> encontros</span>
                            </div>
                            <div class="encontros-grid">
                                <?php foreach ($encontros_ano as $encontro): 
                                    $data_encontro = $encontro['data_encontro'];
                                    $data_formatada = formatarDataCurta($data_encontro);
                                    $tema = $encontro['tema'] ?: '';
                                    $tem_encontro = $encontro['tem_encontro'] ?? 1;
                                    
                                    // Determina classes CSS baseadas na data e tem_encontro
                                    $classes = ['encontro-item'];
                                    if ($data_encontro == $hoje) {
                                        $classes[] = 'hoje';
                                    } elseif ($data_encontro < $hoje) {
                                        $classes[] = 'passado';
                                    }
                                    
                                    // Verifica se tem_encontro = 0 (sem encontro)
                                    if (!$tem_encontro) {
                                        $classes[] = 'sem-encontro';
                                    }
                                ?>
                                    <div class="<?php echo implode(' ', $classes); ?>" data-encontro-id="<?php echo $encontro['id']; ?>">
                                        <?php if ($data_encontro == $hoje): ?>
                                            <div class="badge-hoje">HOJE</div>
                                        <?php endif; ?>
                                        <div class="encontro-item-main" onclick="abrirModalPresenca(<?php echo $encontro['id']; ?>)">
                                            <div class="encontro-item-date">
                                                <span class="data-curta"><?php echo $data_formatada; ?></span>
                                            </div>
                                            <div class="encontro-item-content">
                                                <h4 class="encontro-item-tema"><?php echo htmlspecialchars($tema ?: 'Sem tema definido'); ?></h4>
                                            </div>
                                        </div>
                                        <button class="btn-toggle-concluido <?php echo $encontro['concluido'] ? 'concluido' : ''; ?>" 
                                                onclick="event.stopPropagation(); toggleConcluido(<?php echo $encontro['id']; ?>, '<?php echo htmlspecialchars($turma_normalizada); ?>', <?php echo $encontro['concluido'] ? 'true' : 'false'; ?>, this)"
                                                title="<?php echo $encontro['concluido'] ? 'Desmarcar como concluído' : 'Marcar como concluído'; ?>">
                                            <span class="toggle-icon">
                                                <?php if ($encontro['concluido']): ?>
                                                    <i class="fas fa-check"></i>
                                                <?php else: ?>
                                                    <i class="far fa-circle"></i>
                                                <?php endif; ?>
                                            </span>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Modal Importar CSV -->
    <?php if ($filtro_turma): ?>
    <div id="modalImportarCSV" class="modal-importar-csv">
        <div class="modal-importar-content">
            <div class="modal-importar-header">
                <h3><i class="fas fa-file-csv"></i> Importar Presenças</h3>
                <button class="btn-close-importar" onclick="fecharModalImportarCSV()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-importar-body">
                <div class="importar-info">
                    <p><strong>Turma:</strong> <?php echo htmlspecialchars($filtro_turma); ?></p>
                    <p class="importar-hint">
                        <i class="fas fa-info-circle"></i>
                        O arquivo CSV deve ter a estrutura:<br>
                        <code>nome_completo;data1;data2;data3...</code><br>
                        Exemplo: <code>Alice;TRUE;FALSE;TRUE</code>
                    </p>
                </div>
                <div class="importar-dropzone" id="dropzoneCSV">
                    <input type="file" id="inputCSV" accept=".csv" onchange="selecionarArquivoCSV(this)">
                    <div class="dropzone-content">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Arraste o arquivo CSV aqui</p>
                        <span>ou clique para selecionar</span>
                    </div>
                    <div class="dropzone-file" id="dropzoneFileInfo" style="display: none;">
                        <i class="fas fa-file-csv"></i>
                        <span id="nomeArquivoCSV"></span>
                        <button type="button" onclick="removerArquivoCSV()" class="btn-remover-arquivo">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="importar-progress" id="importarProgress" style="display: none;">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill"></div>
                    </div>
                    <p id="progressText">Processando...</p>
                </div>
                <div class="importar-resultado" id="importarResultado" style="display: none;">
                </div>
            </div>
            <div class="modal-importar-footer">
                <button class="btn-cancelar-importar" onclick="fecharModalImportarCSV()">
                    Cancelar
                </button>
                <button class="btn-confirmar-importar" id="btnConfirmarImportar" onclick="importarCSVPresencas()" disabled>
                    <i class="fas fa-upload"></i>
                    Importar
                </button>
            </div>
        </div>
    </div>
    <input type="hidden" id="turmaAtual" value="<?php echo htmlspecialchars($turma_normalizada); ?>">
    <input type="hidden" id="contextoAtual" value="<?php echo htmlspecialchars($filtro_contexto); ?>">
    
    <!-- Modal Imprimir Lista de Presença -->
    <div id="modalImprimirLista" class="modal-imprimir-lista">
        <div class="modal-imprimir-content">
            <div class="modal-imprimir-header">
                <h3><i class="fas fa-print"></i> Imprimir Lista de Presença</h3>
                <button class="btn-close-imprimir" onclick="fecharModalImprimirLista()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-imprimir-body">
                <div class="turma-badge-imprimir">
                    <i class="fas fa-users"></i>
                    <span>Turma: <?php echo htmlspecialchars($filtro_turma); ?></span>
                </div>
                
                <div class="form-group-imprimir">
                    <label><i class="fas fa-calendar-alt"></i> Digite a Data do Encontro</label>
                    
                    <div class="input-data-wrapper">
                        <i class="fas fa-calendar-day input-icon"></i>
                        <input type="date" 
                               id="inputDataEncontro" 
                               class="input-data-encontro"
                               onchange="buscarEncontroPorData()">
                    </div>
                    
                    <input type="hidden" id="selectEncontroImprimir" value="">
                </div>
                
                <!-- Resultado da busca -->
                <div class="resultado-busca" id="resultadoBusca" style="display: none;">
                    <div class="resultado-encontrado" id="resultadoEncontrado" style="display: none;">
                        <div class="resultado-icon sucesso">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="resultado-info">
                            <span class="resultado-label">Encontro encontrado:</span>
                            <span class="resultado-tema" id="resultadoTema"></span>
                        </div>
                    </div>
                    
                    <div class="resultado-nao-encontrado" id="resultadoNaoEncontrado" style="display: none;">
                        <div class="resultado-icon erro">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <div class="resultado-info">
                            <span class="resultado-label">Nenhum encontro nesta data</span>
                            <span class="resultado-hint">Verifique a data e tente novamente</span>
                        </div>
                    </div>
                    
                    <div class="resultado-carregando" id="resultadoCarregando" style="display: none;">
                        <div class="resultado-icon carregando">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <div class="resultado-info">
                            <span class="resultado-label">Buscando encontro...</span>
                        </div>
                    </div>
                </div>
                
                <div class="preview-card" id="previewInfoImprimir" style="display: none;">
                    <div class="preview-card-header">
                        <i class="fas fa-file-alt"></i>
                        <span>Resumo da Lista</span>
                    </div>
                    <div class="preview-card-body">
                        <div class="preview-row">
                            <span class="preview-icon"><i class="fas fa-book"></i></span>
                            <div class="preview-text">
                                <span class="preview-label">Tema</span>
                                <span class="preview-value" id="previewEncontro"></span>
                            </div>
                        </div>
                        <div class="preview-row">
                            <span class="preview-icon"><i class="fas fa-calendar"></i></span>
                            <div class="preview-text">
                                <span class="preview-label">Data</span>
                                <span class="preview-value" id="previewData"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-imprimir-footer">
                <button class="btn-cancelar-imprimir" onclick="fecharModalImprimirLista()">
                    <i class="fas fa-times"></i>
                    Cancelar
                </button>
                <button class="btn-gerar-pdf" id="btnGerarPDF" onclick="gerarPDFListaPresenca()" disabled>
                    <i class="fas fa-file-pdf"></i>
                    Gerar PDF
                </button>
            </div>
        </div>
    </div>
    <input type="hidden" id="turmaImprimirAtual" value="<?php echo htmlspecialchars($turma_normalizada); ?>">
    <input type="hidden" id="contextoImprimirAtual" value="<?php echo htmlspecialchars($filtro_contexto); ?>">
    <?php endif; ?>

    <script src="../assets/js/dashboard.js"></script>
    <script src="../assets/js/lista_presenca.js"></script>
</body>
</html>

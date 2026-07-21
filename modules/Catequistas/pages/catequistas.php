<?php
/**
 * Catequistas - Sistema de Catequistas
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

// Busca catequistas
try {
    $tCatequistas = ctq_t('catequistas');
    $stmt = $conn->query("SELECT * FROM `{$tCatequistas}` WHERE ativo = 1 ORDER BY nome ASC");
    $catequistas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $catequistas = [];
    $erro = "Erro ao buscar catequistas: " . $e->getMessage();
}

// Função para formatar telefone
function formatarTelefone($telefone) {
    if (empty($telefone)) return 'Não informado';
    return $telefone;
}

// Função para formatar email
function formatarEmail($email) {
    if (empty($email)) return 'Não informado';
    return $email;
}

// Função para formatar especialidade
function formatarEspecialidade($especialidade) {
    if (empty($especialidade)) return 'Não informada';
    return $especialidade;
}

// Função para formatar observações
function formatarObservacoes($observacoes) {
    if (empty($observacoes)) return 'Nenhuma observação';
    return $observacoes;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catequistas - Sistema Catequistas</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/catequistas.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="content-header">
            <div>
                <h1>Catequistas</h1>
                <p>Gerencie os catequistas e suas informações</p>
            </div>
            <div class="header-actions">
                <button class="btn-primary" onclick="abrirModalAdicionar()">
                    <i class="fas fa-plus"></i> Adicionar Catequista
                </button>
            </div>
        </header>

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
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Total de Catequistas</span>
                    <span class="stat-value"><?php echo count($catequistas); ?></span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Encontros Atribuídos</span>
                    <span class="stat-value"><?php echo array_sum(array_column($catequistas, 'quantidade_encontros')); ?></span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Especialidades</span>
                    <span class="stat-value"><?php echo count(array_unique(array_filter(array_column($catequistas, 'especialidade')))); ?></span>
                </div>
            </div>
        </div>

        <!-- Lista de Catequistas -->
        <div class="catequistas-container">
            <?php foreach ($catequistas as $catequista): ?>
                <div class="catequista-card" onclick="visualizarCatequista(<?php echo $catequista['id']; ?>)">
                    <div class="catequista-avatar" style="background-color: <?php echo $catequista['cor']; ?>;">
                        <?php echo strtoupper(substr($catequista['nome'], 0, 2)); ?>
                    </div>
                    
                    <div class="catequista-info">
                        <h3><?php echo htmlspecialchars($catequista['nome']); ?></h3>
                        <p class="catequista-especialidade"><?php echo formatarEspecialidade($catequista['especialidade']); ?></p>
                        <div class="catequista-stats">
                            <span class="stat-item">
                                <i class="fas fa-calendar"></i>
                                <?php echo $catequista['quantidade_encontros']; ?> encontros
                            </span>
                            <span class="stat-item">
                                <i class="fas fa-envelope"></i>
                                <?php echo formatarEmail($catequista['email']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="catequista-actions">
                        <button class="btn-icon" onclick="editarCatequista(<?php echo $catequista['id']; ?>)" title="Editar">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-icon btn-danger" onclick="excluirCatequista(<?php echo $catequista['id']; ?>)" title="Excluir">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Modal para Visualizar Catequista -->
    <div id="modalVisualizar" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Visualizar Catequista</h2>
                <button class="btn-close" onclick="fecharModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="modal-body">
                <div class="catequista-detalhes">
                    <div class="catequista-header">
                        <div class="catequista-avatar-grande" id="avatarGrande">
                            <!-- Avatar será preenchido via JavaScript -->
                        </div>
                        <div class="catequista-info-principal">
                            <h3 id="nomeCatequista">Nome do Catequista</h3>
                            <p id="especialidadeCatequista">Especialidade</p>
                        </div>
                    </div>
                    
                    <div class="catequista-dados">
                        <div class="dado-item">
                            <label>Email:</label>
                            <span id="emailCatequista">email@exemplo.com</span>
                        </div>
                        <div class="dado-item">
                            <label>Telefone:</label>
                            <span id="telefoneCatequista">(11) 99999-9999</span>
                        </div>
                        <div class="dado-item">
                            <label>Cor:</label>
                            <span id="corCatequista" class="cor-display">#f7e6b4</span>
                        </div>
                        <div class="dado-item">
                            <label>Quantidade de Encontros:</label>
                            <span id="quantidadeEncontros">0</span>
                        </div>
                        <div class="dado-item">
                            <label>Observações:</label>
                            <p id="observacoesCatequista">Nenhuma observação</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="fecharModal()">Fechar</button>
                <button type="button" class="btn-primary" onclick="editarCatequista()">
                    <i class="fas fa-edit"></i> Editar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal para Adicionar/Editar Catequista -->
    <div id="modalCatequista" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalCatequistaTitle">Adicionar Catequista</h2>
                <button class="btn-close" onclick="fecharModalCatequista()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="formCatequista" class="modal-body">
                <input type="hidden" id="catequista_id" name="id">
                
                <div class="form-section">
                    <h3>Informações Básicas</h3>
                    <div class="form-group">
                        <label for="nome">Nome Completo *</label>
                        <input type="text" id="nome" name="nome" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="telefone">Telefone</label>
                        <input type="text" id="telefone" name="telefone" placeholder="(11) 99999-9999">
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Especialização</h3>
                    <div class="form-group">
                        <label for="especialidade">Especialidade</label>
                        <input type="text" id="especialidade" name="especialidade" placeholder="Ex: Teologia, Jovens, Música">
                    </div>
                    
                    <div class="form-group">
                        <label for="cor">Cor</label>
                        <div class="cor-picker-container">
                            <input type="color" id="cor" name="cor" value="#f7e6b4">
                            <span class="cor-preview" id="corPreview">#f7e6b4</span>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Observações</h3>
                    <div class="form-group">
                        <label for="observacoes">Observações</label>
                        <textarea id="observacoes" name="observacoes" rows="4" placeholder="Observações adicionais sobre o catequista..."></textarea>
                    </div>
                </div>
            </form>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="fecharModalCatequista()">Cancelar</button>
                <button type="button" class="btn-primary" onclick="salvarCatequista()">
                    <i class="fas fa-save"></i> Salvar
                </button>
            </div>
        </div>
    </div>

    <script src="../assets/js/dashboard.js"></script>
    <script src="../assets/js/catequistas.js"></script>
</body>
</html>

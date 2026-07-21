<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/database.php';
require_once '../config/configuracoes_helper.php';
require_once '../config/database_helper.php';

$database = new Database();
$conn = $database->getConnection();
ensureSistemaDinamico($conn);

// Admin sempre tem acesso
// Outros usuários precisam ter permissão acesso_configuracoes = 1
if ($_SESSION['usuario_tipo'] !== 'admin') {
    if (!ctqUsuarioTemAcessoConfiguracoes($conn, (int)$_SESSION['usuario_id'])) {
        header("Location: dashboard.php");
        exit();
    }
}

// Busca configurações do próprio usuário logado
$ocultar_doc = false;
$ocultar_presenca = false;

if ($_SESSION['usuario_tipo'] === 'admin') {
    try {
        $stmt = $conn->prepare("
            SELECT ocultar_importar_documentacao, ocultar_importar_presenca 
            FROM `ctq_permissoes_usuarios` 
            WHERE usuario_id = ?
        ");
        $stmt->execute([$_SESSION['usuario_id']]);
        $permissoes = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($permissoes) {
            $ocultar_doc = $permissoes['ocultar_importar_documentacao'] == 1;
            $ocultar_presenca = $permissoes['ocultar_importar_presenca'] == 1;
        }
    } catch (PDOException $e) {
        // Campos podem não existir ainda
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações - Sistema Catequistas</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/configuracoes.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <main class="main-content">
        <header class="content-header">
            <div class="header-left">
                <button class="btn-mobile-menu" id="btnMobileMenu" title="Abrir menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h1><i class="fas fa-cog"></i> Configurações do Sistema</h1>
                    <p>Gerencie as configurações e preferências do sistema</p>
                </div>
            </div>
            <div class="header-actions">
                <span id="statusSalvamento" class="status-salvamento" style="display: none;">
                    <i class="fas fa-check-circle"></i> Salvo
                </span>
            </div>
        </header>
        
        <div class="config-container">
            <div class="config-form">
                <!-- Seção de Importação - Apenas para Admin -->
                <?php if ($_SESSION['usuario_tipo'] === 'admin'): ?>
                <div class="config-section">
                    <div class="config-section-header">
                        <i class="fas fa-file-import"></i>
                        <div>
                            <h2>Botões de Importação CSV</h2>
                            <p>Controle a visibilidade dos botões de importação em diferentes páginas</p>
                        </div>
                    </div>
                    
                    <div class="config-options">
                        <div class="config-option">
                            <div class="config-option-info">
                                <label for="ocultar_importar_documentacao">
                                    <i class="fas fa-file-alt"></i>
                                    Página de Documentação
                                </label>
                                <span class="config-option-desc">Ocultar o botão "Importar CSV" na página de Documentação de Crismandos</span>
                            </div>
                            <div class="config-toggle">
                                <input type="checkbox" 
                                       id="ocultar_importar_documentacao" 
                                       name="ocultar_importar_documentacao" 
                                       <?php echo $ocultar_doc ? 'checked' : ''; ?>>
                                <label for="ocultar_importar_documentacao" class="toggle-switch">
                                    <span class="toggle-slider"></span>
                                </label>
                                <span class="toggle-label"><?php echo $ocultar_doc ? 'Oculto' : 'Visível'; ?></span>
                            </div>
                        </div>
                        
                        <div class="config-option">
                            <div class="config-option-info">
                                <label for="ocultar_importar_presenca">
                                    <i class="fas fa-clipboard-check"></i>
                                    Página de Lista de Presença
                                </label>
                                <span class="config-option-desc">Ocultar o botão "Importar CSV" na página de Lista de Presença</span>
                            </div>
                            <div class="config-toggle">
                                <input type="checkbox" 
                                       id="ocultar_importar_presenca" 
                                       name="ocultar_importar_presenca" 
                                       <?php echo $ocultar_presenca ? 'checked' : ''; ?>>
                                <label for="ocultar_importar_presenca" class="toggle-switch">
                                    <span class="toggle-slider"></span>
                                </label>
                                <span class="toggle-label"><?php echo $ocultar_presenca ? 'Oculto' : 'Visível'; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Seção de Gerenciamento de Usuários -->
            <div class="config-section usuarios-section">
                <div class="config-section-header">
                    <i class="fas fa-users"></i>
                    <div>
                        <h2>Gerenciamento de Usuários</h2>
                        <p>Controle os usuários do sistema e suas permissões de acesso</p>
                    </div>
                    <button class="btn-novo-usuario" onclick="abrirModalUsuario()">
                        <i class="fas fa-plus"></i>
                        Novo Usuário
                    </button>
                </div>
                
                <div class="usuarios-list" id="usuariosList">
                    <div class="loading-usuarios">
                        <i class="fas fa-spinner fa-spin"></i>
                        <span>Carregando usuários...</span>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Modal Criar/Editar Usuário -->
    <div id="modalUsuario" class="modal-usuario">
        <div class="modal-usuario-content">
            <div class="modal-usuario-header">
                <h3><i class="fas fa-user"></i> <span id="modalUsuarioTitulo">Novo Usuário</span></h3>
                <button class="btn-close-modal-usuario" onclick="fecharModalUsuario()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-usuario-body">
                <form id="formUsuario">
                    <input type="hidden" id="usuario_id" name="usuario_id">
                    
                    <div class="form-group">
                        <label for="usuario">Usuário *</label>
                        <input type="text" id="usuario" name="usuario" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="senha">Senha <span id="senhaObrigatoria">*</span></label>
                        <input type="password" id="senha" name="senha" minlength="6">
                        <small>Deixe em branco para manter a senha atual (ao editar)</small>
                    </div>
                    
                    <div class="form-group membro-link-group">
                        <label for="busca_membro">Membro (módulo Membros) *</label>
                        <input type="hidden" id="membro_id" name="membro_id" value="">
                        <div class="membro-search-shell">
                            <input type="search"
                                   id="busca_membro"
                                   class="busca-membro-input"
                                   autocomplete="off"
                                   placeholder="Digite nome, apelido ou CPF (mín. 2 caracteres)"
                                   aria-describedby="busca_membro_help"
                                   aria-autocomplete="list"
                                   aria-controls="lista_sugestoes_membro">
                            <div id="lista_sugestoes_membro" class="membro-sugestoes" role="listbox" aria-label="Sugestões de membros" hidden></div>
                        </div>
                        <small id="busca_membro_help" class="form-hint">O mesmo fluxo do módulo Café: o usuário deve corresponder a alguém em <strong>membros_membros</strong> (nome, CPF, sexo e celular válidos no cadastro de Membros).</small>
                        <div id="membro_resumo" class="membro-resumo" style="display: none;"></div>
                    </div>

                    <div class="form-group">
                        <label for="nome_completo">Nome completo (Membros) *</label>
                        <input type="text" id="nome_completo" name="nome_completo" required readonly class="input-readonly-sync">
                        <small class="form-hint">Preenchido ao escolher o membro na lista.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="tipo_usuario">Tipo de Usuário *</label>
                        <select id="tipo_usuario" name="tipo_usuario" required>
                            <option value="coordenador">Coordenador</option>
                            <option value="catequista">Catequista</option>
                        </select>
                        <p id="avisoUltimoAdmin" class="form-hint" style="display:none;"></p>
                    </div>

                    <div class="form-group">
                        <label for="area_acesso">Área de Acesso *</label>
                        <select id="area_acesso" name="area_acesso" required>
                            <option value="crisma">Crisma</option>
                            <option value="catequese">Catequese</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="ativo" name="ativo" checked>
                            Usuário Ativo
                        </label>
                    </div>
                    
                    <div class="permissoes-section" id="permissoesSection">
                        <h4><i class="fas fa-key"></i> Permissões de Acesso</h4>
                        
                        <div class="permissoes-group">
                            <h5>Acesso às Páginas</h5>
                            <div class="permissoes-grid">
                                <label><input type="checkbox" name="permissoes[acesso_dashboard]" checked> Dashboard</label>
                                <label><input type="checkbox" name="permissoes[acesso_lista_presenca]" checked> Lista de Presença</label>
                                <label><input type="checkbox" name="permissoes[acesso_encontros]" checked> Encontros e Temas</label>
                                <label><input type="checkbox" name="permissoes[acesso_documentacao]" checked> Documentação</label>
                                <label><input type="checkbox" name="permissoes[acesso_configuracoes]"> Configurações</label>
                            </div>
                        </div>
                        
                        <div class="permissoes-group" id="grupoImportacaoCSV" style="display: none;">
                            <h5>Importação CSV</h5>
                            <div class="permissoes-grid">
                                <label><input type="checkbox" name="permissoes[mostrar_importar_csv_documentacao]"> Mostrar botão Importar CSV (Documentação)</label>
                                <label><input type="checkbox" name="permissoes[mostrar_importar_csv_presenca]"> Mostrar botão Importar CSV (Presença)</label>
                            </div>
                        </div>
                        
                        <div class="permissoes-group">
                            <h5>Funcionalidades</h5>
                            <div class="permissoes-grid">
                                <label><input type="checkbox" name="permissoes[criar_crismando]" checked> Criar Crismando</label>
                                <label><input type="checkbox" name="permissoes[editar_crismando]" checked> Editar Crismando</label>
                                <label><input type="checkbox" name="permissoes[excluir_crismando]"> Excluir Crismando</label>
                                <label><input type="checkbox" name="permissoes[criar_encontro]" checked> Criar Encontro</label>
                                <label><input type="checkbox" name="permissoes[editar_encontro]" checked> Editar Encontro</label>
                                <label><input type="checkbox" name="permissoes[excluir_encontro]"> Excluir Encontro</label>
                                <label><input type="checkbox" name="permissoes[marcar_presenca]" checked> Marcar Presença</label>
                                <label><input type="checkbox" name="permissoes[concluir_encontro]" checked> Concluir Encontro</label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-usuario-footer">
                <button class="btn-cancelar-usuario" onclick="fecharModalUsuario()">Cancelar</button>
                <button class="btn-salvar-usuario" onclick="salvarUsuario()">
                    <i class="fas fa-save"></i>
                    Salvar
                </button>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/dashboard.js"></script>
    <script>
        // Define ID e tipo do usuário logado para o JavaScript
        window.usuarioLogadoId = <?php echo (int) $_SESSION['usuario_id']; ?>;
        window.usuarioLogadoTipo = <?php echo json_encode((string) ($_SESSION['usuario_tipo'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        window.areaAcessoLogado = <?php echo json_encode((string) ($_SESSION['area_acesso'] ?? 'crisma'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
    </script>
    <script src="../assets/js/configuracoes.js"></script>
    <script>
        // Função para mostrar status de salvamento
        function mostrarStatusSalvamento(sucesso, mensagem) {
            const status = document.getElementById('statusSalvamento');
            if (sucesso) {
                status.innerHTML = '<i class="fas fa-check-circle"></i> Salvo';
                status.className = 'status-salvamento sucesso';
            } else {
                status.innerHTML = '<i class="fas fa-times-circle"></i> ' + mensagem;
                status.className = 'status-salvamento erro';
            }
            status.style.display = 'flex';
            
            // Oculta após 2 segundos
            setTimeout(() => {
                status.style.display = 'none';
            }, 2000);
        }
        
        // Salva configuração automaticamente ao alterar toggle
        document.querySelectorAll('.config-toggle input[type="checkbox"]').forEach(checkbox => {
            checkbox.addEventListener('change', async function() {
                const label = this.closest('.config-toggle').querySelector('.toggle-label');
                label.textContent = this.checked ? 'Oculto' : 'Visível';
                
                // Salva automaticamente via AJAX
                const chave = this.name;
                const valor = this.checked;
                
                try {
                    const response = await fetch('../controllers/salvar_configuracao.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ chave, valor })
                    });
                    
                    const result = await response.json();
                    mostrarStatusSalvamento(result.success, result.message);
                } catch (error) {
                    mostrarStatusSalvamento(false, 'Erro ao salvar');
                }
            });
        });
    </script>
    
    <!-- Modal de Confirmação de Exclusão -->
    <div id="modalConfirmarExclusao" class="modal-confirmacao">
        <div class="modal-confirmacao-content">
            <div class="modal-confirmacao-header">
                <div class="confirmacao-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3>Confirmar Exclusão</h3>
            </div>
            <div class="modal-confirmacao-body">
                <p class="confirmacao-mensagem">Esta ação excluirá permanentemente o usuário do sistema.</p>
                <p class="confirmacao-aviso"><strong>Esta ação não pode ser desfeita!</strong></p>
                <p class="confirmacao-pergunta">Tem certeza que deseja continuar?</p>
            </div>
            <div class="modal-confirmacao-footer">
                <button class="btn-cancelar-exclusao" onclick="fecharModalConfirmacao()">
                    Cancelar
                </button>
                <button class="btn-confirmar-exclusao" onclick="confirmarExclusaoUsuario()">
                    <i class="fas fa-trash"></i>
                    Excluir Permanentemente
                </button>
            </div>
        </div>
    </div>
</body>
</html>


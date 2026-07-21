/**
 * Lista de Presença JavaScript - Novo Design com Modal
 */

document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu é gerenciado pelo dashboard.js que é carregado antes
    // Não precisa duplicar o código aqui

    // Event listener para cards de encontros (todos são clicáveis)
    const encontroCards = document.querySelectorAll('.encontro-card[data-encontro-id]');
    encontroCards.forEach(card => {
        card.addEventListener('click', function() {
            const encontroId = this.dataset.encontroId;
            if (encontroId) {
                abrirModalPresenca(encontroId);
            }
        });
    });
    
    // Se houver encontro_id na URL (carregamento inicial), abre o modal
    const urlParams = new URLSearchParams(window.location.search);
    const encontroId = urlParams.get('encontro_id');
    if (encontroId) {
        abrirModalPresenca(encontroId);
    }
});

/**
 * Abre modal de presença para um encontro via AJAX
 */
function abrirModalPresenca(encontroId) {
    // Pega a turma da URL
    const url = new URL(window.location.href);
    const turma = url.searchParams.get('turma');
    const contexto = url.searchParams.get('contexto') || document.getElementById('contextoAtual')?.value || 'crisma';
    
    if (!turma) {
        mostrarMensagemModal('Turma não encontrada na URL', 'error');
        return;
    }
    
    // Obtém ou cria modal
    let modal = document.getElementById('modalPresenca');
    if (!modal) {
        criarEstruturaModal();
        modal = document.getElementById('modalPresenca');
    }
    
    // Bloqueia scroll do body
    document.body.style.overflow = 'hidden';
    
    // Mostra modal IMEDIATAMENTE (sem delay)
    modal.classList.add('active');
    
    const modalContent = modal.querySelector('.modal-presenca-content');
    if (modalContent) {
        modalContent.innerHTML = '<div style="padding: 50px; text-align: center;"><i class="fas fa-spinner fa-spin fa-3x" style="color: var(--primary-color);"></i><p style="margin-top: 20px; color: var(--text-light);">Carregando...</p></div>';
    }
    
    // Busca dados via AJAX (não bloqueia a exibição do modal)
    fetch(`../controllers/buscar_dados_modal_presenca.php?encontro_id=${encontroId}&turma=${encodeURIComponent(turma)}&contexto=${encodeURIComponent(contexto)}`)
        .then(async response => {
            // Verifica o content-type da resposta
            const contentType = response.headers.get('content-type');
            
            if (!contentType || !contentType.includes('application/json')) {
                // Se não for JSON, tenta ler o texto para ver o erro
                const text = await response.text();
                console.error('Resposta não é JSON:', text.substring(0, 500));
                throw new Error('Resposta do servidor não é JSON válido. Verifique o console para detalhes.');
            }
            
            if (!response.ok) {
                throw new Error(`Erro HTTP: ${response.status}`);
            }
            
            return response.json();
        })
        .then(data => {
            if (data && data.success) {
                renderizarModalPresenca(data.encontro, data.crismandos, data.estatisticas, turma);
            } else {
                mostrarMensagemModal(data?.message || 'Erro ao carregar dados', 'error');
                setTimeout(() => fecharModalPresenca(), 2000);
            }
        })
        .catch(error => {
            console.error('Erro ao buscar dados do modal:', error);
            console.error('Detalhes:', error.message);
            mostrarMensagemModal('Erro ao carregar modal. Verifique o console para detalhes.', 'error');
            setTimeout(() => fecharModalPresenca(), 2000);
        });
}

/**
 * Função auxiliar global para escapar HTML
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Renderiza o modal com os dados carregados
 */
function renderizarModalPresenca(encontro, crismandos, estatisticas, turma) {
    const modalContent = document.querySelector('.modal-presenca-content');
    if (!modalContent) return;
    
    // Formata data
    const dataObj = new Date(encontro.data_encontro + 'T00:00:00');
    const dia = String(dataObj.getDate()).padStart(2, '0');
    const mes = String(dataObj.getMonth() + 1).padStart(2, '0');
    const ano = dataObj.getFullYear();
    const dataFormatada = `${dia}/${mes}/${ano}`;
    
    // Monta HTML do modal
    let html = `
        <div class="modal-presenca-header">
            <div class="modal-header-info">
                <h2>
                    <i class="fas fa-clipboard-check"></i>
                    ${escapeHtml(encontro.tema || 'Encontro')}
                </h2>
                <p>${dataFormatada} - ${escapeHtml(turma)}</p>
            </div>
            <div class="modal-header-actions">
                <button class="btn-save-modal" onclick="confirmarSalvarPresencas()" title="Salvar presenças">
                    <i class="fas fa-save"></i>
                    <span class="btn-save-text">Salvar</span>
                </button>
                <button class="btn-concluir-modal ${(encontro.concluido == 1 || encontro.concluido === true) ? 'concluido' : ''}" 
                        onclick="marcarEncontroConcluido(${encontro.id || encontro.encontro_id}, ${(encontro.concluido == 1 || encontro.concluido === true) ? 'true' : 'false'})" 
                        title="${(encontro.concluido == 1 || encontro.concluido === true) ? 'Desmarcar como concluído' : 'Marcar como concluído'}"
                        data-encontro-id="${encontro.id || encontro.encontro_id}"
                        data-turma="${escapeHtml(turma)}">
                    <i class="fas fa-${(encontro.concluido == 1 || encontro.concluido === true) ? 'check-circle' : 'circle'}"></i>
                    <span class="btn-concluir-text">${(encontro.concluido == 1 || encontro.concluido === true) ? 'Concluído' : 'Concluir'}</span>
                </button>
                <button class="btn-close-modal" onclick="fecharModalPresenca()" title="Fechar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Estatísticas no Header do Modal -->
        <div class="modal-stats-container">
            <button class="btn-toggle-stats ${window.innerWidth <= 768 ? 'collapsed' : ''}" id="btnToggleStats" onclick="toggleStatsModal()" title="Mostrar/Ocultar estatísticas">
                <i class="fas fa-chart-bar"></i>
                <span class="btn-toggle-stats-text">Estatísticas</span>
                <i class="fas fa-chevron-down stats-chevron" style="${window.innerWidth <= 768 ? 'transform: rotate(180deg);' : ''}"></i>
            </button>
            <div class="modal-presenca-stats ${window.innerWidth <= 768 ? 'stats-hidden' : ''}" id="modalPresencaStats">
            <div class="stat-modal">
                <span class="stat-label-modal">Total</span>
                <span class="stat-value-modal" id="total-crismandos-modal">${estatisticas.total}</span>
            </div>
            <div class="stat-modal stat-presentes">
                <span class="stat-label-modal">Presentes</span>
                <span class="stat-value-modal" id="total-presentes-modal">${estatisticas.presentes}</span>
            </div>
            <div class="stat-modal stat-ausentes">
                <span class="stat-label-modal">Ausentes</span>
                <span class="stat-value-modal" id="total-ausentes-modal">${estatisticas.ausentes}</span>
            </div>
            <div class="stat-modal stat-justificadas">
                <span class="stat-label-modal">Faltas Justificadas</span>
                <span class="stat-value-modal" id="total-justificadas-modal">${estatisticas.faltas_justificadas || 0}</span>
                </div>
            </div>
        </div>

        <!-- Campo de Busca e Filtros -->
        <div class="modal-busca-container" id="container-filtros-modal">
            <button class="btn-toggle-filtros ${window.innerWidth <= 768 ? 'collapsed' : ''}" id="btn-toggle-filtros" onclick="toggleFiltrosModal()" title="Ocultar/Mostrar filtros">
                <span>Filtros</span>
                <i class="fas fa-chevron-${window.innerWidth <= 768 ? 'down' : 'up'}"></i>
            </button>
            
            <div class="filtros-wrapper ${window.innerWidth <= 768 ? 'collapsed' : ''}" id="filtros-wrapper">
                <div class="modal-busca-wrapper">
                    <i class="fas fa-search modal-busca-icon"></i>
                    <input type="text" 
                           id="busca-crismando-modal" 
                           class="modal-busca-input" 
                           placeholder="Buscar crismando por nome..."
                           autocomplete="off">
                    <button class="modal-busca-clear" id="limpar-busca-modal" style="display: none;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <!-- Filtros de Presença -->
                <div class="modal-filtros-container">
                    <button class="modal-filtro-btn active" data-filtro="todos" id="filtro-todos">
                        <i class="fas fa-users"></i>
                        Todos
                    </button>
                    <button class="modal-filtro-btn" data-filtro="presentes" id="filtro-presentes">
                        <i class="fas fa-check-circle"></i>
                        Presentes
                    </button>
                    <button class="modal-filtro-btn" data-filtro="ausentes" id="filtro-ausentes">
                        <i class="fas fa-times-circle"></i>
                        Ausentes
                    </button>
                    <button class="modal-filtro-btn" data-filtro="justificadas" id="filtro-justificadas">
                        <i class="fas fa-file-alt"></i>
                        Faltas Justificadas
                    </button>
                </div>
            </div>
        </div>

        <!-- Lista de Crismandos no Modal -->
        <div class="modal-presenca-body">
            <div class="crismandos-list-modal" id="lista-crismandos-modal">
    `;
    
    // Adiciona cada crismando
    crismandos.forEach(crismando => {
        // Compara explicitamente com 1 (presente pode ser 0, 1, "0", "1" ou null)
        const isPresente = crismando.presente == 1 || crismando.presente === 1 || crismando.presente === '1';
        const checked = isPresente ? 'checked' : '';
        const statusClass = isPresente ? 'presente' : 'ausente';
        const statusIcon = isPresente ? 'fa-check-circle' : 'fa-times-circle';
        const statusText = isPresente ? 'Presente' : 'Ausente';
        const temJustificativa = !isPresente && crismando.justificativa && crismando.justificativa.trim().length > 0;
        const justificativaTexto = temJustificativa ? escapeHtml(crismando.justificativa) : '';
        
        html += `
            <div class="crismando-item-modal" data-justificativa-texto="${(crismando.justificativa || '').replace(/"/g, '&quot;')}">
                <label class="checkbox-container-modal">
                    <input type="checkbox" 
                           class="presenca-check-modal"
                           data-crismando-id="${crismando.id}"
                           data-encontro-id="${encontro.id}"
                           ${checked}>
                    <span class="checkmark-modal"></span>
                </label>
                <div class="crismando-info-modal">
                    <span class="nome-modal">${escapeHtml(crismando.nome_completo)}</span>
                    ${temJustificativa ? `<span class="justificativa-preview" title="${justificativaTexto}"><i class="fas fa-info-circle"></i> Justificada</span>` : ''}
                    <div class="justificativa-completa" style="display: none;">
                        <p class="justificativa-texto">${escapeHtml(crismando.justificativa || '')}</p>
                    </div>
                </div>
                <div class="status-badge-modal ${statusClass}">
                    <i class="fas ${statusIcon}"></i>
                    ${statusText}
                </div>
                ${!isPresente ? `
                <button class="btn-justificativa-modal" 
                        data-crismando-id="${crismando.id}" 
                        data-encontro-id="${encontro.id}"
                        data-justificativa="${(crismando.justificativa || '').replace(/"/g, '&quot;')}"
                        title="${temJustificativa ? 'Editar justificativa' : 'Adicionar justificativa'}">
                    <i class="fas ${temJustificativa ? 'fa-edit' : 'fa-file-alt'}"></i>
                </button>
                ` : ''}
            </div>
        `;
    });
    
    html += `
            </div>
        </div>
    `;
    
    modalContent.innerHTML = html;
    
    // Re-inicializa event listeners dos checkboxes
    inicializarCheckboxesModal();
    
    // Inicializa busca
    inicializarBuscaModal();
    
    // Ajusta altura inicial do modal body (aguarda renderização completa)
    setTimeout(() => {
        ajustarAlturaModalBody();
    }, 200);
    
    // Ajuste adicional após renderização completa
    setTimeout(() => {
        ajustarAlturaModalBody();
    }, 400);
    
    // Ajusta altura ao redimensionar janela (remove listener anterior se existir)
    window.removeEventListener('resize', ajustarAlturaModalBody);
    window.addEventListener('resize', ajustarAlturaModalBody);
    
    // No mobile, garante que os filtros e estatísticas estejam colapsados por padrão
    setTimeout(() => {
        if (window.innerWidth <= 768) {
            // Garante que os filtros estão colapsados
            const filtrosWrapper = document.getElementById('filtros-wrapper');
            const btnToggleFiltros = document.getElementById('btn-toggle-filtros');
            const iconFiltros = btnToggleFiltros?.querySelector('i');
            
            if (filtrosWrapper && btnToggleFiltros && !filtrosWrapper.classList.contains('collapsed')) {
                filtrosWrapper.classList.add('collapsed');
                if (iconFiltros) {
                    iconFiltros.className = 'fas fa-chevron-down';
                }
                btnToggleFiltros.classList.add('collapsed');
            }
            
            // Garante que as estatísticas estão colapsadas
            const statsContainer = document.getElementById('modalPresencaStats');
            const btnToggleStats = document.getElementById('btnToggleStats');
            const chevronStats = btnToggleStats?.querySelector('.stats-chevron');
            
            if (statsContainer && btnToggleStats && !statsContainer.classList.contains('stats-hidden')) {
                statsContainer.classList.add('stats-hidden');
                btnToggleStats.classList.add('collapsed');
                if (chevronStats) {
                    chevronStats.style.transform = 'rotate(180deg)';
                }
            }
            
            // Ajusta altura após garantir estado correto
            setTimeout(() => {
                ajustarAlturaModalBody();
            }, 100);
        }
    }, 50);
}

/**
 * Cria estrutura básica do modal se não existir
 */
function criarEstruturaModal() {
    const modal = document.createElement('div');
    modal.id = 'modalPresenca';
    modal.className = 'modal-presenca';
    
    modal.innerHTML = `
        <div class="modal-presenca-overlay" onclick="fecharModalPresenca()"></div>
        <div class="modal-presenca-content"></div>
    `;
    
    document.body.appendChild(modal);
}

/**
 * Inicializa event listeners dos checkboxes do modal
 */
function inicializarCheckboxesModal() {
    const checkboxes = document.querySelectorAll('.presenca-check-modal');
    
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const item = this.closest('.crismando-item-modal');
            const badge = item.querySelector('.status-badge-modal');
            
            // Atualiza visual do badge
            if (this.checked) {
                badge.classList.remove('ausente');
                badge.classList.add('presente');
                badge.innerHTML = '<i class="fas fa-check-circle"></i> Presente';
            } else {
                badge.classList.remove('presente');
                badge.classList.add('ausente');
                badge.innerHTML = '<i class="fas fa-times-circle"></i> Ausente';
            }
            
            // Atualiza contadores
            atualizarContadoresModal();
            
            // Reaplica filtros se houver filtro ativo
            const filtros = document.querySelectorAll('.modal-filtro-btn');
            const filtroAtivo = Array.from(filtros).find(f => f.classList.contains('active'));
            if (filtroAtivo && filtroAtivo.dataset.filtro !== 'todos') {
                // Dispara evento de input na busca para reaplicar filtros
                const buscaInput = document.getElementById('busca-crismando-modal');
                if (buscaInput) {
                    buscaInput.dispatchEvent(new Event('input'));
                }
            }
    });
});
    
    // Atualiza contadores iniciais
    atualizarContadoresModal();
}

/**
 * Inicializa funcionalidade de busca e filtros no modal
 */
function inicializarBuscaModal() {
    const buscaInput = document.getElementById('busca-crismando-modal');
    const limparBtn = document.getElementById('limpar-busca-modal');
    const listaCrismandos = document.getElementById('lista-crismandos-modal');
    const filtros = document.querySelectorAll('.modal-filtro-btn');
    
    if (!buscaInput || !listaCrismandos) return;
    
    // Variável para armazenar o filtro ativo
    let filtroAtivo = 'todos';
    
    // Função para aplicar filtros
    function aplicarFiltros() {
        const termoBusca = buscaInput.value.trim().toLowerCase();
        const items = listaCrismandos.querySelectorAll('.crismando-item-modal');
        let visiveis = 0;
        
        items.forEach(item => {
            const nomeElement = item.querySelector('.nome-modal');
            const checkbox = item.querySelector('.presenca-check-modal');
            if (!nomeElement || !checkbox) return;
            
            const nome = nomeElement.textContent.toLowerCase();
            const correspondeBusca = nome.includes(termoBusca);
            
            // Verifica filtro de presença
            let correspondeFiltro = true;
            if (filtroAtivo === 'presentes') {
                correspondeFiltro = checkbox.checked;
            } else if (filtroAtivo === 'ausentes') {
                correspondeFiltro = !checkbox.checked;
            } else if (filtroAtivo === 'justificadas') {
                // Filtro de faltas justificadas: ausente E com justificativa
                const btnJustificativa = item.querySelector('.btn-justificativa-modal');
                const justificativa = btnJustificativa ? btnJustificativa.dataset.justificativa : '';
                correspondeFiltro = !checkbox.checked && justificativa && justificativa.trim().length > 0;
            }
            
            // Mostra apenas se corresponde tanto à busca quanto ao filtro
            if (correspondeBusca && correspondeFiltro) {
                item.style.display = 'flex';
                
                // Se o filtro é "justificadas", mostra a justificativa completa
                if (filtroAtivo === 'justificadas') {
                    const justificativaCompleta = item.querySelector('.justificativa-completa');
                    if (justificativaCompleta) {
                        const texto = justificativaCompleta.querySelector('.justificativa-texto');
                        const itemData = item.dataset.justificativaTexto || '';
                        if (texto && itemData) {
                            texto.textContent = itemData.replace(/&quot;/g, '"');
                            // Adiciona cursor pointer para indicar que é clicável
                            texto.style.cursor = 'pointer';
                            // Remove listener anterior se existir e adiciona novo
                            const novoTexto = texto.cloneNode(true);
                            texto.parentNode.replaceChild(novoTexto, texto);
                            novoTexto.addEventListener('click', function() {
                                const justificativa = this.textContent.trim();
                                const nomeCrismando = item.querySelector('.nome-modal').textContent;
                                if (justificativa) {
                                    abrirModalVisualizarJustificativa(nomeCrismando, justificativa);
                                }
                            });
                        }
                        justificativaCompleta.style.display = 'block';
                        // Ajusta layout do item para acomodar a justificativa
                        item.style.alignItems = 'flex-start';
                    }
                } else {
                    // Esconde a justificativa completa se não for o filtro de justificadas
                    const justificativaCompleta = item.querySelector('.justificativa-completa');
                    if (justificativaCompleta) {
                        justificativaCompleta.style.display = 'none';
                        item.style.alignItems = 'center';
                    }
                }
                
                visiveis++;
            } else {
                item.style.display = 'none';
            }
        });
        
        // Atualiza contadores
        atualizarContadoresModal();
        
        // Mensagem de busca vazia
        const mensagemVazia = listaCrismandos.querySelector('.busca-vazia');
        if (visiveis === 0 && (termoBusca.length > 0 || filtroAtivo !== 'todos')) {
            if (!mensagemVazia) {
                const msg = document.createElement('div');
                msg.className = 'busca-vazia';
                let texto = '';
                if (termoBusca.length > 0 && filtroAtivo !== 'todos') {
                    texto = `Nenhum crismando encontrado com "${buscaInput.value}" e filtro "${filtroAtivo}"`;
                } else if (termoBusca.length > 0) {
                    texto = `Nenhum crismando encontrado com "${buscaInput.value}"`;
                } else {
                    texto = `Nenhum crismando encontrado com o filtro "${filtroAtivo === 'presentes' ? 'Presentes' : 'Ausentes'}"`;
                }
                msg.innerHTML = `
                    <i class="fas fa-search"></i>
                    <p>${texto}</p>
                `;
                listaCrismandos.appendChild(msg);
            } else {
                // Atualiza mensagem existente
                let texto = '';
                if (termoBusca.length > 0 && filtroAtivo !== 'todos') {
                    texto = `Nenhum crismando encontrado com "${buscaInput.value}" e filtro "${filtroAtivo}"`;
                } else if (termoBusca.length > 0) {
                    texto = `Nenhum crismando encontrado com "${buscaInput.value}"`;
                } else {
                    texto = `Nenhum crismando encontrado com o filtro "${filtroAtivo === 'presentes' ? 'Presentes' : 'Ausentes'}"`;
                }
                mensagemVazia.querySelector('p').textContent = texto;
            }
        } else {
            if (mensagemVazia) {
                mensagemVazia.remove();
            }
        }
    }
    
    // Evento de busca em tempo real
    buscaInput.addEventListener('input', function() {
        const termoBusca = this.value.trim().toLowerCase();
        
        // Mostra/esconde botão de limpar
        if (limparBtn) {
            if (termoBusca.length > 0) {
                limparBtn.style.display = 'block';
            } else {
                limparBtn.style.display = 'none';
            }
        }
        
        aplicarFiltros();
    });
    
    // Botão de limpar busca
    if (limparBtn) {
        limparBtn.addEventListener('click', function() {
            buscaInput.value = '';
            buscaInput.dispatchEvent(new Event('input'));
            buscaInput.focus();
        });
    }
    
    // Event listeners para filtros
    filtros.forEach(btn => {
        btn.addEventListener('click', function() {
            // Remove active de todos
            filtros.forEach(b => b.classList.remove('active'));
            // Adiciona active no clicado
            this.classList.add('active');
            filtroAtivo = this.dataset.filtro;
            aplicarFiltros();
        });
    });
    
    // Foca no campo de busca quando o modal abre
    setTimeout(() => buscaInput.focus(), 100);
    
    // Inicializa botões de justificativa
    inicializarBotoesJustificativa();
}

/**
 * Inicializa botões de justificativa
 */
function inicializarBotoesJustificativa() {
    const botoesJustificativa = document.querySelectorAll('.btn-justificativa-modal');
    
    botoesJustificativa.forEach(btn => {
        btn.addEventListener('click', function() {
            const crismandoId = this.dataset.crismandoId;
            const encontroId = this.dataset.encontroId;
            const justificativaAtual = this.dataset.justificativa || '';
            const nomeCrismando = this.closest('.crismando-item-modal').querySelector('.nome-modal').textContent;
            
            abrirModalJustificativa(crismandoId, encontroId, justificativaAtual, nomeCrismando, this);
        });
    });
    
    // Inicializa cliques nos parágrafos de justificativa para visualização
    const textosJustificativa = document.querySelectorAll('.justificativa-texto');
    textosJustificativa.forEach(texto => {
        texto.style.cursor = 'pointer';
        texto.addEventListener('click', function() {
            const justificativa = this.textContent.trim();
            const nomeCrismando = this.closest('.crismando-item-modal').querySelector('.nome-modal').textContent;
            if (justificativa) {
                abrirModalVisualizarJustificativa(nomeCrismando, justificativa);
            }
        });
    });
}

/**
 * Abre modal para visualizar justificativa (somente leitura, texto maior)
 */
function abrirModalVisualizarJustificativa(nomeCrismando, justificativa) {
    let modalVisualizar = document.getElementById('modalVisualizarJustificativa');
    if (!modalVisualizar) {
        modalVisualizar = document.createElement('div');
        modalVisualizar.id = 'modalVisualizarJustificativa';
        modalVisualizar.className = 'modal-visualizar-justificativa';
        document.body.appendChild(modalVisualizar);
    }
    
    modalVisualizar.innerHTML = `
        <div class="modal-visualizar-overlay" onclick="fecharModalVisualizarJustificativa()"></div>
        <div class="modal-visualizar-content">
            <div class="modal-visualizar-header">
                <h3>
                    <i class="fas fa-eye"></i>
                    Justificativa de Falta
                </h3>
                <button class="btn-close-visualizar" onclick="fecharModalVisualizarJustificativa()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-visualizar-body">
                <p class="nome-crismando-visualizar">${escapeHtml(nomeCrismando)}</p>
                <div class="justificativa-visualizacao">${escapeHtml(justificativa).replace(/\n/g, '<br>')}</div>
            </div>
            <div class="modal-visualizar-footer">
                <button class="btn-fechar-visualizar" onclick="fecharModalVisualizarJustificativa()">
                    Fechar
                </button>
            </div>
        </div>
    `;
    
    // Bloqueia scroll do body
    document.body.style.overflow = 'hidden';
    
    modalVisualizar.classList.add('active');
}

/**
 * Fecha modal de visualização
 */
function fecharModalVisualizarJustificativa() {
    const modal = document.getElementById('modalVisualizarJustificativa');
    if (modal) {
        modal.classList.remove('active');
        
        // Verifica e restaura scroll se não houver outros modais abertos
        verificarERestaurarScrollPresenca();
    }
}

/**
 * Abre modal para inserir/editar justificativa
 */
function abrirModalJustificativa(crismandoId, encontroId, justificativaAtual, nomeCrismando, btnOriginal) {
    // Cria ou atualiza modal de justificativa
    let modalJustificativa = document.getElementById('modalJustificativa');
    if (!modalJustificativa) {
        modalJustificativa = document.createElement('div');
        modalJustificativa.id = 'modalJustificativa';
        modalJustificativa.className = 'modal-justificativa';
        document.body.appendChild(modalJustificativa);
    }
    
    const temJustificativa = justificativaAtual && justificativaAtual.trim().length > 0;
    
    modalJustificativa.innerHTML = `
        <div class="modal-justificativa-overlay" onclick="fecharModalJustificativa()"></div>
        <div class="modal-justificativa-content">
            <div class="modal-justificativa-header">
                <h3>
                    <i class="fas fa-file-alt"></i>
                    ${temJustificativa ? 'Editar' : 'Justificar'} Falta
                </h3>
                <button class="btn-close-justificativa" onclick="fecharModalJustificativa()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-justificativa-body">
                <p class="nome-crismando-justificativa">${nomeCrismando}</p>
                <textarea id="texto-justificativa" 
                          class="input-justificativa" 
                          placeholder="Digite o motivo da falta..."
                          rows="4">${justificativaAtual}</textarea>
            </div>
            <div class="modal-justificativa-footer">
                ${temJustificativa ? `
                <button class="btn-excluir-justificativa" onclick="excluirJustificativa(${crismandoId}, ${encontroId}, '${btnOriginal ? 'true' : 'false'}')">
                    <i class="fas fa-trash"></i>
                    Excluir
                </button>
                ` : ''}
                <button class="btn-cancelar-justificativa" onclick="fecharModalJustificativa()">
                    Cancelar
                </button>
                <button class="btn-salvar-justificativa" onclick="salvarJustificativa(${crismandoId}, ${encontroId}, '${btnOriginal ? 'true' : 'false'}')">
                    <i class="fas fa-save"></i>
                    Salvar
                </button>
            </div>
        </div>
    `;
    
    // Bloqueia scroll do body (se já não estiver bloqueado)
    document.body.style.overflow = 'hidden';
    
    modalJustificativa.classList.add('active');
    document.getElementById('texto-justificativa').focus();
}

/**
 * Fecha modal de justificativa
 */
function fecharModalJustificativa() {
    const modal = document.getElementById('modalJustificativa');
    if (modal) {
        modal.classList.remove('active');
        
        // Verifica e restaura scroll se não houver outros modais abertos
        verificarERestaurarScrollPresenca();
    }
}

/**
 * Salva justificativa via AJAX
 */
function salvarJustificativa(crismandoId, encontroId, atualizarBotao) {
    const textoJustificativa = document.getElementById('texto-justificativa').value.trim();
    const url = new URL(window.location.href);
    const turma = url.searchParams.get('turma');
    const contexto = url.searchParams.get('contexto') || document.getElementById('contextoAtual')?.value || 'crisma';
    
    fetch('../controllers/salvar_justificativa.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            crismando_id: crismandoId,
            encontro_id: encontroId,
            turma: turma,
            contexto: contexto,
            justificativa: textoJustificativa
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Atualiza o botão original se existir
            if (atualizarBotao === 'true') {
                const btnOriginal = document.querySelector(`.btn-justificativa-modal[data-crismando-id="${crismandoId}"][data-encontro-id="${encontroId}"]`);
                if (btnOriginal) {
                    btnOriginal.dataset.justificativa = textoJustificativa;
                    const icon = btnOriginal.querySelector('i');
                    if (textoJustificativa.length > 0) {
                        icon.className = 'fas fa-edit';
                        btnOriginal.title = 'Editar justificativa';
                    } else {
                        icon.className = 'fas fa-file-alt';
                        btnOriginal.title = 'Adicionar justificativa';
                    }
                    
                    // Atualiza preview de justificativa
                    const item = btnOriginal.closest('.crismando-item-modal');
                    let preview = item.querySelector('.justificativa-preview');
                    if (textoJustificativa.length > 0) {
                        if (!preview) {
                            preview = document.createElement('span');
                            preview.className = 'justificativa-preview';
                            item.querySelector('.crismando-info-modal').appendChild(preview);
                        }
                        preview.innerHTML = '<i class="fas fa-info-circle"></i> Justificada';
                        preview.title = textoJustificativa;
                        
                        // Atualiza o texto da justificativa completa se estiver visível
                        const justificativaCompleta = item.querySelector('.justificativa-completa');
                        if (justificativaCompleta) {
                            const textoJust = justificativaCompleta.querySelector('.justificativa-texto');
                            if (textoJust) {
                                textoJust.textContent = textoJustificativa;
                                // Atualiza o dataset também
                                item.dataset.justificativaTexto = textoJustificativa.replace(/"/g, '&quot;');
                            }
                        }
                    } else {
                        if (preview) preview.remove();
                        
                        // Limpa o texto da justificativa completa se estiver visível
                        const justificativaCompleta = item.querySelector('.justificativa-completa');
                        if (justificativaCompleta) {
                            const textoJust = justificativaCompleta.querySelector('.justificativa-texto');
                            if (textoJust) {
                                textoJust.textContent = '';
                            }
                            item.dataset.justificativaTexto = '';
                        }
                    }
                }
            }
            
            // Atualiza contadores
            atualizarContadoresModal();
            
            // Reaplica filtros se necessário
            const filtros = document.querySelectorAll('.modal-filtro-btn');
            const filtroAtivo = Array.from(filtros).find(f => f.classList.contains('active'));
            if (filtroAtivo && filtroAtivo.dataset.filtro !== 'todos') {
                const buscaInput = document.getElementById('busca-crismando-modal');
                if (buscaInput) {
                    buscaInput.dispatchEvent(new Event('input'));
                }
            }
            
            fecharModalJustificativa();
            mostrarMensagemModal('Justificativa salva com sucesso!', 'success');
        } else {
            mostrarMensagemModal(data.message || 'Erro ao salvar justificativa', 'error');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarMensagemModal('Erro ao salvar justificativa. Tente novamente.', 'error');
    });
}

/**
 * Exclui justificativa via AJAX
 */
function excluirJustificativa(crismandoId, encontroId, atualizarBotao) {
    if (!confirm('Tem certeza que deseja excluir esta justificativa?')) {
        return;
    }
    
    const url = new URL(window.location.href);
    const turma = url.searchParams.get('turma');
    const contexto = url.searchParams.get('contexto') || document.getElementById('contextoAtual')?.value || 'crisma';
    
    fetch('../controllers/salvar_justificativa.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            crismando_id: crismandoId,
            encontro_id: encontroId,
            turma: turma,
            contexto: contexto,
            justificativa: '' // Envia vazio para excluir
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Atualiza o botão original
            if (atualizarBotao === 'true') {
                const btnOriginal = document.querySelector(`.btn-justificativa-modal[data-crismando-id="${crismandoId}"][data-encontro-id="${encontroId}"]`);
                if (btnOriginal) {
                    btnOriginal.dataset.justificativa = '';
                    const icon = btnOriginal.querySelector('i');
                    icon.className = 'fas fa-file-alt';
                    btnOriginal.title = 'Adicionar justificativa';
                    
                    // Remove preview de justificativa
                    const item = btnOriginal.closest('.crismando-item-modal');
                    const preview = item.querySelector('.justificativa-preview');
                    if (preview) preview.remove();
                    
                    // Remove justificativa completa se estiver visível
                    const justificativaCompleta = item.querySelector('.justificativa-completa');
                    if (justificativaCompleta) {
                        justificativaCompleta.style.display = 'none';
                    }
                }
            }
            
            // Atualiza contadores
            atualizarContadoresModal();
            
            // Reaplica filtros
            const filtros = document.querySelectorAll('.modal-filtro-btn');
            const filtroAtivo = Array.from(filtros).find(f => f.classList.contains('active'));
            if (filtroAtivo && filtroAtivo.dataset.filtro !== 'todos') {
                const buscaInput = document.getElementById('busca-crismando-modal');
                if (buscaInput) {
                    buscaInput.dispatchEvent(new Event('input'));
                }
            }
            
            fecharModalJustificativa();
            mostrarMensagemModal('Justificativa excluída com sucesso!', 'success');
        } else {
            mostrarMensagemModal(data.message || 'Erro ao excluir justificativa', 'error');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarMensagemModal('Erro ao excluir justificativa. Tente novamente.', 'error');
    });
}

/**
 * Toggle das Estatísticas do Modal
 */
function toggleStatsModal() {
    const statsContainer = document.getElementById('modalPresencaStats');
    const btnToggle = document.getElementById('btnToggleStats');
    const chevron = btnToggle?.querySelector('.stats-chevron');
    
    if (!statsContainer || !btnToggle) return;
    
    const isHidden = statsContainer.classList.contains('stats-hidden');
    
    if (isHidden) {
        statsContainer.classList.remove('stats-hidden');
        btnToggle.classList.remove('collapsed');
        if (chevron) {
            chevron.style.transform = 'rotate(0deg)';
        }
    } else {
        statsContainer.classList.add('stats-hidden');
        btnToggle.classList.add('collapsed');
        if (chevron) {
            chevron.style.transform = 'rotate(180deg)';
        }
    }
}

function toggleFiltrosModal() {
    const filtrosWrapper = document.getElementById('filtros-wrapper');
    const btnToggle = document.getElementById('btn-toggle-filtros');
    const icon = btnToggle.querySelector('i');
    const modalBody = document.querySelector('.modal-presenca-body');
    
    if (!filtrosWrapper || !btnToggle) return;
    
    const estaColapsado = filtrosWrapper.classList.contains('collapsed');
    
    if (estaColapsado) {
        // Mostra filtros
        filtrosWrapper.classList.remove('collapsed');
        icon.className = 'fas fa-chevron-up';
        btnToggle.classList.remove('collapsed');
    } else {
        // Esconde filtros
        filtrosWrapper.classList.add('collapsed');
        icon.className = 'fas fa-chevron-down';
        btnToggle.classList.add('collapsed');
    }
    
    // Ajusta altura do modal body após animação
    setTimeout(() => {
        ajustarAlturaModalBody();
    }, 350);
    
    // Ajuste adicional após a animação completa
    setTimeout(() => {
        ajustarAlturaModalBody();
    }, 500);
}

/**
 * Ajusta a altura do modal body dinamicamente
 * Agora usa flexbox puro - sem footer, mais espaço para a lista
 */
function ajustarAlturaModalBody() {
    const modalBody = document.querySelector('.modal-presenca-body');
    const modalHeader = document.querySelector('.modal-presenca-header');
    const modalStats = document.querySelector('.modal-presenca-stats');
    const modalBuscaContainer = document.getElementById('container-filtros-modal');
    
    if (!modalBody) return;
    
    // Remove qualquer altura fixa que possa ter sido aplicada anteriormente
    // Deixa o flexbox fazer o trabalho
    modalBody.style.height = '';
    modalBody.style.maxHeight = '';
    modalBody.style.minHeight = '';
    
    // Garante overflow auto para mostrar scrollbar quando necessário
    modalBody.style.overflowY = 'auto';
    modalBody.style.overflowX = 'hidden';
    
    // Força repaint para garantir que o scrollbar apareça
    void modalBody.offsetHeight;
}

/**
 * Fecha o modal de presença
 */
/**
 * Verifica se há algum modal aberto e restaura scroll se não houver
 */
function verificarERestaurarScrollPresenca() {
    const modalPresenca = document.getElementById('modalPresenca');
    const modalJustificativa = document.getElementById('modalJustificativa');
    const modalVisualizar = document.getElementById('modalVisualizarJustificativa');
    
    const temModalAberto = 
        (modalPresenca && modalPresenca.classList.contains('active')) ||
        (modalJustificativa && modalJustificativa.classList.contains('active')) ||
        (modalVisualizar && modalVisualizar.classList.contains('active'));
    
    if (!temModalAberto) {
        document.body.style.overflow = '';
    }
}

function fecharModalPresenca() {
    const modal = document.getElementById('modalPresenca');
    if (modal) {
        modal.classList.remove('active');
        
        // Remove listener de resize
        window.removeEventListener('resize', ajustarAlturaModalBody);
        
        // Remove encontro_id da URL sem recarregar
        const url = new URL(window.location.href);
        url.searchParams.delete('encontro_id');
        window.history.replaceState({}, '', url.toString());
        
        // Verifica e restaura scroll se não houver outros modais abertos
        verificarERestaurarScrollPresenca();
    }
}

/**
 * Atualiza os contadores de presença no modal com animação
 */
function atualizarContadoresModal() {
    const checkboxes = document.querySelectorAll('.presenca-check-modal');
    
    // Verifica se há busca ativa
    const buscaInput = document.getElementById('busca-crismando-modal');
    const temBusca = buscaInput && buscaInput.value.trim().length > 0;
    
    // Sempre calcula presentes e ausentes de TODOS os crismandos (sem filtro)
    const todosCheckboxes = Array.from(checkboxes);
    const presentesTotal = todosCheckboxes.filter(cb => cb.checked).length;
    const ausentesTotal = todosCheckboxes.length - presentesTotal;
    
    // Calcula faltas justificadas (ausentes com justificativa)
    let faltasJustificadasTotal = 0;
    todosCheckboxes.forEach(cb => {
        if (!cb.checked) {
            const item = cb.closest('.crismando-item-modal');
            if (item) {
                const btnJustificativa = item.querySelector('.btn-justificativa-modal');
                if (btnJustificativa) {
                    const justificativa = btnJustificativa.dataset.justificativa || '';
                    if (justificativa.trim().length > 0) {
                        faltasJustificadasTotal++;
                    }
                }
            }
        }
    });
    
    // Total muda conforme a busca
    let total;
    if (temBusca) {
        // Se há busca, conta apenas os visíveis (filtrados)
        const checkboxesVisiveis = todosCheckboxes.filter(cb => {
            const item = cb.closest('.crismando-item-modal');
            return item && item.style.display !== 'none';
        });
        total = checkboxesVisiveis.length;
    } else {
        // Se não há busca, conta todos
        total = todosCheckboxes.length;
    }
    
    animarNumero('total-crismandos-modal', total);
    animarNumero('total-presentes-modal', presentesTotal);
    animarNumero('total-ausentes-modal', ausentesTotal);
    animarNumero('total-justificadas-modal', faltasJustificadasTotal);
}

/**
 * Anima a mudança de número
 */
function animarNumero(elementId, novoValor) {
    const elemento = document.getElementById(elementId);
    if (!elemento) return;
    
    const valorAtual = parseInt(elemento.textContent) || 0;
    
    if (valorAtual === novoValor) return;
    
    elemento.style.transform = 'scale(1.2)';
    elemento.style.transition = 'transform 0.2s ease';
    elemento.style.color = 'var(--primary-color)';
    
    setTimeout(() => {
        elemento.textContent = novoValor;
        elemento.style.transform = 'scale(1)';
        
        // Restaura cor original baseada no tipo
        if (elementId.includes('presentes')) {
            elemento.style.color = 'var(--primary-color)';
        } else if (elementId.includes('ausentes')) {
            elemento.style.color = 'rgba(255, 255, 255, 0.5)';
        } else {
            elemento.style.color = 'var(--text-light)';
        }
    }, 150);
}

/**
 * Mostra modal de confirmação customizado
 */
function mostrarModalConfirmacao(titulo, mensagem, onConfirm, onCancel) {
    // Remove modal anterior se existir
    const modalExistente = document.getElementById('modal-confirmacao');
    if (modalExistente) {
        modalExistente.remove();
    }
    
    // Cria overlay
    const overlay = document.createElement('div');
    overlay.className = 'modal-confirmacao-overlay';
    overlay.id = 'modal-confirmacao';
    
    // Cria conteúdo do modal
    const modalContent = document.createElement('div');
    modalContent.className = 'modal-confirmacao-content';
    
    modalContent.innerHTML = `
        <div class="modal-confirmacao-header">
            <i class="fas fa-exclamation-triangle"></i>
            <h3>${escapeHtml(titulo)}</h3>
        </div>
        <div class="modal-confirmacao-body">
            ${mensagem}
        </div>
        <div class="modal-confirmacao-footer">
            <button class="btn-confirmar-cancelar" onclick="fecharModalConfirmacao(false)">
                <i class="fas fa-times"></i>
                Cancelar
            </button>
            <button class="btn-confirmar-ok" onclick="fecharModalConfirmacao(true)">
                <i class="fas fa-check"></i>
                Confirmar
            </button>
        </div>
    `;
    
    overlay.appendChild(modalContent);
    document.body.appendChild(overlay);
    
    // Armazena callbacks
    overlay.dataset.onConfirm = onConfirm ? 'true' : 'false';
    overlay.dataset.onCancel = onCancel ? 'true' : 'false';
    
    // Mostra com animação
    setTimeout(() => {
        overlay.classList.add('active');
    }, 10);
    
    // Fecha ao clicar no overlay
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) {
            fecharModalConfirmacao(false);
        }
    });
    
    // Fecha ao pressionar Escape
    const handleEscape = (e) => {
        if (e.key === 'Escape') {
            fecharModalConfirmacao(false);
            document.removeEventListener('keydown', handleEscape);
        }
    };
    document.addEventListener('keydown', handleEscape);
}

/**
 * Fecha o modal de confirmação
 */
function fecharModalConfirmacao(confirmado) {
    const modal = document.getElementById('modal-confirmacao');
    if (!modal) return;
    
    modal.classList.remove('active');
    
    setTimeout(() => {
        if (confirmado && window.confirmacaoCallback) {
            window.confirmacaoCallback();
        }
        modal.remove();
        delete window.confirmacaoCallback;
    }, 300);
}

function confirmarSalvarPresencas() {
    const checkboxes = document.querySelectorAll('.presenca-check-modal');
    
    if (checkboxes.length === 0) {
        mostrarMensagemModal('Nenhum crismando para registrar presença', 'error');
        return;
    }
    
    // Conta quantos presentes foram marcados
    const presentes = Array.from(checkboxes).filter(cb => cb.checked).length;
    const total = checkboxes.length;
    const ausentes = total - presentes;
    
    // Monta mensagem de confirmação
    const titulo = 'Confirmar Salvamento';
    const mensagem = `
        <p style="margin-bottom: 20px;">Deseja realmente salvar as presenças?</p>
        <div class="confirmacao-resumo">
            <div class="resumo-item">
                <span class="resumo-label">Total:</span>
                <span class="resumo-value">${total} crismando(s)</span>
            </div>
            <div class="resumo-item">
                <span class="resumo-label">Presentes:</span>
                <span class="resumo-value resumo-presente">${presentes}</span>
            </div>
            <div class="resumo-item">
                <span class="resumo-label">Ausentes:</span>
                <span class="resumo-value resumo-ausente">${ausentes}</span>
            </div>
        </div>
    `;
    
    // Armazena callback
    window.confirmacaoCallback = () => {
        salvarPresencasModal();
    };
    
    // Mostra modal de confirmação
    mostrarModalConfirmacao(titulo, mensagem);
}

/**
 * Salva as presenças no banco de dados
 */
function salvarPresencasModal() {
    const checkboxes = document.querySelectorAll('.presenca-check-modal');
    const btnSave = document.querySelector('.btn-save-modal');
    
    if (checkboxes.length === 0) {
        mostrarMensagemModal('Nenhum crismando para registrar presença', 'error');
        return;
    }
    
    // Desabilita botão durante salvamento
    btnSave.disabled = true;
    btnSave.style.opacity = '0.6';
    const btnText = btnSave.querySelector('.btn-save-text');
    if (btnText) {
        btnText.textContent = 'Salvando...';
    }
    const btnIcon = btnSave.querySelector('i');
    if (btnIcon) {
        btnIcon.className = 'fas fa-circle-notch fa-spin';
    }
    
    // Coleta dados das presenças
    const presencas = [];
    checkboxes.forEach(checkbox => {
        presencas.push({
            crismando_id: checkbox.dataset.crismandoId,
            encontro_id: checkbox.dataset.encontroId,
            presente: checkbox.checked ? 1 : 0
        });
    });
    
    // Pega a turma da URL
    const url = new URL(window.location.href);
    const turma = url.searchParams.get('turma');
    
    if (!turma) {
        mostrarMensagemModal('Turma não encontrada na URL', 'error');
        btnSave.disabled = false;
        btnSave.style.opacity = '1';
        btnSave.innerHTML = '<i class="fas fa-save"></i> Salvar Presenças';
        return;
    }
    
    // Envia via AJAX
    fetch('../controllers/salvar_presencas.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ 
            presencas: presencas,
            turma: turma,
            contexto: contexto
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarMensagemModal('✓ Presenças salvas com sucesso!', 'success');
            
            // Feedback visual no botão
            btnSave.style.transition = 'all 0.3s ease';
            btnSave.style.transform = 'scale(1.05)';
            btnSave.style.background = '#4ecdc4';
            
            setTimeout(() => {
                btnSave.style.transform = 'scale(1)';
                btnSave.style.background = 'var(--primary-color)';
            }, 300);
        } else {
            mostrarMensagemModal(data.message || 'Erro ao salvar presenças', 'error');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarMensagemModal('Erro ao salvar presenças. Tente novamente.', 'error');
    })
    .finally(() => {
        // Reabilita botão após 1 segundo
        setTimeout(() => {
            btnSave.disabled = false;
            btnSave.style.opacity = '1';
            const btnText = btnSave.querySelector('.btn-save-text');
            const btnIcon = btnSave.querySelector('i');
            if (btnText) {
                btnText.textContent = 'Salvar';
            }
            if (btnIcon) {
                btnIcon.className = 'fas fa-save';
            }
        }, 1000);
    });
}

/**
 * Marca encontro como concluído ou não
 */
function marcarEncontroConcluido(encontroId, estaConcluido) {
    const btnConcluir = document.querySelector('.btn-concluir-modal');
    if (!btnConcluir) {
        mostrarMensagemModal('Erro: botão não encontrado', 'error');
        return;
    }
    
    // Pega a turma do data attribute
    const turma = btnConcluir.getAttribute('data-turma');
    if (!turma) {
        mostrarMensagemModal('Erro: turma não encontrada', 'error');
        return;
    }
    
    // Novo status (inverte o atual)
    const novoStatus = estaConcluido ? 0 : 1;
    
    const ctxMar = new URL(window.location.href).searchParams.get('contexto')
        || (document.getElementById('contextoAtual') && document.getElementById('contextoAtual').value)
        || 'crisma';

    // Desabilita botão durante processamento
    btnConcluir.disabled = true;
    btnConcluir.style.opacity = '0.6';
    const btnText = btnConcluir.querySelector('.btn-concluir-text');
    const btnIcon = btnConcluir.querySelector('i');
    
    if (btnText) {
        btnText.textContent = 'Processando...';
    }
    if (btnIcon) {
        btnIcon.className = 'fas fa-circle-notch fa-spin';
    }
    
    // Envia requisição AJAX
    fetch('../controllers/marcar_encontro_concluido.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            encontro_id: encontroId,
            concluido: novoStatus,
            turma: turma,
            contexto: ctxMar
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erro na resposta do servidor');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Atualiza interface do botão do modal
            if (novoStatus === 1) {
                btnConcluir.classList.add('concluido');
                btnConcluir.title = 'Desmarcar como concluído';
                if (btnText) btnText.textContent = 'Concluído';
                if (btnIcon) btnIcon.className = 'fas fa-check-circle';
                
                // Mostra mensagem de sucesso em verde
                mostrarMensagemModal('Encontro marcado como concluído!', 'success');
            } else {
                btnConcluir.classList.remove('concluido');
                btnConcluir.title = 'Marcar como concluído';
                if (btnText) btnText.textContent = 'Concluir';
                if (btnIcon) btnIcon.className = 'fas fa-circle';
                
                // Aviso informativo (não é erro)
                mostrarMensagemModal('Encontro desmarcado como concluído', 'warning');
            }
            
            // Atualiza o onclick para o novo status
            btnConcluir.setAttribute('onclick', `marcarEncontroConcluido(${encontroId}, ${novoStatus === 1 ? 'true' : 'false'})`);
            
            // Atualiza o botão na lista de presença (fora do modal)
            atualizarBotaoListaPresenca(encontroId, turma, novoStatus === 1);
            
            // Feedback visual
            btnConcluir.style.transition = 'all 0.3s ease';
            btnConcluir.style.transform = 'scale(1.05)';
            
            setTimeout(() => {
                btnConcluir.style.transform = 'scale(1)';
            }, 300);
        } else {
            mostrarMensagemModal(data.message || 'Erro ao atualizar encontro', 'error');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarMensagemModal('Erro ao atualizar encontro. Tente novamente.', 'error');
    })
    .finally(() => {
        // Reabilita botão
        setTimeout(() => {
            btnConcluir.disabled = false;
            btnConcluir.style.opacity = '1';
        }, 1000);
    });
}

/**
 * Mostra mensagem de feedback no modal ou toast na página
 */
function mostrarMensagemModal(mensagem, tipo) {
    const modal = document.getElementById('modalPresenca');
    const modalHeader = modal && modal.classList.contains('active')
        ? modal.querySelector('.modal-presenca-header')
        : null;

    if (!modalHeader) {
        mostrarToast(mensagem, tipo);
        return;
    }

    modal.querySelectorAll('.alert-modal').forEach(alerta => alerta.remove());

    const alert = document.createElement('div');
    alert.className = `alert-modal alert-${tipo}`;
    alert.innerHTML = `<i class="fas fa-${toastIconClass(tipo)}"></i> ${escapeHtml(String(mensagem))}`;

    modalHeader.insertAdjacentElement('afterend', alert);

    setTimeout(() => {
        alert.style.opacity = '0';
        alert.style.transition = 'opacity 0.5s';
        setTimeout(() => alert.remove(), 500);
    }, 4000);
}

/**
 * Fecha modal com ESC
 */
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modalVisualizar = document.getElementById('modalVisualizarJustificativa');
        if (modalVisualizar && modalVisualizar.classList.contains('active')) {
            fecharModalVisualizarJustificativa();
        } else {
            const modalJustificativa = document.getElementById('modalJustificativa');
            if (modalJustificativa && modalJustificativa.classList.contains('active')) {
                fecharModalJustificativa();
            } else {
                const modal = document.getElementById('modalPresenca');
                if (modal && modal.classList.contains('active')) {
                    fecharModalPresenca();
                }
            }
        }
    }
});

/**
 * Marcar todos como presentes (atalho de teclado)
 */
function marcarTodosModal(valor) {
    const checkboxes = document.querySelectorAll('.presenca-check-modal');
    checkboxes.forEach(checkbox => {
        checkbox.checked = valor;
        checkbox.dispatchEvent(new Event('change'));
    });
}

// Atalhos de teclado dentro do modal
document.addEventListener('keydown', function(e) {
    const modal = document.getElementById('modalPresenca');
    if (!modal || !modal.classList.contains('active')) return;
    
    // Ctrl/Cmd + A = Marcar todos como presentes
    if ((e.ctrlKey || e.metaKey) && e.key === 'a') {
        e.preventDefault();
        marcarTodosModal(true);
    }
    
    // Ctrl/Cmd + D = Desmarcar todos
    if ((e.ctrlKey || e.metaKey) && e.key === 'd') {
        e.preventDefault();
        marcarTodosModal(false);
    }
    
    // Ctrl/Cmd + S = Salvar
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        salvarPresencasModal();
    }
});

// =====================================================
// IMPORTAÇÃO CSV
// =====================================================

let arquivoCSVSelecionado = null;

/**
 * Abre o modal de importação CSV
 */
function abrirModalImportarCSV() {
    const modal = document.getElementById('modalImportarCSV');
    if (modal) {
        modal.classList.add('active');
        // Reset do estado
        arquivoCSVSelecionado = null;
        document.getElementById('inputCSV').value = '';
        document.getElementById('dropzoneFileInfo').style.display = 'none';
        document.querySelector('.dropzone-content').style.display = 'block';
        document.getElementById('btnConfirmarImportar').disabled = true;
        document.getElementById('importarProgress').style.display = 'none';
        document.getElementById('importarResultado').style.display = 'none';
    }
}

/**
 * Fecha o modal de importação CSV
 */
function fecharModalImportarCSV() {
    const modal = document.getElementById('modalImportarCSV');
    if (modal) {
        modal.classList.remove('active');
    }
}

/**
 * Seleciona arquivo CSV
 */
function selecionarArquivoCSV(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.name.endsWith('.csv')) {
            arquivoCSVSelecionado = file;
            document.getElementById('nomeArquivoCSV').textContent = file.name;
            document.getElementById('dropzoneFileInfo').style.display = 'flex';
            document.querySelector('.dropzone-content').style.display = 'none';
            document.getElementById('btnConfirmarImportar').disabled = false;
        } else {
            mostrarToast('Por favor, selecione um arquivo CSV', 'error');
            input.value = '';
        }
    }
}

/**
 * Remove arquivo CSV selecionado
 */
function removerArquivoCSV() {
    arquivoCSVSelecionado = null;
    document.getElementById('inputCSV').value = '';
    document.getElementById('dropzoneFileInfo').style.display = 'none';
    document.querySelector('.dropzone-content').style.display = 'block';
    document.getElementById('btnConfirmarImportar').disabled = true;
}

/**
 * Importa presenças do CSV
 */
async function importarCSVPresencas() {
    if (!arquivoCSVSelecionado) {
        mostrarToast('Selecione um arquivo CSV', 'error');
        return;
    }
    
    const turma = document.getElementById('turmaAtual')?.value;
    if (!turma) {
        mostrarToast('Turma não identificada', 'error');
        return;
    }
    
    // Mostra progresso
    const progressDiv = document.getElementById('importarProgress');
    const progressFill = document.getElementById('progressFill');
    const progressText = document.getElementById('progressText');
    const resultadoDiv = document.getElementById('importarResultado');
    const btnImportar = document.getElementById('btnConfirmarImportar');
    
    progressDiv.style.display = 'block';
    resultadoDiv.style.display = 'none';
    btnImportar.disabled = true;
    progressFill.style.width = '10%';
    progressText.textContent = 'Lendo arquivo...';
    
    try {
        // Lê o arquivo
        const conteudo = await arquivoCSVSelecionado.text();
        progressFill.style.width = '30%';
        progressText.textContent = 'Enviando dados...';
        
        // Envia para o servidor
        const formData = new FormData();
        formData.append('csv_content', conteudo);
        formData.append('turma', turma);
        
        const response = await fetch('../controllers/importar_presencas_csv.php', {
            method: 'POST',
            body: formData
        });
        
        progressFill.style.width = '70%';
        progressText.textContent = 'Processando...';
        
        const data = await response.json();
        
        progressFill.style.width = '100%';
        progressText.textContent = 'Concluído!';
        
        // Mostra resultado
        setTimeout(() => {
            progressDiv.style.display = 'none';
            resultadoDiv.style.display = 'block';
            
            if (data.success) {
                resultadoDiv.className = 'importar-resultado sucesso';
                resultadoDiv.innerHTML = `
                    <h4><i class="fas fa-check-circle"></i> Importação concluída!</h4>
                    <ul>
                        <li><strong>${data.presencas_atualizadas || 0}</strong> presenças atualizadas</li>
                        <li><strong>${data.encontros_concluidos || 0}</strong> encontros marcados como concluídos</li>
                        <li><strong>${data.crismandos_processados || 0}</strong> crismandos processados</li>
                        ${data.erros && data.erros.length > 0 ? `<li><strong>${data.erros.length}</strong> erros encontrados</li>` : ''}
                    </ul>
                `;
                
                // Recarrega a página após 2 segundos para mostrar as mudanças
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            } else {
                resultadoDiv.className = 'importar-resultado erro';
                resultadoDiv.innerHTML = `
                    <h4><i class="fas fa-exclamation-circle"></i> Erro na importação</h4>
                    <p>${data.message || 'Erro desconhecido'}</p>
                `;
                btnImportar.disabled = false;
            }
        }, 500);
        
    } catch (error) {
        console.error('Erro na importação:', error);
        progressDiv.style.display = 'none';
        resultadoDiv.style.display = 'block';
        resultadoDiv.className = 'importar-resultado erro';
        resultadoDiv.innerHTML = `
            <h4><i class="fas fa-exclamation-circle"></i> Erro na importação</h4>
            <p>${error.message}</p>
        `;
        btnImportar.disabled = false;
    }
}

// Drag and drop para o dropzone
document.addEventListener('DOMContentLoaded', function() {
    const dropzone = document.getElementById('dropzoneCSV');
    if (dropzone) {
        dropzone.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });
        
        dropzone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });
        
        dropzone.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                const input = document.getElementById('inputCSV');
                input.files = files;
                selecionarArquivoCSV(input);
            }
        });
    }
});

// Fecha modal ao clicar fora
document.addEventListener('click', function(e) {
    const modal = document.getElementById('modalImportarCSV');
    if (modal && e.target === modal) {
        fecharModalImportarCSV();
    }
});

// =====================================================
// FIM IMPORTAÇÃO CSV
// =====================================================

/**
 * Container fixo para toasts (evita virar coluna flex do body)
 */
function getToastRoot() {
    let root = document.getElementById('ctq-toast-root');
    if (!root) {
        root = document.createElement('div');
        root.id = 'ctq-toast-root';
        root.setAttribute('aria-live', 'polite');
        root.setAttribute('aria-atomic', 'true');
        document.body.appendChild(root);
    } else if (root.parentElement !== document.body) {
        document.body.appendChild(root);
    }

    // Garante posição fixa no topo mesmo se algum CSS conflitar (ex.: flex do body)
    root.style.position = 'fixed';
    root.style.top = '20px';
    root.style.right = '20px';
    root.style.left = 'auto';
    root.style.bottom = 'auto';
    root.style.zIndex = '99999';
    root.style.pointerEvents = 'none';

    return root;
}

function toastIconClass(tipo) {
    if (tipo === 'success') return 'check-circle';
    if (tipo === 'warning') return 'exclamation-triangle';
    return 'exclamation-circle';
}

/**
 * Mostra um toast de notificação na tela
 */
function mostrarToast(mensagem, tipo) {
    const root = getToastRoot();
    root.querySelectorAll('.toast-notification').forEach(toast => toast.remove());

    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${tipo}`;

    toast.innerHTML = `
        <i class="fas fa-${toastIconClass(tipo)}"></i>
        <span>${escapeHtml(String(mensagem))}</span>
    `;

    root.appendChild(toast);

    toast.offsetHeight;
    toast.classList.add('show');

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

/**
 * Atualiza o botão de concluído no modal quando alterado pela lista
 */
function atualizarBotaoModal(encontroId, concluido) {
    const btnConcluir = document.querySelector('.btn-concluir-modal');
    if (!btnConcluir) return;
    
    // Verifica se é o mesmo encontro
    const btnEncontroId = btnConcluir.getAttribute('data-encontro-id');
    if (btnEncontroId != encontroId) return;
    
    const btnText = btnConcluir.querySelector('.btn-concluir-text');
    const btnIcon = btnConcluir.querySelector('i');
    
    if (concluido) {
        btnConcluir.classList.add('concluido');
        btnConcluir.title = 'Desmarcar como concluído';
        if (btnText) btnText.textContent = 'Concluído';
        if (btnIcon) btnIcon.className = 'fas fa-check-circle';
    } else {
        btnConcluir.classList.remove('concluido');
        btnConcluir.title = 'Marcar como concluído';
        if (btnText) btnText.textContent = 'Concluir';
        if (btnIcon) btnIcon.className = 'fas fa-circle';
    }
    
    // Atualiza o onclick para o novo status
    btnConcluir.setAttribute('onclick', `marcarEncontroConcluido(${encontroId}, ${concluido ? 'true' : 'false'})`);
}

/**
 * Atualiza o botão de concluído na lista de presença quando alterado pelo modal
 */
function atualizarBotaoListaPresenca(encontroId, turma, concluido) {
    // Encontra o card do encontro na lista
    const encontroItem = document.querySelector(`.encontro-item[data-encontro-id="${encontroId}"]`);
    if (!encontroItem) return;
    
    // Encontra o botão de toggle dentro do card
    const btnToggle = encontroItem.querySelector('.btn-toggle-concluido');
    if (!btnToggle) return;
    
    const iconSpan = btnToggle.querySelector('.toggle-icon');
    
    if (concluido) {
        btnToggle.classList.add('concluido');
        btnToggle.title = 'Desmarcar como concluído';
        if (iconSpan) iconSpan.innerHTML = '<i class="fas fa-check"></i>';
        
        // Animação de sucesso
        btnToggle.classList.add('success-pulse');
        setTimeout(() => btnToggle.classList.remove('success-pulse'), 600);
    } else {
        btnToggle.classList.remove('concluido');
        btnToggle.title = 'Marcar como concluído';
        if (iconSpan) iconSpan.innerHTML = '<i class="far fa-circle"></i>';
    }
    
    // Atualiza o onclick para o novo estado
    btnToggle.setAttribute('onclick', `event.stopPropagation(); toggleConcluido(${encontroId}, '${turma}', ${concluido}, this)`);
}

/**
 * Toggle de conclusão de encontro direto da lista
 */
async function toggleConcluido(encontroId, turma, atualmenteConcluido, btnElement) {
    const novoConcluido = !atualmenteConcluido;
    const contexto = new URL(window.location.href).searchParams.get('contexto') || document.getElementById('contextoAtual')?.value || 'crisma';
    
    // Adiciona classe de loading
    btnElement.classList.add('loading');
    btnElement.disabled = true;
    
    try {
        const response = await fetch('../controllers/toggle_conclusao_encontro.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                encontro_id: encontroId,
                turma: turma,
                contexto: contexto,
                concluido: novoConcluido ? 1 : 0
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Atualiza visual do botão na lista
            const iconSpan = btnElement.querySelector('.toggle-icon');
            
            if (novoConcluido) {
                btnElement.classList.add('concluido');
                btnElement.title = 'Desmarcar como concluído';
                iconSpan.innerHTML = '<i class="fas fa-check"></i>';
                
                // Animação de sucesso
                btnElement.classList.add('success-pulse');
                setTimeout(() => btnElement.classList.remove('success-pulse'), 600);
                
                // Toast de sucesso
                mostrarToast('Encontro marcado como concluído!', 'success');
            } else {
                btnElement.classList.remove('concluido');
                btnElement.title = 'Marcar como concluído';
                iconSpan.innerHTML = '<i class="far fa-circle"></i>';
                
                // Toast informativo (não é erro)
                mostrarToast('Encontro desmarcado como concluído', 'warning');
            }
            
            // Atualiza o onclick para o novo estado
            btnElement.setAttribute('onclick', `event.stopPropagation(); toggleConcluido(${encontroId}, '${turma}', ${novoConcluido}, this)`);
            
            // Se o modal estiver aberto, atualiza também o botão do modal
            atualizarBotaoModal(encontroId, novoConcluido);
            
        } else {
            throw new Error(data.message || 'Erro ao atualizar');
        }
        
    } catch (error) {
        console.error('Erro ao toggle concluído:', error);
        mostrarMensagemModal('Erro ao atualizar: ' + error.message, 'error');
    } finally {
        btnElement.classList.remove('loading');
        btnElement.disabled = false;
    }
}

// ============================================
// FUNÇÕES DO MODAL IMPRIMIR LISTA DE PRESENÇA
// ============================================

/**
 * Abre o modal de impressão de lista de presença
 */
function abrirModalImprimirLista() {
    const modal = document.getElementById('modalImprimirLista');
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // Reseta o formulário
        resetarFormularioImprimir();
    }
}

/**
 * Fecha o modal de impressão
 */
function fecharModalImprimirLista() {
    const modal = document.getElementById('modalImprimirLista');
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
        
        // Reseta o formulário
        resetarFormularioImprimir();
    }
}

/**
 * Reseta o formulário para o estado inicial
 */
function resetarFormularioImprimir() {
    const inputData = document.getElementById('inputDataEncontro');
    const hiddenInput = document.getElementById('selectEncontroImprimir');
    const resultadoBusca = document.getElementById('resultadoBusca');
    const preview = document.getElementById('previewInfoImprimir');
    const btn = document.getElementById('btnGerarPDF');
    
    if (inputData) inputData.value = '';
    if (hiddenInput) hiddenInput.value = '';
    if (resultadoBusca) resultadoBusca.style.display = 'none';
    if (preview) preview.style.display = 'none';
    if (btn) btn.disabled = true;
    
    // Esconde todos os estados de resultado
    const encontrado = document.getElementById('resultadoEncontrado');
    const naoEncontrado = document.getElementById('resultadoNaoEncontrado');
    const carregando = document.getElementById('resultadoCarregando');
    
    if (encontrado) encontrado.style.display = 'none';
    if (naoEncontrado) naoEncontrado.style.display = 'none';
    if (carregando) carregando.style.display = 'none';
}

/**
 * Busca encontro pela data digitada
 */
function buscarEncontroPorData() {
    const inputData = document.getElementById('inputDataEncontro');
    const turmaInput = document.getElementById('turmaImprimirAtual');
    
    if (!inputData || !inputData.value) {
        resetarFormularioImprimir();
        return;
    }
    
    const dataSelecionada = inputData.value;
    const turma = turmaInput ? turmaInput.value : '';
    
    // Mostra estado de carregamento
    mostrarEstadoBusca('carregando');
    
    // Faz a requisição AJAX para buscar o encontro
    fetch(`../controllers/buscar_encontro_por_data.php?data=${dataSelecionada}&turma=${encodeURIComponent(turma)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.encontro) {
                // Encontro encontrado
                mostrarEstadoBusca('encontrado', data.encontro);
                
                // Atualiza o input hidden com o ID do encontro
                const hiddenInput = document.getElementById('selectEncontroImprimir');
                if (hiddenInput) {
                    hiddenInput.value = data.encontro.id;
                }
                
                // Atualiza o preview
                atualizarPreviewImprimir(data.encontro.data_formatada, data.encontro.tema);
            } else {
                // Encontro não encontrado
                mostrarEstadoBusca('nao_encontrado');
                
                // Limpa o input hidden
                const hiddenInput = document.getElementById('selectEncontroImprimir');
                if (hiddenInput) hiddenInput.value = '';
                
                // Esconde preview e desabilita botão
                const preview = document.getElementById('previewInfoImprimir');
                const btn = document.getElementById('btnGerarPDF');
                if (preview) preview.style.display = 'none';
                if (btn) btn.disabled = true;
            }
        })
        .catch(error => {
            console.error('Erro ao buscar encontro:', error);
            mostrarEstadoBusca('nao_encontrado');
        });
}

/**
 * Mostra o estado da busca
 */
function mostrarEstadoBusca(estado, encontro = null) {
    const resultadoBusca = document.getElementById('resultadoBusca');
    const encontrado = document.getElementById('resultadoEncontrado');
    const naoEncontrado = document.getElementById('resultadoNaoEncontrado');
    const carregando = document.getElementById('resultadoCarregando');
    
    // Mostra o container de resultado
    if (resultadoBusca) resultadoBusca.style.display = 'block';
    
    // Esconde todos os estados
    if (encontrado) encontrado.style.display = 'none';
    if (naoEncontrado) naoEncontrado.style.display = 'none';
    if (carregando) carregando.style.display = 'none';
    
    // Mostra o estado correto
    switch (estado) {
        case 'carregando':
            if (carregando) carregando.style.display = 'flex';
            break;
        case 'encontrado':
            if (encontrado) {
                encontrado.style.display = 'flex';
                const resultadoTema = document.getElementById('resultadoTema');
                if (resultadoTema && encontro) {
                    resultadoTema.textContent = encontro.tema;
                }
            }
            break;
        case 'nao_encontrado':
            if (naoEncontrado) naoEncontrado.style.display = 'flex';
            break;
    }
}

/**
 * Atualiza o preview com os dados selecionados
 */
function atualizarPreviewImprimir(data, tema) {
    const preview = document.getElementById('previewInfoImprimir');
    const btn = document.getElementById('btnGerarPDF');
    
    if (data && tema) {
        // Atualiza os valores
        const previewEncontro = document.getElementById('previewEncontro');
        const previewData = document.getElementById('previewData');
        
        if (previewEncontro) previewEncontro.textContent = tema;
        if (previewData) previewData.textContent = data;
        
        // Mostra preview e habilita botão
        if (preview) preview.style.display = 'block';
        if (btn) btn.disabled = false;
    } else {
        // Esconde preview e desabilita botão
        if (preview) preview.style.display = 'none';
        if (btn) btn.disabled = true;
    }
}

/**
 * Gera o PDF da lista de presença
 */
function gerarPDFListaPresenca() {
    const hiddenInput = document.getElementById('selectEncontroImprimir');
    const turmaInput = document.getElementById('turmaImprimirAtual');
    
    const encontroId = hiddenInput ? hiddenInput.value : '';
    const turma = turmaInput ? turmaInput.value : '';
    
    if (!encontroId) {
        alert('Por favor, selecione uma data com encontro válido.');
        return;
    }
    
    if (!turma) {
        alert('Turma não encontrada.');
        return;
    }
    
    // Abre em nova aba para impressão
    const ctxPdf = new URL(window.location.href).searchParams.get('contexto')
        || (document.getElementById('contextoImprimirAtual') && document.getElementById('contextoImprimirAtual').value)
        || (document.getElementById('contextoAtual') && document.getElementById('contextoAtual').value)
        || 'crisma';
    const url = `../controllers/gerar_pdf_lista_presenca.php?encontro_id=${encontroId}&turma=${encodeURIComponent(turma)}&contexto=${encodeURIComponent(ctxPdf)}`;
    window.open(url, '_blank');
    
    // Fecha o modal
    fecharModalImprimirLista();
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Fecha modal ao clicar fora
    const modalImprimir = document.getElementById('modalImprimirLista');
    if (modalImprimir) {
        modalImprimir.addEventListener('click', function(e) {
            if (e.target === modalImprimir) {
                fecharModalImprimirLista();
            }
        });
    }
    
    // Fecha com ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modalImprimir = document.getElementById('modalImprimirLista');
            if (modalImprimir && modalImprimir.classList.contains('active')) {
                fecharModalImprimirLista();
            }
        }
    });
});


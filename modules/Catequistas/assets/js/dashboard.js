/**
 * Dashboard JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Menu ativo
    const navItems = document.querySelectorAll('.nav-item');
    
    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // Remove active de todos
            navItems.forEach(nav => nav.classList.remove('active'));
            // Adiciona active no clicado
            this.classList.add('active');
        });
    });

    // Animação dos cards ao entrar
    const metricCards = document.querySelectorAll('.metric-card');
    
    metricCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });

    // Responsividade da sidebar em mobile
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const btnMobileMenu = document.getElementById('btnMobileMenu');

    // Função para abrir/fechar sidebar em mobile
    function toggleMobileSidebar() {
    if (window.innerWidth <= 768) {
            sidebar.classList.toggle('sidebar-open');
            if (sidebarOverlay) {
                sidebarOverlay.classList.toggle('active');
            }
            // Previne scroll do body quando sidebar aberta
            if (sidebar.classList.contains('sidebar-open')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        }
    }

    // Event listeners para mobile menu
    if (btnMobileMenu) {
        btnMobileMenu.addEventListener('click', toggleMobileSidebar);
    }

    // Fechar sidebar ao clicar no overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', toggleMobileSidebar);
    }

    // Fechar sidebar ao clicar em um item do menu em mobile
    // Reutiliza navItems já declarado acima
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            if (window.innerWidth <= 768 && sidebar.classList.contains('sidebar-open')) {
                toggleMobileSidebar();
            }
        });
    });

    // Fechar sidebar ao redimensionar para desktop
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('sidebar-open');
            if (sidebarOverlay) {
                sidebarOverlay.classList.remove('active');
            }
            document.body.style.overflow = '';
        }
    });

    // Atualizar contadores com animação
    animateCounters();
});

/**
 * Anima um contador de um valor para outro (tipo relógio)
 */
function animateCounter(element, targetValue, duration = 800, hasPercentIcon = false) {
    const startValue = parseInt(element.textContent.trim().replace(/[^0-9]/g, '')) || 0;
    const target = parseInt(targetValue) || 0;
    
    // Se o valor não mudou, não anima
    if (startValue === target) {
        if (hasPercentIcon) {
            element.innerHTML = target + '<i class="fas fa-percent metric-percent-icon"></i>';
        } else {
            element.textContent = target;
        }
        return;
    }
    
    const startTime = performance.now();
    const difference = target - startValue;
    
    function updateCounter(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        // Easing function (ease-out)
        const easeOut = 1 - Math.pow(1 - progress, 3);
        const currentValue = Math.floor(startValue + (difference * easeOut));
        
        if (hasPercentIcon) {
            element.innerHTML = currentValue + '<i class="fas fa-percent metric-percent-icon"></i>';
        } else {
            element.textContent = currentValue;
        }
        
        if (progress < 1) {
            requestAnimationFrame(updateCounter);
        } else {
            // Garante que o valor final seja exato
            if (hasPercentIcon) {
                element.innerHTML = target + '<i class="fas fa-percent metric-percent-icon"></i>';
            } else {
                element.textContent = target;
            }
        }
    }
    
    requestAnimationFrame(updateCounter);
}

/**
 * Anima os números dos contadores (versão inicial ao carregar)
 */
function animateCounters() {
    const counters = document.querySelectorAll('.metric-value');
    
    counters.forEach(counter => {
        // Verifica se tem ícone de percentual
        const hasPercentIcon = counter.querySelector('.metric-percent-icon');
        const originalText = counter.textContent.trim();
        const target = parseInt(originalText) || 0;
        
        if (target > 0) {
            counter.textContent = '0';
            animateCounter(counter, target, 1000, hasPercentIcon);
        }
    });
}

/**
 * Função auxiliar para adicionar eventos de clique/toque
 */
function addClickOrTouchEvent(element, callback) {
    if (!element) return;
    
    let touchStartTime = 0;
    let touchStartX = 0;
    let touchStartY = 0;
    
    // Evento de toque inicial
    element.addEventListener('touchstart', function(e) {
        touchStartTime = Date.now();
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
    }, { passive: true });
    
    // Evento de toque final
    element.addEventListener('touchend', function(e) {
        const touchEndTime = Date.now();
        const touchDuration = touchEndTime - touchStartTime;
        const touchEndX = e.changedTouches[0].clientX;
        const touchEndY = e.changedTouches[0].clientY;
        
        // Verifica se foi um toque rápido (tap) e não um swipe
        const deltaX = Math.abs(touchEndX - touchStartX);
        const deltaY = Math.abs(touchEndY - touchStartY);
        
        if (touchDuration < 300 && deltaX < 10 && deltaY < 10) {
            e.preventDefault();
            e.stopPropagation();
            callback();
            }
    });
        
    // Evento de clique (para desktop e fallback)
    element.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        callback();
    });
}

/**
 * Controla a abertura dos modais
 */
document.addEventListener('DOMContentLoaded', function() {
    // Modal de Faltas
    const faltasMetricCard = document.getElementById('faltasMetricCard');
    addClickOrTouchEvent(faltasMetricCard, abrirModalFaltas);
    
    // Modal de Encontros Concluídos
    const encontrosConcluidosCard = document.getElementById('encontrosConcluidosCard');
    addClickOrTouchEvent(encontrosConcluidosCard, abrirModalEncontrosConcluidos);
    
    // Modal de Encontros sem Presença
    const encontrosSemPresencaCard = document.getElementById('encontrosSemPresencaCard');
    addClickOrTouchEvent(encontrosSemPresencaCard, abrirModalEncontrosSemPresenca);
    
    // Modal de Encontros não Concluídos
    const encontrosNaoConcluidosCard = document.getElementById('encontrosNaoConcluidosCard');
    addClickOrTouchEvent(encontrosNaoConcluidosCard, abrirModalEncontrosNaoConcluidos);
    
    // Fechar modais ao clicar no overlay
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                fecharModal(this.id);
            }
        });
    });
    
    // Fechar modais com ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modaisAbertos = document.querySelectorAll('.modal-overlay[style*="block"]');
            modaisAbertos.forEach(modal => {
                fecharModal(modal.id);
            });
        }
    });
});

// Variável para armazenar dados do modal de faltas
let dadosFaltasModal = null;
let dashboardPayloadCache = null;
let dashboardTurmaCache = 'todos';

function agruparFaltasDashboard(linhas) {
    if (!linhas || !linhas.length) {
        return [];
    }
    const grupos = {};
    linhas.forEach(f => {
        const id = String(f.id);
        if (!grupos[id]) {
            grupos[id] = {
                id: f.id,
                nome_completo: f.nome_completo,
                turma: f.turma,
                faltas: []
            };
        }
        let dataFmt = f.data_encontro;
        if (dataFmt && dataFmt.indexOf('/') === -1) {
            const d = new Date(dataFmt + 'T12:00:00');
            if (!isNaN(d.getTime())) {
                dataFmt = d.toLocaleDateString('pt-BR');
            }
        }
        grupos[id].faltas.push({
            encontro_id: f.encontro_id,
            data_encontro: dataFmt,
            tema: f.tema || f.tema_completo || ''
        });
    });
    return Object.values(grupos);
}

function podeUsarCacheFaltasDashboard(filtroTurma) {
    if (!dashboardPayloadCache || !dashboardPayloadCache.crismandos_com_faltas) {
        return false;
    }
    if (dashboardTurmaCache === 'todos') {
        return true;
    }
    return dashboardTurmaCache === filtroTurma;
}

/**
 * Abre o modal de faltas
 */
function abrirModalFaltas() {
    const modal = document.getElementById('modalFaltas');
    const content = document.getElementById('modalFaltasContent');
    const filtroSelect = document.getElementById('filtroTurmaFaltas');
    
    if (!modal || !content) return;
    
    // Define o filtro baseado no filtro atual do dashboard
    let filtroInicial = 'todos';
    if (turmaFiltroAtual && turmaFiltroAtual !== 'todos' && turmaFiltroAtual !== null) {
        filtroInicial = turmaFiltroAtual;
    }
    
    // Define o valor do select
    if (filtroSelect) {
        filtroSelect.value = filtroInicial;
    }
    
    // Mostra modal
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    if (podeUsarCacheFaltasDashboard(filtroInicial)) {
        dadosFaltasModal = agruparFaltasDashboard(dashboardPayloadCache.crismandos_com_faltas);
        filtroFaltasCarregado = dashboardTurmaCache === 'todos' ? 'todos' : dashboardTurmaCache;
        renderizarModalFaltas(dadosFaltasModal, filtroInicial);
        return;
    }
    
    // Mostra loading
    content.innerHTML = `
        <div class="modal-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Carregando dados...</p>
        </div>
    `;

    // Busca dados com o filtro atual do dashboard
    const url = `../controllers/buscar_faltas_modal.php${filtroInicial !== 'todos' ? '?turma=' + encodeURIComponent(filtroInicial) : ''}`;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                dadosFaltasModal = data.data;
                filtroFaltasCarregado = filtroInicial;
                renderizarModalFaltas(dadosFaltasModal, filtroInicial);
            } else {
                content.innerHTML = `
                    <div class="modal-empty-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>Erro</h3>
                        <p>${escapeHtml(data.message || 'Erro ao carregar dados')}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            content.innerHTML = `
                <div class="modal-empty-state">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Erro</h3>
                    <p>Erro ao carregar dados. Tente novamente.</p>
                </div>
            `;
            console.error('Erro ao buscar faltas:', error);
        });
}

// Variável para rastrear qual filtro foi usado para carregar os dados
let filtroFaltasCarregado = 'todos';

/**
 * Filtra o modal de faltas
 */
function filtrarModalFaltas() {
    const filtroSelect = document.getElementById('filtroTurmaFaltas');
    const content = document.getElementById('modalFaltasContent');
    
    if (!filtroSelect || !content) return;
    
    const turmaFiltro = filtroSelect.value;
    
    // Dados completos (turma "todos") permitem filtrar localmente
    if (dadosFaltasModal && (filtroFaltasCarregado === turmaFiltro || filtroFaltasCarregado === 'todos')) {
        renderizarModalFaltas(dadosFaltasModal, turmaFiltro);
        return;
    }
    
    // Precisa buscar novos dados
    // Mostra loading
    content.innerHTML = `
        <div class="modal-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Carregando dados...</p>
        </div>
    `;
    
    // Busca dados com o novo filtro
    const url = `../controllers/buscar_faltas_modal.php${turmaFiltro !== 'todos' ? '?turma=' + encodeURIComponent(turmaFiltro) : ''}`;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                dadosFaltasModal = data.data;
                filtroFaltasCarregado = turmaFiltro;
                renderizarModalFaltas(dadosFaltasModal, turmaFiltro);
            } else {
                content.innerHTML = `
                    <div class="modal-empty-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>Erro</h3>
                        <p>${escapeHtml(data.message || 'Erro ao carregar dados')}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            content.innerHTML = `
                <div class="modal-empty-state">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Erro</h3>
                    <p>Erro ao carregar dados. Tente novamente.</p>
                </div>
            `;
            console.error('Erro ao buscar faltas:', error);
        });
}

/**
 * Renderiza o conteúdo do modal de faltas
 */
function renderizarModalFaltas(faltas, turmaFiltro = 'todos') {
    const content = document.getElementById('modalFaltasContent');
    
    if (!faltas || faltas.length === 0) {
        content.innerHTML = `
            <div class="modal-empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Excelente!</h3>
                <p>Nenhum crismando possui faltas registradas nos encontros concluídos.</p>
            </div>
        `;
        return;
    }
    
    // Filtra por turma se necessário
    let faltasFiltradas = faltas;
    if (turmaFiltro !== 'todos') {
        const turmaMap = {
            'domingo_a': 'Domingo A',
            'domingo_b': 'Domingo B',
            'terca': 'Terça'
        };
        const turmaNome = turmaMap[turmaFiltro];
        if (turmaNome) {
            faltasFiltradas = faltas.filter(c => c.turma === turmaNome);
        }
    }
    
    // Ordena: Domingo A, Domingo B, Terça, depois por nome
    faltasFiltradas.sort((a, b) => {
        const ordemTurma = {
            'Domingo A': 1,
            'Domingo B': 2,
            'Terça': 3
        };
        const ordemA = ordemTurma[a.turma] || 99;
        const ordemB = ordemTurma[b.turma] || 99;
        
        if (ordemA !== ordemB) {
            return ordemA - ordemB;
    }
        
        return a.nome_completo.localeCompare(b.nome_completo);
    });
    
    if (faltasFiltradas.length === 0) {
        content.innerHTML = `
            <div class="modal-empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Nenhum resultado</h3>
                <p>Nenhum crismando com faltas encontrado para esta turma.</p>
            </div>
        `;
        return;
    }
    
    let html = '<div class="modal-faltas-list">';
    
    faltasFiltradas.forEach(crismando => {
        const turmaClass = crismando.turma.toLowerCase().replace(/\s+/g, '-');
        html += `
            <div class="modal-crismando-item">
                <div class="modal-crismando-header">
                    <span class="modal-crismando-name">${escapeHtml(crismando.nome_completo)}</span>
                    <span class="turma-badge turma-${turmaClass}">${escapeHtml(crismando.turma)}</span>
                </div>
                <div class="modal-faltas-encontros">
        `;
        
        crismando.faltas.forEach(falta => {
            // Mapeia a turma para o formato esperado pela lista_presenca.php
            const turmaParam = encodeURIComponent(crismando.turma);
            html += `
                <div class="modal-encontro-item">
                    <div class="modal-encontro-info">
                        <span class="modal-encontro-data">${escapeHtml(falta.data_encontro)}</span>
                        <span class="modal-encontro-tema">${escapeHtml(falta.tema)}</span>
                    </div>
                    <a href="lista_presenca.php?turma=${turmaParam}&encontro_id=${falta.encontro_id}" class="modal-encontro-link" target="_blank">
                        <i class="fas fa-external-link-alt"></i> Ver Lista
                    </a>
                </div>
            `;
        });
        
        html += `
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    content.innerHTML = html;
}

// Variável para armazenar dados do modal de encontros
let dadosEncontrosModal = null;
// Variável para rastrear qual filtro foi usado para carregar os dados de encontros
let filtroEncontrosCarregado = 'todos';

/**
 * Abre o modal de encontros concluídos
 */
function abrirModalEncontrosConcluidos() {
    const modal = document.getElementById('modalEncontrosConcluidos');
    const content = document.getElementById('modalEncontrosConcluidosContent');
    const filtroSelect = document.getElementById('filtroTurmaEncontros');
    
    if (!modal || !content) return;
    
    // Define o filtro baseado no filtro atual do dashboard
    let filtroInicial = 'todos';
    if (turmaFiltroAtual && turmaFiltroAtual !== 'todos' && turmaFiltroAtual !== null) {
        filtroInicial = turmaFiltroAtual;
    }
    
    // Define o valor do select
    if (filtroSelect) {
        filtroSelect.value = filtroInicial;
    }
    
    // Mostra modal
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    // Mostra loading
    content.innerHTML = `
        <div class="modal-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Carregando dados...</p>
        </div>
    `;
    
    // Busca dados com o filtro atual do dashboard
    const url = `../controllers/buscar_encontros_concluidos.php${filtroInicial !== 'todos' ? '?turma=' + encodeURIComponent(filtroInicial) : ''}`;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                dadosEncontrosModal = data.data;
                filtroEncontrosCarregado = filtroInicial;
                renderizarModalEncontrosConcluidos(dadosEncontrosModal, filtroInicial);
            } else {
                content.innerHTML = `
                    <div class="modal-empty-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>Erro</h3>
                        <p>${escapeHtml(data.message || 'Erro ao carregar dados')}</p>
                    </div>
                `;
    }
        })
        .catch(error => {
            content.innerHTML = `
                <div class="modal-empty-state">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Erro</h3>
                    <p>Erro ao carregar dados. Tente novamente.</p>
                </div>
            `;
            console.error('Erro ao buscar encontros:', error);
        });
}

/**
 * Filtra o modal de encontros
 */
function filtrarModalEncontros() {
    const filtroSelect = document.getElementById('filtroTurmaEncontros');
    const content = document.getElementById('modalEncontrosConcluidosContent');
    
    if (!filtroSelect || !content) return;
    
    const turmaFiltro = filtroSelect.value;
    
    // Se já temos os dados da turma específica carregados, usa renderização local
    if (dadosEncontrosModal && filtroEncontrosCarregado === turmaFiltro) {
        renderizarModalEncontrosConcluidos(dadosEncontrosModal, turmaFiltro);
        return;
    }
    
    // Precisa buscar novos dados
    // Mostra loading
    content.innerHTML = `
        <div class="modal-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Carregando dados...</p>
        </div>
    `;
    
    // Busca dados com o novo filtro
    const url = `../controllers/buscar_encontros_concluidos.php${turmaFiltro !== 'todos' ? '?turma=' + encodeURIComponent(turmaFiltro) : ''}`;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                dadosEncontrosModal = data.data;
                filtroEncontrosCarregado = turmaFiltro;
                renderizarModalEncontrosConcluidos(dadosEncontrosModal, turmaFiltro);
            } else {
                content.innerHTML = `
                    <div class="modal-empty-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>Erro</h3>
                        <p>${escapeHtml(data.message || 'Erro ao carregar dados')}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            content.innerHTML = `
                <div class="modal-empty-state">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Erro</h3>
                    <p>Erro ao carregar dados. Tente novamente.</p>
                </div>
            `;
            console.error('Erro ao buscar encontros:', error);
        });
}

/**
 * Renderiza o conteúdo do modal de encontros concluídos
 */
function renderizarModalEncontrosConcluidos(encontros, turmaFiltro = 'todos') {
    const content = document.getElementById('modalEncontrosConcluidosContent');
    
    if (!encontros || encontros.length === 0) {
        content.innerHTML = `
            <div class="modal-empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>Nenhum encontro concluído</h3>
                <p>Ainda não há encontros marcados como concluídos.</p>
            </div>
        `;
        return;
    }
    
    // Filtra por turma se necessário
    let encontrosFiltrados = encontros;
    if (turmaFiltro !== 'todos') {
        const turmaMap = {
            'domingo_a': 'Domingo A',
            'domingo_b': 'Domingo B',
            'terca': 'Terça'
        };
        const turmaNome = turmaMap[turmaFiltro];
        if (turmaNome) {
            encontrosFiltrados = encontros.filter(e => e.turma === turmaNome);
        }
    }
    
    // Ordena: Domingo A, Domingo B, Terça, depois por data (mais recente primeiro)
    encontrosFiltrados.sort((a, b) => {
        const ordemTurma = {
            'Domingo A': 1,
            'Domingo B': 2,
            'Terça': 3
        };
        const ordemA = ordemTurma[a.turma] || 99;
        const ordemB = ordemTurma[b.turma] || 99;
        
        if (ordemA !== ordemB) {
            return ordemA - ordemB;
    }
        
        // Se mesma turma, ordena por data (mais recente primeiro)
        const dataA = new Date(a.data_encontro);
        const dataB = new Date(b.data_encontro);
        return dataB - dataA;
    });
    
    if (encontrosFiltrados.length === 0) {
        content.innerHTML = `
            <div class="modal-empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>Nenhum resultado</h3>
                <p>Nenhum encontro concluído encontrado para esta turma.</p>
            </div>
        `;
        return;
    }
    
    let html = '<div class="modal-encontros-list">';
    
    encontrosFiltrados.forEach(encontro => {
        const turmaClass = encontro.turma.toLowerCase().replace(/\s+/g, '-');
        html += `
            <div class="modal-encontro-card">
                <div class="modal-encontro-card-header">
                    <span class="modal-encontro-card-data">${escapeHtml(encontro.data_formatada)}</span>
                    <span class="turma-badge turma-${turmaClass}">${escapeHtml(encontro.turma)}</span>
                </div>
                <div class="modal-encontro-card-tema">${escapeHtml(encontro.tema || 'Sem tema')}</div>
                <a href="lista_presenca.php?turma=${encodeURIComponent(encontro.turma)}&encontro_id=${encontro.id}" class="modal-encontro-link" style="margin-top: 12px; display: inline-block;">
                    <i class="fas fa-clipboard-check"></i> Ver Lista de Presença
                </a>
            </div>
        `;
    });
    
    html += '</div>';
    content.innerHTML = html;
}

/**
 * Fecha um modal
 */
function fecharModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

/**
 * Filtro de Turmas do Dashboard
 */
let turmaFiltroAtual = 'todos';

document.addEventListener('DOMContentLoaded', function() {
    const btnFiltro = document.getElementById('btnFiltroDashboard');
    const filtroDropdown = document.getElementById('filtroDropdown');
    const filtroOptions = document.querySelectorAll('.filtro-option');
    
    if (btnFiltro && filtroDropdown) {
        // Toggle do dropdown
        btnFiltro.addEventListener('click', function(e) {
            e.stopPropagation();
            const isVisible = filtroDropdown.style.display === 'block';
            filtroDropdown.style.display = isVisible ? 'none' : 'block';
        });
        
        // Fechar dropdown ao clicar fora
        document.addEventListener('click', function(e) {
            if (!btnFiltro.contains(e.target) && !filtroDropdown.contains(e.target)) {
                filtroDropdown.style.display = 'none';
            }
        });
        
        // Seleção de opção
        filtroOptions.forEach(option => {
            option.addEventListener('click', function(e) {
                e.stopPropagation();
                const turma = this.getAttribute('data-turma');
                
                // Remove active de todas as opções
                filtroOptions.forEach(opt => opt.classList.remove('active'));
                
                // Adiciona active na opção selecionada
                this.classList.add('active');
                
                // Atualiza texto do botão
                const texto = this.querySelector('span').textContent;
                document.getElementById('filtroAtivoTexto').textContent = texto;
                
                // Fecha dropdown
                filtroDropdown.style.display = 'none';
                
                // Atualiza filtro
                turmaFiltroAtual = turma;
                atualizarDashboard(turma);
            });
        });
        
        // Marca "Todos" como ativo por padrão
        const optionTodos = document.querySelector('.filtro-option[data-turma="todos"]');
        if (optionTodos) {
            optionTodos.classList.add('active');
        }
    }
});

/**
 * Atualiza os dados do dashboard via AJAX
 */
function atualizarDashboard(turma) {
    // Mostra loading nos cards (sem reduzir opacidade para não interferir na animação)
    const metricValues = document.querySelectorAll('.metric-value');
    metricValues.forEach(el => {
        el.style.transition = 'opacity 0.2s ease';
    });
    
    // Faz requisição AJAX
    fetch(`../controllers/buscar_dashboard.php?turma=${turma}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Erro na resposta do servidor');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                dashboardPayloadCache = data.data;
                dashboardTurmaCache = turma || 'todos';

                // Anima métricas principais
                const metricCrismandos = document.getElementById('metricCrismandos');
                const metricEncontrosConcluidos = document.getElementById('metricEncontrosConcluidos');
                const metricEncontrosProgramados = document.getElementById('metricEncontrosProgramados');
                const metricFaltas = document.getElementById('metricFaltas');
                const metricPresenca = document.getElementById('metricPresenca');
                
                if (metricCrismandos) {
                    animateCounter(metricCrismandos, data.data.total_crismandos, 800, false);
                }
                if (metricEncontrosConcluidos) {
                    animateCounter(metricEncontrosConcluidos, data.data.total_encontros_concluidos, 800, false);
                }
                if (metricEncontrosProgramados) {
                    animateCounter(metricEncontrosProgramados, data.data.total_encontros_programados, 800, false);
                }
                if (metricFaltas) {
                    animateCounter(metricFaltas, data.data.total_faltas, 800, false);
                }
                if (metricPresenca) {
                    animateCounter(metricPresenca, data.data.presenca_media, 800, true);
                }
                
                // Anima novas métricas
                const metricSemFaltas = document.getElementById('metricSemFaltas');
                const metricAlerta = document.getElementById('metricAlerta');
                const metricEncontrosSemPresenca = document.getElementById('metricEncontrosSemPresenca');
                
                if (metricSemFaltas) {
                    animateCounter(metricSemFaltas, data.data.crismandos_sem_faltas, 800, false);
                }
                if (metricAlerta) {
                    animateCounter(metricAlerta, data.data.crismandos_alerta, 800, false);
                }
                if (metricEncontrosSemPresenca) {
                    animateCounter(metricEncontrosSemPresenca, data.data.encontros_sem_presenca, 800, false);
                }
                
                // Anima nova métrica de encontros não concluídos
                const metricEncontrosNaoConcluidos = document.getElementById('metricEncontrosNaoConcluidos');
                if (metricEncontrosNaoConcluidos) {
                    animateCounter(metricEncontrosNaoConcluidos, data.data.encontros_nao_concluidos, 800, false);
                }
                
                // Atualiza links dos cards com filtro de turma
                const metricSemFaltasCard = document.getElementById('metricSemFaltasCard');
                const metricAlertaCard = document.getElementById('metricAlertaCard');
                
                // Atualiza links dos cards principais
                const metricCrismandosCard = document.querySelector('.metrics-primary a[href*="documentacao.php"]');
                const metricEncontrosCard = document.querySelector('.metrics-primary a[href*="encontros.php"]');
                const metricSemPresencaCard = document.querySelector('.metrics-secondary a[href*="lista_presenca.php"]');
                
                // Função para converter código de turma para nome
                function getTurmaNome(turmaCode) {
                    const turmaMap = {
                        'domingo_a': 'Domingo A',
                        'domingo_b': 'Domingo B',
                        'terca': 'Terça'
                    };
                    return turmaMap[turmaCode] || turmaCode;
                }
                
                if (metricSemFaltasCard) {
                    // Usa filtro de faltas separado
                    let url = 'documentacao.php?filtro_faltas=sem_falta';
                    if (turma && turma !== 'todos' && turma !== null) {
                        url += `&turma=${encodeURIComponent(getTurmaNome(turma))}`;
                    }
                    metricSemFaltasCard.href = url;
                }
                
                if (metricAlertaCard) {
                    // Usa filtro de faltas separado
                    let url = 'documentacao.php?filtro_faltas=3_mais';
                    if (turma && turma !== 'todos' && turma !== null) {
                        url += `&turma=${encodeURIComponent(getTurmaNome(turma))}`;
                    }
                    metricAlertaCard.href = url;
                }
                
                if (metricCrismandosCard) {
                    const turmaParam = turma === 'todos' || turma === null ? '' : `?turma=${encodeURIComponent(getTurmaNome(turma))}`;
                    metricCrismandosCard.href = `documentacao.php${turmaParam}`;
                }
                
                if (metricEncontrosCard) {
                    const turmaParam = turma === 'todos' || turma === null ? '' : `?turma=${encodeURIComponent(getTurmaNome(turma))}`;
                    metricEncontrosCard.href = `encontros.php${turmaParam}`;
                }
                
                if (metricSemPresencaCard) {
                    const turmaParam = turma === 'todos' || turma === null ? '' : `?turma=${encodeURIComponent(getTurmaNome(turma))}`;
                    metricSemPresencaCard.href = `lista_presenca.php${turmaParam}`;
                }
                
                // Atualiza contador de faltas
                document.getElementById('sectionCountFaltas').textContent = 
                    data.data.crismandos_com_faltas.length + ' registros encontrados';
                
                // Atualiza conteúdo de faltas
                atualizarFaltasContent(data.data.crismandos_com_faltas);
                
                // Atualiza comparativo entre turmas
                atualizarComparativo(data.data.comparativo_turmas, turma);
                
                // Remove transição após animação
                setTimeout(() => {
                metricValues.forEach(el => {
                        el.style.transition = '';
                });
                }, 900);
            } else {
                console.error('Erro ao atualizar dashboard:', data.message);
                // Restaura opacidade
                metricValues.forEach(el => {
                    el.style.opacity = '1';
                });
            }
        })
        .catch(error => {
            console.error('Erro ao buscar dados do dashboard:', error);
            // Restaura opacidade
            metricValues.forEach(el => {
                el.style.opacity = '1';
            });
        });
}

/**
 * Atualiza o conteúdo da seção de faltas
 */
function atualizarFaltasContent(crismandosComFaltas) {
    const faltasContent = document.getElementById('faltasContent');
    
    if (!faltasContent) return;
    
    if (crismandosComFaltas.length === 0) {
        faltasContent.innerHTML = `
            <div class="no-data-card">
                <i class="fas fa-check-circle"></i>
                <h4>Excelente!</h4>
                <p>Nenhum crismando possui faltas registradas nos encontros concluídos.</p>
            </div>
        `;
    } else {
        let html = '<div class="faltas-container">';
        let crismandoAtual = '';
        
        crismandosComFaltas.forEach((falta, index) => {
            if (crismandoAtual !== falta.nome_completo) {
                if (crismandoAtual !== '') {
                    html += '</div></div>';
                }
                crismandoAtual = falta.nome_completo;
                
                const turmaClass = falta.turma.toLowerCase().replace(/\s+/g, '-');
                html += `
                    <div class="crismando-faltas-card">
                        <div class="crismando-header">
                            <div class="crismando-info">
                                <h4>${escapeHtml(falta.nome_completo)}</h4>
                                <span class="turma-badge turma-${turmaClass}">
                                    ${escapeHtml(falta.turma)}
                                </span>
                            </div>
                        </div>
                        <div class="faltas-list">
                `;
            }
            
            const dataFormatada = new Date(falta.data_encontro).toLocaleDateString('pt-BR');
            html += `
                <div class="falta-item">
                    <div class="falta-info">
                        <a href="lista_presenca.php?encontro_id=${falta.encontro_id}" class="falta-link" title="Ver lista de presença deste encontro">
                            <span class="encontro-data">${dataFormatada}</span>
                            <span class="encontro-tema">${escapeHtml(falta.tema)}</span>
                        </a>
                    </div>
                    <span class="falta-count">${falta.faltas_no_encontro} falta${falta.faltas_no_encontro > 1 ? 's' : ''}</span>
                </div>
            `;
        });
        
        html += '</div></div></div>';
        faltasContent.innerHTML = html;
    }
}

/**
 * Atualiza o comparativo entre turmas
 */
function atualizarComparativo(comparativoTurmas, turmaFiltro) {
    const comparativoSection = document.getElementById('comparativoSection');
    const comparativoContent = document.getElementById('comparativoContent');
    
    if (!comparativoSection || !comparativoContent) return;
    
    // Só mostra comparativo quando filtro = todos
    if (turmaFiltro !== 'todos' && turmaFiltro !== null) {
        comparativoSection.style.display = 'none';
        return;
    }
    
    comparativoSection.style.display = 'block';
    
    if (!comparativoTurmas || comparativoTurmas.length === 0) {
        comparativoContent.innerHTML = `
            <div class="no-data-card">
                <i class="fas fa-info-circle"></i>
                <h4>Filtre por turma</h4>
                <p>Selecione "Todos" no filtro para ver o comparativo entre turmas.</p>
            </div>
        `;
        return;
    }
    
    let html = '<div class="comparativo-grid">';
    
    comparativoTurmas.forEach(comp => {
        const turmaClass = comp.turma.toLowerCase().replace(/\s+/g, '-');
        html += `
            <div class="comparativo-card">
                <div class="comparativo-header">
                    <h4>${escapeHtml(comp.turma)}</h4>
                    <span class="turma-badge turma-${turmaClass}">
                        ${escapeHtml(comp.turma)}
                    </span>
                </div>
                <div class="comparativo-metrics">
                    <div class="comparativo-metric">
                        <i class="fas fa-user-times"></i>
                        <span class="comparativo-label">Faltas</span>
                        <span class="comparativo-value">${comp.faltas}</span>
                    </div>
                    <div class="comparativo-metric">
                        <i class="fas fa-calendar-check"></i>
                        <span class="comparativo-label">Encontros Concluídos</span>
                        <span class="comparativo-value">${comp.encontros_concluidos}</span>
                    </div>
                    <div class="comparativo-metric">
                        <i class="fas fa-check-circle"></i>
                        <span class="comparativo-label">Sem Faltas</span>
                        <span class="comparativo-value">${comp.sem_faltas}</span>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    comparativoContent.innerHTML = html;
}

// Variáveis para armazenar dados dos novos modais
let dadosEncontrosSemPresencaModal = null;
let filtroEncontrosSemPresencaCarregado = 'todos';
let dadosEncontrosNaoConcluidosModal = null;
let filtroEncontrosNaoConcluidosCarregado = 'todos';

/**
 * Abre o modal de encontros sem presença
 */
function abrirModalEncontrosSemPresenca() {
    const modal = document.getElementById('modalEncontrosSemPresenca');
    const content = document.getElementById('modalEncontrosSemPresencaContent');
    const filtroSelect = document.getElementById('filtroTurmaEncontrosSemPresenca');
    
    if (!modal || !content) return;
    
    // Define o filtro baseado no filtro atual do dashboard
    let filtroInicial = 'todos';
    if (turmaFiltroAtual && turmaFiltroAtual !== 'todos' && turmaFiltroAtual !== null) {
        filtroInicial = turmaFiltroAtual;
    }
    
    // Define o valor do select
    if (filtroSelect) {
        filtroSelect.value = filtroInicial;
    }
    
    // Mostra modal
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    // Mostra loading
    content.innerHTML = `
        <div class="modal-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Carregando dados...</p>
        </div>
    `;
    
    // Busca dados com o filtro atual do dashboard
    const url = `../controllers/buscar_encontros_sem_presenca.php${filtroInicial !== 'todos' ? '?turma=' + encodeURIComponent(filtroInicial) : ''}`;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                dadosEncontrosSemPresencaModal = data.data;
                filtroEncontrosSemPresencaCarregado = filtroInicial;
                renderizarModalEncontrosSemPresenca(dadosEncontrosSemPresencaModal, filtroInicial);
            } else {
                content.innerHTML = `
                    <div class="modal-empty-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>Erro</h3>
                        <p>${escapeHtml(data.message || 'Erro ao carregar dados')}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            content.innerHTML = `
                <div class="modal-empty-state">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Erro</h3>
                    <p>Erro ao carregar dados. Tente novamente.</p>
                </div>
            `;
            console.error('Erro ao buscar encontros sem presença:', error);
        });
}

/**
 * Filtra o modal de encontros sem presença
 */
function filtrarModalEncontrosSemPresenca() {
    const filtroSelect = document.getElementById('filtroTurmaEncontrosSemPresenca');
    const content = document.getElementById('modalEncontrosSemPresencaContent');
    
    if (!filtroSelect || !content) return;
    
    const turmaFiltro = filtroSelect.value;
    
    // Se já temos os dados da turma específica carregados, usa renderização local
    if (dadosEncontrosSemPresencaModal && filtroEncontrosSemPresencaCarregado === turmaFiltro) {
        renderizarModalEncontrosSemPresenca(dadosEncontrosSemPresencaModal, turmaFiltro);
        return;
    }
    
    // Precisa buscar novos dados
    content.innerHTML = `
        <div class="modal-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Carregando dados...</p>
        </div>
    `;
    
    const url = `../controllers/buscar_encontros_sem_presenca.php${turmaFiltro !== 'todos' ? '?turma=' + encodeURIComponent(turmaFiltro) : ''}`;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                dadosEncontrosSemPresencaModal = data.data;
                filtroEncontrosSemPresencaCarregado = turmaFiltro;
                renderizarModalEncontrosSemPresenca(dadosEncontrosSemPresencaModal, turmaFiltro);
            } else {
                content.innerHTML = `
                    <div class="modal-empty-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>Erro</h3>
                        <p>${escapeHtml(data.message || 'Erro ao carregar dados')}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            content.innerHTML = `
                <div class="modal-empty-state">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Erro</h3>
                    <p>Erro ao carregar dados. Tente novamente.</p>
                </div>
            `;
            console.error('Erro ao buscar encontros sem presença:', error);
        });
}

/**
 * Renderiza o conteúdo do modal de encontros sem presença
 */
function renderizarModalEncontrosSemPresenca(encontros, turmaFiltro = 'todos') {
    const content = document.getElementById('modalEncontrosSemPresencaContent');
    
    if (!encontros || encontros.length === 0) {
        content.innerHTML = `
            <div class="modal-empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Excelente!</h3>
                <p>Todos os encontros concluídos possuem registro de presença.</p>
            </div>
        `;
        return;
    }
    
    // Filtra por turma se necessário
    let encontrosFiltrados = encontros;
    if (turmaFiltro !== 'todos') {
        const turmaMap = {
            'domingo_a': 'Domingo A',
            'domingo_b': 'Domingo B',
            'terca': 'Terça'
        };
        const turmaNome = turmaMap[turmaFiltro];
        if (turmaNome) {
            encontrosFiltrados = encontros.filter(e => e.turma === turmaNome);
        }
    }
    
    // Ordena: Domingo A, Domingo B, Terça, depois por data (mais recente primeiro)
    encontrosFiltrados.sort((a, b) => {
        const ordemTurma = {
            'Domingo A': 1,
            'Domingo B': 2,
            'Terça': 3
        };
        const ordemA = ordemTurma[a.turma] || 99;
        const ordemB = ordemTurma[b.turma] || 99;
        
        if (ordemA !== ordemB) {
            return ordemA - ordemB;
        }
        
        const dataA = new Date(a.data_encontro);
        const dataB = new Date(b.data_encontro);
        return dataB - dataA;
    });
    
    if (encontrosFiltrados.length === 0) {
        content.innerHTML = `
            <div class="modal-empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Nenhum resultado</h3>
                <p>Nenhum encontro sem presença encontrado para esta turma.</p>
            </div>
        `;
        return;
    }
    
    let html = '<div class="modal-encontros-list">';
    
    encontrosFiltrados.forEach(encontro => {
        const turmaClass = encontro.turma.toLowerCase().replace(/\s+/g, '-');
        html += `
            <div class="modal-encontro-card">
                <div class="modal-encontro-card-header">
                    <span class="modal-encontro-card-data">${escapeHtml(encontro.data_formatada)}</span>
                    <span class="turma-badge turma-${turmaClass}">${escapeHtml(encontro.turma)}</span>
                </div>
                <div class="modal-encontro-card-tema">${escapeHtml(encontro.tema || 'Sem tema')}</div>
                <a href="lista_presenca.php?turma=${encodeURIComponent(encontro.turma)}&encontro_id=${encontro.id}" class="modal-encontro-link" style="margin-top: 12px; display: inline-block;">
                    <i class="fas fa-clipboard-check"></i> Registrar Presença
                </a>
            </div>
        `;
    });
    
    html += '</div>';
    content.innerHTML = html;
}

/**
 * Abre o modal de encontros não concluídos
 */
function abrirModalEncontrosNaoConcluidos() {
    const modal = document.getElementById('modalEncontrosNaoConcluidos');
    const content = document.getElementById('modalEncontrosNaoConcluidosContent');
    const filtroSelect = document.getElementById('filtroTurmaEncontrosNaoConcluidos');
    
    if (!modal || !content) return;
    
    // Define o filtro baseado no filtro atual do dashboard
    let filtroInicial = 'todos';
    if (turmaFiltroAtual && turmaFiltroAtual !== 'todos' && turmaFiltroAtual !== null) {
        filtroInicial = turmaFiltroAtual;
    }
    
    // Define o valor do select
    if (filtroSelect) {
        filtroSelect.value = filtroInicial;
    }
    
    // Mostra modal
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    // Mostra loading
    content.innerHTML = `
        <div class="modal-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Carregando dados...</p>
        </div>
    `;
    
    // Busca dados com o filtro atual do dashboard
    const url = `../controllers/buscar_encontros_nao_concluidos.php${filtroInicial !== 'todos' ? '?turma=' + encodeURIComponent(filtroInicial) : ''}`;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                dadosEncontrosNaoConcluidosModal = data.data;
                filtroEncontrosNaoConcluidosCarregado = filtroInicial;
                renderizarModalEncontrosNaoConcluidos(dadosEncontrosNaoConcluidosModal, filtroInicial);
            } else {
                content.innerHTML = `
                    <div class="modal-empty-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>Erro</h3>
                        <p>${escapeHtml(data.message || 'Erro ao carregar dados')}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            content.innerHTML = `
                <div class="modal-empty-state">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Erro</h3>
                    <p>Erro ao carregar dados. Tente novamente.</p>
                </div>
            `;
            console.error('Erro ao buscar encontros não concluídos:', error);
        });
}

/**
 * Filtra o modal de encontros não concluídos
 */
function filtrarModalEncontrosNaoConcluidos() {
    const filtroSelect = document.getElementById('filtroTurmaEncontrosNaoConcluidos');
    const content = document.getElementById('modalEncontrosNaoConcluidosContent');
    
    if (!filtroSelect || !content) return;
    
    const turmaFiltro = filtroSelect.value;
    
    // Se já temos os dados da turma específica carregados, usa renderização local
    if (dadosEncontrosNaoConcluidosModal && filtroEncontrosNaoConcluidosCarregado === turmaFiltro) {
        renderizarModalEncontrosNaoConcluidos(dadosEncontrosNaoConcluidosModal, turmaFiltro);
        return;
    }
    
    // Precisa buscar novos dados
    content.innerHTML = `
        <div class="modal-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Carregando dados...</p>
        </div>
    `;
    
    const url = `../controllers/buscar_encontros_nao_concluidos.php${turmaFiltro !== 'todos' ? '?turma=' + encodeURIComponent(turmaFiltro) : ''}`;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                dadosEncontrosNaoConcluidosModal = data.data;
                filtroEncontrosNaoConcluidosCarregado = turmaFiltro;
                renderizarModalEncontrosNaoConcluidos(dadosEncontrosNaoConcluidosModal, turmaFiltro);
            } else {
                content.innerHTML = `
                    <div class="modal-empty-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>Erro</h3>
                        <p>${escapeHtml(data.message || 'Erro ao carregar dados')}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            content.innerHTML = `
                <div class="modal-empty-state">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Erro</h3>
                    <p>Erro ao carregar dados. Tente novamente.</p>
                </div>
            `;
            console.error('Erro ao buscar encontros não concluídos:', error);
        });
}

/**
 * Renderiza o conteúdo do modal de encontros não concluídos
 */
function renderizarModalEncontrosNaoConcluidos(encontros, turmaFiltro = 'todos') {
    const content = document.getElementById('modalEncontrosNaoConcluidosContent');
    
    if (!encontros || encontros.length === 0) {
        content.innerHTML = `
            <div class="modal-empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Excelente!</h3>
                <p>Todos os encontros passados foram concluídos.</p>
            </div>
        `;
        return;
    }
    
    // Filtra por turma se necessário
    let encontrosFiltrados = encontros;
    if (turmaFiltro !== 'todos') {
        const turmaMap = {
            'domingo_a': 'Domingo A',
            'domingo_b': 'Domingo B',
            'terca': 'Terça'
        };
        const turmaNome = turmaMap[turmaFiltro];
        if (turmaNome) {
            encontrosFiltrados = encontros.filter(e => e.turma === turmaNome);
        }
    }
    
    // Ordena apenas por data crescente (mais antiga primeiro)
    encontrosFiltrados.sort((a, b) => {
        const dataA = new Date(a.data_encontro);
        const dataB = new Date(b.data_encontro);
        return dataA - dataB; // Crescente: mais antiga primeiro
    });
    
    if (encontrosFiltrados.length === 0) {
        content.innerHTML = `
            <div class="modal-empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Nenhum resultado</h3>
                <p>Nenhum encontro não concluído encontrado para esta turma.</p>
            </div>
        `;
        return;
    }
    
    let html = '<div class="modal-encontros-list">';
    
    encontrosFiltrados.forEach(encontro => {
        const turmaClass = encontro.turma.toLowerCase().replace(/\s+/g, '-');
        html += `
            <div class="modal-encontro-card">
                <div class="modal-encontro-card-header">
                    <span class="modal-encontro-card-data">${escapeHtml(encontro.data_formatada)}</span>
                    <span class="turma-badge turma-${turmaClass}">${escapeHtml(encontro.turma)}</span>
                </div>
                <div class="modal-encontro-card-tema">${escapeHtml(encontro.tema || 'Sem tema')}</div>
                <a href="lista_presenca.php?turma=${encodeURIComponent(encontro.turma)}&encontro_id=${encontro.id}" class="modal-encontro-link" style="margin-top: 12px; display: inline-block;">
                    <i class="fas fa-clipboard-check"></i> Registrar Presença e Concluir
                </a>
            </div>
        `;
    });
    
    html += '</div>';
    content.innerHTML = html;
}

/**
 * Escapa HTML para prevenir XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}


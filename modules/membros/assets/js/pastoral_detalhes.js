/**
 * JavaScript para Página de Detalhes da Pastoral
 * Módulo de Cadastro de Membros
 */

// Estado da página com cache
let PastoralState = {
    pastoral: null,
    membros: [],
    eventos: [],
    /** Catálogo de funções (membros_funcoes) para o select na tabela */
    funcoesCatalogo: [],
    // Cache local
    cache: new Map(),
    cacheValidoPor: 5 * 60 * 1000 // 5 minutos
};

function escHtml(str) {
    if (str == null || str === undefined) return '';
    const s = String(str);
    return window.Sanitizer ? window.Sanitizer.escapeHtml(s) : s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
}

function pastoralDetalhesMostrarColunaAcoes() {
    const pm = window.PermissionsManager;
    if (!pm || !pm.initialized) {
        return true;
    }
    return typeof pm.canViewPastoralDetalhesAcoes === 'function'
        ? pm.canViewPastoralDetalhesAcoes()
        : !(pm.isParishMember === true || pm.userRole === 'Membro');
}

function pastoralDetalhesColspanMembros() {
    return pastoralDetalhesMostrarColunaAcoes() ? 6 : 5;
}

function pastoralDetalhesColspanEventos() {
    return pastoralDetalhesMostrarColunaAcoes() ? 6 : 5;
}

// Sistema de cache
function obterDoCache(key) {
    const cached = PastoralState.cache.get(key);
    if (!cached) return null;
    
    const agora = Date.now();
    if (agora - cached.timestamp > PastoralState.cacheValidoPor) {
        PastoralState.cache.delete(key);
        return null;
    }
    
    return cached.data;
}

function salvarNoCache(key, data) {
    PastoralState.cache.set(key, {
        data: data,
        timestamp: Date.now()
    });
}

/**
 * Carrega dados da pastoral com cache e otimização
 */
async function carregarDadosPastoral(pastoralId) {
    try {
        console.log('Carregando dados da pastoral:', pastoralId);
        
        // Verificar cache primeiro
        const cached = obterDoCache('pastoral-' + pastoralId);
        if (cached) {
            console.log('Usando dados do cache');
            aplicarDadosCached(cached);
            return;
        }
        
        // Carregar todos os dados em paralelo para melhor performance
        const [pastoralResponse, membrosResponse, eventosResponse, funcoesResponse] = await Promise.all([
            fetch(`api/pastorais/${pastoralId}`),
            fetch(`api/pastorais/${pastoralId}/membros`),
            fetch(`api/pastorais/${pastoralId}/eventos`),
            fetch('api/funcoes/listar')
        ]);
        
        // ===== LOGS DETALHADOS PARA DEBUG =====
        console.log('=== VERIFICAÇÃO DE RESPOSTAS ===');
        console.log('1. Pastoral Response:', {
            ok: pastoralResponse.ok,
            status: pastoralResponse.status,
            statusText: pastoralResponse.statusText,
            contentType: pastoralResponse.headers.get('content-type'),
            url: pastoralResponse.url
        });
        console.log('2. Membros Response:', {
            ok: membrosResponse.ok,
            status: membrosResponse.status,
            statusText: membrosResponse.statusText,
            contentType: membrosResponse.headers.get('content-type'),
            url: membrosResponse.url
        });
        console.log('3. Eventos Response:', {
            ok: eventosResponse.ok,
            status: eventosResponse.status,
            statusText: eventosResponse.statusText,
            contentType: eventosResponse.headers.get('content-type'),
            url: eventosResponse.url
        });
        
        // Verificar se as respostas são válidas antes de parsear
        if (!pastoralResponse.ok) {
            const errorText = await pastoralResponse.text();
            console.error('✗ ERRO HTTP ao carregar pastoral:', pastoralResponse.status, errorText);
            throw new Error(`Erro HTTP ao carregar pastoral: ${pastoralResponse.status}`);
        }
        if (!membrosResponse.ok) {
            const errorText = await membrosResponse.text();
            console.error('✗ ERRO HTTP ao carregar membros:', membrosResponse.status, errorText);
            throw new Error(`Erro HTTP ao carregar membros: ${membrosResponse.status}`);
        }
        if (!eventosResponse.ok) {
            const errorText = await eventosResponse.text();
            console.error('✗ ERRO HTTP ao carregar eventos:', eventosResponse.status, errorText);
            throw new Error(`Erro HTTP ao carregar eventos: ${eventosResponse.status}`);
        }
        
        // Ler conteúdo como texto primeiro para verificar
        const pastoralText = await pastoralResponse.text();
        const membrosText = await membrosResponse.text();
        const eventosText = await eventosResponse.text();
        const funcoesText = await funcoesResponse.text();
        
        console.log('=== CONTEÚDO DAS RESPOSTAS (primeiros 200 chars) ===');
        console.log('1. Pastoral:', pastoralText.substring(0, 200));
        console.log('2. Membros:', membrosText.substring(0, 200));
        console.log('3. Eventos:', eventosText.substring(0, 200));
        
        // Tentar parsear JSON e verificar se é válido
        let pastoralJson, membrosJson, eventosJson, funcoesJson;
        
        try {
            pastoralJson = JSON.parse(pastoralText);
            console.log('✓ Pastoral JSON válido');
        } catch (e) {
            console.error('✗ ERRO ao parsear Pastoral JSON:', e.message);
            console.error('Resposta completa Pastoral:', pastoralText);
            throw new Error(`Erro ao parsear resposta da pastoral: ${e.message}`);
        }
        
        try {
            membrosJson = JSON.parse(membrosText);
            console.log('✓ Membros JSON válido');
        } catch (e) {
            console.error('✗ ERRO ao parsear Membros JSON:', e.message);
            console.error('Resposta completa Membros:', membrosText);
            throw new Error(`Erro ao parsear resposta dos membros: ${e.message}`);
        }
        
        try {
            eventosJson = JSON.parse(eventosText);
            console.log('✓ Eventos JSON válido');
        } catch (e) {
            console.error('✗ ERRO ao parsear Eventos JSON:', e.message);
            console.error('Resposta completa Eventos:', eventosText);
            throw new Error(`Erro ao parsear resposta dos eventos: ${e.message}`);
        }

        try {
            funcoesJson = JSON.parse(funcoesText);
        } catch (e) {
            console.warn('Funções: resposta não JSON, usando lista vazia');
            funcoesJson = { success: false, data: [] };
        }
        
        console.log('=== TODAS AS RESPOSTAS SÃO JSON VÁLIDO ===');
        
        if (!pastoralJson.success) {
            mostrarNotificacao('Erro ao carregar dados da pastoral', 'error');
            return;
        }
        
        // Armazenar dados
        PastoralState.pastoral = pastoralJson.data;
        PastoralState.membros = membrosJson.success ? (membrosJson.data || []) : [];
        PastoralState.eventos = eventosJson.success ? (eventosJson.data || []) : [];
        PastoralState.funcoesCatalogo = (funcoesJson && funcoesJson.success && Array.isArray(funcoesJson.data))
            ? funcoesJson.data
            : [];
        
        // Salvar no cache
        const dadosParaCache = {
            pastoral: PastoralState.pastoral,
            membros: PastoralState.membros,
            eventos: PastoralState.eventos,
            funcoesCatalogo: PastoralState.funcoesCatalogo
        };
        salvarNoCache('pastoral-' + pastoralId, dadosParaCache);
        
        // Atualizar interface
        atualizarInterface();
        
        // Garantir que os contadores sejam atualizados após um pequeno delay
        // (para caso os elementos ainda não estejam no DOM)
        setTimeout(() => {
            atualizarTabelaMembros();
            atualizarTabelaEventos();
        }, 200);
        
    } catch (error) {
        console.error('Erro ao carregar dados da pastoral:', error);
        mostrarNotificacao('Erro ao carregar dados da pastoral: ' + error.message, 'error');
        
        // Mesmo em caso de erro, tentar atualizar contadores com valores vazios
        PastoralState.membros = [];
        PastoralState.eventos = [];
        setTimeout(() => {
            atualizarTabelaMembros();
            atualizarTabelaEventos();
        }, 200);
    }
}

/**
 * Aplica dados do cache
 */
function aplicarDadosCached(dados) {
    PastoralState.pastoral = dados.pastoral;
    PastoralState.membros = dados.membros || [];
    PastoralState.eventos = dados.eventos || [];
    PastoralState.funcoesCatalogo = dados.funcoesCatalogo || [];
    atualizarInterface();
    
    // Garantir que os contadores sejam atualizados após aplicar cache
    setTimeout(() => {
        atualizarTabelaMembros();
        atualizarTabelaEventos();
    }, 100);
}

/**
 * Atualiza toda a interface
 */
function atualizarInterface() {
    // Preencher informações básicas
    const nomeEl = document.getElementById('pastoral-nome');
    const descEl = document.getElementById('pastoral-descricao');
    if (nomeEl) nomeEl.textContent = PastoralState.pastoral?.nome || 'Carregando...';
    if (descEl) descEl.textContent = PastoralState.pastoral?.finalidade_descricao || 'Sem descrição';
    
    // Atualizar todas as seções
    atualizarMetricas();
    atualizarInfoPastoral();
    atualizarTabelaMembros(); // Já atualiza o contador internamente
    atualizarTabelaEventos(); // Já atualiza o contador internamente
    atualizarCoordenadores();
    // Carregar gráfico de faixa etária após um pequeno delay para garantir que o DOM está pronto
    setTimeout(() => {
        carregarFaixaEtariaPastoral();
    }, 300);
}

/**
 * Carrega membros da pastoral
 */
async function carregarMembrosPastoral(pastoralId) {
    try {
        const response = await fetch(`api/pastorais/${pastoralId}/membros`);
        const data = await response.json();
        
        if (data.success) {
            PastoralState.membros = data.data || [];
            atualizarTabelaMembros();
            atualizarMetricas(); // Atualizar métricas também
        } else {
            PastoralState.membros = [];
            atualizarTabelaMembros();
        }
    } catch (error) {
        console.error('Erro ao carregar membros:', error);
        PastoralState.membros = [];
        atualizarTabelaMembros();
    }
}

/**
 * Carrega eventos da pastoral
 */
async function carregarEventosPastoral(pastoralId) {
    try {
        const response = await fetch(`api/pastorais/${pastoralId}/eventos`);
        const data = await response.json();
        
        if (data.success) {
            PastoralState.eventos = data.data || [];
            atualizarTabelaEventos();
            atualizarMetricas(); // Atualizar métricas também
        } else {
            PastoralState.eventos = [];
            atualizarTabelaEventos();
        }
    } catch (error) {
        console.error('Erro ao carregar eventos:', error);
        PastoralState.eventos = [];
        atualizarTabelaEventos();
    }
}

/**
 * Atualiza métricas da página
 */
function atualizarMetricas() {
    const totalMembros = PastoralState.membros.length;
    const membrosAtivos = PastoralState.membros.filter(m => m.status_vinculo === 'ativo').length;
    
    // Contar coordenadores (coordenador + vice-coordenador)
    let totalCoordenadores = 0;
    if (PastoralState.pastoral?.coordenador_id) totalCoordenadores++;
    if (PastoralState.pastoral?.vice_coordenador_id) totalCoordenadores++;
    
    const totalEventos = PastoralState.eventos.length;
    
    document.getElementById('total-membros').textContent = totalMembros;
    document.getElementById('membros-ativos').textContent = membrosAtivos;
    document.getElementById('total-coordenadores').textContent = totalCoordenadores;
    document.getElementById('total-eventos').textContent = totalEventos;
    
    // Atualizar informações da pastoral
    atualizarInfoPastoral();
}

/**
 * Atualiza informações da pastoral
 */
function atualizarInfoPastoral() {
    const pastoral = PastoralState.pastoral;
    if (!pastoral) return;
    
    const infoGrid = document.getElementById('info-pastoral');
    let html = '';
    
    if (pastoral.email) {
        html += `
            <div class="info-item">
                <div class="icon" style="background: linear-gradient(135deg, #9d8bb5, #7d6d95);">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="content">
                    <div class="label">Email</div>
                    <div class="value">${pastoral.email}</div>
                </div>
            </div>
        `;
    }
    
    if (pastoral.whatsapp) {
        html += `
            <div class="info-item">
                <div class="icon" style="background: linear-gradient(135deg, #11998e, #38ef7d);">
                    <i class="fab fa-whatsapp"></i>
                </div>
                <div class="content">
                    <div class="label">WhatsApp</div>
                    <div class="value">${pastoral.whatsapp}</div>
                </div>
            </div>
        `;
    }
    
    if (pastoral.tipo) {
        html += `
            <div class="info-item">
                <div class="icon" style="background: linear-gradient(135deg, #fa709a, #fee140);">
                    <i class="fas fa-tag"></i>
                </div>
                <div class="content">
                    <div class="label">Tipo</div>
                    <div class="value">${pastoral.tipo}</div>
                </div>
            </div>
        `;
    }
    
    const comunidadeLabel = pastoral.comunidade_ou_capelania || pastoral.comunidade;
    if (comunidadeLabel) {
        html += `
            <div class="info-item">
                <div class="icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                    <i class="fas fa-building"></i>
                </div>
                <div class="content">
                    <div class="label">Comunidade/Capela</div>
                    <div class="value">${comunidadeLabel}</div>
                </div>
            </div>
        `;
    }
    
    infoGrid.innerHTML = html || '<p>Nenhuma informação adicional disponível.</p>';
}

/**
 * Monta célula de função (somente texto; edição pelo botão em Ações).
 */
function renderCelulaFuncaoMembro(membro) {
    const pastoral = PastoralState.pastoral;
    const cid = pastoral && pastoral.coordenador_id ? String(pastoral.coordenador_id).trim() : '';
    const vidVice = pastoral && pastoral.vice_coordenador_id ? String(pastoral.vice_coordenador_id).trim() : '';
    const mid = String(membro.id).trim();
    const isCoordenacao = (cid && cid === mid) || (vidVice && vidVice === mid);

    if (isCoordenacao) {
        return `<span class="text-muted small" title="Liderança definida no cadastro da pastoral">${escHtml(membro.funcao || '-')}</span>`;
    }
    return escHtml(membro.funcao || '-');
}

/**
 * Atualiza função do membro na pastoral (API).
 * @returns {Promise<boolean>}
 */
async function atualizarFuncaoMembroPastoral(membroId, funcaoId) {
    const pastoralId = PastoralState.pastoral && PastoralState.pastoral.id;
    if (!pastoralId) return false;

    try {
        const response = await fetch('api/pastorais/atualizar-funcao-membro', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                pastoral_id: pastoralId,
                membro_id: membroId,
                funcao_id: funcaoId
            })
        });
        const result = await response.json();
        if (result.success) {
            mostrarNotificacao('Função atualizada.', 'success');
            PastoralState.cache.delete('pastoral-' + pastoralId);
            await carregarMembrosPastoral(pastoralId);
            atualizarCoordenadores();
            return true;
        }
        mostrarNotificacao(result.error || 'Erro ao atualizar função', 'error');
        return false;
    } catch (e) {
        console.error(e);
        mostrarNotificacao('Erro ao atualizar função: ' + e.message, 'error');
        return false;
    }
}

/**
 * Atualiza tabela de membros
 */
function atualizarTabelaMembros() {
    const tbody = document.getElementById('tabela-membros');
    if (!tbody) return;
    
    const membros = Array.isArray(PastoralState.membros) ? PastoralState.membros : [];
    
    const colspanMembros = pastoralDetalhesColspanMembros();
    const mostrarAcoes = pastoralDetalhesMostrarColunaAcoes();

    if (membros.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="${colspanMembros}" class="text-center text-muted">
                    <i class="fas fa-users"></i> Nenhum membro encontrado
                </td>
            </tr>
        `;
        
        // Atualizar contador
        const totalMembros = document.getElementById('total-membros-pastoral');
        if (totalMembros) {
            totalMembros.textContent = '0 membros';
        }
        return;
    }
    
    tbody.innerHTML = membros.map(membro => {
        const pastoral = PastoralState.pastoral;
        const cid = pastoral && pastoral.coordenador_id ? String(pastoral.coordenador_id).trim() : '';
        const vidVice = pastoral && pastoral.vice_coordenador_id ? String(pastoral.vice_coordenador_id).trim() : '';
        const mid = String(membro.id).trim();
        const isCoordenacao = (cid && cid === mid) || (vidVice && vidVice === mid);
        const podeEditarFuncao = mostrarAcoes && (!window.PermissionsManager || window.PermissionsManager.canManagePastoralMembros());
        const btnDefinirFuncao = (!isCoordenacao && podeEditarFuncao)
            ? `<button type="button" class="btn btn-sm btn-outline-primary btn-definir-funcao-membro-pastoral" onclick="abrirModalDefinirFuncaoMembro('${membro.id}')" title="Definir função">
                    <i class="fas fa-user-tag"></i>
                </button>`
            : '';
        const colunaAcoes = mostrarAcoes
            ? `<td>
                <div class="d-flex gap-1">
                <button type="button" class="btn btn-sm btn-secondary" onclick="visualizarMembro('${membro.id}')" title="Visualizar">
                    <i class="fas fa-eye"></i>
                </button>
                ${btnDefinirFuncao}
                <button type="button" class="btn btn-sm btn-danger btn-remover-membro-pastoral" 
                        data-membro-id="${membro.id}"
                        data-membro-nome="${(window.Sanitizer ? window.Sanitizer.escapeHtml(membro.nome_completo || 'este membro') : (membro.nome_completo || 'este membro'))}"
                        title="Remover da Pastoral">
                    <i class="fas fa-user-minus"></i>
                </button>
                </div>
            </td>`
            : '';

        return `
        <tr>
            <td>
                <div class="d-flex align-items-center">
                    <div class="avatar me-2">
                        <i class="fas fa-user-circle fa-2x text-muted"></i>
                    </div>
                    <div>
                        <strong>${window.Sanitizer ? window.Sanitizer.escapeHtml(membro.nome_completo || '-') : (membro.nome_completo || '-')}</strong>
                        ${membro.apelido ? `<br><small class="text-muted">${window.Sanitizer ? window.Sanitizer.escapeHtml(membro.apelido) : membro.apelido}</small>` : ''}
                    </div>
                </div>
            </td>
            <td style="text-align: left;">${membro.email ? `<i class="fas fa-envelope"></i> ${window.Sanitizer ? window.Sanitizer.escapeHtml(membro.email) : membro.email}` : '-'}</td>
            <td style="text-align: left;">${membro.telefone ? `<i class="fas fa-phone"></i> ${window.Sanitizer ? window.Sanitizer.escapeHtml(membro.telefone) : membro.telefone}` : '-'}</td>
            <td>${renderCelulaFuncaoMembro(membro)}</td>
            <td><span class="badge badge-${getStatusClass(membro.status)}">${getStatusText(membro.status)}</span></td>
            ${colunaAcoes}
        </tr>
    `;
    }).join('');
    
    const tabelaMembros = document.getElementById('tabela-membros');
    if (tabelaMembros && mostrarAcoes) {
        if (tabelaMembros._delegacaoTabelaMembros) {
            tabelaMembros.removeEventListener('click', tabelaMembros._delegacaoTabelaMembros.click);
        }

        const onClick = function(e) {
            const btn = e.target.closest('.btn-remover-membro-pastoral');
            if (btn) {
                e.preventDefault();
                const membroId = btn.dataset.membroId;
                const membroNome = btn.dataset.membroNome;
                removerMembroPastoral(membroId, membroNome);
            }
        };

        tabelaMembros.addEventListener('click', onClick);
        tabelaMembros._delegacaoTabelaMembros = { click: onClick };
    }
    
    // Atualizar contador - sempre atualizar, mesmo se elemento não existir ainda
    const totalMembros = document.getElementById('total-membros-pastoral');
    
    if (window.PermissionsManager && typeof PermissionsManager.applyPastoralDetalhesAcoesColumn === 'function') {
        PermissionsManager.applyPastoralDetalhesAcoesColumn();
    }
    if (window.PermissionsManager && typeof PermissionsManager.applyPermissionControls === 'function') {
        PermissionsManager.applyPermissionControls();
    }
    if (totalMembros) {
        const total = membros.length;
        const texto = total === 1 ? '1 membro' : `${total} membros`;
        totalMembros.textContent = texto;
    } else {
        // Se o elemento não existe ainda, tentar novamente após um pequeno delay
        setTimeout(() => {
            const el = document.getElementById('total-membros-pastoral');
            if (el) {
                const total = membros.length;
                const texto = total === 1 ? '1 membro' : `${total} membros`;
                el.textContent = texto;
            }
        }, 100);
    }
}

/**
 * Atualiza tabela de eventos
 */
function atualizarTabelaEventos() {
    const tbody = document.getElementById('tabela-eventos');
    if (!tbody) return;
    
    const eventos = Array.isArray(PastoralState.eventos) ? PastoralState.eventos : [];
    const colspanEventos = pastoralDetalhesColspanEventos();
    const mostrarAcoes = pastoralDetalhesMostrarColunaAcoes();
    
    if (eventos.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="${colspanEventos}" class="text-center text-muted">
                    <i class="fas fa-calendar"></i> Nenhum evento encontrado
                </td>
            </tr>
        `;
        
        // Atualizar contador
        const totalEventos = document.getElementById('total-eventos-pastoral');
        if (totalEventos) {
            totalEventos.textContent = '0 eventos';
        }
        return;
    }
    
    tbody.innerHTML = eventos.map(evento => {
        const colunaAcoes = mostrarAcoes
            ? `<td>
                <div class="d-flex gap-1">
                <button class="btn btn-sm btn-primary" onclick="verDetalhesEvento('${evento.id}')" title="Ver Detalhes">
                    <i class="fas fa-eye"></i>
                </button>
                <button class="btn btn-sm btn-warning btn-editar-evento" onclick="editarEvento('${evento.id}')" title="Editar">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-sm btn-danger btn-excluir-evento" onclick="excluirEvento('${evento.id}')" title="Excluir">
                    <i class="fas fa-trash"></i>
                </button>
                </div>
            </td>`
            : '';

        return `
        <tr>
            <td>${formatarData(evento.data)}</td>
            <td style="text-align: left;"><strong>${window.Sanitizer ? window.Sanitizer.escapeHtml(evento.nome || '-') : (evento.nome || '-')}</strong></td>
            <td style="text-align: left;"><span class="badge badge-secondary">${window.Sanitizer ? window.Sanitizer.escapeHtml(evento.tipo || '-') : (evento.tipo || '-')}</span></td>
            <td style="text-align: left;"><i class="fas fa-clock"></i> ${evento.horario ? evento.horario.substring(0, 5) : '-'}</td>
            <td style="text-align: left;"><i class="fas fa-map-marker-alt"></i> ${evento.local ? (window.Sanitizer ? window.Sanitizer.escapeHtml(evento.local) : evento.local) : '-'}</td>
            ${colunaAcoes}
        </tr>
    `;
    }).join('');
    
    if (window.PermissionsManager && typeof PermissionsManager.applyPastoralDetalhesAcoesColumn === 'function') {
        PermissionsManager.applyPastoralDetalhesAcoesColumn();
    }
    if (window.PermissionsManager && typeof PermissionsManager.applyPermissionControls === 'function') {
        PermissionsManager.applyPermissionControls();
    }
    
    // Atualizar contador - sempre atualizar, mesmo se elemento não existir ainda
    const totalEventos = document.getElementById('total-eventos-pastoral');
    if (totalEventos) {
        const total = eventos.length;
        const texto = total === 1 ? '1 evento' : `${total} eventos`;
        totalEventos.textContent = texto;
    } else {
        // Se o elemento não existe ainda, tentar novamente após um pequeno delay
        setTimeout(() => {
            const el = document.getElementById('total-eventos-pastoral');
            if (el) {
                const total = eventos.length;
                const texto = total === 1 ? '1 evento' : `${total} eventos`;
                el.textContent = texto;
            }
        }, 100);
    }
}

// Variável global para evento em edição
let eventoEditando = null;

/**
 * Abre modal para criar novo evento
 */
function abrirModalEvento(evento = null) {
    const isEdicao = evento !== null;
    if (window.PermissionsManager && !PermissionsManager.permissions.pastorais.manage_eventos) {
        PermissionsManager.showPermissionError(isEdicao ? 'editar eventos da pastoral' : 'criar eventos na pastoral');
        return;
    }

    eventoEditando = evento;
    
    const modalHTML = `
        <div id="modal-evento" class="modal fade show" style="display: block;">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-calendar"></i> ${isEdicao ? 'Editar Evento' : 'Novo Evento'}
                        </h5>
                        <button type="button" class="close" onclick="fecharModalEvento()" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="form-evento">
                            <div class="form-row">
                                <div class="form-group col-md-8">
                                    <label for="evento-nome">Nome do Evento *</label>
                                    <input type="text" class="form-control" id="evento-nome" name="nome" required 
                                           value="${evento ? (evento.nome || '') : ''}" 
                                           placeholder="Ex: Reunião Mensal">
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="evento-tipo">Tipo</label>
                                    <input type="text" class="form-control" id="evento-tipo" name="tipo" 
                                           value="${evento ? (evento.tipo || '') : ''}" 
                                           placeholder="Ex: Reunião, Tarde de Recreação">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="evento-data">Data do Evento *</label>
                                    <input type="date" class="form-control" id="evento-data" name="data_evento" required 
                                           value="${evento ? (evento.data || '') : ''}">
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="evento-horario">Horário</label>
                                    <input type="time" class="form-control" id="evento-horario" name="horario" 
                                           value="${evento && evento.horario ? evento.horario.substring(0, 5) : ''}">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="evento-local">Local</label>
                                    <input type="text" class="form-control" id="evento-local" name="local" 
                                           value="${evento ? (evento.local || '') : ''}" 
                                           placeholder="Ex: Sala de Reuniões">
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="evento-responsavel">Responsável</label>
                                    <div class="autocomplete-wrapper">
                                        <input type="text" class="form-control autocomplete-input" 
                                               id="evento-responsavel" 
                                               name="responsavel_nome" 
                                               autocomplete="off"
                                               value="${evento && evento.responsavel_nome ? (evento.responsavel_nome || '') : ''}" 
                                               placeholder="Digite o nome do responsável..." 
                                               onkeyup="buscarMembrosAutocomplete('evento-responsavel', event)"
                                               onblur="fecharAutocomplete('evento-responsavel')"
                                               onfocus="if(this.value) buscarMembrosAutocomplete('evento-responsavel', event)">
                                        <input type="hidden" id="evento-responsavel-id" name="responsavel_id" 
                                               value="${evento ? (evento.responsavel_id || '') : ''}">
                                        <div class="autocomplete-dropdown" id="evento-responsavel-dropdown"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group col-md-12">
                                    <label for="evento-descricao">Descrição</label>
                                    <textarea class="form-control" id="evento-descricao" name="descricao" rows="3" 
                                              placeholder="Descrição do evento...">${evento ? (evento.descricao || '') : ''}</textarea>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="fecharModalEvento()">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="button" class="btn btn-primary" onclick="salvarEvento()">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show" onclick="fecharModalEvento()"></div>
    `;
    
    // Remover modal anterior se existir
    const modalAnterior = document.getElementById('modal-evento');
    if (modalAnterior) {
        modalAnterior.remove();
        document.querySelector('.modal-backdrop')?.remove();
    }
    
    // Adicionar modal
    const container = document.getElementById('modal-container');
    if (container) {
        container.innerHTML = modalHTML;
    } else {
        document.body.insertAdjacentHTML('beforeend', modalHTML);
    }
    
    // Focar no primeiro campo
    setTimeout(() => {
        document.getElementById('evento-nome').focus();
    }, 100);
}

/**
 * Fecha modal de evento
 */
function fecharModalEvento() {
    const modal = document.getElementById('modal-evento');
    const backdrop = document.querySelector('.modal-backdrop');
    if (modal) modal.remove();
    if (backdrop) backdrop.remove();
    eventoEditando = null;
}

/**
 * Salva evento (criar ou atualizar)
 */
async function salvarEvento() {
    const form = document.getElementById('form-evento');
    if (!form || !form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    const formData = new FormData(form);
    // Pegar o ID do campo hidden
    const responsavelId = document.getElementById('evento-responsavel-id')?.value || null;
    const dados = {
        nome: formData.get('nome'),
        tipo: formData.get('tipo') || null,
        data_evento: formData.get('data_evento'),
        horario: formData.get('horario') || null,
        local: formData.get('local') || null,
        responsavel_id: responsavelId,
        descricao: formData.get('descricao') || null
    };
    
    const pastoralId = PastoralState.pastoral?.id;
    if (!pastoralId) {
        mostrarNotificacao('Erro: Pastoral não identificada', 'error');
        return;
    }
    
    try {
        const url = eventoEditando 
            ? `api/pastorais/${pastoralId}/eventos/${eventoEditando.id}`
            : `api/pastorais/${pastoralId}/eventos`;
        
        const method = eventoEditando ? 'PUT' : 'POST';
        
        const btnSalvar = document.querySelector('#modal-evento .btn-primary');
        const textoOriginal = btnSalvar.innerHTML;
        btnSalvar.disabled = true;
        btnSalvar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
        
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(dados)
        });
        
        const result = await response.json();
        
        if (result.success) {
            mostrarNotificacao(eventoEditando ? 'Evento atualizado com sucesso!' : 'Evento criado com sucesso!', 'success');
            fecharModalEvento();
            
            // Recarregar eventos
            await carregarEventosPastoral(pastoralId);
        } else {
            mostrarNotificacao(result.error || 'Erro ao salvar evento', 'error');
            btnSalvar.disabled = false;
            btnSalvar.innerHTML = textoOriginal;
        }
    } catch (error) {
        console.error('Erro ao salvar evento:', error);
        mostrarNotificacao('Erro ao salvar evento: ' + error.message, 'error');
        
        const btnSalvar = document.querySelector('#modal-evento .btn-primary');
        if (btnSalvar) {
            btnSalvar.disabled = false;
            btnSalvar.innerHTML = '<i class="fas fa-save"></i> Salvar';
        }
    }
}

/**
 * Edita um evento
 */
function editarEvento(eventoId) {
    const evento = PastoralState.eventos.find(e => e.id === eventoId);
    if (!evento) {
        mostrarNotificacao('Evento não encontrado', 'error');
        return;
    }
    
    abrirModalEvento(evento);
}

/**
 * Exclui um evento
 */
async function excluirEvento(eventoId) {
    if (window.PermissionsManager && !PermissionsManager.permissions.pastorais.manage_eventos) {
        PermissionsManager.showPermissionError('excluir eventos da pastoral');
        return;
    }

    const pastoralId = PastoralState.pastoral?.id;
    if (!pastoralId) {
        mostrarNotificacao('Erro: Pastoral não identificada', 'error');
        return;
    }
    
    // Buscar nome do evento para exibir na confirmação
    const evento = PastoralState.eventos?.find(e => e.id === eventoId);
    const nomeEvento = evento?.nome || 'este evento';
    
    // Mostrar alert de confirmação
    mostrarAlertConfirmacao(
        'Confirmar Exclusão',
        `Tem certeza que deseja excluir o evento "${nomeEvento}"? Esta ação não pode ser desfeita.`,
        async () => {
            try {
                const response = await fetch(`api/pastorais/${pastoralId}/eventos/${eventoId}`, {
                    method: 'DELETE'
                });
                
                const result = await response.json();
                
                if (result.success) {
                    mostrarNotificacao('Evento excluído com sucesso!', 'success');
                    await carregarEventosPastoral(pastoralId);
                } else {
                    mostrarNotificacao(result.error || 'Erro ao excluir evento', 'error');
                }
            } catch (error) {
                console.error('Erro ao excluir evento:', error);
                mostrarNotificacao('Erro ao excluir evento: ' + error.message, 'error');
            }
        }
    );
}

/**
 * Atualiza coordenadores
 */
function atualizarCoordenadores() {
    const container = document.getElementById('coordenadores');
    if (!container) return;
    
    const pastoral = PastoralState.pastoral;
    if (!pastoral || (!pastoral.coordenador_nome && !pastoral.vice_coordenador_nome)) {
        container.innerHTML = '<p class="text-muted">Nenhum coordenador cadastrado para esta pastoral.</p>';
        return;
    }
    
    let html = '';
    
    // Exibir Coordenador
    if (pastoral.coordenador_nome) {
        const inicial = pastoral.coordenador_nome.substring(0, 1).toUpperCase();
        html += `
        <div class="coordinator-card" style="margin-bottom: 1rem;">
            <div class="avatar">
                ${inicial}
            </div>
            <div class="name">${pastoral.coordenador_nome}</div>
            <div class="role">Coordenador</div>
        </div>
    `;
    }
    
    // Exibir Vice-Coordenador
    if (pastoral.vice_coordenador_nome) {
        const inicial = pastoral.vice_coordenador_nome.substring(0, 1).toUpperCase();
        html += `
        <div class="coordinator-card" style="margin-bottom: 1rem;">
            <div class="avatar">
                ${inicial}
            </div>
            <div class="name">${pastoral.vice_coordenador_nome}</div>
            <div class="role">Vice-Coordenador</div>
        </div>
    `;
    }
    
    container.innerHTML = html;
}

/**
 * Carrega e renderiza o gráfico de faixa etária dos membros da pastoral
 */
async function carregarFaixaEtariaPastoral() {
    try {
        // Verificar se Chart.js está disponível
        if (typeof Chart === 'undefined') {
            console.error('Chart.js não está disponível. Aguardando...');
            setTimeout(() => {
                if (typeof Chart !== 'undefined') {
                    carregarFaixaEtariaPastoral();
                } else {
                    console.error('Chart.js não foi carregado após timeout');
                }
            }, 500);
            return;
        }
        
        const pastoralId = window.pastoralId;
        if (!pastoralId) {
            console.error('ID da pastoral não encontrado');
            return;
        }
        
        console.log('Carregando faixa etária para pastoral:', pastoralId);
        
        const response = await fetch(`api/pastorais/${pastoralId}/faixa-etaria`);
        
        // ===== LOGS DETALHADOS PARA DEBUG =====
        console.log('=== VERIFICAÇÃO DE RESPOSTA (Faixa Etária) ===');
        console.log('Response:', {
            ok: response.ok,
            status: response.status,
            statusText: response.statusText,
            contentType: response.headers.get('content-type'),
            url: response.url
        });
        
        if (!response.ok) {
            const errorText = await response.text();
            console.error('✗ ERRO HTTP ao carregar faixa etária:', response.status, errorText);
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        // Ler como texto primeiro para verificar
        const responseText = await response.text();
        console.log('Conteúdo da resposta (primeiros 200 chars):', responseText.substring(0, 200));
        
        // Tentar parsear JSON
        let result;
        try {
            result = JSON.parse(responseText);
            console.log('✓ Faixa Etária JSON válido');
            console.log('Resposta da API:', result);
        } catch (e) {
            console.error('✗ ERRO ao parsear Faixa Etária JSON:', e.message);
            console.error('Resposta completa:', responseText);
            throw new Error(`Erro ao parsear resposta da faixa etária: ${e.message}`);
        }
        
        if (result.success && result.data) {
            const data = result.data;
            const ctx = document.getElementById('chart-faixa-etaria-pastoral');
            
            if (!ctx) {
                console.error('Canvas chart-faixa-etaria-pastoral não encontrado no DOM');
                // Tentar novamente após um delay
                setTimeout(() => {
                    carregarFaixaEtariaPastoral();
                }, 500);
                return;
            }
            
            // Verificar se temos dados válidos
            const labels = data.labels || [];
            const datasets = data.datasets || [];
            
            console.log('Dados do gráfico:', { labels, datasets });
            
            // Destruir gráfico existente se houver
            if (window.chartFaixaEtariaPastoral) {
                window.chartFaixaEtariaPastoral.destroy();
                window.chartFaixaEtariaPastoral = null;
            }
            
            // Se não houver dados, criar gráfico vazio com mensagem
            if (labels.length === 0 || !datasets[0] || datasets[0].data.length === 0) {
                console.log('Nenhum dado de faixa etária disponível');
                // Criar gráfico vazio para manter o espaço
                window.chartFaixaEtariaPastoral = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: ['Sem dados'],
                        datasets: [{
                            label: 'Membros',
                            data: [0],
                            backgroundColor: ['#e0e0e0']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: {
                                top: 10,
                                bottom: 10,
                                left: 10,
                                right: 10
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                enabled: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1,
                                    precision: 0,
                                    font: {
                                        size: 11
                                    }
                                }
                            },
                            x: {
                                ticks: {
                                    font: {
                                        size: 11
                                    }
                                }
                            }
                        }
                    }
                });
                return;
            }
            
            // Criar novo gráfico com dados
            window.chartFaixaEtariaPastoral = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: {
                            top: 10,
                            bottom: 10,
                            left: 10,
                            right: 10
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: true,
                            callbacks: {
                                label: function(context) {
                                    return context.parsed.y + ' membro(s)';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,
                                precision: 0,
                                font: {
                                    size: 11
                                }
                            }
                        },
                        x: {
                            ticks: {
                                font: {
                                    size: 11
                                }
                            }
                        }
                    }
                }
            });
            
            console.log('Gráfico de faixa etária criado com sucesso');
        } else {
            console.error('Erro na resposta da API:', result);
            const ctx = document.getElementById('chart-faixa-etaria-pastoral');
            if (ctx && ctx.parentElement) {
                ctx.parentElement.innerHTML = '<div class="text-center text-muted p-3">Erro ao carregar dados de faixa etária</div>';
            }
        }
    } catch (error) {
        console.error('Erro ao carregar faixa etária da pastoral:', error);
        const ctx = document.getElementById('chart-faixa-etaria-pastoral');
        if (ctx && ctx.parentElement) {
            ctx.parentElement.innerHTML = '<div class="text-center text-danger p-3">Erro ao carregar gráfico: ' + error.message + '</div>';
        }
    }
}

/**
 * Mostra aba específica
 */
function mostrarAba(aba) {
    // Garantir que os contadores sejam atualizados ao mostrar as abas
    if (aba === 'membros') {
        // Pequeno delay para garantir que a aba está visível
        setTimeout(() => {
            atualizarTabelaMembros();
        }, 50);
    } else if (aba === 'eventos') {
        // Pequeno delay para garantir que a aba está visível
        setTimeout(() => {
            atualizarTabelaEventos();
        }, 50);
    }
    // Remover active de todas as abas
    document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
    
    // Adicionar active na aba clicada
    const tabs = document.querySelectorAll('.tab');
    tabs.forEach((tab, index) => {
        const tabContent = tab.getAttribute('onclick');
        if (tabContent && tabContent.includes(`mostrarAba('${aba}')`)) {
            tab.classList.add('active');
        }
    });
    
    const painelAba = document.getElementById(`aba-${aba}`);
    if (painelAba) {
        painelAba.classList.add('active');
    }
    
    // Preencher formulário se for a aba de edição
    if (aba === 'editar') {
        const editNome = document.getElementById('edit-nome');
        if (editNome && !editNome.value) {
            preencherFormularioEdicao();
        }
    }
}

/**
 * Preenche o formulário de edição com os dados atuais
 */
function preencherFormularioEdicao() {
    if (!PastoralState.pastoral) return;
    
    const pastoral = PastoralState.pastoral;
    const setVal = (id, value) => {
        const el = document.getElementById(id);
        if (el) el.value = value;
    };
    
    setVal('edit-nome', pastoral.nome || '');
    setVal('edit-tipo', pastoral.tipo || '');
    setVal('edit-finalidade', pastoral.finalidade_descricao || '');
    setVal('edit-whatsapp', pastoral.whatsapp_grupo_link || '');
    setVal('edit-email', pastoral.email_grupo || '');
    setVal('edit-ativo', pastoral.ativo !== undefined ? String(pastoral.ativo) : '1');
}

/**
 * Salva as alterações da pastoral
 */
async function salvarPastoral() {
    const form = document.getElementById('form-editar-pastoral');
    const formData = new FormData(form);
    
    // Converter FormData para objeto
    const dados = {};
    for (const [key, value] of formData.entries()) {
        dados[key] = value;
    }
    if (typeof dados.tipo === 'string') {
        dados.tipo = dados.tipo.trim().slice(0, 20);
    }
    
    // Converter ativo para inteiro
    dados.ativo = parseInt(dados.ativo);
    
    // Converter vazios para null
    Object.keys(dados).forEach(key => {
        if (dados[key] === '') {
            dados[key] = null;
        }
    });
    
    try {
        console.log('Salvando dados:', dados);
        
        const response = await fetch(`api/pastorais/${PastoralState.pastoral.id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(dados)
        });
        
        const result = await response.json();
        
        if (result.success) {
            mostrarNotificacao('Pastoral atualizada com sucesso!', 'success');
            
            try {
                sessionStorage.setItem('membros_refresh_pastorais', '1');
            } catch (e) { /* storage indisponível */ }
            
            // Limpar cache e recarregar dados
            PastoralState.cache.clear();
            await carregarDadosPastoral(PastoralState.pastoral.id);
            
            // Voltar para aba de membros
            mostrarAba('membros');
        } else {
            mostrarNotificacao(result.error || result.message || 'Erro ao atualizar pastoral', 'error');
        }
    } catch (error) {
        console.error('Erro ao salvar pastoral:', error);
        mostrarNotificacao('Erro ao salvar: ' + error.message, 'error');
    }
}

/**
 * Cancela a edição e retorna para a aba de membros
 */
function cancelarEdicao() {
    mostrarAba('membros');
}

// Adicionar listener no formulário
window.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-editar-pastoral');
    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            await salvarPastoral();
        });
    }
});

/**
 * Funções auxiliares
 */
function getStatusClass(status) {
    const classes = {
        'ativo': 'success',
        'afastado': 'warning',
        'em_discernimento': 'info',
        'bloqueado': 'danger'
    };
    return classes[status] || 'secondary';
}

function getStatusText(status) {
    const texts = {
        'ativo': 'Ativo',
        'afastado': 'Afastado',
        'em_discernimento': 'Em Discernimento',
        'bloqueado': 'Bloqueado'
    };
    return texts[status] || status;
}

function formatarData(data) {
    if (!data) return '-';
    
    // Se a data já está em formato de string YYYY-MM-DD, converter corretamente
    if (typeof data === 'string' && data.match(/^\d{4}-\d{2}-\d{2}/)) {
        const [ano, mes, dia] = data.split('-').map(Number);
        // Criar data no timezone local (mês é 0-indexed no JS)
        const dataObj = new Date(ano, mes - 1, dia);
        return dataObj.toLocaleDateString('pt-BR');
    }
    
    // Para outros formatos, usar Date normal
    const dataObj = new Date(data);
    // Garantir que não está em UTC
    if (!isNaN(dataObj.getTime())) {
        return dataObj.toLocaleDateString('pt-BR');
    }
    
    return data;
}

function mostrarNotificacao(mensagem, tipo = 'info') {
    console.log(`${tipo.toUpperCase()}: ${mensagem}`);
}

/**
 * Visualiza detalhes de um evento em pop-up
 */
function verDetalhesEvento(eventoId) {
    const evento = PastoralState.eventos.find(e => e.id === eventoId);
    if (!evento) {
        mostrarNotificacao('Evento não encontrado', 'error');
        return;
    }
    
    const horarioFormatado = evento.horario ? evento.horario.substring(0, 5) : 'Não definido';
    const tipoFormatado = evento.tipo || 'Não especificado';
    const localFormatado = evento.local || 'Não definido';
    const descricaoFormatada = evento.descricao || 'Sem descrição';
    const responsavelFormatado = evento.responsavel_nome || evento.responsavel_id || 'Não definido';
    const pastoralNome = PastoralState.pastoral?.nome || 'Pastoral desconhecida';
    
    const modalHTML = `
        <div id="modal-detalhes-evento" class="modal fade show" style="display: block;">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-calendar-check"></i> Detalhes do Evento
                        </h5>
                        <button type="button" class="close" onclick="fecharModalDetalhesEvento()" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="evento-detalhes">
                            <div class="detail-row">
                                <div class="detail-label"><i class="fas fa-heading"></i> Nome:</div>
                                <div class="detail-value">${evento.nome || '-'}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label"><i class="fas fa-tag"></i> Tipo:</div>
                                <div class="detail-value">${tipoFormatado}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label"><i class="fas fa-calendar"></i> Data:</div>
                                <div class="detail-value">${formatarData(evento.data)}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label"><i class="fas fa-clock"></i> Horário:</div>
                                <div class="detail-value">${horarioFormatado}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label"><i class="fas fa-map-marker-alt"></i> Local:</div>
                                <div class="detail-value">${localFormatado}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label"><i class="fas fa-church"></i> Pastoral:</div>
                                <div class="detail-value">${pastoralNome}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label"><i class="fas fa-user"></i> Responsável:</div>
                                <div class="detail-value">${responsavelFormatado}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label"><i class="fas fa-align-left"></i> Descrição:</div>
                                <div class="detail-value" style="white-space: pre-wrap;">${descricaoFormatada}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="fecharModalDetalhesEvento()">
                            <i class="fas fa-times"></i> Fechar
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show" onclick="fecharModalDetalhesEvento()"></div>
    `;
    
    // Remover modal anterior se existir
    const modalAnterior = document.getElementById('modal-detalhes-evento');
    if (modalAnterior) {
        modalAnterior.remove();
        document.querySelector('.modal-backdrop')?.remove();
    }
    
    // Adicionar modal
    const container = document.getElementById('modal-container');
    if (container) {
        container.innerHTML = modalHTML;
    } else {
        document.body.insertAdjacentHTML('beforeend', modalHTML);
    }
}

/**
 * Fecha modal de detalhes do evento
 */
function fecharModalDetalhesEvento() {
    const modal = document.getElementById('modal-detalhes-evento');
    const backdrop = document.querySelector('.modal-backdrop');
    if (modal) modal.remove();
    if (backdrop) backdrop.remove();
}

// =====================================================
// CACHE DE DADOS DE MEMBROS (para visualização rápida)
// =====================================================

/**
 * Obtém dados de um membro do cache
 */
function obterDadosDoCache(id) {
    if (!id) return null;
    const cached = PastoralState.cache.get(`membro-${id}`);
    if (!cached) return null;
    
    const agora = Date.now();
    if (agora - cached.timestamp > PastoralState.cacheValidoPor) {
        PastoralState.cache.delete(`membro-${id}`);
        return null;
    }
    
    return cached.data;
}

/**
 * Salva dados de um membro no cache
 */
function salvarDadosNoCache(id, dados) {
    if (!id || !dados) return;
    PastoralState.cache.set(`membro-${id}`, {
        data: dados,
        timestamp: Date.now()
    });
}

/**
 * Mostra indicador de carregamento
 */
function mostrarIndicadorCarregamento(mensagem = 'Carregando...') {
    // Usar a função de notificação se disponível
    if (typeof mostrarNotificacao === 'function') {
        // Não mostrar notificação para carregamento, apenas log
        console.log(mensagem);
    }
}

/**
 * Oculta indicador de carregamento
 */
function ocultarIndicadorCarregamento() {
    // Função vazia por enquanto, pode ser expandida depois
}

// =====================================================
// FUNÇÕES DE VISUALIZAÇÃO DE MEMBROS
// =====================================================

/**
 * Visualiza membro (copiado de membros.js)
 */
async function visualizarMembro(id) {
    try {
        // Verificar cache primeiro (mais rápido)
        const dadosCache = obterDadosDoCache(id);
        if (dadosCache) {
            console.log('Usando dados do cache para visualização rápida');
            abrirModalMembro(dadosCache, 'visualizar');
            return;
        }
        
        // Se não estiver no cache, mostrar indicador de carregamento
        mostrarIndicadorCarregamento('Carregando dados do membro...');
        
        // Buscar da API para garantir dados completos
        console.log('Buscando dados completos da API...');
        const response = await MembrosAPI.buscar(id);
        
        // Ocultar indicador
        ocultarIndicadorCarregamento();
        
        if (response && response.success) {
            // Salvar no cache para próximas visualizações
            salvarDadosNoCache(id, response.data);
            abrirModalMembro(response.data, 'visualizar');
        } else {
            mostrarNotificacao('Erro ao carregar dados do membro: ' + (response?.error || 'Erro desconhecido'), 'error');
        }
    } catch (error) {
        ocultarIndicadorCarregamento();
        console.error('Erro ao visualizar membro:', error);
        mostrarNotificacao('Erro ao carregar dados do membro: ' + error.message, 'error');
    }
}

// Exportar para o escopo global
window.visualizarMembro = visualizarMembro;

// =====================================================
// FUNÇÕES PARA ADICIONAR MEMBROS À PASTORAL
// =====================================================

let membroSelecionadoParaPastoral = null;

/**
 * Abre modal para adicionar membro à pastoral
 */
async function adicionarMembroPastoral() {
    if (window.PermissionsManager && !PermissionsManager.permissions.pastorais.manage_membros) {
        PermissionsManager.showPermissionError('gerenciar membros da pastoral');
        return;
    }

    membroSelecionadoParaPastoral = null;
    
    try {
        // Buscar membros ativos que ainda não estão na pastoral
        const response = await fetch('api/membros?limit=1000&status=ativo');
        const result = await response.json();
        
        const todosMembros = result.data?.data || result.data || [];
        
        // Filtrar membros que já estão na pastoral
        const membrosDaPastoral = PastoralState.membros.map(m => m.id);
        const membrosDisponiveis = todosMembros.filter(m => !membrosDaPastoral.includes(m.id));
        
        if (membrosDisponiveis.length > 0) {
            preencherModalMembrosPastoral(membrosDisponiveis);
            document.getElementById('modal-adicionar-membro-pastoral').classList.add('active');
        } else {
            mostrarNotificacao('Todos os membros ativos já estão nesta pastoral', 'info');
        }
    } catch (error) {
        console.error('Erro ao buscar membros:', error);
        mostrarNotificacao('Erro ao carregar membros', 'error');
    }
}

/**
 * Preenche o modal com lista de membros disponíveis
 */
function preencherModalMembrosPastoral(membros) {
    const container = document.getElementById('lista-membros-pastoral');
    if (!container) return;
    
    container.innerHTML = '';
    
    membros.forEach(membro => {
        const item = document.createElement('div');
        item.className = 'member-item-select';
        item.onclick = () => selecionarMembroParaPastoral(membro);
        item.innerHTML = `
            <strong>${membro.nome_completo || membro.apelido || 'Sem nome'}</strong>
            ${membro.email ? `<br><small>${membro.email}</small>` : ''}
        `;
        container.appendChild(item);
    });
}

/**
 * Seleciona um membro para adicionar à pastoral
 */
function selecionarMembroParaPastoral(membro) {
    // Remover seleção anterior
    document.querySelectorAll('#lista-membros-pastoral .member-item-select').forEach(item => {
        item.classList.remove('selected');
    });
    
    // Adicionar seleção atual
    event.target.closest('.member-item-select').classList.add('selected');
    membroSelecionadoParaPastoral = membro;
}

/**
 * Adiciona o membro selecionado à pastoral
 */
async function adicionarMembroSelecionado() {
    if (!membroSelecionadoParaPastoral) {
        mostrarNotificacao('Selecione um membro', 'warning');
        return;
    }
    
    try {
        const response = await fetch('api/pastorais/vincular-membro', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                membro_id: membroSelecionadoParaPastoral.id,
                pastoral_id: PastoralState.pastoral.id
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            mostrarNotificacao('Membro adicionado com sucesso!', 'success');
            
            // Recarregar dados da pastoral
            PastoralState.cache.clear();
            await carregarDadosPastoral(PastoralState.pastoral.id);
            
            fecharModalAdicionarMembro();
        } else {
            mostrarNotificacao(result.message || 'Erro ao adicionar membro', 'error');
        }
    } catch (error) {
        console.error('Erro ao adicionar membro:', error);
        mostrarNotificacao('Erro ao adicionar membro: ' + error.message, 'error');
    }
}

/**
 * Fecha o modal de adicionar membro
 */
function fecharModalAdicionarMembro() {
    document.getElementById('modal-adicionar-membro-pastoral').classList.remove('active');
    membroSelecionadoParaPastoral = null;
    document.getElementById('busca-membro-pastoral').value = '';
}

// =====================================================
// MODAL: DEFINIR FUNÇÃO DO MEMBRO (padrão member-selector-modal)
// =====================================================

let membroContextoFuncao = null;
/** @type {{ id: string|null, nome: string }|null} */
let funcaoSelecionadaModal = null;

async function garantirCatalogoFuncoesPastoral() {
    if (PastoralState.funcoesCatalogo && PastoralState.funcoesCatalogo.length) return;
    try {
        const r = await fetch('api/funcoes/listar');
        const j = await r.json();
        if (j.success && Array.isArray(j.data)) {
            PastoralState.funcoesCatalogo = j.data;
        }
    } catch (e) {
        console.error(e);
    }
}

/**
 * Abre o pop-up de seleção de função (lista clicável como em adicionar membro).
 */
async function abrirModalDefinirFuncaoMembro(membroId) {
    if (window.PermissionsManager && !window.PermissionsManager.canManagePastoralMembros()) {
        mostrarNotificacao('Sem permissão para alterar funções.', 'error');
        return;
    }
    const pastoral = PastoralState.pastoral;
    const membro = (PastoralState.membros || []).find(m => String(m.id) === String(membroId));
    if (!membro) {
        mostrarNotificacao('Membro não encontrado.', 'error');
        return;
    }
    const cid = pastoral && pastoral.coordenador_id ? String(pastoral.coordenador_id).trim() : '';
    const vidVice = pastoral && pastoral.vice_coordenador_id ? String(pastoral.vice_coordenador_id).trim() : '';
    const mid = String(membro.id).trim();
    const isCoordenacao = (cid && cid === mid) || (vidVice && vidVice === mid);
    if (isCoordenacao) {
        mostrarNotificacao('Coordenador e vice têm função definida no cadastro da pastoral.', 'info');
        return;
    }

    const nomeMembro = membro.nome_completo || membro.apelido || 'Membro';
    membroContextoFuncao = { id: membro.id, nome: nomeMembro };
    const fid = membro.funcao_id ? String(membro.funcao_id) : '';
    funcaoSelecionadaModal = {
        id: fid || null,
        nome: membro.funcao || (fid ? 'Função atual' : 'Sem função definida')
    };

    await garantirCatalogoFuncoesPastoral();

    const sub = document.getElementById('modal-definir-funcao-membro-subtitulo');
    if (sub) sub.textContent = 'Membro: ' + nomeMembro;

    const busca = document.getElementById('busca-funcao-pastoral');
    if (busca) busca.value = '';

    preencherListaFuncoesModal();

    const modal = document.getElementById('modal-definir-funcao-membro-pastoral');
    if (modal) modal.classList.add('active');
}

function preencherListaFuncoesModal() {
    const container = document.getElementById('lista-funcoes-pastoral');
    if (!container) return;
    container.innerHTML = '';

    const semItem = document.createElement('div');
    semItem.className = 'member-item-select';
    semItem.dataset.funcaoId = '';
    semItem.innerHTML = '<strong>Sem função definida</strong><br><small class="text-muted">Nenhuma função no cadastro</small>';
    semItem.onclick = () => selecionarFuncaoParaMembroPastoral(null, 'Sem função definida');
    container.appendChild(semItem);

    (PastoralState.funcoesCatalogo || []).forEach(f => {
        const item = document.createElement('div');
        item.className = 'member-item-select';
        item.dataset.funcaoId = f.id;
        item.innerHTML = `<strong>${escHtml(f.nome)}</strong>`;
        item.onclick = () => selecionarFuncaoParaMembroPastoral(f.id, f.nome);
        container.appendChild(item);
    });

    aplicarSelecaoVisualFuncaoModal();
    filtrarFuncoesPastoral();
}

function selecionarFuncaoParaMembroPastoral(funcaoId, nome) {
    funcaoSelecionadaModal = { id: funcaoId || null, nome: nome || 'Sem função definida' };
    aplicarSelecaoVisualFuncaoModal();
}

function aplicarSelecaoVisualFuncaoModal() {
    const selId = funcaoSelecionadaModal && funcaoSelecionadaModal.id != null ? String(funcaoSelecionadaModal.id) : '';
    document.querySelectorAll('#lista-funcoes-pastoral .member-item-select').forEach(item => {
        const id = item.dataset.funcaoId || '';
        const match = (selId === '' && id === '') || (selId !== '' && id === selId);
        item.classList.toggle('selected', match);
    });
}

function filtrarFuncoesPastoral() {
    const buscaEl = document.getElementById('busca-funcao-pastoral');
    if (!buscaEl) return;
    const busca = buscaEl.value.toLowerCase().trim();
    const itens = document.querySelectorAll('#lista-funcoes-pastoral .member-item-select');
    itens.forEach(item => {
        const texto = item.textContent.toLowerCase();
        item.style.display = !busca || texto.includes(busca) ? 'block' : 'none';
    });
}

async function salvarFuncaoMembroModal() {
    if (!membroContextoFuncao) {
        mostrarNotificacao('Nenhum membro selecionado.', 'warning');
        return;
    }
    const fid = funcaoSelecionadaModal && funcaoSelecionadaModal.id != null ? funcaoSelecionadaModal.id : null;
    const ok = await atualizarFuncaoMembroPastoral(membroContextoFuncao.id, fid);
    if (ok) fecharModalDefinirFuncaoMembro();
}

function fecharModalDefinirFuncaoMembro() {
    const modal = document.getElementById('modal-definir-funcao-membro-pastoral');
    if (modal) modal.classList.remove('active');
    membroContextoFuncao = null;
    funcaoSelecionadaModal = null;
    const busca = document.getElementById('busca-funcao-pastoral');
    if (busca) busca.value = '';
}

// =====================================================
// MODAL: COORDENADOR E VICE (membros vinculados)
// =====================================================

function popularSelectsCoordenadoresPastoral() {
    const membros = PastoralState.membros || [];
    const pastoral = PastoralState.pastoral;
    const selC = document.getElementById('select-coordenador-pastoral');
    const selV = document.getElementById('select-vice-pastoral');
    if (!selC || !selV) return;

    const preencher = (sel) => {
        sel.innerHTML = '';
        const o0 = document.createElement('option');
        o0.value = '';
        o0.textContent = 'Nenhum';
        sel.appendChild(o0);
        membros.forEach(m => {
            const o = document.createElement('option');
            o.value = m.id;
            o.textContent = m.nome_completo || m.apelido || m.id;
            sel.appendChild(o);
        });
    };
    preencher(selC);
    preencher(selV);

    const cid = pastoral && pastoral.coordenador_id ? String(pastoral.coordenador_id).trim() : '';
    const vid = pastoral && pastoral.vice_coordenador_id ? String(pastoral.vice_coordenador_id).trim() : '';
    selC.value = cid;
    selV.value = vid;
}

function abrirModalCoordenadoresPastoral() {
    if (window.PermissionsManager && !window.PermissionsManager.canManagePastoralMembros()) {
        mostrarNotificacao('Sem permissão para definir coordenadores.', 'error');
        return;
    }
    popularSelectsCoordenadoresPastoral();
    const modal = document.getElementById('modal-coordenadores-pastoral');
    if (modal) modal.classList.add('active');
}

function fecharModalCoordenadoresPastoral() {
    const modal = document.getElementById('modal-coordenadores-pastoral');
    if (modal) modal.classList.remove('active');
}

async function salvarCoordenadoresPastoral() {
    const pastoralId = PastoralState.pastoral && PastoralState.pastoral.id;
    if (!pastoralId) return;

    const selC = document.getElementById('select-coordenador-pastoral');
    const selV = document.getElementById('select-vice-pastoral');
    if (!selC || !selV) return;

    const coord = selC.value.trim() || null;
    const vice = selV.value.trim() || null;
    if (coord && vice && coord === vice) {
        mostrarNotificacao('Coordenador e vice-coordenador devem ser pessoas diferentes.', 'warning');
        return;
    }

    try {
        const response = await fetch('api/pastorais/atualizar-coordenadores', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                pastoral_id: pastoralId,
                coordenador_id: coord,
                vice_coordenador_id: vice
            })
        });
        const result = await response.json();
        if (result.success) {
            mostrarNotificacao('Coordenadores atualizados.', 'success');
            PastoralState.cache.delete('pastoral-' + pastoralId);
            fecharModalCoordenadoresPastoral();
            await carregarDadosPastoral(pastoralId);
        } else {
            mostrarNotificacao(result.error || 'Erro ao salvar coordenadores', 'error');
        }
    } catch (e) {
        console.error(e);
        mostrarNotificacao('Erro ao salvar: ' + e.message, 'error');
    }
}

/**
 * Remove um membro da pastoral
 */
async function removerMembroPastoral(membroId, membroNome) {
    console.log('removerMembroPastoral: Função chamada', { membroId, membroNome });
    
    // Verificar permissão
    if (window.PermissionsManager && !window.PermissionsManager.canModifyData()) {
        console.log('removerMembroPastoral: Permissão negada');
        mostrarNotificacao('Você não tem permissão para remover membros', 'error');
        return;
    }
    
    // Usar alert customizado para confirmação
    const nomeExibicao = membroNome || 'este membro';
    const mensagem = `Tem certeza que deseja remover ${nomeExibicao} desta pastoral?`;
    
    // Criar e mostrar alert de confirmação
    mostrarAlertConfirmacao(
        'Confirmar Remoção',
        mensagem,
        () => {
            console.log('removerMembroPastoral: Usuário confirmou, executando remoção');
            executarRemocaoMembro(membroId);
        }
    );
}

/**
 * Executa a remoção do membro da pastoral
 */
async function executarRemocaoMembro(membroId) {
    try {
        const pastoralId = PastoralState.pastoral?.id || window.pastoralId;
        if (!pastoralId) {
            mostrarNotificacao('ID da pastoral não encontrado', 'error');
            return;
        }
        
        console.log('removerMembroPastoral: Iniciando requisição', { membroId, pastoralId });
        
        const response = await fetch('api/pastorais/remover-membro', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                membro_id: membroId,
                pastoral_id: pastoralId
            })
        });
        
        console.log('removerMembroPastoral: Resposta recebida', {
            status: response.status,
            statusText: response.statusText,
            ok: response.ok,
            headers: Object.fromEntries(response.headers.entries())
        });
        
        // Ler resposta como texto primeiro para evitar problemas de parse
        const responseText = await response.text();
        console.log('removerMembroPastoral: Resposta texto', {
            length: responseText.length,
            preview: responseText.substring(0, 200),
            isEmpty: !responseText || responseText.trim() === ''
        });
        
        // Verificar se a resposta está vazia
        if (!responseText || responseText.trim() === '') {
            console.error('removerMembroPastoral: Resposta vazia do servidor');
            mostrarNotificacao('Erro: Resposta vazia do servidor. Verifique se a rota está configurada corretamente.', 'error');
            return;
        }
        
        // Tentar parsear JSON
        let result;
        try {
            result = JSON.parse(responseText);
        } catch (parseError) {
            console.error('removerMembroPastoral: Erro ao parsear JSON', {
                error: parseError,
                responseText: responseText.substring(0, 500)
            });
            mostrarNotificacao('Erro: Resposta inválida do servidor. ' + parseError.message, 'error');
            return;
        }
        
        console.log('removerMembroPastoral: Resultado parseado', result);
        
        if (result.success) {
            mostrarNotificacao('Membro removido da pastoral com sucesso!', 'success');
            
            // Recarregar dados da pastoral
            PastoralState.cache.clear();
            await carregarDadosPastoral(pastoralId);
            
            // Recarregar gráfico de faixa etária também
            setTimeout(() => {
                carregarFaixaEtariaPastoral();
            }, 500);
        } else {
            mostrarNotificacao(result.error || 'Erro ao remover membro', 'error');
        }
    } catch (error) {
        console.error('removerMembroPastoral: Erro capturado', {
            error: error,
            message: error.message,
            stack: error.stack
        });
        mostrarNotificacao('Erro ao remover membro: ' + error.message, 'error');
    }
}

/**
 * Filtra membros na lista da pastoral
 */
function filtrarMembrosPastoral() {
    const busca = document.getElementById('busca-membro-pastoral').value.toLowerCase();
    const itens = document.querySelectorAll('#lista-membros-pastoral .member-item-select');
    
    itens.forEach(item => {
        const texto = item.textContent.toLowerCase();
        item.style.display = texto.includes(busca) ? 'block' : 'none';
    });
}

/**
 * Busca membros para autocomplete (mesma lógica do membros.js)
 */
let autocompleteTimeoutPastoral = null;
async function buscarMembrosAutocomplete(campoId, event) {
    const input = document.getElementById(campoId);
    if (!input) return;
    
    // Ignorar teclas de navegação
    if (['ArrowDown', 'ArrowUp', 'Enter', 'Tab', 'Escape'].includes(event.key)) {
        return;
    }
    
    const query = input.value.trim();
    const dropdown = document.getElementById(campoId + '-dropdown');
    
    if (query.length < 2) {
        dropdown.innerHTML = '';
        dropdown.style.display = 'none';
        // Limpar ID oculto
        const hiddenId = document.getElementById(campoId + '-id');
        if (hiddenId) hiddenId.value = '';
        return;
    }
    
    // Debounce: aguardar 300ms após parar de digitar
    clearTimeout(autocompleteTimeoutPastoral);
    autocompleteTimeoutPastoral = setTimeout(async () => {
        try {
            const url = `api/membros/buscar?q=${encodeURIComponent(query)}`;
            console.log('Buscando membros (pastoral):', url);
            
            const response = await fetch(url);
            
            if (!response.ok) {
                console.error('Erro HTTP:', response.status, response.statusText);
                dropdown.style.display = 'none';
                return;
            }
            
            const result = await response.json();
            console.log('Resultado da busca (pastoral):', result);
            
            if (result.success && result.data && result.data.length > 0) {
                mostrarAutocompleteDropdown(campoId, result.data);
            } else {
                dropdown.innerHTML = '<div class="autocomplete-item">Nenhum membro encontrado</div>';
                dropdown.style.display = 'block';
            }
        } catch (error) {
            console.error('Erro ao buscar membros:', error);
            dropdown.style.display = 'none';
        }
    }, 300);
}

/**
 * Mostra dropdown de autocomplete
 */
function mostrarAutocompleteDropdown(campoId, membros) {
    const dropdown = document.getElementById(campoId + '-dropdown');
    if (!dropdown) {
        console.error('Dropdown não encontrado para:', campoId + '-dropdown');
        return;
    }
    
    console.log('Mostrando dropdown com', membros.length, 'membros');
    
    const html = membros.map(membro => {
        // Escape correto para evitar problemas com aspas
        const nomeEscapado = String(membro.nome).replace(/'/g, "\\'").replace(/"/g, '&quot;');
        const idEscapado = String(membro.id).replace(/'/g, "\\'");
        return `
        <div class="autocomplete-item" 
             onclick="selecionarMembroAutocomplete('${campoId}', '${idEscapado}', '${nomeEscapado}')">
            <strong>${membro.nome}</strong>
        </div>
    `;
    }).join('');
    
    dropdown.innerHTML = html;
    dropdown.style.display = 'block';
    console.log('Dropdown exibido com sucesso');
}

/**
 * Seleciona um membro do autocomplete
 */
function selecionarMembroAutocomplete(campoId, membroId, membroNome) {
    const input = document.getElementById(campoId);
    const hiddenId = document.getElementById(campoId + '-id');
    const dropdown = document.getElementById(campoId + '-dropdown');
    
    if (input) {
        input.value = membroNome;
    }
    if (hiddenId) {
        hiddenId.value = membroId;
    }
    if (dropdown) {
        dropdown.style.display = 'none';
    }
    
    // Focar novamente no input
    if (input) input.focus();
}

/**
 * Fecha dropdown de autocomplete
 */
function fecharAutocomplete(campoId) {
    // Aguardar um pouco para permitir clique no item
    setTimeout(() => {
        const dropdown = document.getElementById(campoId + '-dropdown');
        if (dropdown) {
            dropdown.style.display = 'none';
        }
    }, 200);
}

// Exportar funções para o escopo global
window.mostrarAba = mostrarAba;
window.cancelarEdicao = cancelarEdicao;
window.adicionarMembroPastoral = adicionarMembroPastoral;
window.adicionarMembroSelecionado = adicionarMembroSelecionado;
window.removerMembroPastoral = removerMembroPastoral;
window.fecharModalAdicionarMembro = fecharModalAdicionarMembro;
window.filtrarMembrosPastoral = filtrarMembrosPastoral;
window.abrirModalDefinirFuncaoMembro = abrirModalDefinirFuncaoMembro;
window.fecharModalDefinirFuncaoMembro = fecharModalDefinirFuncaoMembro;
window.filtrarFuncoesPastoral = filtrarFuncoesPastoral;
window.salvarFuncaoMembroModal = salvarFuncaoMembroModal;
window.selecionarFuncaoParaMembroPastoral = selecionarFuncaoParaMembroPastoral;
window.abrirModalCoordenadoresPastoral = abrirModalCoordenadoresPastoral;
window.fecharModalCoordenadoresPastoral = fecharModalCoordenadoresPastoral;
window.salvarCoordenadoresPastoral = salvarCoordenadoresPastoral;
// Funções de eventos
window.abrirModalEvento = abrirModalEvento;
window.fecharModalEvento = fecharModalEvento;
window.salvarEvento = salvarEvento;
window.editarEvento = editarEvento;
window.excluirEvento = excluirEvento;
window.verDetalhesEvento = verDetalhesEvento;
window.fecharModalDetalhesEvento = fecharModalDetalhesEvento;
// Funções de autocomplete
window.buscarMembrosAutocomplete = buscarMembrosAutocomplete;
window.selecionarMembroAutocomplete = selecionarMembroAutocomplete;
window.fecharAutocomplete = fecharAutocomplete;
window.mostrarAutocompleteDropdown = mostrarAutocompleteDropdown;



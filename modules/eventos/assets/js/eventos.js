/**
 * Calendário de eventos — módulo Eventos.
 * API: módulo Membros (mesmos dados que a aba Eventos).
 */
(function () {
    const CONFIG = {
        apiBaseUrl: (function () {
            const path = window.location.pathname;
            const base = path.replace(/\/[^/]*\.php$/i, '').replace(/\/index\.html$/i, '');
            return base + '/../membros/api/';
        })()
    };

    const fetchOpts = { credentials: 'same-origin' };

    const AppState = {
        eventosCalendario: [],
        eventosPorData: {}
    };

    let mesCalendarioAtual = new Date();
    let podeCriarEventoGeral = false;
    let podeEditarEventoGeral = false;
    /** @type {object | null} evento em edição (PUT) */
    let eventoGeralEditando = null;
    let autocompleteTimeoutEventos = null;
    let dropdownReposicionarHandler = null;
    /** Painel do modal (rolagem interna não dispara scroll na window). */
    let dropdownPanelScrollEl = null;

    function escapeHtml(str) {
        if (str == null) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatarData(data) {
        if (!data) return '-';
        if (typeof data === 'string' && /^\d{4}-\d{2}-\d{2}/.test(data)) {
            const [ano, mes, dia] = data.split('-').map(Number);
            return new Date(ano, mes - 1, dia).toLocaleDateString('pt-BR');
        }
        const d = new Date(data);
        return isNaN(d.getTime()) ? data : d.toLocaleDateString('pt-BR');
    }

    async function carregarEventosCalendario() {
        try {
            const response = await fetch(CONFIG.apiBaseUrl + 'eventos/calendario', fetchOpts);
            if (!response.ok) {
                console.error('eventos/calendario HTTP', response.status);
                mostrarCalendarioErro();
                return;
            }
            const result = await response.json();
            if (result.success) {
                AppState.eventosCalendario = result.data.eventos || [];
                AppState.eventosPorData = result.data.eventos_por_data || {};
                atualizarCalendarioEventos();
            } else {
                mostrarCalendarioErro();
            }
        } catch (e) {
            console.error(e);
            mostrarCalendarioErro();
        }
    }

    function mostrarCalendarioErro() {
        const container = document.getElementById('calendario-eventos');
        if (!container) return;
        container.innerHTML =
            '<div class="loading-card"><i class="fas fa-exclamation-triangle"></i><p>Não foi possível carregar os eventos.</p></div>';
    }

    function atualizarCalendarioEventos() {
        const container = document.getElementById('calendario-eventos');
        if (!container) return;

        const eventosPorData = AppState.eventosPorData || {};
        const mes = mesCalendarioAtual.getMonth();
        const ano = mesCalendarioAtual.getFullYear();
        const primeiroDia = new Date(ano, mes, 1);
        const ultimoDia = new Date(ano, mes + 1, 0);
        const diasNoMes = ultimoDia.getDate();
        const diaSemanaInicio = primeiroDia.getDay();

        const meses = [
            'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
            'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'
        ];
        const diasSemana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

        let html = `
        <div class="calendar-wrapper">
            <div class="calendar-header">
                <button type="button" class="btn btn-sm btn-secondary" onclick="window.EventosCal.mesAnterior()">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <h3>${meses[mes]} ${ano}</h3>
                <button type="button" class="btn btn-sm btn-secondary" onclick="window.EventosCal.mesProximo()">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
            <table class="calendar-table">
                <thead><tr>${diasSemana.map((d) => `<th>${d}</th>`).join('')}</tr></thead>
                <tbody>`;

        let diaAtual = 1;
        for (let semana = 0; semana < 6; semana++) {
            html += '<tr>';
            for (let diaSemana = 0; diaSemana < 7; diaSemana++) {
                if (semana === 0 && diaSemana < diaSemanaInicio) {
                    html += '<td class="calendar-day empty"></td>';
                } else if (diaAtual > diasNoMes) {
                    html += '<td class="calendar-day empty"></td>';
                } else {
                    const dataFormatada = `${ano}-${String(mes + 1).padStart(2, '0')}-${String(diaAtual).padStart(2, '0')}`;
                    const eventosDoDia = eventosPorData[dataFormatada] || [];
                    const totalEventos = eventosDoDia.length;
                    const hoje = new Date();
                    const isHoje =
                        ano === hoje.getFullYear() && mes === hoje.getMonth() && diaAtual === hoje.getDate();
                    const classeDia = isHoje ? 'today' : '';
                    html += `<td class="calendar-day ${classeDia}" onclick="window.EventosCal.mostrarEventosDoDia('${dataFormatada}', ${totalEventos})">
                        <div class="day-number">${diaAtual}</div>
                        ${
                            totalEventos > 0
                                ? `<div class="day-events">
                            ${Array.from({ length: Math.min(totalEventos, 3) }, (_, i) => {
                                const ev = eventosDoDia[i];
                                const o = ev?.origem || 'geral';
                                return `<span class="event-dot ${o}" title="${(ev?.nome || '').replace(/"/g, '&quot;')}"></span>`;
                            }).join('')}
                            ${totalEventos > 3 ? `<span class="event-count">+${totalEventos - 3}</span>` : ''}
                        </div>`
                                : ''
                        }
                    </td>`;
                    diaAtual++;
                }
            }
            html += '</tr>';
            if (diaAtual > diasNoMes) break;
        }

        html += `</tbody></table>
            <div class="calendar-legend">
                <div class="legend-item"><span class="event-dot geral"></span><span>Paróquia (geral)</span></div>
                <div class="legend-item"><span class="event-dot pastoral"></span><span>Pastorais</span></div>
            </div>
        </div>`;
        container.innerHTML = html;
    }

    function mesAnterior() {
        mesCalendarioAtual.setMonth(mesCalendarioAtual.getMonth() - 1);
        atualizarCalendarioEventos();
    }

    function mesProximo() {
        mesCalendarioAtual.setMonth(mesCalendarioAtual.getMonth() + 1);
        atualizarCalendarioEventos();
    }

    function mostrarEventosDoDia(dataFormatada, totalEventos) {
        if (totalEventos === 0) return;
        fecharDetalhes();
        fecharModalDia();
        const eventosPorData = AppState.eventosPorData || {};
        const eventosDoDia = eventosPorData[dataFormatada] || [];
        const [ano, mes, dia] = dataFormatada.split('-').map(Number);
        const dataObj = new Date(ano, mes - 1, dia);
        const dataFormatadaBR = dataObj.toLocaleDateString('pt-BR', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });

        let body = eventosDoDia
            .map((evento) => {
                const horarioFormatado = evento.horario
                    ? String(evento.horario).substring(0, 5)
                    : 'Não definido';
                const origem = evento.origem || (evento.pastoral_id ? 'pastoral' : 'geral');
                const badge =
                    origem === 'pastoral'
                        ? `<span class="eventos-badge eventos-badge--pastoral">Pastoral: ${escapeHtml(evento.pastoral_nome || 'N/A')}</span>`
                        : `<span class="eventos-badge eventos-badge--geral">Evento geral</span>`;
                const idAttr = encodeURIComponent(String(evento.id ?? ''));
                const nomeEsc = escapeHtml(evento.nome || 'Sem nome');
                const localEsc = evento.local ? escapeHtml(evento.local) : '';
                return `
                <div class="evento-item-dia" role="button" tabindex="0" data-evento-id="${idAttr}" data-origem="${origem}">
                    <div class="evento-item-header"><h6>${nomeEsc}</h6>${badge}</div>
                    <div class="evento-item-body">
                        <p><i class="fas fa-clock"></i> ${horarioFormatado}</p>
                        ${evento.local ? `<p><i class="fas fa-map-marker-alt"></i> ${localEsc}</p>` : ''}
                    </div>
                </div>`;
            })
            .join('');

        const tituloDia = escapeHtml(dataFormatadaBR);
        const html = `
        <div id="modal-eventos-dia" class="eventos-modal-overlay eventos-modal-wide" role="dialog" aria-modal="true" aria-labelledby="eventos-modal-dia-titulo">
            <div class="eventos-modal-backdrop" aria-hidden="true"></div>
            <div class="eventos-modal-panel" role="document">
                <div class="eventos-modal-header">
                    <h2 class="eventos-modal-title" id="eventos-modal-dia-titulo"><i class="fas fa-calendar-day"></i> ${tituloDia}</h2>
                    <button type="button" class="eventos-modal-close" onclick="window.EventosCal.fecharModalDia()" aria-label="Fechar">&times;</button>
                </div>
                <div class="eventos-modal-body">
                    <div class="eventos-lista-dia">${body}</div>
                </div>
                <div class="eventos-modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="window.EventosCal.fecharModalDia()">Fechar</button>
                </div>
            </div>
        </div>`;

        document.body.insertAdjacentHTML('beforeend', html);
        const overlayDia = document.getElementById('modal-eventos-dia');
        overlayDia?.querySelector('.eventos-modal-backdrop')?.addEventListener('click', fecharModalDia);
        document.addEventListener('keydown', escFecharModalDia);

        document.querySelectorAll('#modal-eventos-dia .evento-item-dia').forEach((el) => {
            const open = () => {
                const raw = el.getAttribute('data-evento-id');
                const id = raw ? decodeURIComponent(raw) : '';
                const o = el.getAttribute('data-origem') || 'geral';
                window.EventosCal.abrirDetalhes(id, o);
            };
            el.addEventListener('click', (e) => {
                e.stopPropagation();
                open();
            });
            el.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    open();
                }
            });
        });
    }

    function escFecharModalDia(e) {
        if (e.key !== 'Escape') return;
        if (document.getElementById('modal-eventos-dia')) {
            fecharModalDia();
        }
    }

    function fecharModalDia() {
        document.removeEventListener('keydown', escFecharModalDia);
        document.getElementById('modal-eventos-dia')?.remove();
    }

    function normalizeEventoId(id) {
        if (id == null || id === 'undefined' || id === 'null') return '';
        return String(id).trim();
    }

    /** Localiza o evento no estado (lista plana ou por data); compara IDs normalizados (evita falha com CHAR do MySQL). */
    function encontrarEventoPorId(eventoId) {
        const want = normalizeEventoId(eventoId);
        if (!want) return null;
        const flat = AppState.eventosCalendario || [];
        let evento = flat.find((e) => normalizeEventoId(e.id) === want);
        if (evento) return evento;
        const porData = AppState.eventosPorData || {};
        for (const k of Object.keys(porData)) {
            const list = porData[k] || [];
            evento = list.find((e) => normalizeEventoId(e.id) === want);
            if (evento) return evento;
        }
        return null;
    }

    async function abrirDetalhes(eventoId, origem) {
        let evento = encontrarEventoPorId(eventoId);
        if (!evento) {
            try {
                const idEnc = encodeURIComponent(normalizeEventoId(eventoId));
                const r = await fetch(CONFIG.apiBaseUrl + 'eventos/' + idEnc, fetchOpts);
                if (r.ok) {
                    const j = await r.json();
                    if (j.success && j.data) {
                        evento = j.data;
                    }
                }
            } catch (e) {
                console.error('EventosCal: falha ao buscar evento', e);
            }
        }
        if (!evento) {
            alert('Não foi possível carregar os dados deste evento.');
            return;
        }
        fecharModalDia();
        const horarioFormatado = evento.horario
            ? String(evento.horario).substring(0, 5)
            : 'Não definido';
        const isPastoral =
            String(origem || '').toLowerCase() === 'pastoral' ||
            !!evento.pastoral_id;
        const nomeTitulo = escapeHtml(evento.nome || 'Evento');
        const ajudaCriar =
            !isPastoral && podeCriarEventoGeral
                ? '<p class="eventos-detalhe-ajuda">Você pode cadastrar novos eventos gerais pelo botão &quot;Novo evento geral&quot;.</p>'
                : '';
        const html = `
        <div id="modal-detalhes-evento" class="eventos-modal-overlay eventos-modal-detalhes" role="dialog" aria-modal="true" aria-labelledby="eventos-modal-detalhes-titulo">
            <div class="eventos-modal-backdrop" aria-hidden="true"></div>
            <div class="eventos-modal-panel" role="document">
                <div class="eventos-modal-header">
                    <h2 class="eventos-modal-title" id="eventos-modal-detalhes-titulo"><i class="fas fa-calendar-check"></i> ${nomeTitulo}</h2>
                    <button type="button" class="eventos-modal-close" onclick="window.EventosCal.fecharDetalhes()" aria-label="Fechar">&times;</button>
                </div>
                <div class="eventos-modal-body">
                    <p class="eventos-detalhe-bloco"><strong>Data:</strong> ${escapeHtml(String(formatarData(evento.data || evento.data_evento)))}</p>
                    <p class="eventos-detalhe-bloco"><strong>Horário:</strong> ${escapeHtml(horarioFormatado)}</p>
                    <p class="eventos-detalhe-bloco"><strong>Local:</strong> ${escapeHtml(evento.local || '—')}</p>
                    <p class="eventos-detalhe-bloco"><strong>Tipo:</strong> ${escapeHtml(evento.tipo || '—')}</p>
                    ${
                        isPastoral
                            ? `<p class="eventos-detalhe-bloco"><strong>Pastoral:</strong> ${escapeHtml(evento.pastoral_nome || '—')}</p>`
                            : ''
                    }
                    <p class="eventos-detalhe-bloco"><strong>Responsável:</strong> ${escapeHtml(evento.responsavel_nome || '—')}</p>
                    <div class="eventos-detalhe-bloco">
                        <strong>Descrição:</strong>
                        <p class="eventos-detalhe-desc">${escapeHtml(evento.descricao || '—')}</p>
                    </div>
                    ${ajudaCriar}
                </div>
                <div class="eventos-modal-footer">
                    ${
                        !isPastoral && podeEditarEventoGeral
                            ? '<button type="button" class="btn btn-primary" id="btn-eventos-editar-detalhe"><i class="fas fa-edit"></i> Editar</button>'
                            : ''
                    }
                    <button type="button" class="btn btn-secondary" onclick="window.EventosCal.fecharDetalhes()">Fechar</button>
                </div>
            </div>
        </div>`;
        document.body.insertAdjacentHTML('beforeend', html);
        const overlayDet = document.getElementById('modal-detalhes-evento');
        overlayDet?.querySelector('.eventos-modal-backdrop')?.addEventListener('click', fecharDetalhes);
        document.addEventListener('keydown', escFecharDetalhes);
        document.getElementById('btn-eventos-editar-detalhe')?.addEventListener('click', () => {
            const payload = normalizeEventoParaEdicao(evento);
            fecharDetalhes();
            setTimeout(() => abrirModalNovoEvento(payload), 0);
        });
    }

    function escFecharDetalhes(e) {
        if (e.key !== 'Escape') return;
        if (document.getElementById('modal-detalhes-evento')) {
            fecharDetalhes();
        }
    }

    function fecharDetalhes() {
        document.removeEventListener('keydown', escFecharDetalhes);
        document.getElementById('modal-detalhes-evento')?.remove();
    }

    /** Prepara objeto do evento para o formulário (criação/edição). */
    function normalizeEventoParaEdicao(ev) {
        const data = ev.data_evento || ev.data || '';
        let hor = ev.horario ?? ev.hora_inicio ?? '';
        if (hor) {
            hor = String(hor).substring(0, 5);
        }
        return { ...ev, data_evento: data, data: data, horario: hor };
    }

    function isEventoPayloadParaFormulario(x) {
        return (
            x &&
            typeof x === 'object' &&
            typeof x.id === 'string' &&
            x.id.length > 0 &&
            !('clientX' in x)
        );
    }

    function removerReposicionamentoDropdown() {
        if (dropdownReposicionarHandler) {
            window.removeEventListener('resize', dropdownReposicionarHandler);
            window.removeEventListener('scroll', dropdownReposicionarHandler, true);
            if (dropdownPanelScrollEl) {
                dropdownPanelScrollEl.removeEventListener('scroll', dropdownReposicionarHandler);
                dropdownPanelScrollEl = null;
            }
            dropdownReposicionarHandler = null;
        }
    }

    function limparEstiloDropdownFlutuante(campoId) {
        const dropdown = document.getElementById(campoId + '-dropdown');
        if (!dropdown) return;
        ['position', 'left', 'top', 'width', 'maxHeight', 'right', 'zIndex', 'boxSizing'].forEach((p) => {
            dropdown.style[p] = '';
        });
    }

    /** Lista ancorada ao campo (fixed), para não ser cortada pelo overflow do modal. */
    function posicionarDropdownResponsavel(campoId) {
        const input = document.getElementById(campoId);
        const dropdown = document.getElementById(campoId + '-dropdown');
        if (!input || !dropdown) return;
        if (dropdown.style.display !== 'block') return;
        const r = input.getBoundingClientRect();
        const spaceBelow = window.innerHeight - r.bottom - 8;
        const maxH = Math.min(220, Math.max(72, spaceBelow));
        dropdown.style.boxSizing = 'border-box';
        dropdown.style.position = 'fixed';
        dropdown.style.left = `${Math.round(r.left)}px`;
        dropdown.style.top = `${Math.round(r.bottom + 4)}px`;
        dropdown.style.width = `${Math.round(r.width)}px`;
        dropdown.style.maxHeight = `${Math.round(maxH)}px`;
        dropdown.style.right = 'auto';
        dropdown.style.zIndex = '10200';
    }

    /** Segundo frame: corrige largura/posição após layout do modal/fontes. */
    function posicionarDropdownResponsavelDeferred(campoId) {
        requestAnimationFrame(() => posicionarDropdownResponsavel(campoId));
    }

    function anexarReposicionamentoDropdown(campoId) {
        removerReposicionamentoDropdown();
        dropdownReposicionarHandler = () => {
            const dd = document.getElementById(campoId + '-dropdown');
            if (dd && dd.style.display === 'block') {
                posicionarDropdownResponsavel(campoId);
            }
        };
        window.addEventListener('resize', dropdownReposicionarHandler);
        window.addEventListener('scroll', dropdownReposicionarHandler, true);
        const modal = document.getElementById('modal-novo-evento-geral');
        const panel = modal?.querySelector('.eventos-modal-panel');
        if (panel) {
            panel.addEventListener('scroll', dropdownReposicionarHandler, { passive: true });
            dropdownPanelScrollEl = panel;
        }
    }

    async function buscarMembrosAutocompleteEventos(campoId, event) {
        if (['ArrowDown', 'ArrowUp', 'Enter', 'Tab', 'Escape'].includes(event.key)) {
            return;
        }
        const input = document.getElementById(campoId);
        if (!input) return;
        const query = input.value.trim();
        const dropdown = document.getElementById(campoId + '-dropdown');
        if (!dropdown) return;
        if (query.length < 2) {
            removerReposicionamentoDropdown();
            limparEstiloDropdownFlutuante(campoId);
            dropdown.innerHTML = '';
            dropdown.style.display = 'none';
            const hiddenId = document.getElementById(campoId + '-id');
            if (hiddenId) hiddenId.value = '';
            return;
        }
        clearTimeout(autocompleteTimeoutEventos);
        autocompleteTimeoutEventos = setTimeout(async () => {
            try {
                const url = `${CONFIG.apiBaseUrl}membros/buscar?q=${encodeURIComponent(query)}`;
                const response = await fetch(url, fetchOpts);
                if (!response.ok) {
                    dropdown.style.display = 'none';
                    removerReposicionamentoDropdown();
                    return;
                }
                const result = await response.json();
                if (result.success && Array.isArray(result.data) && result.data.length > 0) {
                    mostrarAutocompleteDropdownEventos(campoId, result.data);
                } else {
                    dropdown.innerHTML =
                        '<div class="autocomplete-empty-msg">Nenhum membro encontrado</div>';
                    dropdown.style.display = 'block';
                    posicionarDropdownResponsavel(campoId);
                    posicionarDropdownResponsavelDeferred(campoId);
                    anexarReposicionamentoDropdown(campoId);
                }
            } catch (err) {
                console.error(err);
                dropdown.style.display = 'none';
                removerReposicionamentoDropdown();
            }
        }, 300);
    }

    function mostrarAutocompleteDropdownEventos(campoId, membros) {
        const dropdown = document.getElementById(campoId + '-dropdown');
        if (!dropdown) return;
        dropdown.innerHTML = membros
            .map((membro) => {
                const id = String(membro.id ?? '');
                const nome = String(
                    membro.nome ?? membro.nome_completo ?? membro.apelido ?? ''
                ).trim();
                if (!id || !nome) return '';
                return `<button type="button" class="autocomplete-item" data-mid="${escapeHtml(id)}" data-mnome="${escapeHtml(nome)}"><strong>${escapeHtml(nome)}</strong></button>`;
            })
            .join('');
        dropdown.querySelectorAll('.autocomplete-item').forEach((btn) => {
            btn.addEventListener('click', () => {
                selecionarMembroAutocompleteEventos(
                    campoId,
                    btn.getAttribute('data-mid') || '',
                    btn.getAttribute('data-mnome') || ''
                );
            });
        });
        dropdown.style.display = 'block';
        posicionarDropdownResponsavel(campoId);
        posicionarDropdownResponsavelDeferred(campoId);
        anexarReposicionamentoDropdown(campoId);
    }

    function selecionarMembroAutocompleteEventos(campoId, membroId, membroNome) {
        const input = document.getElementById(campoId);
        const hiddenId = document.getElementById(campoId + '-id');
        const dropdown = document.getElementById(campoId + '-dropdown');
        if (input) input.value = membroNome;
        if (hiddenId) hiddenId.value = membroId;
        if (dropdown) {
            dropdown.style.display = 'none';
        }
        removerReposicionamentoDropdown();
        limparEstiloDropdownFlutuante(campoId);
        input?.focus();
    }

    function fecharAutocompleteEventos(campoId) {
        setTimeout(() => {
            const dropdown = document.getElementById(campoId + '-dropdown');
            if (dropdown) {
                dropdown.style.display = 'none';
            }
            removerReposicionamentoDropdown();
            limparEstiloDropdownFlutuante(campoId);
        }, 200);
    }

    const tiposEvento = [
        { value: 'missa', label: 'Missa' },
        { value: 'reuniao', label: 'Reunião' },
        { value: 'formacao', label: 'Formação' },
        { value: 'acao_social', label: 'Ação Social' },
        { value: 'feira', label: 'Feira' },
        { value: 'festa_patronal', label: 'Festa Patronal' },
        { value: 'outro', label: 'Outro' }
    ];

    function abrirModalNovoEvento(evRaw) {
        fecharModalDia();
        fecharDetalhes();
        fecharModalNovoEvento();
        const ev = isEventoPayloadParaFormulario(evRaw) ? normalizeEventoParaEdicao(evRaw) : null;
        eventoGeralEditando = ev && ev.id ? ev : null;
        const modoEdicao = !!eventoGeralEditando;
        const tipoAtual = ev?.tipo || '';
        const opts = tiposEvento
            .map(
                (t) =>
                    `<option value="${t.value}" ${tipoAtual === t.value ? 'selected' : ''}>${t.label}</option>`
            )
            .join('');
        const dataVal = ev?.data_evento || ev?.data || '';
        const horaVal = ev?.horario ? String(ev.horario).substring(0, 5) : '';
        const nomeVal = escapeHtml(ev?.nome || '');
        const localVal = escapeHtml(ev?.local || '');
        const descVal = escapeHtml(ev?.descricao || '');
        const respNome = escapeHtml(ev?.responsavel_nome || '');
        const respId = escapeHtml(ev?.responsavel_id || '');
        const tituloModal = modoEdicao ? 'Editar evento geral' : 'Novo evento geral';
        const iconeModal = modoEdicao ? 'fa-edit' : 'fa-calendar-plus';
        const html = `
        <div id="modal-novo-evento-geral" class="eventos-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="eventos-modal-novo-titulo">
            <div class="eventos-modal-backdrop" aria-hidden="true"></div>
            <div class="eventos-modal-panel" role="document">
                <div class="eventos-modal-header">
                    <h2 class="eventos-modal-title" id="eventos-modal-novo-titulo"><i class="fas ${iconeModal}"></i> ${tituloModal}</h2>
                    <button type="button" class="eventos-modal-close" onclick="window.EventosCal.fecharModalNovoEvento()" aria-label="Fechar">&times;</button>
                </div>
                <div class="eventos-modal-body">
                    <form id="form-novo-evento-geral">
                        <div class="eventos-form-row-2">
                            <div class="eventos-field">
                                <label for="nev-nome">Nome *</label>
                                <input type="text" id="nev-nome" name="nome" required placeholder="Ex.: Missa dominical" maxlength="255" value="${nomeVal}">
                            </div>
                            <div class="eventos-field">
                                <label for="nev-tipo">Tipo *</label>
                                <select id="nev-tipo" name="tipo" required>
                                    <option value="">Selecione...</option>${opts}
                                </select>
                            </div>
                        </div>
                        <div class="eventos-form-row-2">
                            <div class="eventos-field">
                                <label for="nev-data">Data *</label>
                                <input type="date" id="nev-data" name="data_evento" required value="${dataVal}">
                            </div>
                            <div class="eventos-field">
                                <label for="nev-hora">Horário</label>
                                <input type="time" id="nev-hora" name="horario" value="${horaVal}">
                            </div>
                        </div>
                        <div class="eventos-field">
                            <label for="nev-local">Local</label>
                            <input type="text" id="nev-local" name="local" placeholder="Ex.: Igreja Matriz" maxlength="255" value="${localVal}">
                        </div>
                        <div class="eventos-field">
                            <label for="nev-responsavel">Responsável</label>
                            <div class="autocomplete-wrapper">
                                <input type="text" id="nev-responsavel" name="responsavel_nome" autocomplete="off"
                                    placeholder="Digite pelo menos 2 letras para buscar um membro…" value="${respNome}">
                                <input type="hidden" id="nev-responsavel-id" name="responsavel_id" value="${respId}">
                                <div class="autocomplete-dropdown" id="nev-responsavel-dropdown"></div>
                            </div>
                        </div>
                        <div class="eventos-field">
                            <label for="nev-desc">Descrição</label>
                            <textarea id="nev-desc" name="descricao" rows="3" placeholder="Opcional">${descVal}</textarea>
                        </div>
                    </form>
                </div>
                <div class="eventos-modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="window.EventosCal.fecharModalNovoEvento()">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btn-salvar-novo-evento-geral"><i class="fas fa-save"></i> ${modoEdicao ? 'Salvar alterações' : 'Salvar'}</button>
                </div>
            </div>
        </div>`;
        document.body.insertAdjacentHTML('beforeend', html);
        const overlay = document.getElementById('modal-novo-evento-geral');
        overlay?.querySelector('.eventos-modal-backdrop')?.addEventListener('click', () => fecharModalNovoEvento());
        document.getElementById('btn-salvar-novo-evento-geral')?.addEventListener('click', salvarNovoEventoGeral);
        document.addEventListener('keydown', escFecharNovoEvento);
        const respInput = document.getElementById('nev-responsavel');
        respInput?.addEventListener('keyup', (e) => buscarMembrosAutocompleteEventos('nev-responsavel', e));
        respInput?.addEventListener('blur', () => fecharAutocompleteEventos('nev-responsavel'));
        document.getElementById('nev-responsavel-dropdown')?.addEventListener('mousedown', (e) => {
            e.preventDefault();
        });
        respInput?.addEventListener('focus', () => {
            if (respInput.value.trim().length >= 2) {
                buscarMembrosAutocompleteEventos('nev-responsavel', { key: 'a' });
            }
        });
        setTimeout(() => document.getElementById('nev-nome')?.focus(), 50);
    }

    function escFecharNovoEvento(e) {
        if (e.key !== 'Escape') return;
        if (document.getElementById('modal-novo-evento-geral')) {
            fecharModalNovoEvento();
        }
    }

    function fecharModalNovoEvento() {
        document.removeEventListener('keydown', escFecharNovoEvento);
        removerReposicionamentoDropdown();
        limparEstiloDropdownFlutuante('nev-responsavel');
        document.getElementById('modal-novo-evento-geral')?.remove();
        eventoGeralEditando = null;
    }

    async function salvarNovoEventoGeral() {
        const form = document.getElementById('form-novo-evento-geral');
        if (!form || !form.checkValidity()) {
            form?.reportValidity();
            return;
        }
        const fd = new FormData(form);
        const responsavelRaw = document.getElementById('nev-responsavel-id')?.value?.trim() || '';
        const dados = {
            nome: fd.get('nome'),
            tipo: fd.get('tipo'),
            data_evento: fd.get('data_evento'),
            horario: fd.get('horario') || null,
            local: fd.get('local') || null,
            descricao: fd.get('descricao') || null,
            responsavel_id: responsavelRaw
        };
        const editando = eventoGeralEditando && eventoGeralEditando.id;
        const url = editando
            ? CONFIG.apiBaseUrl + 'eventos/' + encodeURIComponent(normalizeEventoId(eventoGeralEditando.id))
            : CONFIG.apiBaseUrl + 'eventos';
        const method = editando ? 'PUT' : 'POST';
        const btn = document.getElementById('btn-salvar-novo-evento-geral');
        const txt = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
        }
        try {
            const response = await fetch(url, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(dados),
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (result.success) {
                fecharModalNovoEvento();
                await carregarEventosCalendario();
            } else {
                alert(result.error || (editando ? 'Não foi possível atualizar o evento.' : 'Não foi possível criar o evento.'));
            }
        } catch (e) {
            console.error(e);
            alert('Erro ao salvar o evento.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = txt;
            }
        }
    }

    async function aplicarPermissoesEventos() {
        try {
            const response = await fetch(CONFIG.apiBaseUrl + 'check-permissions', fetchOpts);
            if (!response.ok) return;
            const ct = response.headers.get('content-type');
            if (!ct || !ct.includes('application/json')) return;
            const data = await response.json();
            if (!data.success || !data.data) return;
            podeCriarEventoGeral = !!(data.data.eventos && data.data.eventos.create);
            podeEditarEventoGeral = !!(data.data.eventos && data.data.eventos.edit);
            const btn = document.getElementById('btn-novo-evento-eventos');
            if (btn) btn.style.display = podeCriarEventoGeral ? 'inline-block' : 'none';
        } catch (e) {
            console.error(e);
        }
    }

    window.EventosCal = {
        mesAnterior,
        mesProximo,
        mostrarEventosDoDia,
        fecharModalDia,
        abrirDetalhes,
        fecharDetalhes,
        abrirModalNovoEvento,
        fecharModalNovoEvento
    };

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('btn-novo-evento-eventos')?.addEventListener('click', () => abrirModalNovoEvento());
        aplicarPermissoesEventos();
        carregarEventosCalendario();
    });
})();

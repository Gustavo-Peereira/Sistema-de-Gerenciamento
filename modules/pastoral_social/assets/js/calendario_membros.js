/**
 * Calendário Pastoral Social — eventos da pastoral vinculada (API Membros).
 * window.MEMBROS_API_BASE, window.PS_PASTORAL_SOCIAL_MEMBROS_ID, window.PS_PODE_GERENCIAR_EVENTOS
 */
(function () {
    'use strict';

    const CONFIG = {
        apiBaseUrl: (typeof window.MEMBROS_API_BASE === 'string' ? window.MEMBROS_API_BASE : '../membros/api/').replace(/\/?$/, '/'),
    };

    const AppState = {
        eventosCalendario: [],
        eventosPorData: {},
    };

    let mesCalendarioAtual = new Date();
    let eventoEditando = null;
    let autocompleteTimerPs = null;

    function podeGerenciarEventosPastoralSocial() {
        return window.PS_PODE_GERENCIAR_EVENTOS === true || window.PS_PODE_GERENCIAR_EVENTOS_GERAIS === true;
    }

    function psPastoralMembrosId() {
        return typeof window.PS_PASTORAL_SOCIAL_MEMBROS_ID === 'string'
            ? window.PS_PASTORAL_SOCIAL_MEMBROS_ID.trim()
            : '';
    }

    function escapeHtml(s) {
        if (s == null || s === '') return '';
        const d = document.createElement('div');
        d.textContent = String(s);
        return d.innerHTML;
    }

    function formatarData(data) {
        if (!data) return '-';
        if (typeof data === 'string' && data.match(/^\d{4}-\d{2}-\d{2}/)) {
            const [ano, mes, dia] = data.split('-').map(Number);
            return new Date(ano, mes - 1, dia).toLocaleDateString('pt-BR');
        }
        const dataObj = new Date(data);
        if (!isNaN(dataObj.getTime())) return dataObj.toLocaleDateString('pt-BR');
        return String(data);
    }

    function notificar(msg, tipo) {
        if (tipo === 'error') {
            alert(msg);
        } else {
            /* success/info */
            if (window.console) console.log(msg);
        }
    }

    function mostrarCalendarioErro() {
        const container = document.getElementById('calendario-eventos');
        if (!container) return;
        container.innerHTML =
            '<div class="alert alert-danger mb-0"><i class="fas fa-exclamation-triangle"></i> Não foi possível carregar os eventos. Verifique se a API do módulo Membros está acessível.</div>';
    }

    function mostrarCalendarioAvisoSemPastoral() {
        const container = document.getElementById('calendario-eventos');
        if (!container) return;
        container.innerHTML =
            '<div class="alert alert-warning mb-0"><i class="fas fa-exclamation-circle"></i> O identificador da Pastoral Social no sistema não está configurado (Membros). Não é possível carregar o calendário.</div>';
    }

    async function carregarEventosCalendario() {
        const container = document.getElementById('calendario-eventos');
        const pid = psPastoralMembrosId();
        if (!pid) {
            AppState.eventosCalendario = [];
            AppState.eventosPorData = {};
            mostrarCalendarioAvisoSemPastoral();
            return;
        }
        if (container) {
            container.innerHTML =
                '<div class="loading-card text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 mb-0">Carregando eventos...</p></div>';
        }
        try {
            const calUrl =
                CONFIG.apiBaseUrl + 'eventos/calendario?pastoral_id=' + encodeURIComponent(pid);
            const response = await fetch(calUrl, { credentials: 'same-origin' });
            const ct = response.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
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
            'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro',
        ];
        const diasSemana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

        let html = `
        <div class="calendar-wrapper">
            <div class="calendar-header">
                <button type="button" class="btn btn-sm btn-secondary" id="ps-cal-prev"><i class="fas fa-chevron-left"></i></button>
                <h3>${meses[mes]} ${ano}</h3>
                <button type="button" class="btn btn-sm btn-secondary" id="ps-cal-next"><i class="fas fa-chevron-right"></i></button>
            </div>
            <table class="calendar-table">
                <thead><tr>${diasSemana.map((dia) => `<th>${dia}</th>`).join('')}</tr></thead>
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
                    const isHoje = ano === hoje.getFullYear() && mes === hoje.getMonth() && diaAtual === hoje.getDate();
                    const dots = Array.from({ length: Math.min(totalEventos, 3) }, (_, i) => {
                        const ev = eventosDoDia[i];
                        return `<span class="event-dot pastoral" title="${escapeHtml((ev && ev.nome) || '')}"></span>`;
                    }).join('');
                    html += `<td class="calendar-day ${isHoje ? 'today' : ''}" data-ps-day="${dataFormatada}" data-ps-count="${totalEventos}">
                        <div class="day-number">${diaAtual}</div>
                        ${totalEventos > 0 ? `<div class="day-events">${dots}${totalEventos > 3 ? `<span class="event-count">+${totalEventos - 3}</span>` : ''}</div>` : ''}
                    </td>`;
                    diaAtual++;
                }
            }
            html += '</tr>';
            if (diaAtual > diasNoMes) break;
        }

        html += `</tbody></table>
            <div class="calendar-legend">
                <div class="legend-item"><span class="event-dot pastoral"></span><span>Eventos da Pastoral Social</span></div>
            </div></div>`;

        container.innerHTML = html;
        container.querySelector('#ps-cal-prev').addEventListener('click', function () {
            mesCalendarioAtual.setMonth(mesCalendarioAtual.getMonth() - 1);
            atualizarCalendarioEventos();
        });
        container.querySelector('#ps-cal-next').addEventListener('click', function () {
            mesCalendarioAtual.setMonth(mesCalendarioAtual.getMonth() + 1);
            atualizarCalendarioEventos();
        });
        container.querySelectorAll('.calendar-day[data-ps-day]').forEach(function (cell) {
            const cnt = parseInt(cell.getAttribute('data-ps-count'), 10) || 0;
            if (cnt === 0) return;
            cell.addEventListener('click', function () {
                mostrarEventosDoDia(cell.getAttribute('data-ps-day'), cnt);
            });
        });
    }

    function fecharModalEventosDia() {
        document.getElementById('modal-eventos-dia')?.remove();
        document.querySelector('.ps-cal-backdrop')?.remove();
    }

    function mostrarEventosDoDia(dataFormatada, totalEventos) {
        if (totalEventos === 0) return;
        const eventosDoDia = (AppState.eventosPorData || {})[dataFormatada] || [];
        const [y, m, d] = dataFormatada.split('-').map(Number);
        const dataFormatadaBR = new Date(y, m - 1, d).toLocaleDateString('pt-BR', {
            weekday: 'long', year: 'numeric', month: 'long', day: 'numeric',
        });

        const linhas = eventosDoDia
            .map(function (evento) {
                const horarioFmt = evento.horario ? String(evento.horario).substring(0, 5) : '—';
                const origem = evento.origem || (evento.pastoral_id ? 'pastoral' : 'geral');
                const badgeLabel = evento.pastoral_nome ? evento.pastoral_nome : 'Pastoral Social';
                const badge = `<span class="badge bg-info">${escapeHtml(badgeLabel)}</span>`;
                return `
                <div class="evento-item-dia" role="button" tabindex="0" data-ev-id="${escapeHtml(String(evento.id))}" data-ev-origem="${escapeHtml(origem)}">
                    <div class="evento-item-header"><h6>${escapeHtml(evento.nome || 'Sem nome')}</h6>${badge}</div>
                    <div class="evento-item-body">
                        <p><i class="fas fa-clock"></i> ${escapeHtml(horarioFmt)}</p>
                        ${evento.local ? `<p><i class="fas fa-map-marker-alt"></i> ${escapeHtml(evento.local)}</p>` : ''}
                        ${evento.tipo ? `<p><i class="fas fa-tag"></i> ${escapeHtml(evento.tipo)}</p>` : ''}
                    </div>
                </div>`;
            })
            .join('');

        fecharModalEventosDia();
        document.body.insertAdjacentHTML(
            'beforeend',
            `<div class="modal fade show d-block" id="modal-eventos-dia" tabindex="-1" style="position:fixed;z-index:1055;">
            <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-calendar-day"></i> ${escapeHtml(dataFormatadaBR)}</h5>
                <button type="button" class="btn-close" aria-label="Fechar"></button></div>
                <div class="modal-body"><div class="eventos-lista-dia">${linhas}</div></div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary btn-fechar-dia">Fechar</button></div>
            </div></div></div>
            <div class="modal-backdrop fade show ps-cal-backdrop" style="position:fixed;z-index:1050;"></div>`
        );
        const modalEl = document.getElementById('modal-eventos-dia');
        modalEl.querySelector('.btn-close').addEventListener('click', fecharModalEventosDia);
        modalEl.querySelector('.btn-fechar-dia').addEventListener('click', fecharModalEventosDia);
        document.querySelector('.ps-cal-backdrop').addEventListener('click', fecharModalEventosDia);
        modalEl.querySelectorAll('.evento-item-dia').forEach(function (el) {
            function open() {
                abrirDetalhesEventoCalendario(el.getAttribute('data-ev-id'), el.getAttribute('data-ev-origem'));
            }
            el.addEventListener('click', open);
            el.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    open();
                }
            });
        });
    }

    function fecharModalDetalhesEvento() {
        document.getElementById('modal-detalhes-evento-ps')?.remove();
        document.querySelector('.ps-cal-backdrop-detalhe')?.remove();
    }

    function fecharModalFormEvento() {
        document.getElementById('modal-ps-evento-geral')?.remove();
        document.querySelector('.ps-cal-form-backdrop')?.remove();
        eventoEditando = null;
    }

    function tiposOptions(selected) {
        const tipos = [
            ['missa', 'Missa'],
            ['reuniao', 'Reunião'],
            ['formacao', 'Formação'],
            ['acao_social', 'Ação Social'],
            ['feira', 'Feira'],
            ['festa_patronal', 'Festa Patronal'],
            ['outro', 'Outro'],
        ];
        return tipos
            .map(function (t) {
                return `<option value="${t[0]}" ${selected === t[0] ? 'selected' : ''}>${t[1]}</option>`;
            })
            .join('');
    }

    function abrirModalFormEvento(evento) {
        fecharModalFormEvento();
        eventoEditando = evento != null ? evento : null;
        const isEd = evento != null;
        const e = evento || {};
        const dataVal = escapeHtml(e.data_evento || e.data || '');
        const horaVal = e.horario ? escapeHtml(String(e.horario).substring(0, 5)) : '';
        const nomeVal = escapeHtml(e.nome || '');
        const localVal = escapeHtml(e.local || '');
        const respNome = escapeHtml(e.responsavel_nome || '');
        const respId = escapeHtml(e.responsavel_id != null ? String(e.responsavel_id) : '');
        const tipoSel = isEd ? (e.tipo || '').trim() : 'acao_social';
        const campoTipo = isEd
            ? `<div class="col-md-4"><label class="form-label" for="ps-ev-tipo">Tipo *</label>
                                <select class="form-select" id="ps-ev-tipo" required><option value="">Selecione…</option>${tiposOptions(tipoSel)}</select></div>`
            : `<div class="col-md-4"><label class="form-label" for="ps-ev-tipo-display">Tipo</label>
                                <input type="text" class="form-control" id="ps-ev-tipo-display" value="Ação Social" readonly tabindex="-1">
                                <input type="hidden" id="ps-ev-tipo" value="acao_social"></div>`;

        document.body.insertAdjacentHTML(
            'beforeend',
            `<div class="modal fade show d-block" id="modal-ps-evento-geral" tabindex="-1" style="position:fixed;z-index:1080;">
            <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content pastoral-cal-form">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-calendar"></i> ${isEd ? 'Editar evento' : 'Novo evento'}</h5>
                <button type="button" class="btn-close" aria-label="Fechar"></button></div>
                <div class="modal-body">
                    <form id="form-ps-evento-geral">
                        <div class="row g-3">
                            <div class="col-md-8"><label class="form-label" for="ps-ev-nome">Nome *</label>
                                <input type="text" class="form-control" id="ps-ev-nome" required value="${nomeVal}" placeholder="Ex.: Distribuição de cestas"></div>
                            ${campoTipo}
                            <div class="col-md-6"><label class="form-label" for="ps-ev-data">Data *</label>
                                <input type="date" class="form-control" id="ps-ev-data" required value="${dataVal}"></div>
                            <div class="col-md-6"><label class="form-label" for="ps-ev-horario">Horário</label>
                                <input type="time" class="form-control" id="ps-ev-horario" value="${horaVal}"></div>
                            <div class="col-md-6"><label class="form-label" for="ps-ev-local">Local</label>
                                <input type="text" class="form-control" id="ps-ev-local" value="${localVal}"></div>
                            <div class="col-md-6"><label class="form-label" for="ps-ev-responsavel">Responsável</label>
                                <div class="autocomplete-wrapper">
                                    <input type="text" class="form-control" id="ps-ev-responsavel" autocomplete="off" value="${respNome}" placeholder="Busque por nome…">
                                    <input type="hidden" id="ps-ev-responsavel-id" value="${respId}">
                                    <div class="autocomplete-dropdown" id="ps-ev-responsavel-dropdown"></div>
                                </div></div>
                            <div class="col-12"><label class="form-label" for="ps-ev-desc">Descrição</label>
                                <textarea class="form-control" id="ps-ev-desc" rows="3"></textarea></div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="ps-ev-btn-cancelar">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="ps-ev-btn-salvar"><i class="fas fa-save"></i> Salvar</button>
                </div>
            </div></div></div>
            <div class="modal-backdrop fade show ps-cal-form-backdrop" style="position:fixed;z-index:1075;"></div>`
        );

        const descField = document.getElementById('ps-ev-desc');
        if (descField && e.descricao) {
            descField.value = e.descricao;
        }
        const modal = document.getElementById('modal-ps-evento-geral');
        modal.querySelector('.btn-close').addEventListener('click', fecharModalFormEvento);
        modal.querySelector('#ps-ev-btn-cancelar').addEventListener('click', fecharModalFormEvento);
        document.querySelector('.ps-cal-form-backdrop').addEventListener('click', fecharModalFormEvento);
        modal.querySelector('#ps-ev-btn-salvar').addEventListener('click', salvarEventoForm);

        const inp = document.getElementById('ps-ev-responsavel');
        const dd = document.getElementById('ps-ev-responsavel-dropdown');
        inp.addEventListener('input', function () {
            clearTimeout(autocompleteTimerPs);
            const q = inp.value.trim();
            if (q.length < 2) {
                dd.style.display = 'none';
                dd.innerHTML = '';
                document.getElementById('ps-ev-responsavel-id').value = '';
                return;
            }
            autocompleteTimerPs = setTimeout(function () {
                buscarMembrosResponsavel(q);
            }, 300);
        });
        dd.addEventListener('click', function (ev) {
            const item = ev.target.closest('.autocomplete-item');
            if (!item) return;
            document.getElementById('ps-ev-responsavel-id').value = item.getAttribute('data-mid') || '';
            inp.value = item.getAttribute('data-mnome') || '';
            dd.style.display = 'none';
            dd.innerHTML = '';
        });
        inp.addEventListener('blur', function () {
            setTimeout(function () {
                dd.style.display = 'none';
            }, 200);
        });
    }

    async function buscarMembrosResponsavel(query) {
        const dd = document.getElementById('ps-ev-responsavel-dropdown');
        if (!dd) return;
        try {
            const url = CONFIG.apiBaseUrl + 'membros/buscar?q=' + encodeURIComponent(query);
            const r = await fetch(url, { credentials: 'same-origin' });
            const res = await r.json();
            if (!res.success || !Array.isArray(res.data)) {
                dd.innerHTML = '';
                dd.style.display = 'none';
                return;
            }
            if (res.data.length === 0) {
                dd.innerHTML = '<div class="autocomplete-item text-muted">Nenhum membro encontrado</div>';
                dd.style.display = 'block';
                return;
            }
            dd.innerHTML = res.data
                .map(function (m) {
                    const nome = m.nome || m.nome_completo || '—';
                    return `<div class="autocomplete-item" data-mid="${escapeHtml(String(m.id))}" data-mnome="${escapeHtml(nome)}"><strong>${escapeHtml(nome)}</strong></div>`;
                })
                .join('');
            dd.style.display = 'block';
        } catch (err) {
            console.error(err);
            dd.style.display = 'none';
        }
    }

    async function salvarEventoForm() {
        const nome = document.getElementById('ps-ev-nome').value.trim();
        const isEd = eventoEditando != null;
        const tipo = isEd
            ? document.getElementById('ps-ev-tipo').value
            : 'acao_social';
        const data_evento = document.getElementById('ps-ev-data').value;
        const horarioEl = document.getElementById('ps-ev-horario');
        const horario = horarioEl.value ? horarioEl.value : null;
        const local = document.getElementById('ps-ev-local').value.trim() || null;
        const descricao = document.getElementById('ps-ev-desc').value.trim() || null;
        let responsavel_id = document.getElementById('ps-ev-responsavel-id').value.trim();
        if (responsavel_id === '') responsavel_id = null;

        if (!nome || !tipo || !data_evento) {
            notificar('Preencha nome, tipo e data.', 'error');
            return;
        }

        const pid = psPastoralMembrosId();
        if (!pid) {
            notificar('Identificador da pastoral não configurado.', 'error');
            return;
        }

        const payload = { nome, tipo, data_evento, horario, local, descricao, responsavel_id };
        const url = isEd
            ? CONFIG.apiBaseUrl +
              'pastorais/' +
              encodeURIComponent(pid) +
              '/eventos/' +
              encodeURIComponent(eventoEditando.id)
            : CONFIG.apiBaseUrl + 'pastorais/' + encodeURIComponent(pid) + '/eventos';
        const method = isEd ? 'PUT' : 'POST';

        const btn = document.getElementById('ps-ev-btn-salvar');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando…';

        try {
            const response = await fetch(url, {
                method,
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const ct = response.headers.get('content-type') || '';
            let result = {};
            if (ct.includes('application/json')) {
                try {
                    result = await response.json();
                } catch (parseErr) {
                    notificar('Resposta inválida do servidor.', 'error');
                    return;
                }
            }
            if (!response.ok) {
                notificar(result.error || 'Erro ao salvar (' + response.status + ').', 'error');
                return;
            }
            if (result.success) {
                fecharModalFormEvento();
                await carregarEventosCalendario();
                notificar(isEd ? 'Evento atualizado.' : 'Evento criado.', 'ok');
            } else {
                notificar(result.error || 'Erro ao salvar.', 'error');
            }
        } catch (e) {
            console.error(e);
            notificar('Falha na requisição.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Salvar';
        }
    }

    function normalizarEventoParaFormulario(src) {
        const ev = Object.assign({}, src);
        if (!ev.data_evento && ev.data) ev.data_evento = ev.data;
        if (!ev.horario && ev.hora_inicio) ev.horario = ev.hora_inicio;
        return ev;
    }

    async function editarEventoPorId(eventoId, snapshot) {
        if (snapshot && String(snapshot.id) === String(eventoId)) {
            fecharModalDetalhesEvento();
            abrirModalFormEvento(normalizarEventoParaFormulario(snapshot));
            return;
        }
        try {
            const r = await fetch(CONFIG.apiBaseUrl + 'eventos/' + encodeURIComponent(eventoId), { credentials: 'same-origin' });
            const ct = r.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                notificar('Resposta inválida ao carregar o evento.', 'error');
                return;
            }
            const res = await r.json();
            if (!res.success || !res.data) {
                notificar(res.error || 'Não foi possível carregar o evento.', 'error');
                return;
            }
            const ev = normalizarEventoParaFormulario(res.data);
            fecharModalDetalhesEvento();
            abrirModalFormEvento(ev);
        } catch (e) {
            console.error(e);
            notificar('Erro ao carregar evento.', 'error');
        }
    }

    async function excluirEventoPorId(eventoId) {
        if (!confirm('Excluir este evento da Pastoral Social?')) return;
        const pid = psPastoralMembrosId();
        if (!pid) {
            notificar('Identificador da pastoral não configurado.', 'error');
            return;
        }
        try {
            const r = await fetch(
                CONFIG.apiBaseUrl +
                    'pastorais/' +
                    encodeURIComponent(pid) +
                    '/eventos/' +
                    encodeURIComponent(eventoId),
                {
                method: 'DELETE',
                credentials: 'same-origin',
            });
            const res = await r.json();
            if (res.success) {
                fecharModalDetalhesEvento();
                await carregarEventosCalendario();
            } else {
                notificar(res.error || 'Erro ao excluir.', 'error');
            }
        } catch (e) {
            console.error(e);
            notificar('Erro ao excluir.', 'error');
        }
    }

    function abrirDetalhesEventoCalendario(eventoId, origem) {
        const evento = (AppState.eventosCalendario || []).find(function (e) {
            return String(e.id) === String(eventoId);
        });
        if (!evento) return;
        if (!origem) origem = evento.origem || (evento.pastoral_id ? 'pastoral' : 'geral');
        const isPastoral = origem === 'pastoral';
        fecharModalEventosDia();

        const horarioFormatado = evento.horario
            ? String(evento.horario).substring(0, 5)
            : evento.hora_inicio
              ? String(evento.hora_inicio).substring(0, 5)
              : '—';
        const pode = podeGerenciarEventosPastoralSocial();
        const botoesGerir = pode
            ? `<button type="button" class="btn btn-danger" id="ps-detalhe-excluir"><i class="fas fa-trash"></i> Excluir</button>
               <button type="button" class="btn btn-primary" id="ps-detalhe-editar"><i class="fas fa-edit"></i> Editar</button>`
            : '';
        const avisoLeitura = !pode
            ? `<p class="text-muted small mt-3 mb-0">Apenas administradores da Pastoral Social podem alterar estes eventos.</p>`
            : '';

        fecharModalDetalhesEvento();
        document.body.insertAdjacentHTML(
            'beforeend',
            `<div class="modal fade show d-block" id="modal-detalhes-evento-ps" tabindex="-1" style="position:fixed;z-index:1060;">
            <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-calendar-check"></i> Detalhes</h5>
                <button type="button" class="btn-close btn-fechar-detalhe" aria-label="Fechar"></button></div>
                <div class="modal-body">
                    <div class="evento-detalhes">
                        <div class="detail-row"><div class="detail-label"><i class="fas fa-heading"></i> Nome</div><div class="detail-value">${escapeHtml(evento.nome || '—')}</div></div>
                        <div class="detail-row"><div class="detail-label"><i class="fas fa-tag"></i> Tipo</div><div class="detail-value">${escapeHtml(evento.tipo || '—')}</div></div>
                        <div class="detail-row"><div class="detail-label"><i class="fas fa-calendar"></i> Data</div><div class="detail-value">${escapeHtml(formatarData(evento.data || evento.data_evento))}</div></div>
                        <div class="detail-row"><div class="detail-label"><i class="fas fa-clock"></i> Horário</div><div class="detail-value">${escapeHtml(horarioFormatado)}</div></div>
                        <div class="detail-row"><div class="detail-label"><i class="fas fa-map-marker-alt"></i> Local</div><div class="detail-value">${escapeHtml(evento.local || '—')}</div></div>
                        ${isPastoral ? `<div class="detail-row"><div class="detail-label"><i class="fas fa-church"></i> Pastoral</div><div class="detail-value">${escapeHtml(evento.pastoral_nome || '—')}</div></div>` : ''}
                        <div class="detail-row"><div class="detail-label"><i class="fas fa-user"></i> Responsável</div><div class="detail-value">${escapeHtml(evento.responsavel_nome || String(evento.responsavel_id || '—'))}</div></div>
                        <div class="detail-row"><div class="detail-label"><i class="fas fa-align-left"></i> Descrição</div><div class="detail-value" style="white-space:pre-wrap;">${escapeHtml(evento.descricao || '—')}</div></div>
                    </div>${avisoLeitura}
                </div>
                <div class="modal-footer">
                    ${botoesGerir}
                    <button type="button" class="btn btn-secondary btn-fechar-detalhe">Fechar</button>
                </div>
            </div></div></div>
            <div class="modal-backdrop fade show ps-cal-backdrop-detalhe" style="position:fixed;z-index:1055;"></div>`
        );

        const mid = String(evento.id);
        const m = document.getElementById('modal-detalhes-evento-ps');
        m.querySelectorAll('.btn-fechar-detalhe').forEach(function (b) {
            b.addEventListener('click', fecharModalDetalhesEvento);
        });
        document.querySelector('.ps-cal-backdrop-detalhe').addEventListener('click', fecharModalDetalhesEvento);
        const ed = m.querySelector('#ps-detalhe-editar');
        if (ed) ed.addEventListener('click', function () { editarEventoPorId(mid, evento); });
        const ex = m.querySelector('#ps-detalhe-excluir');
        if (ex) ex.addEventListener('click', function () { excluirEventoPorId(mid); });
    }

    window.psPastoralRecarregarCalendarioMembros = carregarEventosCalendario;
    window.psPastoralAbrirNovoEvento = function () {
        if (!podeGerenciarEventosPastoralSocial()) return;
        abrirModalFormEvento(null);
    };

    document.addEventListener('DOMContentLoaded', function () {
        if (document.getElementById('calendario-eventos')) {
            carregarEventosCalendario();
        }
        var btnNovo = document.getElementById('btn-ps-novo-evento');
        if (btnNovo) {
            btnNovo.addEventListener('click', function () {
                window.psPastoralAbrirNovoEvento();
            });
        }
    });
})();

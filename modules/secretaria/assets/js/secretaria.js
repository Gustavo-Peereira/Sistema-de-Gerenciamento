const SecretariaApp = (() => {
    const apiBase = 'api/index.php/';
    /** Alinhar com PHP `secretaria_tipos_sacramento_com_taxa`. */
    const SACRAMENTO_TIPOS_COM_TAXA = ['Casamento', 'Batismo Criança', 'Batismo Adulto', 'Primeira Comunhão', 'Crisma'];
    const BATISMO_TIPOS_VALOR_DUPLO = ['Batismo Criança', 'Batismo Adulto'];
    /** Alinhar com `secretaria_seed_documentos` em config/database.php. */
    const DOC_GRUPO_PAROQUIA = 'Documentação da paróquia';
    const DOC_GRUPOS_POR_TIPO = {
        'Casamento': ['Noivo', 'Noiva', 'Civil', 'Padrinhos/Testemunhas'],
        'Batismo Criança': ['Criança', 'Pais', 'Padrinhos'],
        'Batismo Adulto': ['Batizando'],
        'Primeira Comunhão': ['Catequizando', 'Responsável'],
        'Crisma': ['Crismando', 'Condicional', 'Padrinho/Madrinha']
    };
    const ESTADO_CIVIL_SEM_DOCUMENTOS = 'Sem documentos';
    const ESTADO_CIVIL_OPCOES = ['Casados', 'Solteiros'];
    /** Campos aceitos para documento condicional (alinhar com `secretaria_checklist_condition_sql`). */
    const CONDICAO_CAMPO_LABELS = {
        estado_civil: 'Estado civil',
        status: 'Status do arquivamento',
        possui_taxa: 'Cobra taxa?'
    };
    /** Filtro de status por aba (alinhar com ENUM em `secretaria_statuses`). Valor vazio = todos exceto Cancelado no servidor; só Cancelado com filtro explícito. */
    const STATUS_FILTRO_PADRAO_ARQUIVAMENTOS = 'Arquivado';
    const STATUS_FILTRO_PADRAO_INSCRICOES = '';

    const state = {
        meta: { categorias: [], tipos: [], armarios: [], livros: [], taxas_sacramentos: [], statuses: [], nota_statuses: [], parish_category_id: null },
        configDocumentos: [],
        configArmarios: [],
        configLivros: [],
        arquivamentoAtual: null,
        /** Novo registro: 'arquivamento' | 'inscricoes' | null (edição ou fluxo antigo). */
        origemCadastro: null,
        notas: [],
        notasNaoEntregues: [],
        contas: [],
        contasCadastros: { fixas: [], variaveis: [] },
        contasVencidas: [],
        visTaxaForm: null,
        contasLogs: []
    };

    async function request(path, options = {}) {
        const response = await fetch(apiBase + path, options);
        if (path.includes('exportar') || path.includes('download')) {
            return response;
        }
        const data = await response.json();
        if (!data.success) {
            throw new Error(data.error || 'Erro ao processar solicitação.');
        }
        return data.data;
    }

    function option(label, value = '', selected = false) {
        return `<option value="${escapeHtml(value)}" ${selected ? 'selected' : ''}>${escapeHtml(label)}</option>`;
    }

    function aplicarFiltrosStatusPadraoPorAba() {
        const statuses = state.meta.statuses || [];
        const arq = statuses.includes(STATUS_FILTRO_PADRAO_ARQUIVAMENTOS) ? STATUS_FILTRO_PADRAO_ARQUIVAMENTOS : '';
        const ins = statuses.includes(STATUS_FILTRO_PADRAO_INSCRICOES) ? STATUS_FILTRO_PADRAO_INSCRICOES : '';
        setValue('filtroStatus', arq);
        setValue('inscricaoStatus', ins);
    }

    function preencherSelects() {
        const tipoOptions = option('Todos os tipos') + state.meta.tipos.map(t => option(t.nome, t.id)).join('');
        const statusOptions = option('Todos') + state.meta.statuses.map(s => option(s, s)).join('');
        const notaStatusOptions = option('Todos os status') + state.meta.nota_statuses.map(s => option(s, s)).join('');

        setHtml('filtroTipo', tipoOptions);
        setHtml('inscricaoTipo', tipoOptions);
        setHtml('filtroStatus', statusOptions);
        setHtml('inscricaoStatus', statusOptions);
        aplicarFiltrosStatusPadraoPorAba();
        setHtml('notaStatusFiltro', notaStatusOptions);
        refreshArqCategoriaSelect();
        setHtml('arqTipo', option('Selecione...', '') + state.meta.tipos.map(t => option(t.nome, t.id)).join(''));
        refreshSelectArmarios();
        refreshSelectLivros();
        setHtml('docTipo', state.meta.tipos.map(t => option(t.nome, t.id)).join(''));
        setHtml('filtroDocSacramento', option('Todos') + state.meta.tipos.map(t => option(t.nome, t.id)).join(''));
        refreshDocGrupoSelect();
        const docCatParish = state.meta.parish_category_id
            ? option('Checklist só para «Documentos da paróquia»', state.meta.parish_category_id)
            : '';
        setHtml('docCategoriaDoc', option('Sacramentos / arquivo geral (mortos e dia a dia)', '') + docCatParish);
        setHtml('notaStatus', state.meta.nota_statuses.map(s => option(s, s, s === 'Não entregue')).join(''));

        const meses = [
            'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
            'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'
        ];
        const mesAtual = new Date().getMonth() + 1;
        const mesOptions = meses.map((m, idx) => option(m, idx + 1, idx + 1 === mesAtual)).join('');
        setHtml('inscricaoMes', mesOptions);
        setHtml('notaMes', mesOptions);
        setHtml('contaMes', mesOptions);
        setHtml('dashboardMes', mesOptions);
        setValue('inscricaoAno', new Date().getFullYear());
        setValue('notaAno', new Date().getFullYear());
        setValue('contaAno', new Date().getFullYear());
        setValue('dashboardAno', new Date().getFullYear());
        setValue('filtroAno', '');
    }

    function refreshSelectArmarios() {
        setHtml('arqArmario', option('Selecione...', '') + (state.meta.armarios || []).map(a => option(a.nome, a.id)).join(''));
    }

    function refreshSelectLivros() {
        const livros = state.meta.livros || [];
        setHtml('arqLivro', option('Selecione...', '') + livros.map(l => option(l.nome, l.id)).join(''));
        const filtro = document.getElementById('filtroLivro');
        if (filtro) {
            setHtml('filtroLivro', option('Todos os livros', '') + livros.map(l => option(l.nome, l.id)).join(''));
        }
    }

    function livroRotulo(row) {
        return String(row.livro_nome || row.livro || '').trim();
    }

    let contaLogsBuscaTimer = null;

    function setupContasLogsBusca() {
        const el = document.getElementById('contaLogsBusca');
        if (!el) {
            return;
        }
        el.addEventListener('input', () => {
            clearTimeout(contaLogsBuscaTimer);
            contaLogsBuscaTimer = setTimeout(() => {
                atualizarContasLogs().catch(err => {
                    console.error(err);
                    toast(err.message, 'error');
                });
            }, 350);
        });
    }

    async function init() {
        setupNavigation();
        state.meta = await request('meta');
        preencherSelects();
        setupArquivamentoFormListeners();
        setupConfigDocumentoListeners();
        setupContasLogsBusca();
        setupContaFormListeners();
        const hashSection = location.hash.replace(/^#/, '').trim();
        const initialId = (hashSection && document.getElementById(hashSection)) ? hashSection : 'dashboard';
        activateSection(initialId);
    }

    /** Carrega listas/APIs da aba ativa; chamado ao trocar de seção (evita 6 requisições pesadas no carregamento inicial). */
    function loadSectionData(id) {
        if (!id) {
            return;
        }
        if (id === 'configuracoes') {
            carregarConfiguracoes().catch(err => {
                console.error(err);
                toast(err.message, 'error');
            });
            return;
        }
        const handlers = {
            dashboard: () => carregarDashboard(),
            arquivamentos: () => carregarArquivamentos(),
            inscricoes: () => carregarInscricoes(),
            notas: () => carregarNotas(),
            contas: () => carregarContas()
        };
        const run = handlers[id];
        if (!run) {
            return;
        }
        run().catch(err => {
            console.error(err);
            toast(err.message, 'error');
        });
    }

    /** Troca aba principal; Configurações não tem item na barra lateral (acesso pela engrenagem no header). */
    function activateSection(section) {
        const id = section && String(section).replace(/^#/, '').trim();
        const target = document.getElementById(id);
        if (!id || !target) {
            return;
        }
        document.querySelectorAll('.nav-item').forEach(item => item.classList.remove('active'));
        const navLink = document.querySelector(`.nav-link[data-section="${id}"]`);
        if (navLink && id !== 'configuracoes') {
            navLink.closest('.nav-item')?.classList.add('active');
        }
        document.querySelectorAll('.content-section').forEach(el => el.classList.remove('active'));
        target.classList.add('active');
        try {
            history.replaceState(null, '', '#' + id);
        } catch (_) {
            location.hash = id;
        }
        loadSectionData(id);
    }

    function irParaConfiguracoes() {
        activateSection('configuracoes');
    }

    function setupNavigation() {
        document.querySelectorAll('.nav-link[data-section]').forEach(link => {
            link.addEventListener('click', event => {
                event.preventDefault();
                activateSection(link.dataset.section);
            });
        });
    }

    function filtrosDashboard() {
        return cleanParams({
            mes: value('dashboardMes'),
            ano: value('dashboardAno')
        });
    }

    async function carregarDashboard() {
        const data = await request('dashboard/resumo?' + new URLSearchParams(filtrosDashboard()));
        const notasMesResumo = data.notas_mes?.resumo || {};
        const taxasMes = data.taxas_mes || {};
        const periodo = data.periodo || {};
        const mesRef = periodo.mes || taxasMes.mes;
        const anoRef = periodo.ano || taxasMes.ano;
        const periodoLabel = formatMesAno(mesRef, anoRef);
        setText('dashboardPeriodoTitulo', `Resumo de ${periodoLabel}`);
        setHtml('dashboardKpisCriticos', [
            kpi('Documentação pendente', data.pendentes, 'fas fa-file-circle-exclamation', 'yellow'),
            kpi('Notas não entregues', data.notas_nao_entregues || 0, 'fas fa-receipt', 'red'),
            kpi('Contas não pagas no mês', data.contas_a_pagar_mes || 0, 'fas fa-file-invoice-dollar', 'red'),
            kpi('Contas próximas do vencimento', data.contas_proximas_vencimento || 0, 'fas fa-calendar-day', 'yellow')
        ].join(''));
        setHtml('dashboardKpisPeriodo', [
            kpi('Taxas cobradas', money(taxasMes.total || 0), 'fas fa-coins', 'green'),
            kpi('Taxas pagas', taxasMes.quantidade || 0, 'fas fa-receipt', 'green'),
            kpi('Valor notas fiscais', money(notasMesResumo.valor_total || 0), 'fas fa-file-invoice', 'green'),
            kpi('Notas no período', notasMesResumo.total || 0, 'fas fa-receipt', 'blue')
        ].join(''));
        setText('dashboardTaxasTitulo', `Taxas cobradas em ${periodoLabel}`);
        const taxasItens = taxasMes.itens || [];
        setHtml('dashboardTaxas', taxasItens.map(item => miniItemTaxa(item)).join('')
            || empty(`Nenhuma taxa paga em ${periodoLabel}.`));
        setText('dashboardNotasTitulo', `Notas fiscais em ${periodoLabel}`);
        setHtml('dashboardNotas', [
            miniItem('Total de notas', notasMesResumo.total || 0),
            miniItem('Entregues', notasMesResumo.entregues || 0),
            miniItem('Não entregues', notasMesResumo.nao_entregues || 0)
        ].join(''));
    }

    async function carregarArquivamentos(params = null) {
        const query = params || filtrosArquivamentos();
        const [rows] = await Promise.all([
            request('arquivamentos/listar?' + new URLSearchParams(query)),
            carregarArquivamentosPorTipo()
        ]);
        renderArquivamentos(rows, 'arquivamentosTabela', true);
    }

    async function carregarArquivamentosPorTipo() {
        const data = await request('dashboard/resumo');
        const porTipo = data.por_tipo || [];
        setHtml('arquivamentosKpisPorTipo', porTipo.map(item => {
            const n = Number(item.total) || 0;
            return kpi(item.nome, n, 'fas fa-folder-open', 'blue');
        }).join('') || empty('Sem dados por tipo.'));
    }

    function filtrosArquivamentos() {
        return cleanParams({
            nome: value('filtroNome'),
            tipo_id: value('filtroTipo'),
            status: value('filtroStatus'),
            ano: value('filtroAno'),
            livro_id: value('filtroLivro'),
            pagina: value('filtroPagina')
        });
    }

    function subtituloLinhaArquivamento(row) {
        const lista = String(row.lista_subtitulo || '').trim();
        if (lista) return lista;
        return String(row.responsavel || '').trim();
    }

    function taxaPendenteArquivamento(row) {
        const parishId = getParishCategoryIdStr();
        if (parishId && String(row.categoria_id) === parishId) return false;
        const tn = String(row.tipo_nome || '').trim();
        if (!SACRAMENTO_TIPOS_COM_TAXA.includes(tn)) return false;
        if (Number(row.isencao_taxa ?? row.Isencao_taxa) === 1) return false;
        return Number(row.taxa_paga) !== 1;
    }

    function pendenciasPillArquivamento(row) {
        const taxaPend = Number(row.taxa_pendente) === 1 || taxaPendenteArquivamento(row);
        let docs = Number(row.pendencias_docs);
        if (!Number.isFinite(docs)) {
            docs = Math.max(0, Number(row.pendencias || 0) - (taxaPend ? 1 : 0));
        }
        const total = Number(row.pendencias ?? 0);
        const totalCalc = Number.isFinite(total) && total > 0 ? total : (docs + (taxaPend ? 1 : 0));
        if (totalCalc <= 0) {
            return '<span class="status-pill status-documentacao-completa">OK</span>';
        }
        let label = `${totalCalc} pend.`;
        if (docs <= 0 && taxaPend) {
            label = 'Taxa pend.';
        } else if (docs > 0 && taxaPend) {
            label = `${docs} doc. + taxa`;
        }
        return `<span class="status-pill status-documentacao-pendente">${escapeHtml(label)}</span>`;
    }

    function renderArquivamentos(rows, target, withActions = false) {
        const showPendencias = target !== 'arquivamentosTabela';
        const colCount = showPendencias ? 7 : 6;
        setHtml(target, rows.map(row => {
            const sub = subtituloLinhaArquivamento(row);
            const acoes = `<td>${withActions ? actionsArquivamento(row) : `<button class="btn btn-sm btn-secondary" onclick="SecretariaApp.visualizarArquivamento(${row.id})">Ver</button>`}</td>`;
            const pendCell = showPendencias
                ? `<td>${pendenciasPillArquivamento(row)}</td>`
                : '';
            return `
            <tr>
                <td><strong>${escapeHtml(row.nome_principal)}</strong>${sub ? `<br><small>${escapeHtml(sub)}</small>` : ''}</td>
                <td>${escapeHtml(row.tipo_nome || row.categoria_nome || '-')}</td>
                <td>${formatDate(row.data_celebracao || row.data_cadastro)}</td>
                <td>${statusPill(row.status)}</td>
                ${pendCell}
                <td>${escapeHtml([livroRotulo(row), row.pagina ? 'p. ' + row.pagina : ''].filter(Boolean).join(' / ') || '-')}</td>
                ${acoes}
            </tr>
        `;
        }).join('') || `<tr><td colspan="${colCount}">${empty('Nenhum registro encontrado.')}</td></tr>`);
    }

    function actionsArquivamento(row) {
        const st = String(row.status || '');
        const podeArquivar = st === 'Confirmado';
        const podeCancelar = !['Arquivado', 'Cancelado'].includes(st);
        const btnArquivar = podeArquivar
            ? `<button class="btn btn-sm btn-info" onclick="SecretariaApp.alterarStatus(${row.id}, 'Arquivado')">Arquivar</button>`
            : '';
        const btnCancelar = podeCancelar
            ? `<button class="btn btn-sm btn-danger" onclick="SecretariaApp.alterarStatus(${row.id}, 'Cancelado')">Cancelar</button>`
            : '';
        return `<div class="actions-inline">
            <button class="btn btn-sm btn-secondary" onclick="SecretariaApp.visualizarArquivamento(${row.id})">Ver</button>
            <button class="btn btn-sm btn-primary" onclick="SecretariaApp.editarArquivamento(${row.id})">Editar</button>
            ${btnArquivar}
            ${btnCancelar}
        </div>`;
    }

    function limparFiltros() {
        ['filtroNome', 'filtroTipo', 'filtroAno', 'filtroLivro', 'filtroPagina'].forEach(id => setValue(id, ''));
        aplicarFiltrosStatusPadraoPorAba();
        carregarArquivamentos();
    }

    function getParishCategoryIdStr() {
        const id = state.meta.parish_category_id;
        return id !== undefined && id !== null && id !== '' ? String(id) : '';
    }

    function categoriaIdPorNome(nome) {
        const c = (state.meta.categorias || []).find(x => String(x.nome || '').toLowerCase().includes(nome));
        return c ? String(c.id) : '';
    }

    /** Inscrições do mês não lida com arquivo morto; exclui a categoria do select nesse fluxo. */
    function refreshArqCategoriaSelect(excludeMortos = false) {
        const atual = value('arqCategoria');
        const mortosId = categoriaIdPorNome('morto');
        let categorias = state.meta.categorias || [];
        if (excludeMortos && mortosId) {
            categorias = categorias.filter(c => String(c.id) !== mortosId);
        }
        setHtml('arqCategoria', option('Selecione...', '') + categorias.map(c => option(c.nome, c.id)).join(''));
        if (atual && (!excludeMortos || atual !== mortosId)) {
            setValue('arqCategoria', atual);
        }
    }

    function isParishCategory() {
        const pid = getParishCategoryIdStr();
        return pid !== '' && value('arqCategoria') === pid;
    }

    function isMortosCategory() {
        const did = categoriaIdPorNome('morto');
        return did !== '' && value('arqCategoria') === did;
    }

    function opcoesEstadoCivilArquivamento() {
        if (isMortosCategory()) {
            return ['Casados', ESTADO_CIVIL_SEM_DOCUMENTOS];
        }
        return [...ESTADO_CIVIL_OPCOES];
    }

    function refreshEstadoCivilSelect() {
        const sel = document.getElementById('arqEstadoCivil');
        if (!sel) return;
        const atual = value('arqEstadoCivil');
        const opcoes = opcoesEstadoCivilArquivamento();
        setHtml('arqEstadoCivil', option('Selecione...', '') + opcoes.map(o => option(o, o)).join(''));
        if (atual && opcoes.includes(atual)) {
            setValue('arqEstadoCivil', atual);
        }
    }

    function aplicarUiDataCasamentoCivil() {
        const wrap = document.getElementById('arqWrapDataCasamentoCivil');
        const semDocs = value('arqEstadoCivil') === ESTADO_CIVIL_SEM_DOCUMENTOS;
        if (wrap) wrap.style.display = semDocs ? 'none' : '';
        if (semDocs) setValue('arqDataCasamentoCivil', '');
    }

    function categoriaNomeArquivamento() {
        const cid = value('arqCategoria');
        const c = (state.meta.categorias || []).find(x => String(x.id) === String(cid));
        return c ? c.nome : '';
    }

    function tipoNomeArquivamento() {
        const tid = value('arqTipo');
        const t = state.meta.tipos.find(x => String(x.id) === String(tid));
        return t ? t.nome : '';
    }

    /**
     * Defaults de papéis a serem criados ao abrir o formulário
     * (linhas que aparecem já preenchidas com o tipo certo e nome em branco).
     */
    function defaultsPessoas(tipoNome) {
        const map = {
            'Casamento': ['noivo', 'noiva', 'padrinho', 'madrinha'],
            'Batismo Criança': ['batizando'],
            'Batismo Adulto': ['batizando'],
            'Primeira Comunhão': ['catequizando'],
            'Crisma': ['crismando', 'padrinho']
        };
        return map[tipoNome] || [];
    }

    function rolesParaPessoas(parish, tipoNome) {
        if (parish) {
            return [];
        }
        const map = {
            'Casamento': ['noivo', 'noiva', 'padrinho', 'madrinha'],
            'Batismo Criança': ['batizando', 'pai', 'mae', 'padrinho', 'madrinha'],
            'Batismo Adulto': ['batizando', 'padrinho', 'madrinha'],
            'Primeira Comunhão': ['catequizando'],
            'Crisma': ['crismando', 'padrinho', 'madrinha']
        };
        return map[tipoNome] || ['responsavel', 'catequizando', 'batizando', 'crismando', 'noivo', 'noiva', 'pai', 'mae', 'padrinho', 'madrinha'];
    }

    /** Status inicial em novo cadastro (definido no servidor; mortos já nascem arquivados). */
    function statusEfetivoArquivamentoForm() {
        return isMortosCategory() ? 'Arquivado' : 'Documentação pendente';
    }

    function statusAtualArquivamentoForm() {
        if (value('arquivamentoId')) {
            return state.arquivamentoAtual?.arquivamento?.status || '';
        }
        return statusEfetivoArquivamentoForm();
    }

    function aplicarUiStatusArquivamento() {
        const fixo = document.getElementById('arqStatusFixo');
        const container = document.getElementById('arqStatusContainer');
        if (!container || !fixo) return;
        const editando = Boolean(value('arquivamentoId'));
        if (!editando) {
            container.hidden = true;
            fixo.innerHTML = '';
            return;
        }
        const st = statusAtualArquivamentoForm();
        container.hidden = false;
        fixo.innerHTML = `${statusPill(st)}<span class="arq-status-hint">Atualizado automaticamente conforme os documentos entregues.</span>`;
    }

    function taxaSacramentoRow(tipoId, tipoNome = '') {
        const tid = String(tipoId || '').trim();
        const nome = String(tipoNome || '').trim();
        const list = state.meta.taxas_sacramentos || [];
        if (tid) {
            const row = list.find(x => String(x.tipo_id) === tid);
            if (row) return row;
        }
        if (nome) {
            return list.find(x => String(x.tipo_nome || '').trim() === nome) || null;
        }
        return null;
    }

    function resolverValorTaxaSacramento(tipoId, tipoNome, batismoColetivo = false) {
        const row = taxaSacramentoRow(tipoId, tipoNome);
        if (!row) return null;
        const nome = nomeTipoArquivamento(tipoId, tipoNome) || String(row.tipo_nome || '').trim();
        const batismoDuplo = BATISMO_TIPOS_VALOR_DUPLO.includes(nome)
            || BATISMO_TIPOS_VALOR_DUPLO.some(n => n.toLowerCase() === nome.toLowerCase());
        const coletivo = batismoDuplo && Boolean(batismoColetivo);
        const raw = coletivo ? row.valor_coletivo : row.valor;
        const v = Number(raw);
        return Number.isFinite(v) && v > 0 ? v : null;
    }

    function valorTaxaTipoCadastro(tipoIdStr) {
        const tid = tipoIdStr !== undefined && tipoIdStr !== null ? String(tipoIdStr) : value('arqTipo');
        if (!tid) return null;
        const tipoNome = (state.meta.tipos || []).find(x => String(x.id) === tid)?.nome || '';
        return resolverValorTaxaSacramento(tid, tipoNome, arquivamentoBatismoColetivo());
    }

    function arquivamentoBatismoColetivo() {
        const wrap = document.getElementById('arqWrapBatismoModoTaxa');
        if (!wrap || wrap.hidden) return false;
        const r = wrap.querySelector('input[name="arqBatismoModoTaxa"]:checked');
        return Boolean(r && String(r.value) === '1');
    }

    function arquivamentoIsencaoTaxaChecked() {
        const chk = document.getElementById('arqIsencaoTaxa');
        return Boolean(chk?.checked);
    }

    function atualizarResumoTaxaArquivamento() {
        const el = document.getElementById('arqTaxaValorResumo');
        if (!el) return;
        el.classList.remove('arq-taxa-valor-alerta');
        if (isParishCategory()) {
            el.textContent = '—';
            return;
        }
        const tid = value('arqTipo');
        if (!tid) {
            el.textContent = 'Selecione o tipo de sacramento.';
            el.classList.add('arq-taxa-valor-alerta');
            return;
        }
        if (arquivamentoIsencaoTaxaChecked()) {
            el.textContent = 'Isento — valor não contabilizado.';
            return;
        }
        const v = valorTaxaTipoCadastro(tid);
        if (v === null) {
            el.textContent = '—';
            return;
        }
        if (v <= 0) {
            const tipoNome = (state.meta.tipos || []).find(x => String(x.id) === tid)?.nome || '';
            const batismoDuplo = BATISMO_TIPOS_VALOR_DUPLO.includes(String(tipoNome).trim());
            const coletivo = batismoDuplo && arquivamentoBatismoColetivo();
            el.textContent = batismoDuplo
                ? (coletivo ? 'Cadastre a taxa coletiva em Configurações.' : 'Cadastre a taxa individual em Configurações.')
                : 'Cadastre o valor em Configurações (taxas por sacramento).';
            el.classList.add('arq-taxa-valor-alerta');
            return;
        }
        const tipoNome2 = (state.meta.tipos || []).find(x => String(x.id) === tid)?.nome || '';
        const suf = BATISMO_TIPOS_VALOR_DUPLO.includes(String(tipoNome2).trim())
            ? (arquivamentoBatismoColetivo() ? ' (coletivo)' : ' (individual)')
            : '';
        el.textContent = money(v) + suf;
    }

    function setArqReqMark(key, show) {
        document.querySelectorAll(`[data-arq-req="${key}"]`).forEach(el => {
            el.hidden = !show;
        });
    }

    /** Asteriscos conforme regras de negócio (alinha com validação PHP). */
    function atualizarMarcadoresObrigatoriosArquivamento() {
        const parish = isParishCategory();
        const tipo = tipoNomeArquivamento();
        const mortos = isMortosCategory();
        const ehSacramento = SACRAMENTO_TIPOS_COM_TAXA.includes(tipo);
        const statusVal = statusAtualArquivamentoForm();
        const precisaLocalArquivado = statusVal === 'Arquivado' || mortos;
        const pagaEl = document.getElementById('arqTaxaPaga');
        const isento = !parish && ehSacramento && arquivamentoIsencaoTaxaChecked();
        const paga = !parish && ehSacramento && !isento && pagaEl?.checked;

        setArqReqMark('categoria', true);
        setArqReqMark('tipo', !parish);
        setArqReqMark('titulo', true);
        setArqReqMark('responsavel', true);
        setArqReqMark('dataCadastro', true);
        setArqReqMark('dataCelebracao', parish || ehSacramento);
        setArqReqMark('anoRef', true);
        setArqReqMark('armario', true);
        setArqReqMark('livro', true);
        setArqReqMark('pagina', precisaLocalArquivado);
        setArqReqMark('celebrante', !parish && ehSacramento && tipo !== 'Crisma');
        setArqReqMark('bispo', !parish && tipo === 'Crisma');
        setArqReqMark('estadoCivil', !parish && tipo === 'Casamento');
        const semDocsCivil = value('arqEstadoCivil') === ESTADO_CIVIL_SEM_DOCUMENTOS;
        setArqReqMark('dataCasamentoCivil', !parish && tipo === 'Casamento' && !semDocsCivil);
        setArqReqMark('dataPagamento', !!paga);
        setArqReqMark('pessoas', !parish && ehSacramento);
    }

    function aplicarRotuloDinamico(label, modo) {
        const span = label?.querySelector('span[data-label-default]');
        if (!span) return;
        const map = {
            paroquia: span.dataset.labelParoquia,
            catequista: span.dataset.labelCatequista,
            padreCocelebrante: span.dataset.labelPadreCocelebrante
        };
        span.textContent = map[modo] || span.dataset.labelDefault;
    }

    function aplicarCamposArquivamento() {
        const parish = isParishCategory();
        const tipo = tipoNomeArquivamento();
        const ehSacramento = SACRAMENTO_TIPOS_COM_TAXA.includes(tipo);

        const tipoWrap = document.querySelector('.arq-tipo-wrap');
        if (tipoWrap) tipoWrap.style.display = parish ? 'none' : '';

        document.querySelectorAll('.arq-celebracao').forEach(el => {
            el.style.display = (parish || ehSacramento) ? '' : 'none';
            aplicarRotuloDinamico(el, parish ? 'paroquia' : '');
        });

        document.querySelectorAll('.arq-celebrante-wrap').forEach(el => {
            el.style.display = ehSacramento ? '' : 'none';
            aplicarRotuloDinamico(el, tipo === 'Crisma' ? 'padreCocelebrante' : '');
        });

        document.querySelectorAll('.arq-tip-casamento').forEach(el => {
            el.style.display = (!parish && tipo === 'Casamento') ? '' : 'none';
        });
        refreshEstadoCivilSelect();
        aplicarUiDataCasamentoCivil();

        document.querySelectorAll('.arq-tip-crisma').forEach(el => {
            el.style.display = (!parish && tipo === 'Crisma') ? '' : 'none';
        });

        document.querySelectorAll('.arq-armario-wrap').forEach(el => {
            el.style.display = '';
        });

        document.querySelectorAll('.arq-livro-wrap').forEach(el => {
            el.style.display = '';
        });

        document.querySelectorAll('.arq-responsavel-wrap').forEach(el => {
            const ehCatequista = !parish && (tipo === 'Primeira Comunhão' || tipo === 'Crisma' || tipo === 'Batismo Adulto' || tipo === 'Batismo Criança');
            aplicarRotuloDinamico(el, ehCatequista ? 'catequista' : '');
        });

        const pessoasPanel = document.querySelector('.arq-pessoas-sacramento');
        if (pessoasPanel) {
            pessoasPanel.style.display = parish ? 'none' : '';
        }

        atualizarMarcadoresObrigatoriosArquivamento();
        refreshPessoaTipoOptions();
        atualizarCamposTaxaArquivamento({ hydrate: true });
        aplicarUiStatusArquivamento();
    }

    function atualizarCamposTaxaArquivamento(options = {}) {
        const hydrate = Boolean(options.hydrate);
        const wrapSac = document.getElementById('arqWrapTaxaSacramento');
        const pagaEl = document.getElementById('arqTaxaPaga');
        const wrapData = document.getElementById('arqWrapDataPagamento');
        const wrapObs = document.getElementById('arqWrapObsPagamento');
        const pagaWrap = document.querySelector('.arq-tax-paga-check');
        const wrapBatismo = document.getElementById('arqWrapBatismoModoTaxa');
        const parish = isParishCategory();
        const tipo = tipoNomeArquivamento();
        const ehSacramento = SACRAMENTO_TIPOS_COM_TAXA.includes(tipo);
        const isento = !parish && ehSacramento && arquivamentoIsencaoTaxaChecked();
        const tid = value('arqTipo');
        const ehBatismoDup = ehTipoBatismoDual(tid, tipo);
        const hideBatismoModo = parish || !ehSacramento || !ehBatismoDup;

        if (wrapSac) wrapSac.hidden = parish || !ehSacramento;
        if (wrapBatismo) {
            wrapBatismo.hidden = hideBatismoModo || isento;
            if (!hydrate && hideBatismoModo) {
                const ind = wrapBatismo.querySelector('input[name="arqBatismoModoTaxa"][value="0"]');
                if (ind) ind.checked = true;
            }
        }
        atualizarResumoTaxaArquivamento();

        if (!pagaEl || !wrapData || !wrapObs) return;

        if (pagaWrap) pagaWrap.hidden = isento;
        if (isento && !hydrate) {
            pagaEl.checked = false;
            setValue('arqDataPagamento', '');
            setValue('arqObservacaoPagamento', '');
        }

        const paga = !isento && pagaEl.checked;
        wrapData.hidden = !paga;
        wrapObs.hidden = !paga;
        if (!paga && !hydrate) {
            setValue('arqDataPagamento', '');
            setValue('arqObservacaoPagamento', '');
        }
        atualizarMarcadoresObrigatoriosArquivamento();
    }

    function refreshPessoaTipoOptions() {
        document.querySelectorAll('.pessoa-row .pessoa-tipo').forEach(sel => {
            const cur = sel.value;
            const roles = rolesParaPessoas(isParishCategory(), tipoNomeArquivamento());
            const pick = roles.includes(cur) ? cur : roles[0];
            sel.innerHTML = roles.map(r => option(r, r, r === pick)).join('');
        });
    }

    let arquivamentoFormListenersBound = false;
    /** Campo "Ano referência" não é mais exibido no formulário; segue automaticamente a data da celebração (ou cadastro). */
    function sincronizarAnoReferenciaArquivamento() {
        const anoEl = document.getElementById('arqAnoReferencia');
        if (!anoEl) return;
        const fontes = [value('arqDataCelebracao'), value('arqDataCadastro')];
        for (const data of fontes) {
            if (!data) continue;
            const ano = Number(String(data).slice(0, 4));
            if (Number.isFinite(ano) && ano > 0) {
                setValue('arqAnoReferencia', String(ano));
                return;
            }
        }
        setValue('arqAnoReferencia', String(new Date().getFullYear()));
    }

    function setupArquivamentoFormListeners() {
        if (arquivamentoFormListenersBound) return;
        const cat = document.getElementById('arqCategoria');
        const tipo = document.getElementById('arqTipo');
        if (!cat || !tipo) return;
        arquivamentoFormListenersBound = true;
        cat.addEventListener('change', () => {
            sincronizarPessoasPadrao();
            aplicarCamposArquivamento();
        });
        tipo.addEventListener('change', () => {
            sincronizarPessoasPadrao();
            aplicarCamposArquivamento();
        });
        const estadoCivil = document.getElementById('arqEstadoCivil');
        if (estadoCivil) {
            estadoCivil.addEventListener('change', () => {
                aplicarUiDataCasamentoCivil();
                atualizarMarcadoresObrigatoriosArquivamento();
            });
        }
        const dataCel = document.getElementById('arqDataCelebracao');
        if (dataCel) {
            dataCel.addEventListener('change', () => {
                sincronizarAnoReferenciaArquivamento();
                atualizarMarcadoresObrigatoriosArquivamento();
            });
        }

        const taxaPaga = document.getElementById('arqTaxaPaga');
        if (taxaPaga) taxaPaga.addEventListener('change', () => {
            atualizarCamposTaxaArquivamento();
            atualizarMarcadoresObrigatoriosArquivamento();
        });
        const isencaoTaxa = document.getElementById('arqIsencaoTaxa');
        if (isencaoTaxa) isencaoTaxa.addEventListener('change', () => {
            atualizarCamposTaxaArquivamento();
            atualizarMarcadoresObrigatoriosArquivamento();
        });
        document.querySelectorAll('input[name="arqBatismoModoTaxa"]').forEach(inp => {
            inp.addEventListener('change', () => {
                atualizarResumoTaxaArquivamento();
                atualizarMarcadoresObrigatoriosArquivamento();
            });
        });
    }

    function sincronizarPessoasPadrao() {
        if (isParishCategory()) {
            setHtml('pessoasContainer', '');
            return;
        }
        const defaults = defaultsPessoas(tipoNomeArquivamento());
        const linhasExistentes = Array.from(document.querySelectorAll('#pessoasContainer .pessoa-row .pessoa-tipo'))
            .map(sel => sel.value);
        const algumaPreenchida = Array.from(document.querySelectorAll('#pessoasContainer .pessoa-row .pessoa-nome'))
            .some(inp => inp.value.trim() !== '');
        if (algumaPreenchida) {
            return;
        }
        setHtml('pessoasContainer', '');
        defaults.forEach(role => adicionarPessoa(role));
    }

    function abrirArquivamento() {
        state.origemCadastro = 'arquivamento';
        state.arquivamentoAtual = null;
        document.getElementById('arquivamentoForm').reset();
        refreshArqCategoriaSelect(false);
        setValue('arquivamentoId', '');
        setValue('arqDataCadastro', today());
        setValue('arqAnoReferencia', '');
        setHtml('pessoasContainer', '');
        document.getElementById('arquivamentoModalTitulo').textContent = 'Novo arquivamento';
        aplicarCamposArquivamento();
        sincronizarAnoReferenciaArquivamento();
        sincronizarPessoasPadrao();
        atualizarCamposTaxaArquivamento();
        showModal('arquivamentoModal');
    }

    function abrirInscricaoMes() {
        state.origemCadastro = 'inscricoes';
        state.arquivamentoAtual = null;
        document.getElementById('arquivamentoForm').reset();
        refreshArqCategoriaSelect(true);
        setValue('arquivamentoId', '');
        setValue('arqDataCadastro', today());
        const mes = value('inscricaoMes');
        const ano = value('inscricaoAno');
        if (mes && ano) {
            const m = String(mes).padStart(2, '0');
            setValue('arqDataCelebracao', `${ano}-${m}-15`);
        }
        sincronizarAnoReferenciaArquivamento();
        setHtml('pessoasContainer', '');
        document.getElementById('arquivamentoModalTitulo').textContent = 'Nova inscrição';
        aplicarCamposArquivamento();
        sincronizarPessoasPadrao();
        atualizarCamposTaxaArquivamento();
        showModal('arquivamentoModal');
    }

    async function editarArquivamento(id) {
        state.origemCadastro = null;
        const data = await request(`arquivamentos/visualizar?id=${id}`);
        state.arquivamentoAtual = data;
        const a = data.arquivamento;
        refreshArqCategoriaSelect(false);
        setValue('arquivamentoId', a.id);
        setValue('arqCategoria', a.categoria_id || '');
        setValue('arqTipo', a.tipo_id || '');
        setValue('arqNomePrincipal', a.nome_principal || '');
        setValue('arqResponsavel', a.responsavel || '');
        setValue('arqTelefone', a.telefone || '');
        setValue('arqEmail', a.email || '');
        setValue('arqCpf', a.cpf || '');
        setValue('arqDataCadastro', a.data_cadastro || today());
        setValue('arqDataCelebracao', a.data_celebracao || '');
        setValue('arqAnoReferencia', a.ano_referencia || '');
        sincronizarAnoReferenciaArquivamento();
        setValue('arqLivro', a.livro_id || '');
        setValue('arqPagina', a.pagina || '');
        setValue('arqArmario', a.armario_id || '');
        setValue('arqCelebrante', a.celebrante || '');
        setValue('arqBispo', a.bispo || '');
        setValue('arqEstadoCivil', a.estado_civil || '');
        refreshEstadoCivilSelect();
        aplicarUiDataCasamentoCivil();
        if (value('arqEstadoCivil') !== ESTADO_CIVIL_SEM_DOCUMENTOS) {
            setValue('arqDataCasamentoCivil', a.data_casamento_civil || '');
        }
        const isencaoEl = document.getElementById('arqIsencaoTaxa');
        if (isencaoEl) {
            const rawIsencao = a.isencao_taxa ?? a.Isencao_taxa;
            isencaoEl.checked = Number(rawIsencao) === 1;
        }
        const wrapBatismo = document.getElementById('arqWrapBatismoModoTaxa');
        if (wrapBatismo) {
            const col = Number(a.batismo_coletivo) === 1;
            wrapBatismo.querySelectorAll('input[name="arqBatismoModoTaxa"]').forEach(el => {
                el.checked = String(el.value) === (col ? '1' : '0');
            });
        }
        document.getElementById('arqTaxaPaga').checked = Number(a.taxa_paga) === 1;
        setValue('arqDataPagamento', a.data_pagamento || '');
        setValue('arqObservacaoPagamento', a.observacao_pagamento || '');
        setValue('arqObservacoes', a.observacoes || '');
        document.getElementById('arquivamentoModalTitulo').textContent = 'Editar arquivamento';
        aplicarCamposArquivamento();
        atualizarCamposTaxaArquivamento({ hydrate: true });
        aplicarUiStatusArquivamento();
        setHtml('pessoasContainer', '');
        if (!isParishCategory()) {
            (data.pessoas || []).forEach(p => adicionarPessoa(p.tipo_pessoa, p));
            if (!document.querySelector('#pessoasContainer .pessoa-row')) {
                sincronizarPessoasPadrao();
            }
        }
        showModal('arquivamentoModal');
    }

    function temPessoaArq(tipoPessoa) {
        return Array.from(document.querySelectorAll('.pessoa-row')).some(row => {
            const sel = row.querySelector('.pessoa-tipo');
            const inp = row.querySelector('.pessoa-nome');
            return sel && inp && sel.value === tipoPessoa && inp.value.trim() !== '';
        });
    }

    function validarArquivamentoFront() {
        atualizarMarcadoresObrigatoriosArquivamento();
        const msgs = [];
        const parish = isParishCategory();
        const tipo = tipoNomeArquivamento();
        const mortos = isMortosCategory();
        const ehSacramento = SACRAMENTO_TIPOS_COM_TAXA.includes(tipo);
        const statusVal = statusAtualArquivamentoForm();
        const precisaLocalArquivado = statusVal === 'Arquivado' || mortos;

        if (!value('arqCategoria')) msgs.push('Selecione a categoria.');
        if (!parish && !value('arqTipo')) msgs.push('Selecione o tipo de processo.');
        if (!value('arqNomePrincipal').trim()) msgs.push('Informe o título.');
        if (!value('arqResponsavel').trim()) msgs.push('Informe o responsável.');
        if (!value('arqDataCadastro')) msgs.push('Data de cadastro ausente.');
        if ((parish || ehSacramento) && !value('arqDataCelebracao')) {
            msgs.push(parish ? 'Informe a data de conclusão.' : 'Informe a data da celebração.');
        }
        const anoRef = value('arqAnoReferencia');
        if (!anoRef || Number(anoRef) <= 0) msgs.push('Informe o ano de referência.');
        if (!value('arqArmario')) msgs.push('Selecione o armário.');
        if (!value('arqLivro')) msgs.push('Selecione o livro.');
        if (precisaLocalArquivado) {
            if (!value('arqPagina').trim()) msgs.push('Informe a página.');
        }

        if (!parish && ehSacramento) {
            if (tipo !== 'Crisma' && !value('arqCelebrante').trim()) {
                msgs.push('Informe o celebrante.');
            }
            if (tipo === 'Crisma' && !value('arqBispo').trim()) msgs.push('Informe o bispo celebrante.');
            if (tipo === 'Casamento') {
                const estado = value('arqEstadoCivil');
                const opcoesValidas = opcoesEstadoCivilArquivamento();
                if (!opcoesValidas.includes(estado)) {
                    msgs.push(mortos
                        ? 'Informe o estado civil (Casados ou Sem documentos).'
                        : 'Informe o estado civil (Casados ou Solteiros).');
                }
                if (estado !== ESTADO_CIVIL_SEM_DOCUMENTOS) {
                    if (!value('arqDataCasamentoCivil')) {
                        msgs.push('Informe a data do casamento civil.');
                    } else if (value('arqDataCelebracao') && !mortos) {
                        const erro = validarCasamentoCivil(value('arqDataCelebracao'), value('arqDataCasamentoCivil'));
                        if (erro) msgs.push(erro);
                    }
                }
            }
            if (tipo === 'Casamento') {
                if (!temPessoaArq('noivo')) msgs.push('Informe o nome do noivo.');
                if (!temPessoaArq('noiva')) msgs.push('Informe o nome da noiva.');
            } else if (tipo === 'Batismo Criança') {
                if (!temPessoaArq('batizando')) msgs.push('Informe o nome do(a) batizando(a).');
                if (!temPessoaArq('pai') && !temPessoaArq('mae')) msgs.push('Informe pai ou mãe.');
                if (!temPessoaArq('padrinho') && !temPessoaArq('madrinha')) msgs.push('Informe padrinho ou madrinha.');
            } else if (tipo === 'Batismo Adulto') {
                if (!temPessoaArq('batizando')) msgs.push('Informe o nome do(a) batizando(a).');
            } else if (tipo === 'Primeira Comunhão') {
                if (!temPessoaArq('catequizando')) msgs.push('Informe o nome do(a) catequizando(a).');
            } else if (tipo === 'Crisma') {
                if (!temPessoaArq('crismando')) msgs.push('Informe o nome do(a) crismando(a).');
                if (!temPessoaArq('padrinho') && !temPessoaArq('madrinha')) msgs.push('Informe padrinho ou madrinha.');
            }
            const isentoTaxa = arquivamentoIsencaoTaxaChecked();
            if (!isentoTaxa) {
                const vTaxa = valorTaxaTipoCadastro();
                if (vTaxa === null || vTaxa <= 0) {
                    const msgBat = BATISMO_TIPOS_VALOR_DUPLO.includes(tipo) && arquivamentoBatismoColetivo()
                        ? 'Cadastre a taxa de batismo coletivo em Configurações.'
                        : (BATISMO_TIPOS_VALOR_DUPLO.includes(tipo)
                            ? 'Cadastre a taxa de batismo individual em Configurações.'
                            : 'Cadastre o valor da taxa para este sacramento em Configurações.');
                    msgs.push(msgBat);
                }
            }
            const taxaPagaVal = !isentoTaxa && document.getElementById('arqTaxaPaga').checked;
            if (taxaPagaVal && !value('arqDataPagamento')) msgs.push('Informe a data do pagamento.');
        }

        return msgs.length ? msgs.join(' ') : null;
    }

    function validarCasamentoCivil(dataCelebracao, dataCivil) {
        const cel = new Date(dataCelebracao + 'T00:00:00');
        const civ = new Date(dataCivil + 'T00:00:00');
        if (Number.isNaN(cel.getTime()) || Number.isNaN(civ.getTime())) return 'Datas inválidas.';
        if (civ.getTime() === cel.getTime()) return null;
        if (civ > cel) return 'Casamento civil não pode ser depois da celebração religiosa.';
        const diffDias = Math.round((cel - civ) / (24 * 60 * 60 * 1000));
        if (diffDias < 10) {
            return 'Casamento civil deve ser no mesmo dia da celebração ou pelo menos 10 dias antes.';
        }
        return null;
    }

    async function salvarArquivamento() {
        sincronizarAnoReferenciaArquivamento();
        const erro = validarArquivamentoFront();
        if (erro) {
            toast(erro, 'error');
            return;
        }
        const parish = isParishCategory();
        const tipo = tipoNomeArquivamento();
        const ehSacramento = SACRAMENTO_TIPOS_COM_TAXA.includes(tipo);
        const isentoTaxa = !parish && ehSacramento && arquivamentoIsencaoTaxaChecked();
        const taxaPaga = !parish && ehSacramento && !isentoTaxa && document.getElementById('arqTaxaPaga').checked;
        const origemCadastro = state.origemCadastro;
        const payload = {
            id: value('arquivamentoId'),
            origem_cadastro: origemCadastro || '',
            categoria_id: value('arqCategoria'),
            tipo_id: isParishCategory() ? '' : value('arqTipo'),
            armario_id: value('arqArmario'),
            livro_id: value('arqLivro'),
            nome_principal: value('arqNomePrincipal'),
            responsavel: value('arqResponsavel'),
            telefone: value('arqTelefone'),
            email: value('arqEmail'),
            cpf: value('arqCpf'),
            data_cadastro: value('arqDataCadastro') || today(),
            data_celebracao: value('arqDataCelebracao'),
            ano_referencia: value('arqAnoReferencia'),
            status: value('arquivamentoId') ? '' : statusEfetivoArquivamentoForm(),
            livro: '',
            pagina: value('arqPagina'),
            celebrante: value('arqCelebrante'),
            bispo: tipo === 'Crisma' ? value('arqBispo') : '',
            estado_civil: tipo === 'Casamento' ? value('arqEstadoCivil') : '',
            data_casamento_civil: (tipo === 'Casamento' && value('arqEstadoCivil') !== ESTADO_CIVIL_SEM_DOCUMENTOS)
                ? value('arqDataCasamentoCivil')
                : '',
            isencao_taxa: (!parish && ehSacramento && isentoTaxa) ? 1 : 0,
            batismo_coletivo: (!parish && BATISMO_TIPOS_VALOR_DUPLO.includes(tipo) && arquivamentoBatismoColetivo()) ? 1 : 0,
            possui_taxa: (!parish && ehSacramento && !isentoTaxa) ? 1 : 0,
            valor_taxa: '',
            taxa_paga: taxaPaga ? 1 : 0,
            data_pagamento: taxaPaga ? value('arqDataPagamento') : '',
            observacao_pagamento: taxaPaga ? value('arqObservacaoPagamento') : '',
            observacoes: value('arqObservacoes'),
            pessoas: pessoasPayload()
        };
        await request('arquivamentos/salvar', jsonPost(payload));
        toast('Registro salvo.');
        fecharModal('arquivamentoModal');
        await Promise.all([carregarArquivamentos(), carregarInscricoes(), carregarDashboard()]);
    }

    function adicionarPessoa(tipoPref = '', data = {}) {
        const container = document.getElementById('pessoasContainer');
        const parish = isParishCategory();
        const tipoNome = tipoNomeArquivamento();
        const roles = rolesParaPessoas(parish, tipoNome);
        const tipoLinha = tipoPref && roles.includes(tipoPref) ? tipoPref : roles[0];
        const row = document.createElement('div');
        row.className = 'pessoa-row';
        row.innerHTML = `
            <select class="pessoa-tipo">
                ${roles.map(r => option(r, r, r === tipoLinha)).join('')}
            </select>
            <input class="pessoa-nome" placeholder="Nome" value="${escapeAttr(data.nome || '')}">
            <input class="pessoa-cpf" placeholder="CPF" value="${escapeAttr(data.cpf || '')}">
            <input class="pessoa-telefone" placeholder="Telefone" value="${escapeAttr(data.telefone || '')}">
            <button type="button" class="btn btn-sm btn-danger" onclick="this.closest('.pessoa-row').remove()">Remover</button>
        `;
        container.appendChild(row);
    }

    function pessoasPayload() {
        return Array.from(document.querySelectorAll('.pessoa-row')).map(row => ({
            tipo_pessoa: row.querySelector('.pessoa-tipo').value,
            nome: row.querySelector('.pessoa-nome').value.trim(),
            cpf: row.querySelector('.pessoa-cpf').value.trim(),
            telefone: row.querySelector('.pessoa-telefone').value.trim()
        })).filter(p => p.nome);
    }

    function ehParishArquivamento(a) {
        const pid = state.meta.parish_category_id;
        return pid != null && pid !== '' && String(a.categoria_id) === String(pid);
    }

    function nomeTipoArquivamento(tipoId, tipoNome = '') {
        const tn = String(tipoNome || '').trim();
        if (tn) return tn;
        const tid = String(tipoId || '');
        return String((state.meta.tipos || []).find(t => String(t.id) === tid)?.nome || '').trim();
    }

    function ehTipoBatismoDual(tipoId, tipoNome = '') {
        let nome = nomeTipoArquivamento(tipoId, tipoNome);
        if (!nome) {
            const row = (state.meta.taxas_sacramentos || []).find(x => String(x.tipo_id) === String(tipoId || ''));
            nome = String(row?.tipo_nome || '').trim();
        }
        if (!nome) return false;
        return BATISMO_TIPOS_VALOR_DUPLO.includes(nome)
            || BATISMO_TIPOS_VALOR_DUPLO.some(n => n.toLowerCase() === nome.toLowerCase());
    }

    function valorTaxaConfig(tipoId, tipoNome, batismoColetivo = false) {
        return resolverValorTaxaSacramento(tipoId, tipoNome, batismoColetivo);
    }

    function taxaVisualizarPodeEditar(a) {
        if (ehParishArquivamento(a)) return false;
        const tn = a.tipo_nome || '';
        if (!SACRAMENTO_TIPOS_COM_TAXA.includes(tn)) return false;
        if (Number(a.isencao_taxa ?? a.Isencao_taxa) === 1) return false;
        if (Number(a.taxa_paga) === 1) return false;
        return true;
    }

    function renderTaxaVisualizarSubtitulo(a) {
        const tn = a.tipo_nome || '';
        const isento = Number(a.isencao_taxa ?? a.Isencao_taxa) === 1;
        if (isento) {
            return 'Isento · valor não contabilizado';
        }
        const coletivo = Number(a.batismo_coletivo) === 1;
        const vCfg = resolverValorTaxaSacramento(a.tipo_id, tn, coletivo);
        const vt = vCfg != null ? vCfg : (a.valor_taxa != null ? Number(a.valor_taxa) : NaN);
        if (Number.isFinite(vt) && vt > 0) {
            const pg = Number(a.taxa_paga) === 1;
            const modBat = ehTipoBatismoDual(a.tipo_id, tn)
                ? (coletivo ? ' · coletivo' : ' · individual')
                : '';
            const sit = pg ? 'paga' : 'pendente';
            const data = pg && a.data_pagamento ? ` · ${formatDate(a.data_pagamento)}` : '';
            return `${money(vt)}${modBat} · ${sit}${data}`;
        }
        return 'Valor não cadastrado · pendente';
    }

    function initVisTaxaForm(a) {
        state.visTaxaForm = {
            isento: false,
            paga: false,
            batismoColetivo: Number(a.batismo_coletivo) === 1
        };
    }

    function lerVisBatismoColetivo() {
        const r = document.querySelector('#visWrapBatismoModoTaxa input[name="visBatismoModoTaxa"]:checked');
        if (r) return String(r.value) === '1';
        return Boolean(state.visTaxaForm?.batismoColetivo);
    }

    function visTaxaBatismoColetivo() {
        return lerVisBatismoColetivo();
    }

    function syncVisBatismoModoRadios(coletivo = false) {
        const wrap = document.getElementById('visWrapBatismoModoTaxa');
        if (!wrap) return;
        const val = coletivo ? '1' : '0';
        wrap.querySelectorAll('input[name="visBatismoModoTaxa"]').forEach(el => {
            el.checked = String(el.value) === val;
        });
    }

    function bindVisTaxaBatismoRadios() {
        document.querySelectorAll('#visWrapBatismoModoTaxa input[name="visBatismoModoTaxa"]').forEach(inp => {
            inp.onchange = () => {
                if (!state.visTaxaForm) return;
                state.visTaxaForm.batismoColetivo = String(inp.value) === '1';
                atualizarUiTaxaVisualizar();
            };
        });
    }

    function toggleVisTaxaPaga() {
        if (!state.visTaxaForm || state.visTaxaForm.isento) return;
        state.visTaxaForm.paga = !state.visTaxaForm.paga;
        if (state.visTaxaForm.paga) state.visTaxaForm.isento = false;
        atualizarUiTaxaVisualizar();
    }

    function toggleVisTaxaIsencao() {
        if (!state.visTaxaForm || state.visTaxaForm.paga) return;
        state.visTaxaForm.isento = !state.visTaxaForm.isento;
        if (state.visTaxaForm.isento) state.visTaxaForm.paga = false;
        atualizarUiTaxaVisualizar();
    }

    function setVisTaxaBtnState(id, active, activeClass = 'btn-primary', inactiveClass = 'btn-secondary') {
        const btn = document.getElementById(id);
        if (!btn) return;
        btn.classList.remove('btn-primary', 'btn-secondary', 'btn-info');
        btn.classList.add(active ? activeClass : inactiveClass);
    }

    function atualizarUiTaxaVisualizar() {
        const a = state.arquivamentoAtual?.arquivamento;
        const form = state.visTaxaForm;
        const subEl = document.getElementById('visTaxaSubtitulo');
        const itemEl = document.getElementById('visTaxaItem');
        if (!a || !subEl || !form) return;
        const tn = a.tipo_nome || '';
        const wrapData = document.getElementById('visWrapDataPagamento');
        const wrapObs = document.getElementById('visWrapObsPagamento');
        const wrapBatismo = document.getElementById('visWrapBatismoModoTaxa');
        const btnPaga = document.getElementById('visBtnTaxaPaga');
        const btnIsencao = document.getElementById('visBtnIsencao');
        const ehBatismoDup = ehTipoBatismoDual(a.tipo_id, tn);

        subEl.classList.remove('arq-taxa-valor-alerta');
        if (wrapBatismo) wrapBatismo.hidden = !ehBatismoDup || form.isento;

        if (btnPaga) {
            btnPaga.hidden = false;
            btnPaga.disabled = form.isento;
            btnPaga.textContent = form.paga ? 'Desmarcar pagamento' : 'Taxa paga';
            setVisTaxaBtnState('visBtnTaxaPaga', form.paga);
        }
        if (btnIsencao) {
            btnIsencao.hidden = false;
            btnIsencao.disabled = form.paga;
            btnIsencao.textContent = form.isento ? 'Desmarcar isenção' : 'Isenção';
            setVisTaxaBtnState('visBtnIsencao', form.isento);
        }
        if (form.isento) {
            subEl.textContent = 'Isento · valor não contabilizado';
            if (wrapData) wrapData.hidden = true;
            if (wrapObs) wrapObs.hidden = true;
            if (itemEl) itemEl.classList.add('recebido');
            return;
        }

        if (ehBatismoDup && wrapBatismo && !wrapBatismo.hidden) {
            form.batismoColetivo = lerVisBatismoColetivo();
        }

        const coletivo = Boolean(form.batismoColetivo);
        const v = resolverValorTaxaSacramento(a.tipo_id, tn, coletivo);
        if (v === null || v <= 0) {
            subEl.textContent = ehBatismoDup
                ? (coletivo
                    ? 'Cadastre a taxa coletiva em Configurações · pendente'
                    : 'Cadastre a taxa individual em Configurações · pendente')
                : 'Cadastre o valor em Configurações · pendente';
            subEl.classList.add('arq-taxa-valor-alerta');
        } else {
            const suf = ehBatismoDup ? (coletivo ? ' · coletivo' : ' · individual') : '';
            subEl.textContent = `${money(v)}${suf} · ${form.paga ? 'paga (não salva)' : 'pendente'}`;
        }

        if (wrapData) wrapData.hidden = !form.paga;
        if (wrapObs) wrapObs.hidden = !form.paga;
        if (itemEl) itemEl.classList.toggle('recebido', form.paga);
    }

    function renderTaxaVisualizarCard(a, arquivamentoId) {
        if (ehParishArquivamento(a)) return '';
        const tn = a.tipo_nome || '';
        if (!SACRAMENTO_TIPOS_COM_TAXA.includes(tn)) return '';

        const subtitulo = renderTaxaVisualizarSubtitulo(a);
        const isento = Number(a.isencao_taxa ?? a.Isencao_taxa) === 1;
        const paga = Number(a.taxa_paga) === 1;
        const concluida = isento || paga;

        if (!taxaVisualizarPodeEditar(a)) {
            const btnLabel = isento ? 'Isenta' : (paga ? 'Paga' : 'Pendente');
            const btnClass = concluida ? 'btn-secondary' : 'btn-primary';
            return `<div class="secretaria-card vis-taxa-card" style="margin-top:1rem">
                <h3>Taxa do sacramento</h3>
                <div class="checklist-group">
                    <h4>${escapeHtml(tn)}</h4>
                    <div class="checklist-item ${concluida ? 'recebido' : ''}">
                        <div class="card-header-inline vis-taxa-header">
                            <div class="checklist-item-text">
                                <strong>Taxa do sacramento</strong>
                                <small>${escapeHtml(subtitulo)}</small>
                            </div>
                            <div class="actions-inline">
                                <button type="button" class="btn btn-sm ${btnClass}" disabled>${btnLabel}</button>
                            </div>
                        </div>
                        ${paga && a.observacao_pagamento ? `<p class="vis-taxa-meta">${escapeHtml(a.observacao_pagamento)}</p>` : ''}
                    </div>
                </div>
            </div>`;
        }

        const nomeTipo = nomeTipoArquivamento(a.tipo_id, tn);
        const ehBatismoDup = ehTipoBatismoDual(a.tipo_id, tn);
        const col = Number(a.batismo_coletivo) === 1;

        return `<div class="secretaria-card vis-taxa-card vis-taxa-editavel" style="margin-top:1rem">
            <h3>Taxa do sacramento</h3>
            <div class="checklist-group">
                <h4>${escapeHtml(nomeTipo || tn)}</h4>
                <div class="checklist-item vis-taxa-item" id="visTaxaItem">
                    <div class="card-header-inline vis-taxa-header">
                        <div class="checklist-item-text">
                            <strong>Taxa do sacramento</strong>
                            <small id="visTaxaSubtitulo">${escapeHtml(subtitulo)}</small>
                        </div>
                        <div class="actions-inline">
                            <button type="button" class="btn btn-sm btn-secondary" id="visBtnTaxaPaga" onclick="SecretariaApp.toggleVisTaxaPaga()">Taxa paga</button>
                            <button type="button" class="btn btn-sm btn-secondary" id="visBtnIsencao" onclick="SecretariaApp.toggleVisTaxaIsencao()">Isenção</button>
                            <button type="button" class="btn btn-sm btn-primary" onclick="SecretariaApp.salvarTaxaVisualizar(${arquivamentoId})">Salvar</button>
                        </div>
                    </div>
                    ${ehBatismoDup ? `
                    <div id="visWrapBatismoModoTaxa" class="vis-taxa-subrow vis-batismo-modo-taxa">
                        <small>Modalidade do batismo (taxa)</small>
                        <div class="vis-batismo-modo-opcoes">
                            <label class="inline-check"><input type="radio" name="visBatismoModoTaxa" value="0"${col ? '' : ' checked'}> Individual</label>
                            <label class="inline-check"><input type="radio" name="visBatismoModoTaxa" value="1"${col ? ' checked' : ''}> Coletivo</label>
                        </div>
                    </div>` : ''}
                    <p id="visWrapDataPagamento" class="vis-taxa-meta" hidden>
                        <span class="vis-taxa-inline-field">Data pagamento<span class="field-req">*</span>
                            <input type="date" id="visTaxaDataPagamento" value="${escapeAttr(today())}">
                        </span>
                    </p>
                    <p id="visWrapObsPagamento" class="vis-taxa-meta" hidden>
                        <textarea class="vis-taxa-inline-obs" id="visTaxaObsPagamento" rows="2" placeholder="Observação do pagamento (opcional)"></textarea>
                    </p>
                </div>
            </div>
        </div>`;
    }

    async function salvarTaxaVisualizar(id) {
        const a = state.arquivamentoAtual?.arquivamento;
        if (!a || Number(a.id) !== Number(id)) {
            toast('Abra o arquivamento novamente.', 'error');
            return;
        }
        const form = state.visTaxaForm || {};
        const isento = Boolean(form.isento);
        const paga = Boolean(form.paga);
        if (isento && paga) {
            toast('Taxa não pode ser paga e isenta ao mesmo tempo.', 'error');
            return;
        }
        const dataPag = document.getElementById('visTaxaDataPagamento')?.value || '';
        if (!isento && paga && !dataPag) {
            toast('Informe a data do pagamento.', 'error');
            return;
        }
        if (!isento && !paga) {
            toast('Marque a taxa como paga ou registre isenção.', 'error');
            return;
        }
        const payload = {
            id,
            isencao_taxa: isento ? 1 : 0,
            batismo_coletivo: visTaxaBatismoColetivo() ? 1 : 0,
            taxa_paga: (!isento && paga) ? 1 : 0,
            data_pagamento: (!isento && paga) ? dataPag : '',
            observacao_pagamento: paga ? (document.getElementById('visTaxaObsPagamento')?.value || '').trim() : ''
        };
        try {
            const data = await request('arquivamentos/taxa', jsonPost(payload));
            state.arquivamentoAtual = data;
            toast('Taxa atualizada.');
            await visualizarArquivamento(id);
            await Promise.all([carregarArquivamentos(), carregarInscricoes(), carregarDashboard()]);
        } catch (err) {
            toast(err.message || 'Não foi possível salvar a taxa.', 'error');
        }
    }

    async function visualizarArquivamento(id) {
        const data = await request(`arquivamentos/visualizar?id=${id}`);
        state.arquivamentoAtual = data;
        const a = data.arquivamento;
        const localPartes = [a.armario_nome, livroRotulo(a), a.pagina ? 'p. ' + a.pagina : ''].filter(Boolean);
        setHtml('visualizarConteudo', `
            <div class="secretaria-grid">
                <div class="secretaria-card">
                    <h3>${escapeHtml(a.nome_principal)}</h3>
                    <p><strong>Categoria:</strong> ${escapeHtml(a.categoria_nome || '-')}</p>
                    <p><strong>Tipo:</strong> ${escapeHtml(a.tipo_nome || '-')}</p>
                    <p><strong>Responsável:</strong> ${escapeHtml(a.responsavel || '-')}</p>
                    <p><strong>Status:</strong> ${statusPill(a.status)}</p>
                    <p><strong>Data celebração:</strong> ${formatDate(a.data_celebracao)}</p>
                    <p><strong>Local:</strong> ${escapeHtml(localPartes.join(' / ') || '-')}</p>
                    ${a.celebrante ? `<p><strong>${a.tipo_nome === 'Crisma' ? 'Padre co-celebrante' : 'Celebrante'}:</strong> ${escapeHtml(a.celebrante)}</p>` : ''}
                    ${a.bispo ? `<p><strong>Bispo:</strong> ${escapeHtml(a.bispo)}</p>` : ''}
                    ${(a.tipo_nome === 'Casamento' && a.estado_civil) ? `<p><strong>Estado civil:</strong> ${escapeHtml(a.estado_civil)}</p>` : ''}
                    ${a.data_casamento_civil ? `<p><strong>Casamento civil:</strong> ${formatDate(a.data_casamento_civil)}</p>` : ''}
                </div>
                <div class="secretaria-card">
                    <h3>Pessoas</h3>
                    <div class="mini-list">${data.pessoas.map(p => miniItem(p.tipo_pessoa, p.nome)).join('') || empty('Nenhuma pessoa relacionada.')}</div>
                </div>
            </div>
            ${renderTaxaVisualizarCard(a, a.id)}
            <div class="secretaria-card" style="margin-top:1rem">
                <h3>Checklist de documentos</h3>
                ${renderChecklist(data.checklist, a.id)}
            </div>
            <div class="secretaria-card" style="margin-top:1rem">
                <h3>Histórico</h3>
                <div class="mini-list">${data.historico.map(h => miniItem(formatDateTime(h.created_at), `${escapeHtml(h.acao)} - ${escapeHtml(h.username || 'sistema')}`)).join('') || empty('Sem histórico.')}</div>
            </div>
        `);
        if (document.getElementById('visTaxaItem') && taxaVisualizarPodeEditar(a)) {
            initVisTaxaForm(a);
            syncVisBatismoModoRadios(Number(a.batismo_coletivo) === 1);
            bindVisTaxaBatismoRadios();
        } else {
            state.visTaxaForm = null;
        }
        atualizarUiTaxaVisualizar();
        showModal('visualizarModal');
    }

    function renderChecklist(items, arquivamentoId) {
        const groups = {};
        items.forEach(item => {
            groups[item.grupo] = groups[item.grupo] || [];
            groups[item.grupo].push(item);
        });
        return Object.entries(groups).map(([group, docs]) => `
            <div class="checklist-group">
                <h4>${escapeHtml(group)}</h4>
                ${docs.map(doc => `
                    <div class="checklist-item ${Number(doc.recebido) ? 'recebido' : ''}">
                        <div class="card-header-inline">
                            <div class="checklist-item-text">
                                <strong>${escapeHtml(doc.nome_documento)}</strong>
                                <small>${escapeHtml(doc.tipo_esperado)} ${Number(doc.obrigatorio) ? 'obrigatório' : 'opcional'} ${Number(doc.anexos_total) ? ` · ${doc.anexos_total} anexo(s)` : ''}</small>
                            </div>
                            <div class="actions-inline">
                                <button class="btn btn-sm ${Number(doc.recebido) ? 'btn-secondary' : 'btn-primary'}" onclick="SecretariaApp.marcarRecebido(${doc.id}, ${Number(doc.recebido) ? 0 : 1})">${Number(doc.recebido) ? 'Desmarcar' : 'Recebido'}</button>
                                <label class="btn btn-sm btn-info file-action">Anexar<input type="file" hidden onchange="SecretariaApp.uploadAnexo(${doc.id}, this.files[0])"></label>
                                <button class="btn btn-sm btn-secondary" onclick="SecretariaApp.listarAnexos(${doc.id})">Ver anexos</button>
                            </div>
                        </div>
                        ${doc.observacao ? `<p>${escapeHtml(doc.observacao)}</p>` : ''}
                    </div>
                `).join('')}
            </div>
        `).join('');
    }

    async function marcarRecebido(id, recebido) {
        await request('checklist/marcar-recebido', jsonPost({ id, recebido }));
        toast('Checklist atualizado.');
        if (document.getElementById('visualizarModal').hidden === false) {
            const currentId = state.arquivamentoAtual?.arquivamento?.id;
            if (currentId) await visualizarArquivamento(currentId);
        }
        await Promise.all([carregarArquivamentos(), carregarInscricoes(), carregarDashboard()]);
    }

    async function uploadAnexo(checklistId, file) {
        if (!file) return;
        const form = new FormData();
        form.append('checklist_id', checklistId);
        form.append('arquivo', file);
        await request('anexos/upload', { method: 'POST', body: form });
        toast('Anexo enviado.');
        const currentId = state.arquivamentoAtual?.arquivamento?.id;
        if (currentId && document.getElementById('visualizarModal').hidden === false) {
            await visualizarArquivamento(currentId);
        }
    }

    async function listarAnexos(checklistId) {
        const anexos = await request(`anexos/listar?checklist_id=${checklistId}`);
        if (!anexos.length) {
            toast('Nenhum anexo encontrado.');
            return;
        }
        setHtml('anexosConteudo', `<div class="mini-list">${anexos.map(a => `
            <a class="mini-item" href="api/index.php/anexos/download?id=${a.id}" target="_blank" rel="noopener">
                <span>${escapeHtml(a.nome_original)}</span>
                <strong>Baixar</strong>
            </a>
        `).join('')}</div>`);
        showModal('anexosModal');
    }

    async function alterarStatus(id, status) {
        await request('arquivamentos/status', jsonPost({ id, status }));
        toast('Status atualizado.');
        await Promise.all([carregarArquivamentos(), carregarInscricoes(), carregarDashboard()]);
    }

    async function carregarInscricoes() {
        const params = cleanParams({
            mes: value('inscricaoMes'),
            ano: value('inscricaoAno'),
            tipo_id: value('inscricaoTipo'),
            status: value('inscricaoStatus'),
            nome: value('inscricaoNome')
        });
        const data = await request('inscricoes-mes/listar?' + new URLSearchParams(params));
        const k = data.kpis;
        setHtml('inscricoesKpis', [
            kpi('Celebrações', k.total, 'fas fa-calendar-check', 'blue'),
            kpi('Doc. pendente', k.status['Documentação pendente'] || 0, 'fas fa-exclamation-triangle', 'yellow'),
            kpi('Confirmados', k.status['Confirmado'] || 0, 'fas fa-check', 'green'),
            kpi('Arquivados', k.status['Arquivado'] || 0, 'fas fa-box-archive', 'gray')
        ].join(''));
        renderArquivamentos(data.registros, 'inscricoesTabela', true);
    }

    function exportarArquivamentos() {
        window.location.href = 'api/index.php/arquivamentos/exportar?' + new URLSearchParams(filtrosArquivamentos());
    }

    async function carregarNotas() {
        const params = cleanParams({
            mes: value('notaMes'),
            ano: value('notaAno'),
            status: value('notaStatusFiltro'),
            fornecedor: value('notaFornecedorFiltro')
        });
        const naoEntreguesParams = cleanParams({ fornecedor: value('notaFornecedorFiltro') });
        const [notas, dashboard, naoEntregues] = await Promise.all([
            request('notas/listar?' + new URLSearchParams(params)),
            request('notas/dashboard?' + new URLSearchParams(params)),
            request('notas/nao-entregues?' + new URLSearchParams(naoEntreguesParams))
        ]);
        state.notas = notas;
        state.notasNaoEntregues = naoEntregues;
        const r = dashboard.resumo || {};
        setHtml('notasKpis', [
            kpi('Notas do mês', r.total || 0, 'fas fa-receipt', 'blue'),
            kpi('Valor total', money(r.valor_total || 0), 'fas fa-dollar-sign', 'green'),
            kpi('Entregues', r.entregues || 0, 'fas fa-check', 'green'),
            kpi('Não entregues', r.nao_entregues || 0, 'fas fa-times', 'red')
        ].join(''));
        setHtml('notasTabela', notas.map(n => `
            <tr>
                <td data-label="Data">${formatDate(n.data)} ${formatTime(n.hora)}</td>
                <td data-label="Fornecedor">${escapeHtml(n.fornecedor)}</td>
                <td data-label="Valor">${money(n.valor)}</td>
                <td data-label="Status">${statusPill(n.status)}</td>
                <td data-label="Comprador">${escapeHtml(n.quem_fez_compra)}</td>
                <td data-label="Foto">${n.foto ? `<a href="api/index.php/notas/download-foto?id=${n.id}" target="_blank" rel="noopener">Ver foto</a>` : '-'}</td>
                <td data-label="Ações"><button type="button" class="btn btn-sm btn-primary" onclick="SecretariaApp.editarNota(${n.id})">Editar</button></td>
            </tr>
        `).join('') || `<tr class="notas-table-empty"><td colspan="7">${empty('Nenhuma nota encontrada.')}</td></tr>`);
        renderNotasNaoPagas(naoEntregues);
    }

    /** Tabela separada com as notas "Não entregue" (tratada como não paga), de qualquer mês. */
    function renderNotasNaoPagas(rows) {
        setText('notasNaoPagasContagem', rows.length ? `${rows.length} pendente${rows.length === 1 ? '' : 's'}` : '');
        setHtml('notasNaoPagasTabela', rows.map(n => `
            <tr>
                <td data-label="Data">${formatDate(n.data)} ${formatTime(n.hora)}</td>
                <td data-label="Fornecedor">${escapeHtml(n.fornecedor)}</td>
                <td data-label="Valor">${money(n.valor)}</td>
                <td data-label="Dias pendente"><span class="doc-badge doc-badge-obrigatorio">${n.dias_pendente}d</span></td>
                <td data-label="Comprador">${escapeHtml(n.quem_fez_compra)}</td>
                <td data-label="Foto">${n.foto ? `<a href="api/index.php/notas/download-foto?id=${n.id}" target="_blank" rel="noopener">Ver foto</a>` : '-'}</td>
                <td data-label="Ações"><button type="button" class="btn btn-sm btn-primary" onclick="SecretariaApp.editarNotaNaoPaga(${n.id})">Editar</button></td>
            </tr>
        `).join('') || `<tr class="notas-table-empty"><td colspan="7">${empty('Nenhuma nota pendente.')}</td></tr>`);
    }

    function abrirNota(data = null) {
        document.getElementById('notaForm').reset();
        setValue('notaId', data?.id || '');
        setValue('notaData', data?.data || today());
        setValue('notaHora', data?.hora || new Date().toTimeString().slice(0, 5));
        setValue('notaStatus', data?.status || 'Não entregue');
        setValue('notaComprador', data?.quem_fez_compra || '');
        setValue('notaEntregou', data?.quem_entregou || '');
        setValue('notaFornecedor', data?.fornecedor || '');
        setValue('notaValor', data?.valor || '');
        setValue('notaDescricao', data?.descricao || '');
        setValue('notaObservacao', data?.observacao || '');
        showModal('notaModal');
    }

    function editarNota(id) {
        const nota = state.notas.find(item => Number(item.id) === Number(id));
        if (!nota) {
            toast('Nota fiscal não encontrada na lista atual.', 'error');
            return;
        }
        abrirNota(nota);
    }

    /** Editar a partir da tabela de "não pagas" (pode não estar carregada em state.notas). */
    function editarNotaNaoPaga(id) {
        const nota = (state.notasNaoEntregues || []).find(item => Number(item.id) === Number(id));
        if (!nota) {
            toast('Nota fiscal não encontrada. Atualize a lista.', 'error');
            return;
        }
        abrirNota(nota);
    }

    async function salvarNota() {
        const file = document.getElementById('notaFoto').files[0];
        if (!value('notaId') && !file) {
            toast('Anexe a foto da nota fiscal antes de salvar.', 'error');
            return;
        }
        const form = new FormData();
        form.append('id', value('notaId'));
        form.append('data', value('notaData'));
        form.append('hora', value('notaHora'));
        form.append('status', value('notaStatus'));
        form.append('quem_fez_compra', value('notaComprador'));
        form.append('quem_entregou', value('notaEntregou'));
        form.append('fornecedor', value('notaFornecedor'));
        form.append('valor', value('notaValor'));
        form.append('descricao', value('notaDescricao'));
        form.append('observacao', value('notaObservacao'));
        if (file) {
            form.append('foto', file);
        }
        await request('notas/salvar', { method: 'POST', body: form });
        toast('Nota fiscal salva.');
        fecharModal('notaModal');
        await carregarNotas();
        await carregarDashboard();
    }

    function filtrosContas() {
        return cleanParams({
            mes: value('contaMes'),
            ano: value('contaAno'),
            status: value('contaStatusFiltro'),
            tipo: value('contaTipoFiltro'),
            nome: value('contaNomeFiltro')
        });
    }

    /** Mesmos filtros da aba + texto livre nos logs (conta, obs., usuário, valor). */
    function filtrosContasLogs() {
        return cleanParams({
            mes: value('contaMes'),
            ano: value('contaAno'),
            status: value('contaStatusFiltro'),
            tipo: value('contaTipoFiltro'),
            nome: value('contaNomeFiltro'),
            busca_logs: value('contaLogsBusca')
        });
    }

    async function atualizarContasLogs() {
        const logs = await request('contas/logs?' + new URLSearchParams(filtrosContasLogs()));
        state.contasLogs = logs;
        renderContasLogs(logs);
    }

    /** Filtro de nome/tipo (sem mês/status) — vencidas não são limitadas ao mês da tela. */
    function filtrosContasVencidas() {
        return cleanParams({
            tipo: value('contaTipoFiltro'),
            nome: value('contaNomeFiltro')
        });
    }

    async function carregarContas() {
        const params = filtrosContas();
        const query = new URLSearchParams(params);
        const logsQuery = new URLSearchParams(filtrosContasLogs());
        const vencidasQuery = new URLSearchParams(filtrosContasVencidas());
        const [contas, dashboard, cadastros, logs, vencidas] = await Promise.all([
            request('contas/listar?' + query),
            request('contas/dashboard?' + query),
            request('contas/cadastros'),
            request('contas/logs?' + logsQuery),
            request('contas/vencidas?' + vencidasQuery)
        ]);
        state.contas = contas;
        state.contasCadastros = cadastros;
        state.contasLogs = logs;
        state.contasVencidas = vencidas;
        setHtml('contasKpis', [
            kpi('Contas a pagar no mês', dashboard.a_pagar || 0, 'fas fa-file-invoice-dollar', 'yellow'),
            kpi('Contas pagas no mês', dashboard.pagas || 0, 'fas fa-check-circle', 'green'),
            kpi('Próximas ao vencimento', dashboard.proximas_vencimento || 0, 'fas fa-triangle-exclamation', 'red')
        ].join(''));
        renderContasTabela(contas);
        renderContasCadastros(cadastros);
        renderContasLogs(logs);
        renderContasVencidas(vencidas);
    }

    /** "Parcela 2/3" quando a conta variável estiver parcelada; null para fixa ou parcela única. */
    function parcelaBadge(row) {
        if (!row.parcela_numero || Number(row.parcelas_total || 1) <= 1) return '';
        return `<span class="doc-badge doc-badge-parcela">Parcela ${row.parcela_numero}/${row.parcelas_total}</span>`;
    }

    function renderContasTabela(rows) {
        setHtml('contasTabela', rows.map(row => {
            const fotoLink = row.pagamento_foto
                ? `<a href="api/index.php/contas/download-foto?id=${row.pagamento_id}&tipo=pagamento" target="_blank" rel="noopener">Pagamento</a>`
                : (row.foto ? `<a href="api/index.php/contas/download-foto?id=${row.id}&tipo=conta" target="_blank" rel="noopener">Cadastro</a>` : '-');
            const alerta = Number(row.alerta_vencimento || 0) === 1
                ? '<i class="fas fa-triangle-exclamation conta-alerta-icon" title="Próxima do vencimento"></i>'
                : '';
            const badge = parcelaBadge(row);
            return `
                <tr>
                    <td data-label="Conta"><strong>${alerta}${escapeHtml(row.nome)}</strong>${badge ? `<br>${badge}` : ''}${row.observacoes ? `<br><small>${escapeHtml(row.observacoes)}</small>` : ''}</td>
                    <td data-label="Tipo">${Number(row.fixa) === 1 ? 'Fixa' : 'Variável'}</td>
                    <td data-label="Valor">${money(row.valor)}</td>
                    <td data-label="Vencimento">${formatDate(row.vencimento_mes || row.data_vencimento)}</td>
                    <td data-label="Mês referente">${formatMonth(row.mes_referencia_exibicao || row.mes_referente)}</td>
                    <td data-label="Status">${statusPill(row.status)}</td>
                    <td data-label="Pagamento">${row.data_pagamento ? `${formatDate(row.data_pagamento)}<br><small>${money(row.valor_pago)}</small>` : '-'}</td>
                    <td data-label="Foto">${fotoLink}</td>
                    <td data-label="Ações">
                        <div class="actions-inline">
                            <button type="button" class="btn btn-sm btn-primary" onclick="SecretariaApp.abrirPagamentoConta(${row.id})">${Number(row.paga) === 1 ? 'Editar pagamento' : 'Pagar'}</button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('') || `<tr><td colspan="9">${empty('Nenhuma conta encontrada.')}</td></tr>`);
    }

    /** Tabela separada de ocorrências vencidas e não pagas (qualquer mês, não só o filtrado na tela). */
    function renderContasVencidas(rows) {
        setText('contasVencidasContagem', rows.length ? `${rows.length} em atraso` : '');
        setHtml('contasVencidasTabela', rows.map(row => {
            const badge = parcelaBadge(row);
            return `
                <tr>
                    <td data-label="Conta"><strong><i class="fas fa-triangle-exclamation conta-alerta-icon" title="Vencida"></i>${escapeHtml(row.nome)}</strong>${badge ? `<br>${badge}` : ''}${row.observacoes ? `<br><small>${escapeHtml(row.observacoes)}</small>` : ''}</td>
                    <td data-label="Tipo">${Number(row.fixa) === 1 ? 'Fixa' : 'Variável'}</td>
                    <td data-label="Valor">${money(row.valor)}</td>
                    <td data-label="Vencimento">${formatDate(row.vencimento_mes)}</td>
                    <td data-label="Mês referente">${formatMonth(row.mes_referente)}</td>
                    <td data-label="Dias em atraso"><span class="doc-badge doc-badge-obrigatorio">${row.dias_atraso}d</span></td>
                    <td data-label="Ações">
                        <div class="actions-inline">
                            <button type="button" class="btn btn-sm btn-primary" onclick="SecretariaApp.abrirPagamentoContaVencida(${row.id}, '${row.mes_referente}')">Pagar</button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('') || `<tr><td colspan="7">${empty('Nenhuma conta vencida.')}</td></tr>`);
    }

    function renderContasCadastros(data) {
        setHtml('contasFixasLista', renderContasCadastroGrupo(data.fixas || []));
        setHtml('contasVariaveisLista', renderContasCadastroGrupo(data.variaveis || []));
    }

    function renderContasCadastroGrupo(rows) {
        return rows.map(row => {
            const parcelasTotal = Number(row.parcelas_total || 1);
            const sub = [
                money(row.valor),
                `venc. ${formatDate(row.data_vencimento)}`,
                `ref. ${formatMonth(row.mes_referente)}`,
                parcelasTotal > 1 ? `${parcelasTotal}x` : ''
            ].filter(Boolean).join(' · ');
            return miniItemConfig(
                row.nome,
                sub,
                `<button type="button" class="btn btn-sm btn-primary" onclick="SecretariaApp.editarContaCadastro(${row.id})">Editar</button>`
            );
        }).join('') || empty('Nenhuma conta cadastrada.');
    }

    function renderContasLogs(rows) {
        setHtml('contasLogsTabela', rows.map(row => `
            <tr>
                <td data-label="Data">${formatDate(row.data_pagamento)}</td>
                <td data-label="Conta">${escapeHtml(row.conta_nome || '-')}<br><small>${Number(row.fixa) === 1 ? 'Fixa' : 'Variável'}</small></td>
                <td data-label="Valor">${money(row.valor_pago)}</td>
                <td data-label="Mês">${formatMonth(row.mes_referente)}</td>
                <td data-label="Observação">${escapeHtml(row.observacao_pagamento || '-')}</td>
                <td data-label="Foto">${row.foto ? `<a href="api/index.php/contas/download-foto?id=${row.id}&tipo=pagamento" target="_blank" rel="noopener">Ver</a>` : '-'}</td>
                <td data-label="Usuário">${escapeHtml(row.username || '-')}</td>
            </tr>
        `).join('') || `<tr><td colspan="7">${empty('Nenhum pagamento registrado.')}</td></tr>`);
    }

    function contaCadastroPorId(id) {
        const n = Number(id);
        return [...(state.contasCadastros.fixas || []), ...(state.contasCadastros.variaveis || [])]
            .find(item => Number(item.id) === n);
    }

    /** Conta fixa repete indefinidamente; o campo de parcelas só faz sentido para variável. */
    function aplicarUiContaFixa() {
        const fixa = document.getElementById('contaFixa')?.checked;
        const wrap = document.getElementById('contaParcelasWrap');
        if (wrap) wrap.hidden = !!fixa;
        if (fixa) setValue('contaParcelas', '1');
    }

    let contaFormListenersBound = false;
    function setupContaFormListeners() {
        if (contaFormListenersBound) return;
        const fixa = document.getElementById('contaFixa');
        if (!fixa) return;
        contaFormListenersBound = true;
        fixa.addEventListener('change', aplicarUiContaFixa);
    }

    function abrirConta(data = null) {
        document.getElementById('contaForm').reset();
        setValue('contaId', data?.id || '');
        setValue('contaNome', data?.nome || '');
        setValue('contaValor', data?.valor || '');
        setValue('contaDataVencimento', data?.data_vencimento || today());
        setValue('contaMesReferente', monthInput(data?.mes_referente || today()));
        setChecked('contaFixa', Number(data?.fixa || 0) === 1);
        setValue('contaParcelas', String(data?.parcelas_total || 1));
        aplicarUiContaFixa();
        setValue('contaObservacoes', data?.observacoes || '');
        showModal('contaModal');
    }

    function editarContaCadastro(id) {
        const conta = contaCadastroPorId(id);
        if (!conta) {
            toast('Conta não encontrada na lista cadastral.', 'error');
            return;
        }
        abrirConta(conta);
    }

    async function salvarConta() {
        const fixa = document.getElementById('contaFixa').checked;
        const form = new FormData();
        form.append('id', value('contaId'));
        form.append('nome', value('contaNome'));
        form.append('valor', value('contaValor'));
        form.append('fixa', fixa ? '1' : '0');
        form.append('parcelas_total', fixa ? '1' : (value('contaParcelas') || '1'));
        form.append('data_vencimento', value('contaDataVencimento'));
        form.append('mes_referente', value('contaMesReferente'));
        form.append('observacoes', value('contaObservacoes'));
        await request('contas/salvar', { method: 'POST', body: form });
        toast('Conta salva.');
        fecharModal('contaModal');
        await carregarContas();
    }

    /** Núcleo do modal de pagamento, compartilhado entre a tabela do mês e a tabela de vencidas. */
    function abrirPagamentoContaRow(conta) {
        const modalTitulo = document.getElementById('contaPagamentoModalTitulo');
        if (modalTitulo) {
            modalTitulo.textContent = Number(conta.paga) === 1 ? 'Editar pagamento' : 'Registrar pagamento';
        }
        document.getElementById('contaPagamentoForm').reset();
        setValue('contaPagamentoContaId', conta.id);
        setValue('contaPagamentoMesRef', conta.mes_referencia_exibicao || conta.mes_referente);
        const valorPago = conta.valor_pago != null && conta.valor_pago !== ''
            ? String(conta.valor_pago).replace(',', '.')
            : String(conta.valor || '').replace(',', '.');
        setValue('contaPagamentoValor', valorPago);
        setValue('contaPagamentoData', conta.data_pagamento || today());
        setValue('contaPagamentoObs', conta.observacao_pagamento || '');
        const parcelaInfo = conta.parcela_numero && Number(conta.parcelas_total || 1) > 1
            ? ` · parcela ${conta.parcela_numero}/${conta.parcelas_total}`
            : '';
        setHtml('contaPagamentoResumo', `<strong>${escapeHtml(conta.nome)}</strong> · ${money(conta.valor)} · ref. ${formatMonth(conta.mes_referencia_exibicao || conta.mes_referente)}${parcelaInfo}`);
        showModal('contaPagamentoModal');
    }

    function abrirPagamentoConta(id) {
        const conta = state.contas.find(item => Number(item.id) === Number(id));
        if (!conta) {
            toast('Conta não encontrada na lista atual.', 'error');
            return;
        }
        abrirPagamentoContaRow(conta);
    }

    /** Paga uma ocorrência específica da tabela de contas vencidas (mesma conta pode ter vários meses em atraso). */
    function abrirPagamentoContaVencida(id, mesReferente) {
        const conta = (state.contasVencidas || []).find(item =>
            Number(item.id) === Number(id) && String(item.mes_referente) === String(mesReferente)
        );
        if (!conta) {
            toast('Conta vencida não encontrada. Atualize a lista.', 'error');
            return;
        }
        abrirPagamentoContaRow(conta);
    }

    async function salvarPagamentoConta() {
        const form = new FormData();
        form.append('conta_id', value('contaPagamentoContaId'));
        form.append('mes_referente', value('contaPagamentoMesRef'));
        form.append('valor_pago', value('contaPagamentoValor'));
        form.append('data_pagamento', value('contaPagamentoData'));
        form.append('observacao_pagamento', value('contaPagamentoObs'));
        const file = document.getElementById('contaPagamentoFoto').files[0];
        if (file) {
            form.append('foto', file);
        }
        await request('contas/pagar', { method: 'POST', body: form });
        toast('Pagamento registrado.');
        fecharModal('contaPagamentoModal');
        await carregarContas();
    }

    function renderTaxasSacramentosLista() {
        const rows = (state.meta.taxas_sacramentos || []).filter(t =>
            SACRAMENTO_TIPOS_COM_TAXA.includes(String(t.tipo_nome || '').trim())
        );
        const html = rows.length
            ? rows.map(t => {
                const tid = Number(t.tipo_id);
                const nome = String(t.tipo_nome || '').trim();
                const batismo = BATISMO_TIPOS_VALOR_DUPLO.includes(nome);
                const vNum = Number(t.valor);
                const valDisp = Number.isFinite(vNum) && vNum > 0 ? String(vNum) : '';
                if (batismo) {
                    const vcNum = t.valor_coletivo != null && t.valor_coletivo !== '' ? Number(t.valor_coletivo) : NaN;
                    const valColDisp = Number.isFinite(vcNum) && vcNum > 0 ? String(vcNum) : '';
                    return `<div class="taxa-sacramento-row taxa-sacramento-row-batismo">
                        <span class="taxa-sacramento-nome">${escapeHtml(t.tipo_nome || '—')}</span>
                        <div class="taxa-sacramento-duo">
                            <label class="taxa-sacramento-field">Individual (R$)
                                <input type="number" class="taxa-sacramento-input" data-tipo-taxa="${tid}"
                                    min="0" step="0.01" placeholder="0,00" value="${escapeAttr(valDisp)}"
                                    aria-label="Taxa individual ${escapeAttr(t.tipo_nome || '')}">
                            </label>
                            <label class="taxa-sacramento-field">Coletivo (R$)
                                <input type="number" class="taxa-sacramento-input" data-tipo-taxa-coletivo="${tid}"
                                    min="0" step="0.01" placeholder="0,00" value="${escapeAttr(valColDisp)}"
                                    aria-label="Taxa coletiva ${escapeAttr(t.tipo_nome || '')}">
                            </label>
                        </div>
                    </div>`;
                }
                return `<div class="taxa-sacramento-row">
                    <span class="taxa-sacramento-nome">${escapeHtml(t.tipo_nome || '—')}</span>
                    <input type="number" class="taxa-sacramento-input" data-tipo-taxa="${tid}"
                        min="0" step="0.01" placeholder="0,00" value="${escapeAttr(valDisp)}"
                        aria-label="Valor da taxa em reais para ${escapeAttr(t.tipo_nome || 'tipo')}">
                </div>`;
            }).join('')
            : empty('Nenhum sacramento na lista de tipos — verifique os tipos ativos em “Casamento”, “Batismo”…');
        setHtml('taxasSacramentosLista', html);
    }

    async function salvarTaxasSacramentos() {
        const taxas = [];
        document.querySelectorAll('#taxasSacramentosLista input[data-tipo-taxa]').forEach(inp => {
            const tid = parseInt(inp.getAttribute('data-tipo-taxa'), 10);
            if (!Number.isFinite(tid) || tid <= 0) return;
            const raw = String(inp.value).trim().replace(',', '.');
            const v = parseFloat(raw);
            const row = { tipo_id: tid, valor: Number.isFinite(v) ? v : 0 };
            const coInp = document.querySelector(`#taxasSacramentosLista input[data-tipo-taxa-coletivo="${tid}"]`);
            if (coInp) {
                const cr = String(coInp.value).trim().replace(',', '.');
                const vc = parseFloat(cr);
                row.valor_coletivo = Number.isFinite(vc) ? vc : null;
            }
            taxas.push(row);
        });
        if (!taxas.length) {
            toast('Nenhuma linha de taxa para salvar.', 'error');
            return;
        }
        const list = await request('config/taxas-sacramentos', jsonPost({ taxas }));
        state.meta.taxas_sacramentos = Array.isArray(list) ? list : [];
        renderTaxasSacramentosLista();
        atualizarResumoTaxaArquivamento();
        toast('Taxas por sacramento salvas.');
    }

    /**
     * Monta a aba Configurações. Por padrão usa armários/livros/taxas já vindos em `meta`
     * (uma única requisição extra: documentos obrigatórios). Use `{ refetchAux: true }`
     * após alterar armários, livros ou quando precisar sincronizar taxas do servidor.
     */
    async function carregarConfiguracoes(options = {}) {
        const refetchAux = Boolean(options.refetchAux);
        let armarios = state.meta.armarios || [];
        let livros = state.meta.livros || [];
        let taxasList = Array.isArray(state.meta.taxas_sacramentos) ? state.meta.taxas_sacramentos : [];

        const promises = [request('config/documentos-obrigatorios')];
        if (refetchAux) {
            promises.push(
                request('config/armarios'),
                request('config/livros'),
                request('config/taxas-sacramentos')
            );
        }
        const results = await Promise.all(promises);
        const docs = results[0];
        if (refetchAux) {
            armarios = results[1] || [];
            livros = results[2] || [];
            taxasList = Array.isArray(results[3]) ? results[3] : [];
            state.meta.armarios = armarios;
            state.meta.livros = livros;
            state.meta.taxas_sacramentos = taxasList;
        }

        state.configDocumentos = docs || [];
        state.configArmarios = armarios || [];
        state.configLivros = livros || [];
        refreshSelectArmarios();
        refreshSelectLivros();
        renderTaxasSacramentosLista();
        renderDocumentosObrigatoriosLista();
        renderArmariosLista();
        renderLivrosLista();
    }

    /** Card com selo Ativo/Inativo, usado nas listas de armários e livros. */
    function miniItemConfigStatus(titulo, descricao, ativo, actionHtml) {
        const badge = `<span class="doc-badge ${ativo ? 'doc-badge-ativo' : 'doc-badge-inativo'}">${ativo ? 'Ativo' : 'Inativo'}</span>`;
        return `<div class="mini-item config-mini-item">
            <div class="config-mini-body">
                <strong class="config-mini-title">${escapeHtml(titulo)}</strong>
                <div class="config-mini-badges">${badge}</div>
                ${descricao ? `<span class="config-mini-sub">${escapeHtml(descricao)}</span>` : ''}
            </div>
            <div class="config-mini-act">${actionHtml}</div>
        </div>`;
    }

    function renderArmariosLista() {
        const busca = value('armarioBusca').toLowerCase();
        let itens = state.configArmarios || [];
        if (busca) {
            itens = itens.filter(a => (a.nome || '').toLowerCase().includes(busca));
        }
        setText('armariosContagem', itens.length ? `${itens.length} armário${itens.length === 1 ? '' : 's'}` : '');
        if (!itens.length) {
            setHtml('armariosLista', empty(busca ? 'Nenhum armário encontrado.' : 'Nenhum armário cadastrado.'));
            return;
        }
        setHtml('armariosLista', itens.map(a => {
            const idNum = Number(a.id);
            const btns = `<button type="button" class="btn btn-sm btn-secondary" onclick="SecretariaApp.editarArmario(${idNum})">Editar</button>
                <button type="button" class="btn btn-sm btn-danger" onclick="SecretariaApp.excluirArmario(${idNum})">Excluir</button>`;
            return miniItemConfigStatus(a.nome || '—', a.descricao || '', Number(a.ativo) === 1, `<div class="config-mini-btns">${btns}</div>`);
        }).join(''));
    }

    function renderLivrosLista() {
        const busca = value('livroBusca').toLowerCase();
        let itens = state.configLivros || [];
        if (busca) {
            itens = itens.filter(l => (l.nome || '').toLowerCase().includes(busca));
        }
        setText('livrosContagem', itens.length ? `${itens.length} livro${itens.length === 1 ? '' : 's'}` : '');
        if (!itens.length) {
            setHtml('livrosLista', empty(busca ? 'Nenhum livro encontrado.' : 'Nenhum livro cadastrado.'));
            return;
        }
        setHtml('livrosLista', itens.map(l => {
            const idNum = Number(l.id);
            const btns = `<button type="button" class="btn btn-sm btn-secondary" onclick="SecretariaApp.editarLivro(${idNum})">Editar</button>
                <button type="button" class="btn btn-sm btn-danger" onclick="SecretariaApp.excluirLivro(${idNum})">Excluir</button>`;
            return miniItemConfigStatus(l.nome || '—', l.descricao || '', Number(l.ativo) === 1, `<div class="config-mini-btns">${btns}</div>`);
        }).join(''));
    }

    function filtrarArmarios() {
        renderArmariosLista();
    }

    function filtrarLivros() {
        renderLivrosLista();
    }

    function tipoNomeDocConfig() {
        const tid = value('docTipo');
        return (state.meta.tipos || []).find(t => String(t.id) === String(tid))?.nome || '';
    }

    function gruposDocObrigatorioPermitidos() {
        const parishId = state.meta.parish_category_id;
        const catDoc = value('docCategoriaDoc');
        if (parishId && String(catDoc) === String(parishId)) {
            return [DOC_GRUPO_PAROQUIA];
        }
        const tipoNome = tipoNomeDocConfig();
        return DOC_GRUPOS_POR_TIPO[tipoNome] || [];
    }

    function refreshDocGrupoSelect(grupoAtual = '') {
        const grupos = gruposDocObrigatorioPermitidos();
        const atual = grupoAtual || value('docGrupo');
        if (!value('docTipo')) {
            setHtml('docGrupo', option('Selecione o sacramento…', ''));
            return;
        }
        if (!grupos.length) {
            setHtml('docGrupo', option('Nenhum grupo para este tipo', ''));
            return;
        }
        let opts = option('Selecione…', '') + grupos.map(g => option(g, g)).join('');
        if (atual && !grupos.includes(atual)) {
            opts += option(`${atual} (cadastro anterior)`, atual);
        }
        setHtml('docGrupo', opts);
        if (atual) setValue('docGrupo', atual);
    }

    function opcoesCondicaoValor(campo) {
        if (campo === 'estado_civil') return [...ESTADO_CIVIL_OPCOES, ESTADO_CIVIL_SEM_DOCUMENTOS];
        if (campo === 'status') return state.meta.statuses || [];
        if (campo === 'possui_taxa') return [{ v: '1', l: 'Sim' }, { v: '0', l: 'Não' }];
        return [];
    }

    function refreshDocCondicaoValorSelect(valorAtual = '') {
        const campo = value('docCondicaoCampo');
        const atual = valorAtual || value('docCondicaoValor');
        if (!campo) {
            setHtml('docCondicaoValor', option('Selecione o campo primeiro…', ''));
            atualizarDocCondicaoPreview();
            return;
        }
        const opcoes = opcoesCondicaoValor(campo);
        let opts = option('Selecione…', '') + opcoes.map(o => {
            return typeof o === 'string' ? option(o, o) : option(o.l, o.v);
        }).join('');
        const valores = opcoes.map(o => typeof o === 'string' ? o : o.v);
        if (atual && !valores.includes(atual)) {
            opts += option(`${descricaoCondicaoValor(campo, atual)} (cadastro anterior)`, atual);
        }
        setHtml('docCondicaoValor', opts);
        if (atual) setValue('docCondicaoValor', atual);
        atualizarDocCondicaoPreview();
    }

    function descricaoCondicaoValor(campo, valor) {
        if (campo === 'possui_taxa') return valor === '1' ? 'Sim' : (valor === '0' ? 'Não' : valor);
        return valor || '';
    }

    function descricaoCondicaoDoc(d) {
        const label = CONDICAO_CAMPO_LABELS[d.condicao_campo] || d.condicao_campo || '—';
        return `Exigido quando ${label} for "${descricaoCondicaoValor(d.condicao_campo, d.condicao_valor)}"`;
    }

    function aplicarUiDocCondicional() {
        const ativo = document.getElementById('docCondicional')?.checked;
        const wrap = document.getElementById('docCondicionalCamposWrap');
        if (wrap) wrap.hidden = !ativo;
        if (ativo) refreshDocCondicaoValorSelect();
    }

    function atualizarDocCondicaoPreview() {
        const el = document.getElementById('docCondicaoPreview');
        if (!el) return;
        const campo = value('docCondicaoCampo');
        const valor = value('docCondicaoValor');
        if (!campo || !valor) {
            el.innerHTML = '<i class="fas fa-circle-info"></i> Escolha o campo e o valor que tornam este documento necessário.';
            return;
        }
        const label = CONDICAO_CAMPO_LABELS[campo] || campo;
        el.innerHTML = `<i class="fas fa-circle-info"></i> Este documento só entra no checklist quando <strong>${escapeHtml(label)}</strong> for <strong>"${escapeHtml(descricaoCondicaoValor(campo, valor))}"</strong>.`;
    }

    let configDocListenersBound = false;
    function setupConfigDocumentoListeners() {
        if (configDocListenersBound) return;
        const tipo = document.getElementById('docTipo');
        const cat = document.getElementById('docCategoriaDoc');
        const condicional = document.getElementById('docCondicional');
        const condCampo = document.getElementById('docCondicaoCampo');
        const condValor = document.getElementById('docCondicaoValor');
        if (!tipo || !cat || !condicional || !condCampo || !condValor) return;
        configDocListenersBound = true;
        tipo.addEventListener('change', () => refreshDocGrupoSelect());
        cat.addEventListener('change', () => refreshDocGrupoSelect());
        condicional.addEventListener('change', aplicarUiDocCondicional);
        condCampo.addEventListener('change', () => refreshDocCondicaoValorSelect());
        condValor.addEventListener('change', atualizarDocCondicaoPreview);
    }

    /** Card de documento com badges de obrigatoriedade/formato/condição, agrupado por sacramento + grupo. */
    function miniItemConfigDoc(d) {
        const obrigatorio = Number(d.obrigatorio) === 1;
        const badges = [
            `<span class="doc-badge ${obrigatorio ? 'doc-badge-obrigatorio' : 'doc-badge-opcional'}">${obrigatorio ? 'Obrigatório' : 'Opcional'}</span>`,
            `<span class="doc-badge doc-badge-formato">${escapeHtml(d.tipo_esperado || 'Qualquer')}</span>`
        ];
        if (Number(d.condicional) === 1) {
            badges.push(`<span class="doc-badge doc-badge-condicional"><i class="fas fa-code-branch"></i> Condicional</span>`);
        }
        const idNum = Number(d.id);
        const btns = `<button type="button" class="btn btn-sm btn-secondary" onclick="SecretariaApp.editarDocumentoObrigatorio(${idNum})">Editar</button>
            <button type="button" class="btn btn-sm btn-danger" onclick="SecretariaApp.excluirDocumentoObrigatorio(${idNum})">Excluir</button>`;
        const nota = Number(d.condicional) === 1
            ? `<span class="config-mini-nota"><i class="fas fa-circle-info"></i> ${escapeHtml(descricaoCondicaoDoc(d))}</span>`
            : '';
        return `<div class="mini-item config-mini-item">
            <div class="config-mini-body">
                <strong class="config-mini-title">${escapeHtml(d.nome || '—')}</strong>
                <div class="config-mini-badges">${badges.join('')}</div>
                ${nota}
            </div>
            <div class="config-mini-act"><div class="config-mini-btns">${btns}</div></div>
        </div>`;
    }

    function renderDocumentosObrigatoriosLista() {
        const filtroTipo = value('filtroDocSacramento');
        const busca = value('docBuscaNome').toLowerCase();
        let docs = state.configDocumentos || [];
        if (filtroTipo) {
            docs = docs.filter(d => String(d.tipo_id) === String(filtroTipo));
        }
        if (busca) {
            docs = docs.filter(d => (d.nome || '').toLowerCase().includes(busca));
        }
        setText('documentosObrigatoriosContagem', docs.length ? `${docs.length} documento${docs.length === 1 ? '' : 's'}` : '');
        if (!docs.length) {
            const vazio = (filtroTipo || busca)
                ? 'Nenhum documento encontrado para este filtro.'
                : 'Nenhum documento obrigatório cadastrado.';
            setHtml('documentosObrigatoriosLista', empty(vazio));
            return;
        }
        let html = '';
        let grupoAnterior = null;
        docs.forEach(d => {
            const ehParoquia = state.meta.parish_category_id && Number(d.categoria_id) === Number(state.meta.parish_category_id);
            const escopo = `${d.tipo_nome || '—'}${ehParoquia ? ' · Paróquia' : ''}`;
            const chaveGrupo = `${escopo}||${d.grupo || ''}`;
            if (chaveGrupo !== grupoAnterior) {
                html += `<div class="config-doc-group-heading"><i class="fas fa-layer-group"></i> ${escapeHtml(escopo)} <span class="config-doc-group-sep">·</span> ${escapeHtml(d.grupo || '—')}</div>`;
                grupoAnterior = chaveGrupo;
            }
            html += miniItemConfigDoc(d);
        });
        setHtml('documentosObrigatoriosLista', html);
    }

    function filtrarDocumentosObrigatorios() {
        renderDocumentosObrigatoriosLista();
    }

    function editarArmario(id) {
        const a = state.configArmarios.find(x => Number(x.id) === Number(id));
        if (!a) {
            toast('Registro não encontrado. Atualize a lista.', 'error');
            return;
        }
        setValue('armarioId', String(a.id));
        setValue('armarioNome', a.nome || '');
        setValue('armarioDescricao', a.descricao || '');
        const chk = document.getElementById('armarioAtivo');
        if (chk) chk.checked = Number(a.ativo) === 1;
    }

    function limparFormArmario() {
        setValue('armarioId', '');
        setValue('armarioNome', '');
        setValue('armarioDescricao', '');
        const chk = document.getElementById('armarioAtivo');
        if (chk) chk.checked = true;
    }

    async function salvarArmario() {
        const nome = value('armarioNome');
        if (!nome.trim()) {
            toast('Informe o nome do armário.', 'error');
            return;
        }
        await request('config/armarios', jsonPost({
            id: value('armarioId'),
            nome,
            descricao: value('armarioDescricao'),
            ativo: document.getElementById('armarioAtivo').checked ? 1 : 0
        }));
        toast('Armário salvo.');
        limparFormArmario();
        await carregarConfiguracoes({ refetchAux: true });
    }

    function editarLivro(id) {
        const l = state.configLivros.find(x => Number(x.id) === Number(id));
        if (!l) {
            toast('Registro não encontrado. Atualize a lista.', 'error');
            return;
        }
        setValue('livroId', String(l.id));
        setValue('livroNome', l.nome || '');
        setValue('livroDescricao', l.descricao || '');
        const chk = document.getElementById('livroAtivo');
        if (chk) chk.checked = Number(l.ativo) === 1;
    }

    function limparFormLivro() {
        setValue('livroId', '');
        setValue('livroNome', '');
        setValue('livroDescricao', '');
        const chk = document.getElementById('livroAtivo');
        if (chk) chk.checked = true;
    }

    async function salvarLivro() {
        const nome = value('livroNome');
        if (!nome.trim()) {
            toast('Informe o nome do livro.', 'error');
            return;
        }
        await request('config/livros', jsonPost({
            id: value('livroId'),
            nome,
            descricao: value('livroDescricao'),
            ativo: document.getElementById('livroAtivo').checked ? 1 : 0
        }));
        toast('Livro salvo.');
        limparFormLivro();
        await carregarConfiguracoes({ refetchAux: true });
    }

    function editarDocumentoObrigatorio(id) {
        const d = state.configDocumentos.find(x => Number(x.id) === Number(id));
        if (!d) {
            toast('Registro não encontrado na lista. Atualize a página.', 'error');
            return;
        }
        setValue('docObrigatorioId', String(d.id));
        setValue('docTipo', d.tipo_id);
        setValue('docCategoriaDoc', d.categoria_id ? String(d.categoria_id) : '');
        refreshDocGrupoSelect(d.grupo || '');
        setValue('docNome', d.nome || '');
        setValue('docTipoEsperado', d.tipo_esperado || 'Cópia');
        document.getElementById('docObrigatorio').checked = Number(d.obrigatorio) === 1;
        document.getElementById('docCondicional').checked = Number(d.condicional) === 1;
        setValue('docCondicaoCampo', d.condicao_campo || '');
        aplicarUiDocCondicional();
        refreshDocCondicaoValorSelect(d.condicao_valor || '');
    }

    function limparFormDocumento() {
        setValue('docObrigatorioId', '');
        setHtml('docTipo', state.meta.tipos.map(t => option(t.nome, t.id)).join(''));
        const docCatParish = state.meta.parish_category_id
            ? option('Checklist só para «Documentos da paróquia»', state.meta.parish_category_id)
            : '';
        setHtml('docCategoriaDoc', option('Sacramentos / arquivo geral (mortos e dia a dia)', '') + docCatParish);
        refreshDocGrupoSelect();
        setValue('docNome', '');
        setValue('docTipoEsperado', 'Cópia');
        const obr = document.getElementById('docObrigatorio');
        const cond = document.getElementById('docCondicional');
        if (obr) obr.checked = true;
        if (cond) cond.checked = false;
        setValue('docCondicaoCampo', '');
        aplicarUiDocCondicional();
    }

    async function salvarDocumentoObrigatorio() {
        const docIdRaw = value('docObrigatorioId');
        const docId = parseInt(docIdRaw, 10);
        const grupo = value('docGrupo').trim();
        if (!grupo) {
            toast('Selecione o grupo do documento.', 'error');
            return;
        }
        const permitidos = gruposDocObrigatorioPermitidos();
        if (permitidos.length && !permitidos.includes(grupo)) {
            toast('Grupo inválido para este sacramento ou escopo.', 'error');
            return;
        }
        if (!value('docNome')) {
            toast('Informe o nome do documento.', 'error');
            return;
        }
        const condicional = document.getElementById('docCondicional').checked;
        const condicaoCampo = condicional ? value('docCondicaoCampo') : '';
        const condicaoValor = condicional ? value('docCondicaoValor') : '';
        if (condicional && (!condicaoCampo || !condicaoValor)) {
            toast('Escolha o campo e o valor que tornam este documento condicional.', 'error');
            return;
        }
        await request('config/documentos-obrigatorios', jsonPost({
            id: Number.isFinite(docId) && docId > 0 ? docId : 0,
            tipo_id: value('docTipo'),
            categoria_id: value('docCategoriaDoc'),
            grupo,
            nome: value('docNome'),
            tipo_esperado: value('docTipoEsperado'),
            obrigatorio: document.getElementById('docObrigatorio').checked ? 1 : 0,
            condicional: condicional ? 1 : 0,
            condicao_campo: condicaoCampo,
            condicao_valor: condicaoValor,
            ativo: 1
        }));
        toast('Documento obrigatório salvo.');
        await carregarConfiguracoes();
    }

    async function excluirDocumentoObrigatorio(id) {
        if (!confirm('Desativar este documento obrigatório? Ele sai do checklist dos processos deste tipo.')) return;
        await request('config/documentos-obrigatorios/remover', jsonPost({ id }));
        toast('Documento removido.');
        limparFormDocumento();
        await carregarConfiguracoes();
    }

    async function excluirArmario(id) {
        if (!confirm('Desativar este armário? Ele deixa de aparecer nos novos arquivamentos.')) return;
        await request('config/armarios/remover', jsonPost({ id }));
        toast('Armário removido.');
        limparFormArmario();
        await carregarConfiguracoes({ refetchAux: true });
    }

    async function excluirLivro(id) {
        if (!confirm('Desativar este livro? Ele deixa de aparecer nos novos arquivamentos.')) return;
        await request('config/livros/remover', jsonPost({ id }));
        toast('Livro removido.');
        limparFormLivro();
        await carregarConfiguracoes({ refetchAux: true });
    }

    function exportarInscricoes() {
        window.location.href = 'api/index.php/inscricoes-mes/exportar?' + new URLSearchParams(cleanParams({
            mes: value('inscricaoMes'),
            ano: value('inscricaoAno'),
            tipo_id: value('inscricaoTipo'),
            status: value('inscricaoStatus'),
            nome: value('inscricaoNome')
        }));
    }

    function exportarNotas() {
        window.location.href = 'api/index.php/notas/exportar?' + new URLSearchParams(cleanParams({
            mes: value('notaMes'),
            ano: value('notaAno'),
            status: value('notaStatusFiltro'),
            fornecedor: value('notaFornecedorFiltro')
        }));
    }

    function showModal(id) {
        document.getElementById(id).hidden = false;
    }

    function fecharModal(id) {
        document.getElementById(id).hidden = true;
    }

    function toast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        const el = document.createElement('div');
        el.className = `toast ${type}`;
        el.textContent = message;
        container.appendChild(el);
        setTimeout(() => el.remove(), 3500);
    }

    function kpi(label, value, icon, color = '', style) {

        return `<div class="kpi-card ${color}" style="${style}">
            <div class="kpi-icon"><i class="${icon}"></i></div>
            <div class="kpi-content"><strong>${value}</strong><span>${escapeHtml(label)}</span></div>
        </div>`;
  

    }

    function miniItem(label, value, action = '') {
        return `<div class="mini-item"><span>${escapeHtml(label)}</span><strong>${escapeHtml(value ?? '')}</strong>${action}</div>`;
    }

    /** Lista lateral da aba Configurações — título forte + linha secundária + botão */
    function miniItemConfig(titleLine, subtitleLine, actionHtml) {
        return `<div class="mini-item config-mini-item">
            <div class="config-mini-body">
                <strong class="config-mini-title">${escapeHtml(titleLine)}</strong>
                <span class="config-mini-sub">${escapeHtml(subtitleLine)}</span>
            </div>
            ${actionHtml ? `<div class="config-mini-act">${actionHtml}</div>` : ''}
        </div>`;
    }

    function miniItemTaxa(item) {
        const partes = [item.tipo_nome, item.data_pagamento ? `pago em ${formatDate(item.data_pagamento)}` : ''];
        if (item.responsavel) partes.push(`resp. ${item.responsavel}`);
        const sub = partes.filter(Boolean).join(' · ');
        return `<div class="mini-item taxa-preview-item">
            <div class="taxa-preview-body">
                <strong class="taxa-preview-title">${escapeHtml(item.nome_principal)}</strong>
                <span class="taxa-preview-sub">${escapeHtml(sub)}</span>
            </div>
            <strong class="taxa-preview-valor">${money(item.valor_taxa)}</strong>
        </div>`;
    }

    function statusPill(status) {
        const cls = String(status || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, '-');
        return `<span class="status-pill status-${cls}">${escapeHtml(status || '-')}</span>`;
    }

    function empty(text) {
        return `<div class="empty-state">${escapeHtml(text)}</div>`;
    }

    function jsonPost(data) {
        return {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        };
    }

    function cleanParams(params) {
        return Object.fromEntries(Object.entries(params).filter(([, value]) => value !== '' && value !== null && value !== undefined));
    }

    function value(id) {
        return document.getElementById(id)?.value?.trim() || '';
    }

    function setValue(id, val) {
        const el = document.getElementById(id);
        if (el) el.value = val ?? '';
    }

    function setChecked(id, checked) {
        const el = document.getElementById(id);
        if (el) el.checked = !!checked;
    }

    function setHtml(id, html) {
        const el = document.getElementById(id);
        if (el) el.innerHTML = html;
    }

    function setText(id, text) {
        const el = document.getElementById(id);
        if (el) el.textContent = text;
    }

    function today() {
        return new Date().toISOString().slice(0, 10);
    }

    function formatDate(date) {
        if (!date) return '-';
        const [y, m, d] = String(date).slice(0, 10).split('-');
        return `${d}/${m}/${y}`;
    }

    function formatMonth(date) {
        if (!date) return '-';
        const [y, m] = String(date).slice(0, 7).split('-');
        return `${m}/${y}`;
    }

    function formatMesAno(mes, ano) {
        const m = Number(mes);
        const y = Number(ano);
        if (!m || !y) return 'mês atual';
        return new Date(y, m - 1, 1).toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
    }

    function monthInput(date) {
        return date ? String(date).slice(0, 7) : '';
    }

    function formatTime(time) {
        return time ? String(time).slice(0, 5) : '';
    }

    function formatDateTime(date) {
        return date ? new Date(date.replace(' ', 'T')).toLocaleString('pt-BR') : '-';
    }

    function money(value) {
        return Number(value || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[ch]));
    }

    function escapeAttr(value) {
        return escapeHtml(value).replace(/"/g, '&quot;');
    }

    document.addEventListener('DOMContentLoaded', () => {
        init().catch(error => {
            console.error(error);
            toast(error.message, 'error');
        });
    });

    return {
        carregarDashboard,
        carregarArquivamentos,
        limparFiltros,
        abrirArquivamento,
        abrirInscricaoMes,
        editarArquivamento,
        salvarArquivamento,
        adicionarPessoa,
        visualizarArquivamento,
        atualizarUiTaxaVisualizar,
        toggleVisTaxaPaga,
        toggleVisTaxaIsencao,
        salvarTaxaVisualizar,
        marcarRecebido,
        uploadAnexo,
        listarAnexos,
        alterarStatus,
        carregarInscricoes,
        carregarNotas,
        abrirNota,
        editarNota,
        editarNotaNaoPaga,
        salvarNota,
        carregarContas,
        abrirConta,
        editarContaCadastro,
        salvarConta,
        abrirPagamentoConta,
        abrirPagamentoContaVencida,
        salvarPagamentoConta,
        carregarConfiguracoes,
        filtrarDocumentosObrigatorios,
        filtrarArmarios,
        filtrarLivros,
        editarArmario,
        limparFormArmario,
        salvarArmario,
        editarLivro,
        limparFormLivro,
        salvarLivro,
        excluirDocumentoObrigatorio,
        excluirArmario,
        excluirLivro,
        editarDocumentoObrigatorio,
        limparFormDocumento,
        salvarDocumentoObrigatorio,
        salvarTaxasSacramentos,
        exportarArquivamentos,
        exportarInscricoes,
        exportarNotas,
        fecharModal,
        irParaConfiguracoes
    };
})();

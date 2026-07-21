/**
 * Admin: gestão de contas em membros_modulo_usuarios
 * Vínculo com membro: mesmo padrão da pastoral (modal + lista + filtro local)
 */
(function () {
    function apiBase() {
        const path = window.location.pathname;
        let base = path.replace(/\/[^/]*\.php$/, '').replace(/\/index\.html$/, '');
        if (!base.endsWith('/api/')) {
            base = base + '/api/';
        }
        return base;
    }

    /** @type {{ mode: 'form'|'row', rowUserId: string|null, currentMembroId: string|null }} */
    let modVinculoCtx = { mode: 'form', rowUserId: null, currentMembroId: null };
    let membroSelecionadoModuloVinculo = null;
    /** Lista completa exibida no modal (após filtro de ocupação) */
    let membrosDisponiveisModuloVinculo = [];

    function notificar(msg, tipo) {
        if (typeof window.mostrarNotificacao === 'function') {
            window.mostrarNotificacao(msg, tipo || 'info');
        } else {
            alert(msg);
        }
    }

    async function jsonFetch(url, options = {}) {
        const headers = { Accept: 'application/json', ...(options.headers || {}) };
        if (options.body && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }
        const res = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers,
        });
        const ct = res.headers.get('content-type') || '';
        let body;
        if (ct.includes('application/json')) {
            body = await res.json();
        } else {
            body = { success: false, error: await res.text() };
        }
        if (!res.ok) {
            const err = new Error(body.error || body.message || 'Erro na requisição');
            err.status = res.status;
            err.body = body;
            throw err;
        }
        return body;
    }

    function escapeHtml(s) {
        if (!s) return '';
        return String(s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function nomeMembroLinha(m) {
        return m.nome_completo || m.apelido || m.nome || 'Sem nome';
    }

    /**
     * Membros ativos que ainda não estão vinculados a outra conta (exceto a conta em edição).
     */
    async function carregarMembrosDisponiveisParaVinculo() {
        const [resMembros, resContas] = await Promise.all([
            jsonFetch(`${apiBase()}membros?limit=2000&status=ativo`, { method: 'GET' }),
            jsonFetch(`${apiBase()}membros-modulo-usuarios`, { method: 'GET' }),
        ]);

        const todosMembros = resMembros.data?.data || resMembros.data || [];
        const contas = resContas.data || [];
        const ownerByMembro = {};
        contas.forEach((u) => {
            if (u.membro_id) {
                ownerByMembro[String(u.membro_id)] = String(u.id);
            }
        });

        const editingId = modVinculoCtx.rowUserId ? String(modVinculoCtx.rowUserId) : null;
        const currentMid = modVinculoCtx.currentMembroId ? String(modVinculoCtx.currentMembroId) : null;

        return todosMembros.filter((m) => {
            const mid = String(m.id);
            const owner = ownerByMembro[mid];
            if (!owner) return true;
            if (editingId && owner === editingId) return true;
            if (currentMid && mid === currentMid && owner === editingId) return true;
            return false;
        });
    }

    function preencherListaModalVinculoModulo(membros) {
        const container = document.getElementById('lista-membros-modulo-vinculo');
        if (!container) return;
        container.innerHTML = '';
        membros.forEach((membro) => {
            const item = document.createElement('div');
            item.className = 'member-item-select';
            item.onclick = () => selecionarMembroModuloVinculo(membro, item);
            const nome = nomeMembroLinha(membro);
            const email = membro.email ? `<br><small>${escapeHtml(membro.email)}</small>` : '';
            item.innerHTML = `<strong>${escapeHtml(nome)}</strong>${email}`;
            container.appendChild(item);
        });
    }

    function selecionarMembroModuloVinculo(membro, itemEl) {
        document.querySelectorAll('#lista-membros-modulo-vinculo .member-item-select').forEach((el) => {
            el.classList.remove('selected');
        });
        itemEl.classList.add('selected');
        membroSelecionadoModuloVinculo = membro;
    }

    window.filtrarMembrosModuloVinculo = function filtrarMembrosModuloVinculo() {
        const input = document.getElementById('busca-membro-modulo-vinculo');
        const q = (input && input.value ? input.value : '').toLowerCase().trim();
        const itens = document.querySelectorAll('#lista-membros-modulo-vinculo .member-item-select');
        itens.forEach((item) => {
            const texto = item.textContent.toLowerCase();
            item.style.display = !q || texto.includes(q) ? 'block' : 'none';
        });
    };

    window.abrirModalVinculoMembroModulo = async function abrirModalVinculoMembroModulo() {
        modVinculoCtx = {
            mode: 'form',
            rowUserId: null,
            currentMembroId: null,
        };
        membroSelecionadoModuloVinculo = null;

        const modal = document.getElementById('modal-vincular-membro-modulo');
        if (!modal) return;

        const busca = document.getElementById('busca-membro-modulo-vinculo');
        if (busca) busca.value = '';

        const lista = document.getElementById('lista-membros-modulo-vinculo');
        if (lista) {
            lista.innerHTML = '<div class="text-center" style="padding:1rem;"><i class="fas fa-spinner fa-spin"></i> Carregando…</div>';
        }

        modal.classList.add('active');

        try {
            membrosDisponiveisModuloVinculo = await carregarMembrosDisponiveisParaVinculo();
            if (!membrosDisponiveisModuloVinculo.length) {
                lista.innerHTML =
                    '<p class="text-muted" style="padding:1rem;">Nenhum membro disponível (todos já vinculados a outro login ou sem cadastros ativos).</p>';
                return;
            }
            preencherListaModalVinculoModulo(membrosDisponiveisModuloVinculo);
            filtrarMembrosModuloVinculo();
        } catch (e) {
            notificar(e.body?.error || e.message, 'error');
            lista.innerHTML = '<p class="text-muted" style="padding:1rem;">Erro ao carregar lista.</p>';
        }
    };

    /**
     * @param {HTMLButtonElement} btn
     */
    window.abrirModalVinculoMembroModuloNaLinha = async function (btn) {
        const tr = btn.closest('tr');
        if (!tr) return;
        const uid = tr.getAttribute('data-id');
        const hid = tr.querySelector('.mod-membro-id-row');
        const currentMid = hid && hid.value ? hid.value.trim() : null;

        modVinculoCtx = {
            mode: 'row',
            rowUserId: uid,
            currentMembroId: currentMid,
        };
        membroSelecionadoModuloVinculo = null;

        const modal = document.getElementById('modal-vincular-membro-modulo');
        if (!modal) return;

        const busca = document.getElementById('busca-membro-modulo-vinculo');
        if (busca) busca.value = '';

        const lista = document.getElementById('lista-membros-modulo-vinculo');
        if (lista) {
            lista.innerHTML = '<div class="text-center" style="padding:1rem;"><i class="fas fa-spinner fa-spin"></i> Carregando…</div>';
        }

        modal.classList.add('active');

        try {
            membrosDisponiveisModuloVinculo = await carregarMembrosDisponiveisParaVinculo();
            if (!membrosDisponiveisModuloVinculo.length) {
                lista.innerHTML =
                    '<p class="text-muted" style="padding:1rem;">Nenhum membro disponível para vínculo.</p>';
                return;
            }
            preencherListaModalVinculoModulo(membrosDisponiveisModuloVinculo);
            filtrarMembrosModuloVinculo();
        } catch (e) {
            notificar(e.body?.error || e.message, 'error');
            lista.innerHTML = '<p class="text-muted" style="padding:1rem;">Erro ao carregar lista.</p>';
        }
    };

    window.fecharModalVinculoMembroModulo = function fecharModalVinculoMembroModulo() {
        const modal = document.getElementById('modal-vincular-membro-modulo');
        if (modal) modal.classList.remove('active');
        membroSelecionadoModuloVinculo = null;
        modVinculoCtx = { mode: 'form', rowUserId: null, currentMembroId: null };
        const busca = document.getElementById('busca-membro-modulo-vinculo');
        if (busca) busca.value = '';
    };

    window.confirmarVinculoMembroModulo = async function confirmarVinculoMembroModulo() {
        if (!membroSelecionadoModuloVinculo) {
            notificar('Selecione um membro na lista.', 'warning');
            return;
        }

        const mid = membroSelecionadoModuloVinculo.id;
        const nome = nomeMembroLinha(membroSelecionadoModuloVinculo);

        if (modVinculoCtx.mode === 'form') {
            const hid = document.getElementById('mod-user-membro-id');
            const lbl = document.getElementById('mod-user-membro-label');
            if (hid) hid.value = mid;
            if (lbl) lbl.textContent = nome;
            fecharModalVinculoMembroModulo();
            notificar('Membro selecionado. Clique em Criar para concluir.', 'success');
            return;
        }

        if (modVinculoCtx.mode === 'row' && modVinculoCtx.rowUserId) {
            try {
                await jsonFetch(`${apiBase()}membros-modulo-usuarios/${modVinculoCtx.rowUserId}`, {
                    method: 'PUT',
                    body: JSON.stringify({ membro_id: mid }),
                });
                notificar('Membro vinculado com sucesso.', 'success');
                fecharModalVinculoMembroModulo();
                carregarModuloUsuariosLista();
            } catch (e) {
                notificar(e.body?.error || e.message, 'error');
            }
        }
    };

    window.limparVinculoMembroModuloForm = function limparVinculoMembroModuloForm() {
        const hid = document.getElementById('mod-user-membro-id');
        const lbl = document.getElementById('mod-user-membro-label');
        if (hid) hid.value = '';
        if (lbl) lbl.textContent = '—';
    };

    window.removerVinculoMembroModuloRow = async function removerVinculoMembroModuloRow(id) {
        if (!window.confirm('Remover o vínculo deste membro para esta conta?')) return;
        try {
            await jsonFetch(`${apiBase()}membros-modulo-usuarios/${id}`, {
                method: 'PUT',
                body: JSON.stringify({ membro_id: null }),
            });
            notificar('Vínculo removido.', 'success');
            carregarModuloUsuariosLista();
        } catch (e) {
            notificar(e.body?.error || e.message, 'error');
        }
    };

    function renderTabela(rows) {
        const tb = document.getElementById('tabela-modulo-usuarios-body');
        if (!tb) return;

        if (!rows.length) {
            tb.innerHTML = '<tr><td colspan="6" class="text-center">Nenhuma conta cadastrada.</td></tr>';
            return;
        }

        tb.innerHTML = rows
            .map((r) => {
                const membroNome = r.membro_nome ? escapeHtml(r.membro_nome) : '—';
                const membroId = r.membro_id ? escapeHtml(r.membro_id) : '';
                const ult = r.last_access ? escapeHtml(r.last_access) : '—';
                const admSel = r.papel === 'admin' ? 'selected' : '';
                const cordSel = r.papel === 'coordenador' ? 'selected' : '';
                const membroSel = r.papel === 'membro' ? 'selected' : '';
                const ativo = parseInt(r.ativo, 10) === 1;
                return `<tr data-id="${r.id}">
                    <td>
                        <input type="text" class="form-control mod-user-login-input" value="${escapeHtml(r.username)}" autocomplete="username" style="min-width:8rem;">
                        ${r.nome_exibicao ? `<br><small class="text-muted">${escapeHtml(r.nome_exibicao)}</small>` : ''}
                    </td>
                    <td>
                        <select class="form-select mod-user-papel-select" style="max-width:11rem;">
                            <option value="membro" ${membroSel}>Membro</option>
                            <option value="coordenador" ${cordSel}>Coordenador</option>
                            <option value="admin" ${admSel}>Administrador</option>
                        </select>
                    </td>
                    <td>
                        <span class="mod-membro-nome-text">${membroNome}</span>
                        <input type="hidden" class="mod-membro-id-row" value="${membroId}">
                        <div style="margin-top:0.35rem;display:flex;flex-wrap:wrap;gap:0.35rem;align-items:center;">
                            <button type="button" class="btn btn-sm btn-secondary" onclick="abrirModalVinculoMembroModuloNaLinha(this)">
                                <i class="fas fa-user-plus"></i> Escolher
                            </button>
                            ${membroId ? `<button type="button" class="btn btn-sm btn-link" onclick="removerVinculoMembroModuloRow(${r.id})">Remover vínculo</button>` : ''}
                        </div>
                    </td>
                    <td><input type="checkbox" class="mod-user-ativo-cb" ${ativo ? 'checked' : ''}></td>
                    <td><small>${ult}</small></td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-primary btn-sm" onclick="salvarModuloUsuarioRow(${r.id})">Salvar</button>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="novaSenhaModuloUsuario(${r.id})">Senha</button>
                    </td>
                </tr>`;
            })
            .join('');
    }

    window.carregarModuloUsuariosLista = async function carregarModuloUsuariosLista() {
        const tb = document.getElementById('tabela-modulo-usuarios-body');
        if (!tb) return;
        if (!window.PermissionsManager || !PermissionsManager.permissions.modulo_usuarios.manage) {
            tb.innerHTML = '<tr><td colspan="6" class="text-center">Acesso restrito a administradores.</td></tr>';
            return;
        }

        tb.innerHTML = '<tr><td colspan="6" class="text-center"><i class="fas fa-spinner fa-spin"></i> Carregando…</td></tr>';

        try {
            const data = await jsonFetch(`${apiBase()}membros-modulo-usuarios`, { method: 'GET' });
            renderTabela(data.data || []);
        } catch (e) {
            const msg = e.body && e.body.error ? e.body.error : e.message;
            tb.innerHTML = `<tr><td colspan="6" class="text-center" style="color:#b00;">${escapeHtml(msg)}</td></tr>`;
            notificar(msg, 'error');
        }
    };

    window.criarModuloUsuario = async function criarModuloUsuario() {
        if (!PermissionsManager.permissions.modulo_usuarios.manage) {
            notificar('Sem permissão.', 'error');
            return;
        }
        const username = (document.getElementById('mod-user-username') || {}).value.trim();
        const password = (document.getElementById('mod-user-password') || {}).value;
        const papel = (document.getElementById('mod-user-papel') || {}).value;
        const nome_exibicao = (document.getElementById('mod-user-nome') || {}).value.trim();
        const email = (document.getElementById('mod-user-email') || {}).value.trim();
        const membro_id = (document.getElementById('mod-user-membro-id') || {}).value.trim() || null;

        try {
            await jsonFetch(`${apiBase()}membros-modulo-usuarios`, {
                method: 'POST',
                body: JSON.stringify({
                    username,
                    password,
                    papel,
                    nome_exibicao: nome_exibicao || null,
                    email: email || null,
                    membro_id,
                }),
            });
            notificar('Usuário criado.', 'success');
            document.getElementById('mod-user-username').value = '';
            document.getElementById('mod-user-password').value = '';
            document.getElementById('mod-user-nome').value = '';
            document.getElementById('mod-user-email').value = '';
            limparVinculoMembroModuloForm();
            carregarModuloUsuariosLista();
        } catch (e) {
            notificar(e.body?.error || e.message, 'error');
        }
    };

    window.salvarModuloUsuarioRow = async function salvarModuloUsuarioRow(id) {
        const tr = document.querySelector(`tr[data-id="${id}"]`);
        if (!tr) return;
        const username = tr.querySelector('.mod-user-login-input')?.value.trim() || '';
        const papel = tr.querySelector('.mod-user-papel-select').value;
        const ativo = tr.querySelector('.mod-user-ativo-cb').checked;
        const membroIdRaw = tr.querySelector('.mod-membro-id-row').value.trim();

        if (username.length < 3) {
            notificar('O login deve ter pelo menos 3 caracteres.', 'error');
            return;
        }

        const payload = { username, papel, ativo };
        if (membroIdRaw === '') {
            payload.membro_id = null;
        } else {
            payload.membro_id = membroIdRaw;
        }

        try {
            await jsonFetch(`${apiBase()}membros-modulo-usuarios/${id}`, {
                method: 'PUT',
                body: JSON.stringify(payload),
            });
            notificar('Alterações salvas.', 'success');
            carregarModuloUsuariosLista();
        } catch (e) {
            notificar(e.body?.error || e.message, 'error');
        }
    };

    window.novaSenhaModuloUsuario = async function novaSenhaModuloUsuario(id) {
        const pwd = prompt('Nova senha (mín. 4 caracteres):');
        if (pwd === null) return;
        if (pwd.length < 4) {
            notificar('Senha muito curta.', 'error');
            return;
        }
        try {
            await jsonFetch(`${apiBase()}membros-modulo-usuarios/${id}`, {
                method: 'PUT',
                body: JSON.stringify({ password: pwd }),
            });
            notificar('Senha atualizada.', 'success');
        } catch (e) {
            notificar(e.body?.error || e.message, 'error');
        }
    };

    window.addEventListener('permissionsInitialized', (ev) => {
        const manage = ev.detail && ev.detail.permissions && ev.detail.permissions.modulo_usuarios
            ? ev.detail.permissions.modulo_usuarios.manage
            : false;
        if (manage) {
            carregarModuloUsuariosLista();
        }
    });
})();

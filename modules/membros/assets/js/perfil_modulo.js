/**
 * Aba Meu perfil — conta do módulo + cadastro de membro vinculado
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

    async function jsonFetch(url, options = {}) {
        const headers = { Accept: 'application/json', ...(options.headers || {}) };
        if (options.body && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }
        const res = await fetch(url, { credentials: 'same-origin', ...options, headers });
        const ct = res.headers.get('content-type') || '';
        const body = ct.includes('application/json') ? await res.json() : { error: await res.text() };
        if (!res.ok) {
            const err = new Error(body.error || body.message || 'Erro');
            err.body = body;
            throw err;
        }
        return body;
    }

    function notif(msg, tipo) {
        if (typeof window.mostrarNotificacao === 'function') {
            window.mostrarNotificacao(msg, tipo || 'info');
        } else {
            alert(msg);
        }
    }

    function fillConta(d) {
        document.getElementById('perfil-username').textContent = d.username || '—';
        document.getElementById('perfil-papel-label').textContent = d.papel_label || '—';
        document.getElementById('perfil-auth-source').textContent =
            d.has_unified_link
                ? 'Conta do módulo (sincronizada com login unificado)'
                : (d.auth_source === 'membros_modulo' ? 'Conta do módulo' : 'Conta global (users)');
        document.getElementById('perfil-nome-exibicao').value = d.nome_exibicao || '';
        document.getElementById('perfil-email-conta').value = d.email || '';
        const la = document.getElementById('perfil-last-access');
        if (la) {
            la.textContent = d.last_access ? `Último acesso: ${d.last_access}` : '';
        }
    }

    function fillMembro(payload) {
        const wrap = document.getElementById('perfil-membro-card');
        const hint = document.getElementById('perfil-membro-sem-vinculo');
        const form = document.getElementById('perfil-membro-form');
        if (!wrap || !form) return;

        if (!payload.vinculado || !payload.membro) {
            wrap.style.display = 'block';
            hint.style.display = 'block';
            form.style.display = 'none';
            return;
        }
        hint.style.display = 'none';
        form.style.display = 'block';
        wrap.style.display = 'block';
        const m = payload.membro;
        const set = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.value = val != null ? val : '';
        };
        set('pf-m-status', m.status);
        set('pf-m-data-entrada', m.data_entrada);
        set('pf-m-comunidade', m.comunidade_ou_capelania);
        set('pf-m-nome', m.nome_completo);
        set('pf-m-apelido', m.apelido);
        set('pf-m-email', m.email);
        set('pf-m-celular', m.celular_whatsapp);
        set('pf-m-telefone', m.telefone_fixo);
        set('pf-m-rua', m.rua);
        set('pf-m-numero', m.numero);
        set('pf-m-bairro', m.bairro);
        set('pf-m-cidade', m.cidade);
        set('pf-m-uf', m.uf);
        set('pf-m-cep', m.cep);
        set('pf-m-obs', m.observacoes_pastorais);
    }

    window.carregarPerfilModulo = async function carregarPerfilModulo() {
        try {
            const conta = await jsonFetch(`${apiBase()}perfil/conta`, { method: 'GET' });
            fillConta(conta.data || {});

            const membro = await jsonFetch(`${apiBase()}perfil/meu-membro`, { method: 'GET' });
            fillMembro(membro.data || { vinculado: false });
        } catch (e) {
            notif(e.message || 'Erro ao carregar perfil', 'error');
        }
    };

    window.salvarPerfilConta = async function salvarPerfilConta() {
        const nome_exibicao = document.getElementById('perfil-nome-exibicao').value.trim();
        const email = document.getElementById('perfil-email-conta').value.trim();
        const current_password = document.getElementById('perfil-senha-atual').value;
        const new_password = document.getElementById('perfil-senha-nova').value;
        const body = { nome_exibicao, email };
        if (new_password) {
            body.current_password = current_password;
            body.new_password = new_password;
        }
        try {
            await jsonFetch(`${apiBase()}perfil/conta`, { method: 'PUT', body: JSON.stringify(body) });
            notif('Dados da conta atualizados.', 'success');
            document.getElementById('perfil-senha-atual').value = '';
            document.getElementById('perfil-senha-nova').value = '';
            carregarPerfilModulo();
        } catch (e) {
            notif(e.body?.error || e.message, 'error');
        }
    };

    window.salvarPerfilMembro = async function salvarPerfilMembro() {
        const payload = {
            nome_completo: document.getElementById('pf-m-nome').value.trim(),
            apelido: document.getElementById('pf-m-apelido').value.trim(),
            email: document.getElementById('pf-m-email').value.trim(),
            celular_whatsapp: document.getElementById('pf-m-celular').value.trim(),
            telefone_fixo: document.getElementById('pf-m-telefone').value.trim(),
            rua: document.getElementById('pf-m-rua').value.trim(),
            numero: document.getElementById('pf-m-numero').value.trim(),
            bairro: document.getElementById('pf-m-bairro').value.trim(),
            cidade: document.getElementById('pf-m-cidade').value.trim(),
            uf: document.getElementById('pf-m-uf').value.trim(),
            cep: document.getElementById('pf-m-cep').value.trim(),
            observacoes_pastorais: document.getElementById('pf-m-obs').value.trim(),
            comunidade_ou_capelania: document.getElementById('pf-m-comunidade').value.trim(),
        };
        try {
            await jsonFetch(`${apiBase()}perfil/meu-membro`, { method: 'PUT', body: JSON.stringify(payload) });
            notif('Cadastro atualizado.', 'success');
            carregarPerfilModulo();
        } catch (e) {
            notif(e.body?.error || e.message, 'error');
        }
    };
})();

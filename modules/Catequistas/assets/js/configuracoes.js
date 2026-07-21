/**
 * Gerenciamento de Usuários - Configurações
 */

let usuarios = [];

const CTQ_TIPOS_COORD_CATEQUISTA = [
    { v: 'coordenador', l: 'Coordenador' },
    { v: 'catequista', l: 'Catequista' }
];
const CTQ_TIPOS_COMPLETOS_ADMIN = [
    { v: 'admin', l: 'Administrador' },
    { v: 'gerente', l: 'Gerente' },
    { v: 'coordenador', l: 'Coordenador' },
    { v: 'catequista', l: 'Catequista' }
];

function montarOpcoesTipoUsuario(editandoUsuarioExistente) {
    const sel = document.getElementById('tipo_usuario');
    if (!sel) return;
    const adminLogado = window.usuarioLogadoTipo === 'admin';
    const lista = editandoUsuarioExistente && adminLogado ? CTQ_TIPOS_COMPLETOS_ADMIN : CTQ_TIPOS_COORD_CATEQUISTA;
    sel.innerHTML = lista.map((o) => `<option value="${o.v}">${o.l}</option>`).join('');
}

function definirTipoUsuarioSeguro(valor) {
    const sel = document.getElementById('tipo_usuario');
    if (!sel) return;
    if (!valor) {
        sel.value = 'coordenador';
        return;
    }
    const ok = [...sel.options].some((o) => o.value === valor);
    sel.value = ok ? valor : 'coordenador';
}

/**
 * Mantém área coerente com o tipo e com permissões do usuário logado.
 * @param {string} [preferida] Preferência inicial (edição ou área do coordenador)
 */
function aplicarRegrasAreaPorTipo(preferida) {
    const areaSel = document.getElementById('area_acesso');
    const tipoSel = document.getElementById('tipo_usuario');
    if (!areaSel || !tipoSel) return;

    const tipo = tipoSel.value;
    const adminLogado = window.usuarioLogadoTipo === 'admin';

    let use = typeof preferida === 'string' && preferida !== '' ? preferida : areaSel.value;

    if (tipo === 'admin') {
        areaSel.innerHTML = '<option value="geral">Geral</option>';
        areaSel.value = 'geral';
        areaSel.disabled = true;
        return;
    }

    areaSel.disabled = false;
    const opts = ['<option value="crisma">Crisma</option>', '<option value="catequese">Catequese</option>'];
    if (adminLogado) opts.push('<option value="geral">Geral</option>');
    areaSel.innerHTML = opts.join('');

    const permitidas = adminLogado ? ['crisma', 'catequese', 'geral'] : ['crisma', 'catequese'];

    if (!permitidas.includes(use)) {
        use = adminLogado ? 'crisma' : ((window.areaAcessoLogado === 'catequese') ? 'catequese' : 'crisma');
    }
    areaSel.value = permitidas.includes(use) ? use : 'crisma';
}

function atualizarReadonlyNomeCampoModal() {
    const nomeEl = document.getElementById('nome_completo');
    if (!nomeEl) return;
    const isNovo = !document.getElementById('usuario_id').value;
    const tipo = document.getElementById('tipo_usuario').value;
    nomeEl.readOnly = isNovo ? true : !['admin', 'gerente'].includes(tipo);
}

/**
 * Travamento só no cliente quando é o último administrador ativo na lista atual.
 */
function ehUltimoAdminAtivo(editandoUsuario) {
    const admins = usuarios.filter((u) => u.tipo_usuario === 'admin' && Number(u.ativo) === 1);
    if (admins.length !== 1) return false;
    return String(admins[0].id) === String(editandoUsuario.id);
}

function atualizarUIBloqueioUltimoAdmin(usuarioOuNull) {
    const selTipo = document.getElementById('tipo_usuario');
    const chkAtivo = document.getElementById('ativo');
    const aviso = document.getElementById('avisoUltimoAdmin');
    const travar = !!usuarioOuNull && ehUltimoAdminAtivo(usuarioOuNull);
    if (selTipo) selTipo.disabled = !!travar;
    if (chkAtivo) chkAtivo.disabled = !!travar;
    if (aviso) {
        aviso.style.display = travar ? 'block' : 'none';
        aviso.textContent = travar
            ? 'É o único administrador ativo: crie ou ative outro administrador antes de mudar o tipo ou desativar esta conta.'
            : '';
    }
}

// Carrega usuários ao carregar a página
document.addEventListener('DOMContentLoaded', function() {
    carregarUsuarios();
    inicializarAutocompleteMembro();
    
    // Fecha modal de confirmação ao clicar fora
    const modalConfirmacao = document.getElementById('modalConfirmarExclusao');
    if (modalConfirmacao) {
        modalConfirmacao.addEventListener('click', function(e) {
            if (e.target === modalConfirmacao) {
                fecharModalConfirmacao();
            }
        });
    }
    
    // Fecha modal ao pressionar ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('modalConfirmarExclusao');
            if (modal && modal.classList.contains('active')) {
                fecharModalConfirmacao();
            }
        }
    });
});

/**
 * Carrega lista de usuários
 */
async function carregarUsuarios() {
    const lista = document.getElementById('usuariosList');
    
    try {
        const response = await fetch('../controllers/listar_usuarios.php');
        const data = await response.json();
        
        if (data.success) {
            usuarios = data.data;
            renderizarUsuarios(usuarios);
        } else {
            lista.innerHTML = `<div class="erro-usuarios">Erro ao carregar usuários: ${data.message}</div>`;
        }
    } catch (error) {
        lista.innerHTML = `<div class="erro-usuarios">Erro ao carregar usuários: ${error.message}</div>`;
    }
}

/**
 * Renderiza lista de usuários
 */
function renderizarUsuarios(usuariosList) {
    const lista = document.getElementById('usuariosList');
    
    if (usuariosList.length === 0) {
        lista.innerHTML = '<div class="sem-usuarios">Nenhum usuário cadastrado</div>';
        return;
    }
    
    lista.innerHTML = usuariosList.map(usuario => `
        <div class="usuario-item ${usuario.ativo == 0 ? 'inativo' : ''}">
            <div class="usuario-info">
                <div class="usuario-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="usuario-detalhes">
                    <h4>${escapeHtml(usuario.nome_completo)}</h4>
                    <p>
                        <span class="usuario-login">@${escapeHtml(usuario.usuario)}</span>
                        <span class="usuario-tipo">${getTipoLabel(usuario.tipo_usuario)}</span>
                        <span class="usuario-tipo">${getAreaLabel(usuario.area_acesso || 'crisma')}</span>
                        ${usuario.membro_id
        ? `<span class="usuario-vinculo-membro" title="Vinculado ao cadastro Membros"><i class="fas fa-link"></i>${escapeHtml(usuario.membro_nome_completo || 'Membro')}</span>`
        : (usuario.tipo_usuario !== 'admin' ? `<span class="usuario-sem-vinculo"><i class="fas fa-unlink"></i>Sem vínculo Membros</span>` : '')}
                        ${usuario.email ? `<span class="usuario-email">${escapeHtml(usuario.email)}</span>` : ''}
                    </p>
                </div>
            </div>
            <div class="usuario-status">
                ${usuario.ativo == 1 
                    ? '<span class="status-badge status-ativo"><i class="fas fa-check-circle"></i> Ativo</span>'
                    : '<span class="status-badge status-inativo"><i class="fas fa-times-circle"></i> Inativo</span>'
                }
            </div>
            <div class="usuario-actions">
                <button class="btn-editar-usuario" onclick="editarUsuario(${usuario.id})" title="Editar">
                    <i class="fas fa-edit"></i>
                </button>
                ${usuario.id != getUsuarioLogadoId() 
                    ? `<button class="btn-excluir-usuario" onclick="excluirUsuario(${usuario.id})" title="Excluir permanentemente">
                        <i class="fas fa-trash"></i>
                    </button>`
                    : ''
                }
            </div>
        </div>
    `).join('');
}

/**
 * Abre modal para criar novo usuário
 */
function abrirModalUsuario() {
    const modal = document.getElementById('modalUsuario');
    const titulo = document.getElementById('modalUsuarioTitulo');
    const form = document.getElementById('formUsuario');
    const grupoImportacaoCSV = document.getElementById('grupoImportacaoCSV');
    
    // Reseta flag de edição do próprio admin
    window.editandoProprioAdmin = false;
    
    titulo.textContent = 'Novo Usuário';
    form.reset();
    document.getElementById('usuario_id').value = '';
    document.getElementById('usuario').disabled = false;

    montarOpcoesTipoUsuario(false);
    definirTipoUsuarioSeguro('coordenador');
    aplicarRegrasAreaPorTipo(window.usuarioLogadoTipo === 'admin' ? 'crisma' : (window.areaAcessoLogado || 'crisma'));

    atualizarUIBloqueioUltimoAdmin(null);
    membroSugestoesOcultar(true);
    esconderResumoMembro();
    atualizarReadonlyNomeCampoModal();
    document.getElementById('senha').required = true;
    document.getElementById('senhaObrigatoria').style.display = 'inline';
    
    // Mostra seção de permissões ao criar novo usuário
    const permissoesSection = document.getElementById('permissoesSection');
    if (permissoesSection) {
        permissoesSection.style.display = 'block';
    }
    
    // Ocultar grupo de importação CSV ao criar novo usuário (só aparece na edição)
    if (grupoImportacaoCSV) {
        grupoImportacaoCSV.style.display = 'none';
    }
    
    // Reseta permissões para padrão
    resetarPermissoes();
    
    // Quando tipo mudar, aplica regras específicas
    const tipoSelect = document.getElementById('tipo_usuario');
    tipoSelect.removeEventListener('change', handleTipoChange);
    tipoSelect.addEventListener('change', handleTipoChange);
    
    // Aplica regras imediatamente baseado no tipo padrão (coordenador)
    handleTipoChange.call(tipoSelect);
    
    modal.classList.add('active');
}

function handleTipoChange() {
    const tipo = this.value;
    const excluirCrismandoCheckbox = document.querySelector('input[name="permissoes[excluir_crismando]"]');
    const excluirEncontroCheckbox = document.querySelector('input[name="permissoes[excluir_encontro]"]');
    const permissoesSection = document.getElementById('permissoesSection');
    const checkboxesImportar = document.querySelectorAll('.checkbox-importar-csv');
    
    // Se está editando o próprio admin, não faz nada (mantém oculto)
    if (window.editandoProprioAdmin) {
        if (permissoesSection) {
            permissoesSection.style.display = 'none';
        }
        aplicarRegrasAreaPorTipo();
        atualizarReadonlyNomeCampoModal();
        return;
    }
    
    // Mostra a seção de permissões
    if (permissoesSection) {
        permissoesSection.style.display = 'block';
    }
    
    // Sempre ocultar checkboxes de importação CSV (apenas admin tem acesso a isso)
    checkboxesImportar.forEach(label => {
        label.style.display = 'none';
    });
    
    // Catequista não pode excluir crismando nem encontro
    if (tipo === 'catequista') {
        if (excluirCrismandoCheckbox) excluirCrismandoCheckbox.checked = false;
        if (excluirEncontroCheckbox) excluirEncontroCheckbox.checked = false;
        if (excluirCrismandoCheckbox) excluirCrismandoCheckbox.disabled = true;
        if (excluirEncontroCheckbox) excluirEncontroCheckbox.disabled = true;
    } else {
        if (excluirCrismandoCheckbox) excluirCrismandoCheckbox.disabled = false;
        if (excluirEncontroCheckbox) excluirEncontroCheckbox.disabled = false;
    }

    aplicarRegrasAreaPorTipo();
    atualizarReadonlyNomeCampoModal();
}

/**
 * Fecha modal de usuário
 */
function fecharModalUsuario() {
    const modal = document.getElementById('modalUsuario');
    modal.classList.remove('active');
    membroSugestoesOcultar(true);
    const areaSel = document.getElementById('area_acesso');
    if (areaSel) {
        areaSel.disabled = false;
    }

    atualizarUIBloqueioUltimoAdmin(null);
    
    // Reseta flag de edição do próprio admin
    window.editandoProprioAdmin = false;
}

/**
 * Edita um usuário
 */
async function editarUsuario(usuarioId) {
    const usuario = usuarios.find(u => u.id == usuarioId);
    if (!usuario) return;
    
    const modal = document.getElementById('modalUsuario');
    const titulo = document.getElementById('modalUsuarioTitulo');
    const form = document.getElementById('formUsuario');
    const permissoesSection = document.getElementById('permissoesSection');
    const grupoImportacaoCSV = document.getElementById('grupoImportacaoCSV');
    const usuarioLogadoId = window.usuarioLogadoId;
    const usuarioLogadoTipo = window.usuarioLogadoTipo || '';
    
    titulo.textContent = 'Editar Usuário';
    form.reset();

    montarOpcoesTipoUsuario(true);
    
    // Preenche dados do usuário
    document.getElementById('usuario_id').value = usuario.id;
    document.getElementById('usuario').value = usuario.usuario;
    document.getElementById('usuario').disabled = false; // Permite alterar login
    const nomeCompletoCampo = document.getElementById('nome_completo');
    nomeCompletoCampo.value = usuario.nome_completo || '';
    definirTipoUsuarioSeguro(usuario.tipo_usuario || 'coordenador');
    aplicarRegrasAreaPorTipo(usuario.area_acesso || 'crisma');
    atualizarReadonlyNomeCampoModal();

    const hidMembro = document.getElementById('membro_id');
    const inpBuscaMembro = document.getElementById('busca_membro');
    if (hidMembro) {
        hidMembro.value = usuario.membro_id || '';
    }
    if (inpBuscaMembro) {
        inpBuscaMembro.value = usuario.membro_nome_completo || (usuario.membro_id ? usuario.nome_completo : '') || '';
    }
    membroSugestoesOcultar(true);
    if (usuario.membro_id) {
        membroMostrarResumoDeListaUsuario(usuario);
    } else {
        esconderResumoMembro();
    }
    document.getElementById('email').value = usuario.email || '';
    document.getElementById('ativo').checked = usuario.ativo == 1;
    document.getElementById('senha').required = false;
    document.getElementById('senhaObrigatoria').style.display = 'none';
    
    // Se o usuário sendo editado é o próprio admin logado, oculta TODA a seção de permissões
    const isProprioAdmin = usuario.id == usuarioLogadoId && usuarioLogadoTipo === 'admin';
    
    // Guarda se é o próprio admin para uso em handleTipoChange
    window.editandoProprioAdmin = isProprioAdmin;
    
    if (isProprioAdmin) {
        // Admin editando a si mesmo - oculta TUDO
        if (permissoesSection) {
            permissoesSection.style.display = 'none';
        }
        if (grupoImportacaoCSV) {
            grupoImportacaoCSV.style.display = 'none';
        }
    } else {
        // Mostra a seção de permissões para outros usuários
        if (permissoesSection) {
            permissoesSection.style.display = 'block';
        }
        
        // Mostra o grupo de importação CSV apenas se o admin está editando outro usuário
        if (grupoImportacaoCSV && usuarioLogadoTipo === 'admin') {
            grupoImportacaoCSV.style.display = 'block';
        }
        
        // Preenche permissões apenas se não for o próprio admin
        preencherPermissoes(usuario);
    }
    
    // Quando tipo mudar, aplica regras específicas
    const tipoSelect = document.getElementById('tipo_usuario');
    tipoSelect.removeEventListener('change', handleTipoChange);
    tipoSelect.addEventListener('change', handleTipoChange);
    
    // NÃO chama handleTipoChange se for o próprio admin (para não sobrescrever o display:none)
    if (!isProprioAdmin) {
        handleTipoChange.call(tipoSelect);
    }

    atualizarUIBloqueioUltimoAdmin(usuario);

    modal.classList.add('active');
}

/**
 * Preenche permissões no formulário
 */
function preencherPermissoes(usuario) {
    const permissoes = [
        'acesso_dashboard', 'acesso_lista_presenca', 'acesso_encontros',
        'acesso_documentacao', 'acesso_configuracoes',
        'mostrar_importar_csv_documentacao', 'mostrar_importar_csv_presenca',
        'criar_crismando', 'editar_crismando',
        'excluir_crismando', 'criar_encontro', 'editar_encontro',
        'excluir_encontro', 'marcar_presenca', 'concluir_encontro'
    ];
    
    permissoes.forEach(perm => {
        const checkbox = document.querySelector(`input[name="permissoes[${perm}]"]`);
        if (checkbox) {
            checkbox.checked = usuario[perm] == 1;
            // Se for catequista, desabilita checkboxes de excluir
            if (usuario.tipo_usuario === 'catequista' && (perm === 'excluir_crismando' || perm === 'excluir_encontro')) {
                checkbox.disabled = true;
            } else {
                checkbox.disabled = false;
            }
        }
    });
}

/**
 * Reseta permissões para padrão
 */
function resetarPermissoes() {
    const tipo = document.getElementById('tipo_usuario').value;
    
    const permissoes = [
        'acesso_dashboard', 'acesso_lista_presenca', 'acesso_encontros',
        'acesso_documentacao',
        'criar_crismando', 'editar_crismando', 'criar_encontro',
        'editar_encontro', 'marcar_presenca', 'concluir_encontro'
    ];
    
    permissoes.forEach(perm => {
        const checkbox = document.querySelector(`input[name="permissoes[${perm}]"]`);
        if (checkbox) checkbox.checked = true;
    });
    
    // Desmarca permissões restritas
    document.querySelector('input[name="permissoes[acesso_configuracoes]"]').checked = false;
    
    // Desmarca permissões de importação CSV (por padrão, novos usuários não veem)
    const mostrarImportarDoc = document.querySelector('input[name="permissoes[mostrar_importar_csv_documentacao]"]');
    const mostrarImportarPresenca = document.querySelector('input[name="permissoes[mostrar_importar_csv_presenca]"]');
    if (mostrarImportarDoc) mostrarImportarDoc.checked = false;
    if (mostrarImportarPresenca) mostrarImportarPresenca.checked = false;
    
    // Catequista não pode excluir
    const excluirCrismando = document.querySelector('input[name="permissoes[excluir_crismando]"]');
    const excluirEncontro = document.querySelector('input[name="permissoes[excluir_encontro]"]');
    
    if (tipo === 'catequista') {
        if (excluirCrismando) {
            excluirCrismando.checked = false;
            excluirCrismando.disabled = true;
        }
        if (excluirEncontro) {
            excluirEncontro.checked = false;
            excluirEncontro.disabled = true;
        }
    } else {
        if (excluirCrismando) {
            excluirCrismando.checked = false;
            excluirCrismando.disabled = false;
        }
        if (excluirEncontro) {
            excluirEncontro.checked = false;
            excluirEncontro.disabled = false;
        }
    }
}

function esconderResumoMembro() {
    const panel = document.getElementById('membro_resumo');
    if (panel) panel.style.display = 'none';
}

/** Autocomplete membros: lista em position:fixed para não ficar atrás dos próximos campos/recorte por overflow no modal */
let membroSugReposRaf = 0;
let membroSugScrollTarget = null;
let membroSugReposHandler = null;

function membroSugestoesResetEstilo(box) {
    box.style.position = '';
    box.style.left = '';
    box.style.right = '';
    box.style.top = '';
    box.style.width = '';
    box.style.maxHeight = '';
    box.style.zIndex = '';
}

function membroSugestoesDesativarRepos() {
    if (membroSugReposRaf) {
        cancelAnimationFrame(membroSugReposRaf);
        membroSugReposRaf = 0;
    }
    if (membroSugReposHandler && membroSugScrollTarget) {
        membroSugScrollTarget.removeEventListener('scroll', membroSugReposHandler);
    }
    if (membroSugReposHandler) {
        window.removeEventListener('resize', membroSugReposHandler);
        window.removeEventListener('scroll', membroSugReposHandler, true);
    }
    membroSugScrollTarget = null;
    membroSugReposHandler = null;
}

function membroPosicionarSugestoes() {
    const inp = document.getElementById('busca_membro');
    const box = document.getElementById('lista_sugestoes_membro');
    if (!inp || !box || box.hidden) return;
    const r = inp.getBoundingClientRect();
    if (!r.width && !r.height) return;

    const pad = 8;
    let left = r.left;
    let width = r.width;
    if (left + width > window.innerWidth - pad) {
        width = Math.max(160, window.innerWidth - pad * 2);
        left = Math.max(pad, (window.innerWidth - width) / 2);
    }
    const abaixo = window.innerHeight - r.bottom - pad;
    const maxH = Math.min(260, Math.max(80, abaixo));

    box.style.position = 'fixed';
    box.style.left = `${left}px`;
    box.style.top = `${r.bottom + 4}px`;
    box.style.width = `${width}px`;
    box.style.right = 'auto';
    box.style.zIndex = '11000';
    box.style.maxHeight = `${maxH}px`;
}

function membroSugestoesRegistrarRepos() {
    membroSugestoesDesativarRepos();
    membroSugReposHandler = function () {
        if (membroSugReposRaf) return;
        membroSugReposRaf = requestAnimationFrame(function () {
            membroSugReposRaf = 0;
            membroPosicionarSugestoes();
        });
    };
    membroSugScrollTarget = document.querySelector('#modalUsuario .modal-usuario-body');
    if (membroSugScrollTarget) {
        membroSugScrollTarget.addEventListener('scroll', membroSugReposHandler, { passive: true });
    }
    window.addEventListener('resize', membroSugReposHandler);
    window.addEventListener('scroll', membroSugReposHandler, true);
}

function membroSugestoesExibir(box) {
    box.hidden = false;
    membroPosicionarSugestoes();
    requestAnimationFrame(function () {
        membroPosicionarSugestoes();
    });
    membroSugestoesRegistrarRepos();
}

function membroSugestoesOcultar(limpar) {
    membroSugestoesDesativarRepos();
    const box = document.getElementById('lista_sugestoes_membro');
    if (!box) return;
    box.hidden = true;
    membroSugestoesResetEstilo(box);
    if (limpar) box.innerHTML = '';
}

function membroPreencherResumoHtml(m) {
    const sexoRaw = (m.sexo || '').toString().toLowerCase();
    const sexoLabel = sexoRaw === 'm' || sexoRaw === 'masculino' ? 'Masculino'
        : sexoRaw === 'f' || sexoRaw === 'feminino' ? 'Feminino' : escapeHtml(sexoRaw || '—');
    const cel = escapeHtml((m.celular_whatsapp || m.telefone_fixo || '').toString()) || '—';
    const cpf = escapeHtml((m.cpf || '').toString()) || '—';
    const nome = escapeHtml((m.nome_completo || '').toString()) || '—';
    return (
        `<div><strong>Nome:</strong> ${nome}</div>` +
        `<div><strong>CPF:</strong> ${cpf} &nbsp; <strong>Sexo:</strong> ${sexoLabel}</div>` +
        `<div><strong>Celular:</strong> ${cel}</div>`
    );
}

function membroMostrarPainel(html) {
    const panel = document.getElementById('membro_resumo');
    if (!panel) return;
    panel.innerHTML = html;
    panel.style.display = 'block';
}

function membroMostrarResumoDeListaUsuario(u) {
    membroMostrarPainel(membroPreencherResumoHtml({
        nome_completo: u.membro_nome_completo,
        cpf: u.membro_cpf,
        sexo: u.membro_sexo,
        celular_whatsapp: u.membro_celular,
        telefone_fixo: u.membro_telefone,
    }));
}

function selecionarMembroCtq(m) {
    const hid = document.getElementById('membro_id');
    const inp = document.getElementById('busca_membro');
    const nomeEl = document.getElementById('nome_completo');
    if (hid) hid.value = m.id || '';
    if (inp) inp.value = m.nome_completo || '';
    if (nomeEl) nomeEl.value = m.nome_completo || '';
    membroSugestoesOcultar(true);
    membroMostrarPainel(membroPreencherResumoHtml(m));
}

/**
 * Autocomplete membros_membros (mesmo endpoint do Café, adaptado).
 */
function inicializarAutocompleteMembro() {
    const inp = document.getElementById('busca_membro');
    const hid = document.getElementById('membro_id');
    const box = document.getElementById('lista_sugestoes_membro');
    if (!inp || !hid || !box) return;

    let timer;
    inp.addEventListener('input', function () {
        hid.value = '';
        esconderResumoMembro();
        const q = this.value.trim();
        clearTimeout(timer);
        if (q.length < 2) {
            membroSugestoesOcultar(true);
            return;
        }
        timer = setTimeout(async () => {
            try {
                const r = await fetch('../controllers/buscar_membros.php?q=' + encodeURIComponent(q));
                const j = await r.json();
                box.innerHTML = '';
                if (!j.success || !j.data || !j.data.length) {
                    const msg = document.createElement('div');
                    msg.className = 'membro-msg';
                    msg.textContent = j.message && !j.success ? j.message : 'Nenhum membro encontrado';
                    box.appendChild(msg);
                    membroSugestoesExibir(box);
                    return;
                }
                j.data.forEach((m) => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'membro-item';
                    b.setAttribute('role', 'option');
                    b.addEventListener('mousedown', (e) => e.preventDefault());
                    const nome = escapeHtml(m.nome_completo || '');
                    const cpfMeta = escapeHtml((m.cpf || '').toString());
                    b.innerHTML = `<strong>${nome}</strong><div class="meta">${cpfMeta}</div>`;
                    b.addEventListener('click', () => selecionarMembroCtq(m));
                    box.appendChild(b);
                });
                membroSugestoesExibir(box);
            } catch (err) {
                box.innerHTML = '';
                const msg = document.createElement('div');
                msg.className = 'membro-msg';
                msg.textContent = 'Erro ao buscar membros';
                box.appendChild(msg);
                membroSugestoesExibir(box);
            }
        }, 280);
    });

    inp.addEventListener('focus', function () {
        if (!box.hidden && box.childNodes.length) {
            membroSugestoesExibir(box);
        }
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.membro-link-group')) {
            membroSugestoesOcultar(false);
        }
    });
}

/**
 * Salva usuário (cria ou atualiza)
 */
async function salvarUsuario() {
    const usuarioId = document.getElementById('usuario_id').value;
    
    const tipoForm = document.getElementById('tipo_usuario').value;
    const membroOpcional = ['admin', 'gerente'].includes(tipoForm);
    const membroId = document.getElementById('membro_id') ? document.getElementById('membro_id').value.trim() : '';
    if (!membroOpcional && !membroId) {
        mostrarMensagem('Selecione um membro na lista de sugestões (cadastro Membros).', 'error');
        return;
    }

    const dados = {
        usuario: document.getElementById('usuario').value,
        membro_id: membroId,
        nome_completo: document.getElementById('nome_completo').value,
        email: document.getElementById('email').value,
        tipo_usuario: document.getElementById('tipo_usuario').value,
        area_acesso: document.getElementById('area_acesso').value,
        ativo: document.getElementById('ativo').checked ? 1 : 0
    };
    
    // Adiciona senha se fornecida
    const senha = document.getElementById('senha').value;
    if (senha) {
        dados.senha = senha;
    }
    
    // Coleta permissões
    dados.permissoes = {};
    document.querySelectorAll('input[name^="permissoes["]').forEach(checkbox => {
        const name = checkbox.name.match(/\[(.*?)\]/)[1];
        dados.permissoes[name] = checkbox.checked ? 1 : 0;
    });
    
    // Catequista não pode excluir crismando nem encontro
    if (dados.tipo_usuario === 'catequista') {
        dados.permissoes.excluir_crismando = 0;
        dados.permissoes.excluir_encontro = 0;
    }
    
    // Adiciona ID se for edição
    if (usuarioId) {
        dados.usuario_id = usuarioId;
    }
    
    try {
        const url = usuarioId ? '../controllers/atualizar_usuario.php' : '../controllers/criar_usuario.php';
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(dados)
        });
        
        const result = await response.json();
        
        if (result.success) {
            mostrarMensagem(result.message, 'success');
            fecharModalUsuario();
            carregarUsuarios();
        } else {
            mostrarMensagem(result.message, 'error');
        }
    } catch (error) {
        mostrarMensagem('Erro ao salvar usuário: ' + error.message, 'error');
    }
}

// Variável para armazenar o ID do usuário a ser excluído
let usuarioIdParaExcluir = null;

/**
 * Abre modal de confirmação para excluir usuário
 */
function excluirUsuario(usuarioId) {
    usuarioIdParaExcluir = usuarioId;
    const usuario = usuarios.find(u => u.id == usuarioId);
    const nomeUsuario = usuario ? usuario.nome_completo : 'este usuário';
    
    // Atualiza mensagem do modal
    const mensagem = document.querySelector('.modal-confirmacao-body .confirmacao-mensagem');
    if (mensagem) {
        mensagem.textContent = `Esta ação excluirá permanentemente o usuário "${nomeUsuario}" do sistema.`;
    }
    
    // Abre modal
    const modal = document.getElementById('modalConfirmarExclusao');
    if (modal) {
        modal.classList.add('active');
    }
}

/**
 * Fecha modal de confirmação
 */
function fecharModalConfirmacao() {
    const modal = document.getElementById('modalConfirmarExclusao');
    if (modal) {
        modal.classList.remove('active');
    }
    usuarioIdParaExcluir = null;
}

/**
 * Confirma e executa a exclusão do usuário
 */
async function confirmarExclusaoUsuario() {
    if (!usuarioIdParaExcluir) {
        return;
    }
    
    try {
        const response = await fetch('../controllers/excluir_usuario.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ usuario_id: usuarioIdParaExcluir })
        });
        
        const result = await response.json();
        
        // Fecha modal
        fecharModalConfirmacao();
        
        if (result.success) {
            mostrarMensagem(result.message, 'success');
            carregarUsuarios();
        } else {
            mostrarMensagem(result.message, 'error');
        }
    } catch (error) {
        fecharModalConfirmacao();
        mostrarMensagem('Erro ao excluir usuário: ' + error.message, 'error');
    }
}

/**
 * Utilitários
 */
function getTipoLabel(tipo) {
    const tipos = {
        'admin': 'Administrador',
        'gerente': 'Gerente',
        'coordenador': 'Coordenador',
        'catequista': 'Catequista'
    };
    return tipos[tipo] || tipo;
}

function getAreaLabel(area) {
    const areas = {
        'geral': 'Geral',
        'crisma': 'Crisma',
        'catequese': 'Catequese'
    };
    return areas[area] || area;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function getUsuarioLogadoId() {
    // Retorna o ID do usuário logado (definido via PHP)
    return window.usuarioLogadoId || null;
}

function mostrarMensagem(mensagem, tipo) {
    // Cria ou atualiza mensagem de feedback
    let alert = document.querySelector('.alert-usuarios');
    if (!alert) {
        alert = document.createElement('div');
        alert.className = 'alert alert-' + tipo + ' alert-usuarios';
        document.querySelector('.usuarios-section').insertBefore(alert, document.querySelector('.usuarios-list'));
    }
    
    alert.className = 'alert alert-' + tipo + ' alert-usuarios';
    alert.innerHTML = `<i class="fas fa-${tipo === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${mensagem}`;
    
    setTimeout(() => {
        alert.remove();
    }, 5000);
}


<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';
require_once 'includes/loja_usuario_membro.php';
require_once __DIR__ . '/../membros/includes/auto_link_sao_pedro_store.php';

verificarPermissao('gerenciar_usuarios');

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: usuarios_lista.php');
    exit;
}

$temColunaMembro = loja_usuarios_tem_coluna_membro($pdo);
$grupoLogado = verificaGrupoPermissao();
$whereGrupos = '';
if ($grupoLogado !== 'Administrador') {
    $whereGrupos = "WHERE nome NOT LIKE 'Administrador' ";
}

if ($temColunaMembro) {
    $stmt = $pdo->prepare("
        SELECT u.*, m.nome_completo AS membro_nome_completo, m.cpf AS membro_cpf, m.sexo AS membro_sexo,
               m.celular_whatsapp AS membro_cel, m.telefone_fixo AS membro_tel
        FROM loja_usuarios u
        LEFT JOIN membros_membros m ON u.membro_id = m.id
        WHERE u.id = ?
    ");
} else {
    $stmt = $pdo->prepare('SELECT * FROM loja_usuarios WHERE id = ?');
}
$stmt->execute([$id]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$usuario) {
    header('Location: usuarios_lista.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$temColunaMembro) {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $grupo = intval($_POST['grupo_id'] ?? 0) ?: null;
    $ativo = intval($_POST['ativo'] ?? 1);

    try {
        if (!empty($senha) && strlen($senha) < 6) {
            throw new Exception('Senha deve ter no mínimo 6 caracteres.');
        }
        if (empty($nome) || empty($email)) {
            throw new Exception('Nome e e-mail são obrigatórios.');
        }
        $stmtDup = $pdo->prepare('SELECT id FROM loja_usuarios WHERE email = ? AND id != ?');
        $stmtDup->execute([$email, $id]);
        if ($stmtDup->fetch()) {
            throw new Exception('E-mail já cadastrado para outro usuário.');
        }
        if (!empty($senha)) {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE loja_usuarios SET nome=?, email=?, senha=?, grupo_id=?, ativo=? WHERE id=?')
                ->execute([$nome, $email, $hash, $grupo, $ativo, $id]);
        } else {
            $pdo->prepare('UPDATE loja_usuarios SET nome=?, email=?, grupo_id=?, ativo=? WHERE id=?')
                ->execute([$nome, $email, $grupo, $ativo, $id]);
        }
        exibirAlerta('Usuário atualizado!', 'success');
        header('Location: usuarios_lista.php');
        exit;
    } catch (Exception $e) {
        $msg = str_contains($e->getMessage(), 'Duplicate') ? 'E-mail já cadastrado.' : $e->getMessage();
        exibirAlerta('Erro: ' . $msg, 'danger');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $temColunaMembro) {
    $membro_id = trim($_POST['membro_id'] ?? '');
    $nome_funcao = trim($_POST['nome_funcao'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $grupo_id = $_POST['grupo_id'] ?? null;
    $ativo = isset($_POST['ativo']) ? 1 : 0;

    $erros = [];
    if ($membro_id === '') {
        $erros[] = 'Selecione um membro na lista de sugestões';
    }
    if (empty($email)) {
        $erros[] = 'E-mail é obrigatório';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'E-mail inválido';
    }
    if (!empty($senha) && strlen($senha) < 6) {
        $erros[] = 'Senha deve ter no mínimo 6 caracteres';
    }
    if (empty($grupo_id)) {
        $erros[] = 'Grupo é obrigatório';
    }

    $membro = null;
    if ($membro_id !== '') {
        [$verr, $membro] = loja_validar_membro_para_usuario($pdo, $membro_id);
        $erros = array_merge($erros, $verr);
    }

    if (empty($erros) && $membro) {
        try {
            $stmt = $pdo->prepare('SELECT id FROM loja_usuarios WHERE email = ? AND id != ?');
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) {
                exibirAlerta('Este e-mail já está cadastrado para outro usuário.', 'danger');
            } else {
                $stmt = $pdo->prepare('SELECT id FROM loja_usuarios WHERE membro_id = ? AND id != ?');
                $stmt->execute([$membro_id, $id]);
                if ($stmt->fetch()) {
                    exibirAlerta('Este membro já está vinculado a outro usuário da Loja.', 'danger');
                } else {
                    $stmt = $pdo->prepare('SELECT nome FROM loja_grupos WHERE id = ?');
                    $stmt->execute([$grupo_id]);
                    $gn = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($grupoLogado !== 'Administrador' && $gn && ($gn['nome'] ?? '') === 'Administrador') {
                        exibirAlerta('Você não pode atribuir o grupo Administrador.', 'danger');
                    } else {
                        $nomeExibicao = $membro['nome_completo'];
                        $nf = $nome_funcao !== '' ? $nome_funcao : null;
                        if (!empty($senha)) {
                            $sql = 'UPDATE loja_usuarios SET membro_id = ?, nome = ?, nome_funcao = ?, email = ?, senha = ?, grupo_id = ?, ativo = ? WHERE id = ?';
                            $params = [$membro_id, $nomeExibicao, $nf, $email, password_hash($senha, PASSWORD_DEFAULT), $grupo_id, $ativo, $id];
                        } else {
                            $sql = 'UPDATE loja_usuarios SET membro_id = ?, nome = ?, nome_funcao = ?, email = ?, grupo_id = ?, ativo = ? WHERE id = ?';
                            $params = [$membro_id, $nomeExibicao, $nf, $email, $grupo_id, $ativo, $id];
                        }
                        $pdo->prepare($sql)->execute($params);
                        membros_sync_login_membro_pastoral_sao_pedro($pdo, $usuario['membro_id'] ?? null, $membro_id);
                        exibirAlerta('Usuário atualizado!', 'success');
                        header('Location: usuarios_lista.php');
                        exit;
                    }
                }
            }
        } catch (PDOException $e) {
            $msg = str_contains($e->getMessage(), 'Duplicate') ? 'E-mail já cadastrado.' : $e->getMessage();
            exibirAlerta('Erro: ' . $msg, 'danger');
        }
    } elseif (!empty($erros)) {
        exibirAlerta(implode('<br>', $erros), 'danger');
    }
}

if ($temColunaMembro) {
    $stmt = $pdo->prepare("
        SELECT u.*, m.nome_completo AS membro_nome_completo, m.cpf AS membro_cpf, m.sexo AS membro_sexo,
               m.celular_whatsapp AS membro_cel, m.telefone_fixo AS membro_tel
        FROM loja_usuarios u
        LEFT JOIN membros_membros m ON u.membro_id = m.id
        WHERE u.id = ?
    ");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare('SELECT * FROM loja_usuarios WHERE id = ?');
    $stmt->execute([$id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
}

$stmt_grupos = $pdo->query('SELECT id, nome FROM loja_grupos ' . ($temColunaMembro ? $whereGrupos : '') . ' ORDER BY nome');
$grupos = $stmt_grupos->fetchAll(PDO::FETCH_ASSOC);

$buscaMembroValor = $usuario['membro_nome_completo'] ?? $usuario['nome'] ?? '';

$grupoNomeSidebar = 'Sem grupo';
foreach ($grupos as $g) {
    if ((string) ($usuario['grupo_id'] ?? '') === (string) $g['id']) {
        $grupoNomeSidebar = $g['nome'];
        break;
    }
}
$ativoTextoSidebar = !empty($usuario['ativo']) ? 'Ativo' : 'Inativo';
$membroNomeSidebar = $usuario['membro_nome_completo'] ?? $usuario['nome'] ?? '—';
$membroCpfSidebar = $usuario['membro_cpf'] ?? '—';
$sxSidebar = $usuario['membro_sexo'] ?? '';
$membroSexoSidebar = $sxSidebar === 'M' ? 'Masculino' : ($sxSidebar === 'F' ? 'Feminino' : ($sxSidebar ?: '—'));
$membroCelSidebar = $usuario['membro_cel'] ?? $usuario['membro_tel'] ?? '—';

include 'includes/header.php';
?>

<style>
.produto-edit-page .produto-edit-card,
.produto-edit-page .produto-info-card {
    border-radius: 14px;
    border: 1px solid rgba(27, 42, 74, 0.08);
}
.produto-edit-page .form-label {
    color: var(--loja-dark);
    font-weight: 700;
    font-size: 0.9rem;
    margin-bottom: 0.35rem;
}
.produto-edit-page .form-control,
.produto-edit-page .form-select {
    border-radius: 10px;
    border-color: #dee2e6;
    padding: 0.55rem 0.85rem;
}
.produto-edit-page .produto-info-header {
    background: #f3e6b8;
    border-bottom: none;
    border-radius: 14px 14px 0 0;
    padding: 0.85rem 1.25rem;
    color: var(--loja-dark);
    font-size: 1.05rem;
}
.produto-edit-page .produto-info-card .card-body {
    padding: 1.25rem;
}
.produto-edit-page .info-label {
    color: var(--loja-dark);
    font-weight: 700;
    font-size: 0.88rem;
    margin-bottom: 0.15rem;
}
.produto-edit-page .info-value {
    color: #4a5568;
    font-size: 0.95rem;
}
.produto-edit-page .btn-voltar-produto {
    border-radius: 10px;
    padding: 0.45rem 1.1rem;
    font-weight: 500;
}
.produto-edit-page .btn-salvar-produto {
    border-radius: 10px;
    padding: 0.55rem 1.75rem;
    font-weight: 600;
}
.produto-edit-page .secao-detalhes {
    border-top: 1px solid rgba(27, 42, 74, 0.1);
    margin-top: 1.5rem;
    padding-top: 1.25rem;
}
.produto-edit-page #membro_sugestoes {
    z-index: 20;
}
</style>

<div class="container-fluid py-4 produto-edit-page">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h2 mb-0 fw-bold" style="color:var(--loja-dark);">Editar Usuário</h1>
        <a href="usuarios_lista.php" class="btn btn-outline-secondary btn-voltar-produto">
            <i class="bi bi-arrow-left"></i> Voltar
        </a>
    </div>

    <?php mostrarAlerta(); ?>

    <?php if (!$temColunaMembro): ?>
    <div class="alert alert-warning small mb-4">
        Para vincular usuários ao cadastro de <strong>Membros</strong>, execute
        <code>database/migracao_loja_usuario_membro_id.sql</code> no banco.
    </div>
    <?php endif; ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="card shadow-sm produto-edit-card">
                <div class="card-body p-4">
                    <?php if (!$temColunaMembro): ?>
                    <form method="POST" id="formUsuarioEditLegacy">
                        <div class="row g-3 mb-3">
                            <div class="col-lg-6">
                                <label class="form-label" for="fldNomeLegacy">Nome <span class="text-danger">*</span></label>
                                <input type="text" name="nome" id="fldNomeLegacy" class="form-control" required
                                       value="<?= escapar($usuario['nome']) ?>">
                            </div>
                            <div class="col-lg-3">
                                <label class="form-label" for="fldGrupoLegacy">Grupo</label>
                                <select name="grupo_id" id="fldGrupoLegacy" class="form-select">
                                    <option value="">Sem grupo</option>
                                    <?php foreach ($grupos as $g): ?>
                                    <option value="<?= (int) $g['id'] ?>" <?= (string) $usuario['grupo_id'] === (string) $g['id'] ? 'selected' : '' ?>><?= escapar($g['nome']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-3">
                                <label class="form-label" for="fldAtivoLegacy">Status</label>
                                <select name="ativo" id="fldAtivoLegacy" class="form-select">
                                    <option value="1" <?= $usuario['ativo'] ? 'selected' : '' ?>>Ativo</option>
                                    <option value="0" <?= !$usuario['ativo'] ? 'selected' : '' ?>>Inativo</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-3 mb-2">
                            <div class="col-lg-6">
                                <label class="form-label" for="fldEmailLegacy">E-mail (login) <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="fldEmailLegacy" class="form-control" required
                                       value="<?= escapar($usuario['email']) ?>">
                            </div>
                        </div>
                        <div class="secao-detalhes">
                            <h6 class="fw-bold mb-3" style="color:var(--loja-dark);">Detalhes adicionais</h6>
                            <div class="mb-0">
                                <label class="form-label" for="fldSenhaLegacy">Nova senha</label>
                                <input type="password" name="senha" id="fldSenhaLegacy" class="form-control" minlength="6"
                                       placeholder="Deixe em branco para manter">
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-4 pt-2">
                            <button type="submit" class="btn btn-loja-primary btn-salvar-produto">
                                <i class="bi bi-check-lg"></i> Salvar
                            </button>
                        </div>
                    </form>
                    <?php else: ?>
                    <form method="POST" class="needs-validation" id="formEditar" novalidate>
                        <input type="hidden" name="membro_id" id="membro_id" value="<?= escapar($usuario['membro_id'] ?? '') ?>">

                        <div class="row g-3 mb-3">
                            <div class="col-lg-6 position-relative">
                                <label for="membro_busca" class="form-label">Membro (módulo Membros) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="membro_busca" placeholder="Digite para buscar..." autocomplete="off"
                                       value="<?= escapar($buscaMembroValor) ?>">
                                <div id="membro_sugestoes" class="list-group position-absolute w-100 shadow-sm"
                                     style="max-height:220px;overflow-y:auto;display:none;"></div>
                            </div>
                            <div class="col-lg-3">
                                <label for="nome_funcao" class="form-label">Função na loja</label>
                                <input type="text" class="form-control" id="nome_funcao" name="nome_funcao" maxlength="100"
                                       value="<?= escapar($usuario['nome_funcao'] ?? '') ?>">
                            </div>
                            <div class="col-lg-3">
                                <label for="grupo_id" class="form-label">Grupo <span class="text-danger">*</span></label>
                                <select class="form-select" id="grupo_id" name="grupo_id" required>
                                    <option value="">Selecione</option>
                                    <?php foreach ($grupos as $g): ?>
                                    <option value="<?= (int) $g['id'] ?>" <?= (string) $usuario['grupo_id'] === (string) $g['id'] ? 'selected' : '' ?>><?= escapar($g['nome']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-2">
                            <div class="col-lg-6">
                                <label for="email" class="form-label">E-mail (login) <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" required value="<?= escapar($usuario['email']) ?>">
                            </div>
                        </div>

                        <div class="secao-detalhes">
                            <h6 class="fw-bold mb-3" style="color:var(--loja-dark);">Detalhes adicionais</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="senha" class="form-label">Nova senha</label>
                                    <input type="password" class="form-control" id="senha" name="senha" minlength="6"
                                           placeholder="Deixe em branco para manter">
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1"
                                               <?= !empty($usuario['ativo']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="ativo">Usuário ativo</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4 pt-2">
                            <button type="submit" class="btn btn-loja-primary btn-salvar-produto">
                                <i class="bi bi-check-lg"></i> Salvar
                            </button>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm produto-info-card">
                <div class="card-header produto-info-header border-0">
                    Informações
                </div>
                <div class="card-body">
                    <?php if ($temColunaMembro): ?>
                    <div class="mb-3">
                        <div class="info-label">Membro</div>
                        <div class="info-value" id="infoMembro">
                            <i class="bi bi-person me-1"></i><span id="infoMembroNome"><?= escapar($membroNomeSidebar) ?></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">CPF</div>
                        <div class="info-value" id="infoCpf"><?= escapar($membroCpfSidebar) ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Celular</div>
                        <div class="info-value" id="infoCel"><?= escapar($membroCelSidebar) ?></div>
                    </div>
                    <?php else: ?>
                    <div class="mb-3">
                        <div class="info-label">Nome</div>
                        <div class="info-value" id="infoNomeLegacy">
                            <i class="bi bi-person me-1"></i><span><?= escapar($usuario['nome']) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <div class="info-label">Grupo</div>
                        <div class="info-value" id="infoGrupo"><?= escapar($grupoNomeSidebar) ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">E-mail</div>
                        <div class="info-value" id="infoEmail"><?= escapar($usuario['email']) ?></div>
                    </div>
                    <div class="mb-0">
                        <div class="info-label">Status</div>
                        <div class="info-value" id="infoAtivo"><?= escapar($ativoTextoSidebar) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($temColunaMembro): ?>
<script>
(function() {
    const box = document.getElementById('membro_sugestoes');
    const inp = document.getElementById('membro_busca');
    const hid = document.getElementById('membro_id');
    let t = null;
    if (!inp || !box) return;

    function textoGrupo(sel) {
        if (!sel || !sel.options.length) return 'Sem grupo';
        const opt = sel.options[sel.selectedIndex];
        return opt && opt.value ? opt.textContent.trim() : 'Sem grupo';
    }

    function textoAtivoCheckbox() {
        const cb = document.getElementById('ativo');
        return cb && cb.checked ? 'Ativo' : 'Inativo';
    }

    function atualizarPainel() {
        const infoGrupo = document.getElementById('infoGrupo');
        const infoEmail = document.getElementById('infoEmail');
        const infoAtivo = document.getElementById('infoAtivo');
        const fldGrupo = document.getElementById('grupo_id');
        const fldEmail = document.getElementById('email');
        if (infoGrupo && fldGrupo) infoGrupo.textContent = textoGrupo(fldGrupo);
        if (infoEmail && fldEmail) infoEmail.textContent = fldEmail.value.trim() || '—';
        if (infoAtivo) infoAtivo.textContent = textoAtivoCheckbox();
    }

    function selecionar(m) {
        hid.value = m.id;
        inp.value = m.nome_completo || '';
        box.style.display = 'none';
        const sexo = m.sexo === 'M' ? 'Masculino' : (m.sexo === 'F' ? 'Feminino' : (m.sexo || '—'));
        const nomeEl = document.getElementById('infoMembroNome');
        const cpfEl = document.getElementById('infoCpf');
        const celEl = document.getElementById('infoCel');
        if (nomeEl) nomeEl.textContent = m.nome_completo || '—';
        if (cpfEl) cpfEl.textContent = m.cpf || '—';
        if (celEl) celEl.textContent = m.celular_whatsapp || m.telefone_fixo || '—';
        atualizarPainel();
    }

    inp.addEventListener('input', function() {
        hid.value = '';
        const nomeEl = document.getElementById('infoMembroNome');
        const cpfEl = document.getElementById('infoCpf');
        const celEl = document.getElementById('infoCel');
        if (nomeEl) nomeEl.textContent = this.value.trim() || '—';
        if (cpfEl) cpfEl.textContent = '—';
        if (celEl) celEl.textContent = '—';
        const q = this.value.trim();
        clearTimeout(t);
        if (q.length < 2) {
            box.style.display = 'none';
            box.innerHTML = '';
            return;
        }
        t = setTimeout(async () => {
            const r = await fetch('api/buscar_membros.php?q=' + encodeURIComponent(q));
            const j = await r.json();
            box.innerHTML = '';
            if (!j.sucesso || !j.data || !j.data.length) {
                const sp = document.createElement('span');
                sp.className = 'list-group-item text-muted small';
                sp.textContent = 'Nenhum membro encontrado';
                box.appendChild(sp);
                box.style.display = 'block';
                return;
            }
            j.data.forEach(m => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'list-group-item list-group-item-action py-2';
                const strong = document.createElement('strong');
                strong.textContent = m.nome_completo || '';
                b.appendChild(strong);
                b.appendChild(document.createElement('br'));
                const small = document.createElement('small');
                small.className = 'text-muted';
                small.textContent = m.cpf || '';
                b.appendChild(small);
                b.addEventListener('click', () => selecionar(m));
                box.appendChild(b);
            });
            box.style.display = 'block';
        }, 280);
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('#membro_busca') && !e.target.closest('#membro_sugestoes')) {
            box.style.display = 'none';
        }
    });

    document.getElementById('grupo_id')?.addEventListener('change', atualizarPainel);
    document.getElementById('email')?.addEventListener('input', atualizarPainel);
    document.getElementById('ativo')?.addEventListener('change', atualizarPainel);

    document.getElementById('formEditar').addEventListener('submit', function(e) {
        if (!document.getElementById('membro_id').value.trim()) {
            e.preventDefault();
            alert('Selecione um membro na lista de sugestões.');
        }
        this.classList.add('was-validated');
    });
})();
</script>
<?php else: ?>
<script>
(function() {
    function textoGrupo(sel) {
        if (!sel || !sel.options.length) return 'Sem grupo';
        const opt = sel.options[sel.selectedIndex];
        return opt && opt.value ? opt.textContent.trim() : 'Sem grupo';
    }

    function atualizarPainelLegacy() {
        const nome = document.getElementById('fldNomeLegacy');
        const email = document.getElementById('fldEmailLegacy');
        const grupo = document.getElementById('fldGrupoLegacy');
        const ativo = document.getElementById('fldAtivoLegacy');
        const infoNome = document.getElementById('infoNomeLegacy');
        const infoEmail = document.getElementById('infoEmail');
        const infoGrupo = document.getElementById('infoGrupo');
        const infoAtivo = document.getElementById('infoAtivo');
        if (infoNome) {
            const n = nome ? nome.value.trim() : '';
            infoNome.innerHTML = '<i class="bi bi-person me-1"></i><span>' + (n || '—') + '</span>';
        }
        if (infoEmail && email) infoEmail.textContent = email.value.trim() || '—';
        if (infoGrupo && grupo) infoGrupo.textContent = textoGrupo(grupo);
        if (infoAtivo && ativo) infoAtivo.textContent = ativo.value === '1' ? 'Ativo' : 'Inativo';
    }

    ['fldNomeLegacy', 'fldEmailLegacy', 'fldGrupoLegacy', 'fldAtivoLegacy'].forEach(function(id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', atualizarPainelLegacy);
            el.addEventListener('change', atualizarPainelLegacy);
        }
    });
})();
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';
require_once 'includes/bazar_usuario_membro.php';
require_once __DIR__ . '/../membros/includes/auto_link_sao_pedro_store.php';

verificarPermissao('gerenciar_usuarios');

$temColunaMembro = bazar_usuarios_tem_coluna_membro($pdo);
$grupoLogado = verificaGrupoPermissao();
$whereGrupos = '';
if ($grupoLogado !== 'Administrador') {
    $whereGrupos = "WHERE nome NOT LIKE 'Administrador' ";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $temColunaMembro) {
    $membro_id = trim($_POST['membro_id'] ?? '');
    $nome_funcao = trim($_POST['nome_funcao'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirma_senha = $_POST['confirma_senha'] ?? '';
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
    if (empty($senha)) {
        $erros[] = 'Senha é obrigatória';
    } elseif (strlen($senha) < 6) {
        $erros[] = 'Senha deve ter no mínimo 6 caracteres';
    }
    if ($senha !== $confirma_senha) {
        $erros[] = 'As senhas não conferem';
    }
    if (empty($grupo_id)) {
        $erros[] = 'Grupo é obrigatório';
    }

    $membro = null;
    if ($membro_id !== '') {
        [$verr, $membro] = bazar_validar_membro_para_usuario($pdo, $membro_id);
        $erros = array_merge($erros, $verr);
    }

    if (empty($erros) && $membro) {
        try {
            $stmt = $pdo->prepare('SELECT id FROM bazar_usuarios WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                exibirAlerta('Este e-mail já está cadastrado.', 'danger');
            } else {
                $stmt = $pdo->prepare('SELECT id FROM bazar_usuarios WHERE membro_id = ?');
                $stmt->execute([$membro_id]);
                if ($stmt->fetch()) {
                    exibirAlerta('Este membro já possui usuário do Bazar.', 'danger');
                } else {
                    $stmt = $pdo->prepare('SELECT nome FROM bazar_grupos WHERE id = ?');
                    $stmt->execute([$grupo_id]);
                    $gn = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($grupoLogado !== 'Administrador' && $gn && ($gn['nome'] ?? '') === 'Administrador') {
                        exibirAlerta('Você não pode atribuir o grupo Administrador.', 'danger');
                    } else {
                        $nomeExibicao = $membro['nome_completo'];
                        $nf = $nome_funcao !== '' ? $nome_funcao : null;
                        $stmt = $pdo->prepare('
                            INSERT INTO bazar_usuarios (membro_id, nome, nome_funcao, email, senha, grupo_id, ativo)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ');
                        $stmt->execute([
                            $membro_id,
                            $nomeExibicao,
                            $nf,
                            $email,
                            password_hash($senha, PASSWORD_DEFAULT),
                            $grupo_id,
                            $ativo,
                        ]);
                        membros_sync_login_membro_pastoral_bazar($pdo, null, $membro_id);
                        exibirAlerta('Usuário cadastrado com sucesso!', 'success');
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$temColunaMembro) {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $grupo = intval($_POST['grupo_id'] ?? 0) ?: null;
    $ativo = intval($_POST['ativo'] ?? 1);

    if (empty($nome) || empty($email) || strlen($senha) < 6) {
        exibirAlerta('Nome, e-mail e senha (mín. 6 caracteres) são obrigatórios.', 'danger');
    } else {
        try {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO bazar_usuarios (nome, email, senha, grupo_id, ativo) VALUES (?, ?, ?, ?, ?)')
                ->execute([$nome, $email, $hash, $grupo, $ativo]);
            exibirAlerta('Usuário criado com sucesso!', 'success');
            header('Location: usuarios_lista.php');
            exit;
        } catch (PDOException $e) {
            $msg = str_contains($e->getMessage(), 'Duplicate') ? 'E-mail já cadastrado.' : $e->getMessage();
            exibirAlerta('Erro: ' . $msg, 'danger');
        }
    }
}

$stmt_grupos = $pdo->query('SELECT id, nome FROM bazar_grupos ' . ($temColunaMembro ? $whereGrupos : '') . ' ORDER BY nome');
$grupos = $stmt_grupos->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:640px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="usuarios_lista.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--bazar-dark);">Novo Usuário</h1>
    </div>
    <?php mostrarAlerta(); ?>

    <?php if (!$temColunaMembro): ?>
        <div class="alert alert-warning small">
            Para vincular cada usuário a um <strong>membro</strong> (módulo Membros), execute
            <code>database/migracao_bazar_usuario_membro_id.sql</code> no banco. Até lá, o cadastro abaixo usa nome livre.
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if ($temColunaMembro): ?>
                <form method="POST" class="needs-validation" id="formNovo" novalidate>
                    <input type="hidden" name="membro_id" id="membro_id" value="<?= escapar($_POST['membro_id'] ?? '') ?>">

                    <div class="mb-3 position-relative">
                        <label for="membro_busca" class="form-label fw-bold">Membro (módulo Membros) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="membro_busca" placeholder="Digite para buscar..." autocomplete="off"
                               value="<?= escapar($_POST['membro_busca'] ?? '') ?>">
                        <div id="membro_sugestoes" class="list-group position-absolute w-100 shadow-sm" style="z-index:10;max-height:220px;overflow-y:auto;display:none;"></div>
                    </div>
                    <div id="painel_membro_resumo" class="alert alert-light border small mb-3" style="display:none;">
                        <div><strong>Nome:</strong> <span id="resumo_nome">—</span></div>
                        <div><strong>CPF:</strong> <span id="resumo_cpf">—</span> &nbsp; <strong>Sexo:</strong> <span id="resumo_sexo">—</span></div>
                        <div><strong>Celular:</strong> <span id="resumo_cel">—</span></div>
                    </div>

                    <div class="mb-3">
                        <label for="nome_funcao" class="form-label fw-bold">Função na loja</label>
                        <input type="text" class="form-control" id="nome_funcao" name="nome_funcao" maxlength="100" value="<?= escapar($_POST['nome_funcao'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-bold">E-mail (login) <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="email" name="email" required value="<?= escapar($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="grupo_id" class="form-label fw-bold">Grupo <span class="text-danger">*</span></label>
                        <select class="form-select" id="grupo_id" name="grupo_id" required>
                            <option value="">Selecione um grupo</option>
                            <?php foreach ($grupos as $g): ?>
                                <option value="<?= (int) $g['id'] ?>" <?= (isset($_POST['grupo_id']) && (string) $_POST['grupo_id'] === (string) $g['id']) ? 'selected' : '' ?>><?= escapar($g['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="senha" class="form-label fw-bold">Senha <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="senha" name="senha" required minlength="6">
                        </div>
                        <div class="col-md-6">
                            <label for="confirma_senha" class="form-label fw-bold">Confirmar senha <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="confirma_senha" name="confirma_senha" required minlength="6">
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1" <?= ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['ativo'])) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="ativo">Usuário ativo</label>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-bazar-primary"><i class="bi bi-save"></i> Salvar</button>
                        <a href="usuarios_lista.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            <?php else: ?>
                <form method="POST">
                    <div class="mb-3"><label class="form-label fw-bold">Nome <span class="text-danger">*</span></label><input type="text" name="nome" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label fw-bold">E-mail <span class="text-danger">*</span></label><input type="email" name="email" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label fw-bold">Senha <span class="text-danger">*</span></label><input type="password" name="senha" class="form-control" required minlength="6"></div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Grupo</label>
                        <select name="grupo_id" class="form-select">
                            <option value="">Sem grupo</option>
                            <?php foreach ($grupos as $g): ?><option value="<?= (int) $g['id'] ?>"><?= escapar($g['nome']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Status</label>
                        <select name="ativo" class="form-select"><option value="1">Ativo</option><option value="0">Inativo</option></select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-bazar-primary"><i class="bi bi-save"></i> Salvar</button>
                        <a href="usuarios_lista.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            <?php endif; ?>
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

    function selecionar(m) {
        hid.value = m.id;
        inp.value = m.nome_completo || '';
        box.style.display = 'none';
        const sexo = m.sexo === 'M' ? 'Masculino' : (m.sexo === 'F' ? 'Feminino' : (m.sexo || '—'));
        document.getElementById('resumo_nome').textContent = m.nome_completo || '—';
        document.getElementById('resumo_cpf').textContent = m.cpf || '—';
        document.getElementById('resumo_sexo').textContent = sexo;
        document.getElementById('resumo_cel').textContent = m.celular_whatsapp || m.telefone_fixo || '—';
        document.getElementById('painel_membro_resumo').style.display = 'block';
    }

    inp.addEventListener('input', function() {
        hid.value = '';
        document.getElementById('painel_membro_resumo').style.display = 'none';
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

    document.getElementById('formNovo').addEventListener('submit', function(e) {
        if (!document.getElementById('membro_id').value.trim()) {
            e.preventDefault();
            e.stopPropagation();
            alert('Selecione um membro na lista de sugestões.');
        }
        this.classList.add('was-validated');
    });
})();
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

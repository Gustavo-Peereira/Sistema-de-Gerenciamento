<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';
require_once 'includes/cafe_usuario_membro.php';
require_once __DIR__ . '/../membros/includes/auto_link_sao_pedro_store.php';

verificarPermissao('gerenciar_usuarios');
$grupo = verificaGrupoPermissao();
$where = "";
if ($grupo != "Administrador") {
    $where = "where nome not like('Administrador') ";
}

$id = (int) ($_GET['id'] ?? 0);
$temColunaMembro = cafe_usuarios_tem_coluna_membro($pdo);

if ($temColunaMembro) {
    $stmt = $pdo->prepare("
        SELECT u.*, m.nome_completo AS membro_nome_completo, m.cpf AS membro_cpf, m.sexo AS membro_sexo,
               m.celular_whatsapp AS membro_cel, m.telefone_fixo AS membro_tel
        FROM cafe_usuarios u
        LEFT JOIN membros_membros m ON u.membro_id = m.id
        WHERE u.id = ?
    ");
} else {
    $stmt = $pdo->prepare("SELECT * FROM cafe_usuarios WHERE id = ?");
}
$stmt->execute([$id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    header("Location: usuarios_lista.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$temColunaMembro) {
    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $grupo_id = $_POST['grupo_id'] ?? null;
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $erros = [];
    if (empty($nome)) {
        $erros[] = "Nome é obrigatório";
    }
    if (empty($email)) {
        $erros[] = "Email é obrigatório";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = "Email inválido";
    }
    if (!empty($senha) && strlen($senha) < 6) {
        $erros[] = "Senha deve ter no mínimo 6 caracteres";
    }
    if (empty($grupo_id)) {
        $erros[] = "Grupo é obrigatório";
    }
    if (empty($erros)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM cafe_usuarios WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) {
                exibirAlerta("Este email já está cadastrado para outro usuário", "danger");
            } else {
                if (!empty($senha)) {
                    $sql = "UPDATE cafe_usuarios SET nome = ?, email = ?, senha = ?, grupo_id = ?, ativo = ? WHERE id = ?";
                    $params = [$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $grupo_id, $ativo, $id];
                } else {
                    $sql = "UPDATE cafe_usuarios SET nome = ?, email = ?, grupo_id = ?, ativo = ? WHERE id = ?";
                    $params = [$nome, $email, $grupo_id, $ativo, $id];
                }
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                exibirAlerta("Usuário atualizado com sucesso!");
                header("Location: usuarios_lista.php");
                exit;
            }
        } catch (PDOException $e) {
            exibirAlerta("Erro ao atualizar usuário: " . $e->getMessage(), "danger");
        }
    } else {
        exibirAlerta(implode("<br>", $erros), "danger");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $temColunaMembro) {
    $membro_id = trim($_POST['membro_id'] ?? '');
    $nome_funcao = trim($_POST['nome_funcao'] ?? '');
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $grupo_id = $_POST['grupo_id'] ?? null;
    $ativo = isset($_POST['ativo']) ? 1 : 0;

    $erros = [];
    if ($membro_id === '') {
        $erros[] = "Selecione um membro na lista de sugestões";
    }
    if (empty($email)) {
        $erros[] = "Email é obrigatório";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = "Email inválido";
    }
    if (!empty($senha) && strlen($senha) < 6) {
        $erros[] = "Senha deve ter no mínimo 6 caracteres";
    }
    if (empty($grupo_id)) {
        $erros[] = "Grupo é obrigatório";
    }

    $membro = null;
    if ($membro_id !== '' && $temColunaMembro) {
        [$verr, $membro] = cafe_validar_membro_para_usuario($pdo, $membro_id);
        $erros = array_merge($erros, $verr);
    }

    if (empty($erros) && $temColunaMembro && $membro) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM cafe_usuarios WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) {
                exibirAlerta("Este email já está cadastrado para outro usuário", "danger");
            } else {
                $stmt = $pdo->prepare("SELECT id FROM cafe_usuarios WHERE membro_id = ? AND id != ?");
                $stmt->execute([$membro_id, $id]);
                if ($stmt->fetch()) {
                    exibirAlerta("Este membro já está vinculado a outro usuário do Café", "danger");
                } else {
                    $stmt = $pdo->prepare("SELECT nome FROM cafe_grupos WHERE id = ?");
                    $stmt->execute([$grupo_id]);
                    $gn = $stmt->fetch();
                    if ($grupo !== 'Administrador' && $gn && $gn['nome'] === 'Administrador') {
                        exibirAlerta("Você não pode atribuir o grupo Administrador", "danger");
                    } else {
                        $nomeExibicao = $membro['nome_completo'];
                        $nf = $nome_funcao !== '' ? $nome_funcao : null;
                        if (!empty($senha)) {
                            $sql = "UPDATE cafe_usuarios SET membro_id = ?, nome = ?, nome_funcao = ?, email = ?, senha = ?, grupo_id = ?, ativo = ? WHERE id = ?";
                            $params = [$membro_id, $nomeExibicao, $nf, $email, password_hash($senha, PASSWORD_DEFAULT), $grupo_id, $ativo, $id];
                        } else {
                            $sql = "UPDATE cafe_usuarios SET membro_id = ?, nome = ?, nome_funcao = ?, email = ?, grupo_id = ?, ativo = ? WHERE id = ?";
                            $params = [$membro_id, $nomeExibicao, $nf, $email, $grupo_id, $ativo, $id];
                        }
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                        membros_sync_login_membro_pastoral_cafe($pdo, $usuario['membro_id'] ?? null, $membro_id);
                        exibirAlerta("Usuário atualizado com sucesso!");
                        header("Location: usuarios_lista.php");
                        exit;
                    }
                }
            }
        } catch (PDOException $e) {
            exibirAlerta("Erro ao atualizar usuário: " . $e->getMessage(), "danger");
        }
    } elseif (!empty($erros)) {
        exibirAlerta(implode("<br>", $erros), "danger");
    }
}
// Recarregar após falha
if ($temColunaMembro) {
    $stmt = $pdo->prepare("
        SELECT u.*, m.nome_completo AS membro_nome_completo, m.cpf AS membro_cpf, m.sexo AS membro_sexo,
               m.celular_whatsapp AS membro_cel, m.telefone_fixo AS membro_tel
        FROM cafe_usuarios u
        LEFT JOIN membros_membros m ON u.membro_id = m.id
        WHERE u.id = ?
    ");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch();
} elseif (isset($id)) {
    $stmt = $pdo->prepare("SELECT * FROM cafe_usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch();
}

$stmt = $pdo->query("SELECT id, nome FROM cafe_grupos $where ORDER BY nome");
$grupos = $stmt->fetchAll();

$buscaMembroValor = $usuario['membro_nome_completo'] ?? $usuario['nome'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuário</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Editar Usuário</h4>
                        <a href="usuarios_lista.php" class="btn btn-secondary btn-sm">
                            <i class="bi bi-arrow-left"></i> Voltar
                        </a>
                    </div>
                    <div class="card-body">
                        <?php mostrarAlerta(); ?>
                        <?php if (!$temColunaMembro): ?>
                            <div class="alert alert-warning">Para vincular usuários ao cadastro de <strong>Membros</strong>, execute <code>database/migracao_cafe_usuario_membro_id.sql</code> no banco. Enquanto isso, use o formulário abaixo (nome armazenado em <code>cafe_usuarios</code>).</div>

                            <form method="post" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label for="nome" class="form-label">Nome <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nome" name="nome" required value="<?= escapar($usuario['nome'] ?? '') ?>">
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email (login) <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" id="email" name="email" required value="<?= escapar($usuario['email'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="grupo_id" class="form-label">Grupo <span class="text-danger">*</span></label>
                                        <select class="form-select" id="grupo_id" name="grupo_id" required>
                                            <option value="">Selecione um grupo</option>
                                            <?php foreach ($grupos as $g): ?>
                                                <option value="<?= (int)$g['id'] ?>" <?= ($usuario['grupo_id'] ?? '') == $g['id'] ? 'selected' : '' ?>><?= escapar($g['nome']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="senha" class="form-label">Nova senha</label>
                                    <input type="password" class="form-control" id="senha" name="senha" minlength="6" placeholder="Deixe em branco para manter">
                                </div>
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1" <?= !empty($usuario['ativo']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="ativo">Usuário ativo</label>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="usuarios_lista.php" class="btn btn-secondary">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Salvar</button>
                                </div>
                            </form>
                        <?php else: ?>

                        <form method="post" class="needs-validation" id="formEditar" novalidate>
                            <input type="hidden" name="membro_id" id="membro_id" value="<?= escapar($usuario['membro_id'] ?? '') ?>">

                            <div class="mb-3 position-relative">
                                <label for="membro_busca" class="form-label">Membro (módulo Membros) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="membro_busca" placeholder="Digite para buscar..." autocomplete="off"
                                       value="<?= escapar($buscaMembroValor) ?>">
                                <div id="membro_sugestoes" class="list-group position-absolute w-100 shadow-sm" style="z-index:10;max-height:220px;overflow-y:auto;display:none;"></div>
                            </div>
                            <div id="painel_membro_resumo" class="alert alert-light border small mb-3" style="<?= !empty($usuario['membro_id']) ? '' : 'display:none;' ?>">
                                <div><strong>Nome:</strong> <span id="resumo_nome"><?= escapar($usuario['membro_nome_completo'] ?? '—') ?></span></div>
                                <div><strong>CPF:</strong> <span id="resumo_cpf"><?= escapar($usuario['membro_cpf'] ?? '—') ?></span> &nbsp; <strong>Sexo:</strong> <span id="resumo_sexo"><?php
                                    $sx = $usuario['membro_sexo'] ?? '';
                                    echo escapar($sx === 'M' ? 'Masculino' : ($sx === 'F' ? 'Feminino' : ($sx ?: '—')));
                                ?></span></div>
                                <div><strong>Celular:</strong> <span id="resumo_cel"><?= escapar($usuario['membro_cel'] ?? $usuario['membro_tel'] ?? '—') ?></span></div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="nome_funcao" class="form-label">Função no café</label>
                                    <input type="text" class="form-control" id="nome_funcao" name="nome_funcao" maxlength="100" value="<?= escapar($usuario['nome_funcao'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email (login) <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" required value="<?= escapar($usuario['email']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="grupo_id" class="form-label">Grupo <span class="text-danger">*</span></label>
                                    <select class="form-select" id="grupo_id" name="grupo_id" required>
                                        <option value="">Selecione um grupo</option>
                                        <?php foreach ($grupos as $g): ?>
                                            <option value="<?= (int)$g['id'] ?>" <?= $usuario['grupo_id'] == $g['id'] ? 'selected' : '' ?>><?= escapar($g['nome']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="senha" class="form-label">Nova Senha</label>
                                    <input type="password" class="form-control" id="senha" name="senha" minlength="6" placeholder="Deixe em branco para manter">
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1" <?= $usuario['ativo'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="ativo">Usuário Ativo</label>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <a href="usuarios_lista.php" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary">Salvar</button>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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

        document.getElementById('formEditar').addEventListener('submit', function(e) {
            if (!document.getElementById('membro_id').value.trim()) {
                e.preventDefault();
                alert('Selecione um membro na lista de sugestões.');
            }
            this.classList.add('was-validated');
        });
    })();
    </script>
    <?php endif; ?>
</body>
</html>

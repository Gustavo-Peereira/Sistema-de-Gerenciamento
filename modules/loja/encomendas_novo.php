<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_encomendas');

$temColContatoWhatsapp = loja_encomendas_tem_contato_whatsapp($pdo);

$contatos = [];
try {
    $stmt_c = $pdo->query('SELECT id, nome, telefone FROM loja_contatos_whatsapp ORDER BY nome ASC');
    $contatos = $stmt_c->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $contatos = [];
}

$stmt_u = $pdo->query('SELECT id, nome FROM loja_usuarios WHERE ativo = 1 ORDER BY nome');
$usuarios = $stmt_u->fetchAll(PDO::FETCH_ASSOC);

$postTipo = $_POST['tipo'] ?? 'encomenda';
$postPrioridade = $_POST['prioridade'] ?? 'normal';
$postTitulo = $_POST['titulo'] ?? '';
$postObservacao = $_POST['observacao'] ?? '';
$postQuantidade = $_POST['quantidade'] ?? '';
$postContato = $_POST['id_contato_whatsapp'] ?? '';
$postAtribuido = $_POST['id_usuario_atribuido'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $postTipo;
    $prioridade = $postPrioridade;
    $titulo = trim($postTitulo);
    $observacao = trim($postObservacao) !== '' ? trim($postObservacao) : null;
    $quantidadeRaw = trim($postQuantidade);
    $quantidade = $quantidadeRaw !== '' ? (int) $quantidadeRaw : null;
    $id_contato_whatsapp = (int) $postContato ?: null;
    $id_usuario_atribuido = (int) $postAtribuido ?: null;

    if (!in_array($tipo, ['encomenda', 'recado'], true)) {
        $tipo = 'encomenda';
    }
    if (!in_array($prioridade, ['normal', 'urgente'], true)) {
        $prioridade = 'normal';
    }

    $podeSalvar = true;

    if (!$temColContatoWhatsapp) {
        exibirAlerta(
            'Execute a migração database/migracao_loja_encomendas_contato_whatsapp.sql no banco para vincular clientes WhatsApp.',
            'danger'
        );
        $podeSalvar = false;
    } elseif ($titulo === '') {
        exibirAlerta('Título é obrigatório.', 'danger');
        $podeSalvar = false;
    } elseif ($tipo === 'encomenda' && !$id_contato_whatsapp) {
        exibirAlerta('Selecione o cliente cadastrado (WhatsApp).', 'danger');
        $podeSalvar = false;
    } elseif ($id_contato_whatsapp) {
        $chk = $pdo->prepare('SELECT id FROM loja_contatos_whatsapp WHERE id = ? LIMIT 1');
        $chk->execute([$id_contato_whatsapp]);
        if (!$chk->fetch()) {
            exibirAlerta('Cliente WhatsApp selecionado não encontrado.', 'danger');
            $podeSalvar = false;
        }
    }

    if ($podeSalvar) {
        try {
            $uid = (int) ($_SESSION['usuario_id'] ?? 0);
            if ($uid <= 0) {
                throw new RuntimeException('Sessão inválida. Faça login novamente.');
            }
            $unome = $_SESSION['usuario_nome'] ?? null;

            $stmt = $pdo->prepare('INSERT INTO loja_encomendas (
                tipo, status, prioridade, titulo, observacao, quantidade,
                id_contato_whatsapp, id_pessoa, nome_cliente_manual,
                id_usuario_criador, nome_usuario_criador, id_usuario_atribuido
            ) VALUES (?, \'pendente\', ?, ?, ?, ?, ?, NULL, NULL, ?, ?, ?)');
            $stmt->execute([
                $tipo,
                $prioridade,
                $titulo,
                $observacao,
                $quantidade,
                $id_contato_whatsapp,
                $uid,
                $unome,
                $id_usuario_atribuido,
            ]);
            exibirAlerta('Registro criado.', 'success');
            header('Location: encomendas.php');
            exit;
        } catch (PDOException $e) {
            exibirAlerta('Erro ao salvar: ' . $e->getMessage(), 'danger');
        } catch (RuntimeException $e) {
            exibirAlerta($e->getMessage(), 'danger');
        }
    }
}

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:720px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="encomendas.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--loja-dark);">Nova encomenda / recado</h1>
    </div>
    <?php mostrarAlerta(); ?>

    <?php if (!$temColContatoWhatsapp): ?>
    <div class="alert alert-warning small">
        Para vincular clientes da lista WhatsApp, execute
        <code>database/migracao_loja_encomendas_contato_whatsapp.sql</code> no banco.
    </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" id="formEncomenda">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Tipo</label>
                        <select name="tipo" class="form-select" id="fldTipo">
                            <option value="encomenda" <?= $postTipo === 'encomenda' ? 'selected' : '' ?>>Encomenda</option>
                            <option value="recado" <?= $postTipo === 'recado' ? 'selected' : '' ?>>Recado</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Prioridade</label>
                        <select name="prioridade" class="form-select">
                            <option value="normal" <?= $postPrioridade === 'normal' ? 'selected' : '' ?>>Normal</option>
                            <option value="urgente" <?= $postPrioridade === 'urgente' ? 'selected' : '' ?>>Urgente</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Título <span class="text-danger">*</span></label>
                    <input type="text" name="titulo" class="form-control" required maxlength="255"
                           value="<?= escapar($postTitulo) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Observação</label>
                    <textarea name="observacao" class="form-control" rows="3"><?= escapar($postObservacao) ?></textarea>
                </div>
                <div class="mb-3" id="wrapQuantidade">
                    <label class="form-label fw-bold">Quantidade</label>
                    <input type="number" name="quantidade" class="form-control" min="0" placeholder="Opcional (encomendas)"
                           value="<?= escapar($postQuantidade) ?>">
                </div>
                <div class="mb-3" id="wrapCliente">
                    <label class="form-label fw-bold">
                        Cliente (cadastrado)
                        <span class="text-danger" id="lblClienteObrig">*</span>
                        <span class="text-muted small fw-normal" id="lblClienteOpcional" style="display:none;">(opcional em recados)</span>
                    </label>
                    <select name="id_contato_whatsapp" id="fldCliente" class="form-select"
                            <?= $temColContatoWhatsapp ? '' : 'disabled' ?>>
                        <option value="">— Selecione —</option>
                        <?php foreach ($contatos as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"
                            <?= (string) $postContato === (string) $c['id'] ? 'selected' : '' ?>>
                            <?= escapar($c['nome']) ?> — <?= escapar($c['telefone']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($contatos)): ?>
                    <p class="form-text mb-0">
                        Nenhum contato cadastrado.
                        <a href="contatos_whatsapp.php">Cadastrar em Clientes WhatsApp</a>
                    </p>
                    <?php else: ?>
                    <p class="form-text mb-0">
                        Lista de <a href="contatos_whatsapp.php">Clientes WhatsApp</a>.
                    </p>
                    <?php endif; ?>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">Atribuir a</label>
                    <select name="id_usuario_atribuido" class="form-select">
                        <option value="">—</option>
                        <?php foreach ($usuarios as $u): ?>
                        <option value="<?= (int) $u['id'] ?>"
                            <?= (string) $postAtribuido === (string) $u['id'] ? 'selected' : '' ?>>
                            <?= escapar($u['nome']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-loja-primary" <?= $temColContatoWhatsapp ? '' : 'disabled' ?>>
                        <i class="bi bi-save"></i> Salvar
                    </button>
                    <a href="encomendas.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function() {
    var fldTipo = document.getElementById('fldTipo');
    var fldCliente = document.getElementById('fldCliente');
    var lblObrig = document.getElementById('lblClienteObrig');
    var lblOpc = document.getElementById('lblClienteOpcional');
    var wrapQtd = document.getElementById('wrapQuantidade');

    function atualizarTipo() {
        if (!fldTipo) return;
        var isEnc = fldTipo.value === 'encomenda';
        if (wrapQtd) wrapQtd.classList.toggle('opacity-50', !isEnc);
        if (fldCliente) fldCliente.required = isEnc;
        if (lblObrig) lblObrig.style.display = isEnc ? '' : 'none';
        if (lblOpc) lblOpc.style.display = isEnc ? 'none' : '';
    }

    fldTipo?.addEventListener('change', atualizarTipo);
    atualizarTipo();
})();
</script>
<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';
require_once 'includes/loja_auditoria.php';

verificarPermissao('gerenciar_fornecedores');

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: fornecedores.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM loja_fornecedores WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { header('Location: fornecedores.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'salvar';

    if ($acao === 'inativar') {
        try {
            $pdo->prepare('UPDATE loja_fornecedores SET ativo = 0 WHERE id = ?')->execute([$id]);
            loja_auditoria_registrar($pdo, 'inativar', 'fornecedor', (string) $id, $row['nome'] ?? '');
            exibirAlerta('Fornecedor inativado.', 'success');
            header('Location: fornecedores.php');
            exit;
        } catch (PDOException $e) {
            exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
        }
    } else {
        $nome           = trim($_POST['nome'] ?? '');
        $nome_fantasia  = trim($_POST['nome_fantasia'] ?? '') ?: null;
        $cnpjRaw        = trim($_POST['cnpj'] ?? '');
        $cnpjDigits     = preg_replace('/\D/', '', $cnpjRaw);
        $cnpjDb         = strlen($cnpjDigits) === 14 ? $cnpjDigits : null;
        $contato        = trim($_POST['contato'] ?? '') ?: null;
        $telefone       = trim($_POST['telefone'] ?? '') ?: null;
        $email          = trim($_POST['email'] ?? '') ?: null;
        $endereco       = trim($_POST['endereco'] ?? '') ?: null;
        $observacoes    = trim($_POST['observacoes'] ?? '') ?: null;
        $ativo          = isset($_POST['ativo']) ? intval($_POST['ativo']) : (int) $row['ativo'];

        $erro = '';
        if ($nome === '') {
            $erro = 'Nome / razão social é obrigatório.';
        } elseif (strlen($cnpjDigits) > 0 && strlen($cnpjDigits) !== 14) {
            $erro = 'CNPJ deve ter 14 dígitos ou ficar em branco.';
        }
        if (!$erro && $cnpjDb) {
            $chk = $pdo->prepare('SELECT id FROM loja_fornecedores WHERE cnpj = ? AND id != ? LIMIT 1');
            $chk->execute([$cnpjDb, $id]);
            if ($chk->fetch()) {
                $erro = 'Já existe outro fornecedor com este CNPJ.';
            }
        }

        if ($erro) {
            exibirAlerta($erro, 'danger');
        } else {
            try {
                $stmt = $pdo->prepare('UPDATE loja_fornecedores SET
                    nome = ?, nome_fantasia = ?, cnpj = ?, contato = ?, telefone = ?, email = ?, endereco = ?, observacoes = ?, ativo = ?
                    WHERE id = ?');
                $stmt->execute([$nome, $nome_fantasia, $cnpjDb, $contato, $telefone, $email, $endereco, $observacoes, $ativo, $id]);
                loja_auditoria_registrar($pdo, 'atualizar', 'fornecedor', (string) $id, ['nome' => $nome]);
                exibirAlerta('Fornecedor atualizado.', 'success');
                header('Location: fornecedores.php');
                exit;
            } catch (PDOException $e) {
                exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
            }
        }
    }
    $stmt = $pdo->prepare('SELECT * FROM loja_fornecedores WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
}

include 'includes/header.php';

$ativoTextoSidebar = !empty($row['ativo']) ? 'Ativo' : 'Inativo';
$nomeFantasiaSidebar = trim((string) ($row['nome_fantasia'] ?? ''));
if ($nomeFantasiaSidebar === '') {
    $nomeFantasiaSidebar = '—';
}
$cnpjSidebar = trim((string) ($row['cnpj'] ?? ''));
if ($cnpjSidebar === '') {
    $cnpjSidebar = '—';
}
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
</style>

<div class="container-fluid py-4 produto-edit-page">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h2 mb-0 fw-bold" style="color:var(--loja-dark);">Editar Fornecedor</h1>
        <a href="fornecedores.php" class="btn btn-outline-secondary btn-voltar-produto">
            <i class="bi bi-arrow-left"></i> Voltar
        </a>
    </div>

    <?php mostrarAlerta(); ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="card shadow-sm produto-edit-card">
                <div class="card-body p-4">
                    <form method="POST" id="formFornecedorEdit">
                        <input type="hidden" name="acao" value="salvar">

                        <div class="row g-3 mb-3">
                            <div class="col-lg-6">
                                <label class="form-label" for="fldNome">Nome / razão social <span class="text-danger">*</span></label>
                                <input type="text" name="nome" id="fldNome" class="form-control" required maxlength="200"
                                       value="<?= htmlspecialchars($row['nome']) ?>">
                            </div>
                            <div class="col-lg-3">
                                <label class="form-label" for="fldFantasia">Nome fantasia</label>
                                <input type="text" name="nome_fantasia" id="fldFantasia" class="form-control" maxlength="200"
                                       value="<?= htmlspecialchars($row['nome_fantasia'] ?? '') ?>">
                            </div>
                            <div class="col-lg-3">
                                <label class="form-label" for="fldAtivo">Status</label>
                                <select name="ativo" id="fldAtivo" class="form-select">
                                    <option value="1" <?= !empty($row['ativo']) ? 'selected' : '' ?>>Ativo</option>
                                    <option value="0" <?= empty($row['ativo']) ? 'selected' : '' ?>>Inativo</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-2">
                            <div class="col-lg-4">
                                <label class="form-label" for="fldCnpj">CNPJ</label>
                                <input type="text" name="cnpj" id="fldCnpj" class="form-control" maxlength="18"
                                       placeholder="00.000.000/0000-00"
                                       value="<?= htmlspecialchars($row['cnpj'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="secao-detalhes">
                            <h6 class="fw-bold mb-3" style="color:var(--loja-dark);">Detalhes adicionais</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="fldContato">Contato</label>
                                    <input type="text" name="contato" id="fldContato" class="form-control" maxlength="120"
                                           value="<?= htmlspecialchars($row['contato'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="fldTelefone">Telefone</label>
                                    <input type="text" name="telefone" id="fldTelefone" class="form-control" maxlength="30"
                                           value="<?= htmlspecialchars($row['telefone'] ?? '') ?>">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label" for="fldEmail">E-mail</label>
                                    <input type="email" name="email" id="fldEmail" class="form-control" maxlength="120"
                                           value="<?= htmlspecialchars($row['email'] ?? '') ?>">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label" for="fldEndereco">Endereço</label>
                                    <textarea name="endereco" id="fldEndereco" class="form-control" rows="2" maxlength="500"><?= htmlspecialchars($row['endereco'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label" for="fldObservacoes">Observações</label>
                                    <textarea name="observacoes" id="fldObservacoes" class="form-control" rows="3"><?= htmlspecialchars($row['observacoes'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4 pt-2">
                        <form method="POST" class="d-inline m-0" onsubmit="return confirm('Inativar este fornecedor? Produtos vinculados podem ficar sem fornecedor.');">
                            <input type="hidden" name="acao" value="inativar">
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-slash-circle"></i> Inativar registro
                            </button>
                        </form>
                        <button type="submit" form="formFornecedorEdit" class="btn btn-loja-primary btn-salvar-produto">
                            <i class="bi bi-check-lg"></i> Salvar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm produto-info-card">
                <div class="card-header produto-info-header border-0">
                    Informações
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="info-label">Razão social</div>
                        <div class="info-value" id="infoNome">
                            <i class="bi bi-truck me-1"></i><span><?= htmlspecialchars($row['nome']) ?></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Nome fantasia</div>
                        <div class="info-value" id="infoFantasia"><?= htmlspecialchars($nomeFantasiaSidebar) ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">CNPJ</div>
                        <div class="info-value" id="infoCnpj"><?= htmlspecialchars($cnpjSidebar) ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Status</div>
                        <div class="info-value" id="infoAtivo"><?= htmlspecialchars($ativoTextoSidebar) ?></div>
                    </div>
                    <div class="mb-0">
                        <div class="info-label">Telefone</div>
                        <div class="info-value" id="infoTelefone"><?= htmlspecialchars(trim((string) ($row['telefone'] ?? '')) ?: '—') ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var fldNome = document.getElementById('fldNome');
    var fldFantasia = document.getElementById('fldFantasia');
    var fldCnpj = document.getElementById('fldCnpj');
    var fldAtivo = document.getElementById('fldAtivo');
    var fldTelefone = document.getElementById('fldTelefone');
    var infoNome = document.getElementById('infoNome');
    var infoFantasia = document.getElementById('infoFantasia');
    var infoCnpj = document.getElementById('infoCnpj');
    var infoAtivo = document.getElementById('infoAtivo');
    var infoTelefone = document.getElementById('infoTelefone');

    function vazio(v) {
        return (v && v.trim()) ? v.trim() : '—';
    }

    function textoAtivo() {
        if (!fldAtivo) return '—';
        return fldAtivo.value === '1' ? 'Ativo' : 'Inativo';
    }

    function atualizarPainel() {
        if (infoNome) {
            var n = fldNome ? fldNome.value.trim() : '';
            infoNome.innerHTML = '<i class="bi bi-truck me-1"></i><span>' + (n || '—') + '</span>';
        }
        if (infoFantasia) infoFantasia.textContent = vazio(fldFantasia ? fldFantasia.value : '');
        if (infoCnpj) infoCnpj.textContent = vazio(fldCnpj ? fldCnpj.value : '');
        if (infoAtivo) infoAtivo.textContent = textoAtivo();
        if (infoTelefone) infoTelefone.textContent = vazio(fldTelefone ? fldTelefone.value : '');
    }

    [fldNome, fldFantasia, fldCnpj, fldAtivo, fldTelefone].forEach(function(el) {
        if (el) el.addEventListener('input', atualizarPainel);
        if (el && el.tagName === 'SELECT') el.addEventListener('change', atualizarPainel);
    });
    if (fldAtivo) fldAtivo.addEventListener('change', atualizarPainel);
})();
</script>

<?php include 'includes/footer.php'; ?>

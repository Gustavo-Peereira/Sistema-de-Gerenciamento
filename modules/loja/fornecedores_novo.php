<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';
require_once 'includes/loja_auditoria.php';

verificarPermissao('gerenciar_fornecedores');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome           = trim($_POST['nome'] ?? '');
    $nome_fantasia  = trim($_POST['nome_fantasia'] ?? '') ?: null;
    $cnpjRaw    = trim($_POST['cnpj'] ?? '');
    $cnpjDigits = preg_replace('/\D/', '', $cnpjRaw);
    $cnpjDb     = strlen($cnpjDigits) === 14 ? $cnpjDigits : null;

    $contato        = trim($_POST['contato'] ?? '') ?: null;
    $telefone       = trim($_POST['telefone'] ?? '') ?: null;
    $email          = trim($_POST['email'] ?? '') ?: null;
    $endereco       = trim($_POST['endereco'] ?? '') ?: null;
    $observacoes    = trim($_POST['observacoes'] ?? '') ?: null;

    $erro = '';
    if ($nome === '') {
        $erro = 'Nome / razão social é obrigatório.';
    } elseif (strlen($cnpjDigits) > 0 && strlen($cnpjDigits) !== 14) {
        $erro = 'CNPJ deve ter 14 dígitos ou ficar em branco.';
    }
    if (!$erro && $cnpjDb) {
        $chk = $pdo->prepare('SELECT id FROM loja_fornecedores WHERE cnpj = ? LIMIT 1');
        $chk->execute([$cnpjDb]);
        if ($chk->fetch()) {
            $erro = 'Já existe fornecedor com este CNPJ.';
        }
    }

    if ($erro) {
        exibirAlerta($erro, 'danger');
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO loja_fornecedores (
                nome, nome_fantasia, cnpj, contato, telefone, email, endereco, observacoes, ativo
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');
            $stmt->execute([
                $nome, $nome_fantasia, $cnpjDb,
                $contato, $telefone, $email, $endereco, $observacoes,
            ]);
            $newId = (string) $pdo->lastInsertId();
            loja_auditoria_registrar($pdo, 'criar', 'fornecedor', $newId, ['nome' => $nome]);
            exibirAlerta('Fornecedor cadastrado.', 'success');
            header('Location: fornecedores.php');
            exit;
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), '1062') !== false) {
                exibirAlerta('CNPJ duplicado ou tabela inexistente. Execute a migração SQL se necessário.', 'danger');
            } else {
                exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:700px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="fornecedores.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--loja-dark);">Novo fornecedor</h1>
    </div>
    <?php mostrarAlerta(); ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nome fornecedor <span class="text-danger">*</span></label>
                    <input type="text" name="nome" class="form-control" required maxlength="200">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Descrição do produto</label>
                    <textarea name="nome_fantasia" class="form-control" rows="3" maxlength="200"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">CNPJ (opcional, 14 dígitos)</label>
                    <input type="text" name="cnpj" class="form-control" maxlength="18" placeholder="Somente números">
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Contato</label>
                        <input type="text" name="contato" class="form-control" maxlength="120">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Telefone</label>
                        <input type="text" name="telefone" class="form-control" maxlength="30">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">E-mail</label>
                    <input type="email" name="email" class="form-control" maxlength="120">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Endereço</label>
                    <textarea name="endereco" class="form-control" rows="2" maxlength="500"></textarea>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">Observações</label>
                    <textarea name="observacoes" class="form-control" rows="3"></textarea>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-loja-primary"><i class="bi bi-save"></i> Salvar</button>
                    <a href="fornecedores.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

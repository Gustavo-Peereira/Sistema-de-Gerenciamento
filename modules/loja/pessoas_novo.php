<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_pessoas');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome     = trim($_POST['nome'] ?? '');
    $cpf      = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');

    if (empty($nome) || strlen($cpf) < 11) {
        exibirAlerta('Nome e CPF são obrigatórios.', 'danger');
    } else {
        $cpf_fmt = strlen($cpf) === 11 ? substr($cpf,0,3).'.'.substr($cpf,3,3).'.'.substr($cpf,6,3).'-'.substr($cpf,9,2) : $cpf;
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO loja_pessoas (nome, cpf, telefone) VALUES (?, ?, ?)");
            $stmt->execute([$nome, $cpf_fmt, $telefone ?: null]);
            $id_pessoa = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO loja_saldos_cartao (id_pessoa, saldo) VALUES (?, 0.00)")->execute([$id_pessoa]);
            $pdo->commit();
            exibirAlerta('Cliente cadastrado com sucesso!', 'success');
            header('Location: pessoas.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $msg = str_contains($e->getMessage(), 'Duplicate') ? 'CPF já cadastrado.' : $e->getMessage();
            exibirAlerta('Erro: ' . $msg, 'danger');
        }
    }
}

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:600px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="pessoas.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--loja-dark);">Novo Cliente</h1>
    </div>
    <?php mostrarAlerta(); ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nome completo <span class="text-danger">*</span></label>
                    <input type="text" name="nome" class="form-control" required placeholder="Nome do cliente">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">CPF <span class="text-danger">*</span></label>
                    <input type="text" name="cpf" id="cpf" class="form-control" required maxlength="14" placeholder="000.000.000-00">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">Telefone</label>
                    <input type="text" name="telefone" class="form-control" placeholder="(00) 00000-0000">
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-loja-primary"><i class="bi bi-save"></i> Salvar</button>
                    <a href="pessoas.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('cpf').addEventListener('input', function() {
    let v = this.value.replace(/\D/g, '').substring(0, 11);
    if (v.length > 9) v = v.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
    else if (v.length > 6) v = v.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
    else if (v.length > 3) v = v.replace(/(\d{3})(\d{1,3})/, '$1.$2');
    this.value = v;
});
</script>

<?php include 'includes/footer.php'; ?>

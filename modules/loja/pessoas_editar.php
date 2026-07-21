<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_pessoas');

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: pessoas.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM loja_pessoas WHERE id_pessoa = ?");
$stmt->execute([$id]);
$pessoa = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$pessoa) { header('Location: pessoas.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome     = trim($_POST['nome'] ?? '');
    $cpf      = trim($_POST['cpf'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');

    if (empty($nome) || empty($cpf)) {
        exibirAlerta('Nome e CPF são obrigatórios.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE loja_pessoas SET nome = ?, cpf = ?, telefone = ? WHERE id_pessoa = ?");
            $stmt->execute([$nome, $cpf, $telefone ?: null, $id]);
            exibirAlerta('Cliente atualizado!', 'success');
            header('Location: pessoas.php');
            exit;
        } catch (PDOException $e) {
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
        <h1 class="h3 mb-0" style="color:var(--loja-dark);">Editar Cliente</h1>
    </div>
    <?php mostrarAlerta(); ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nome <span class="text-danger">*</span></label>
                    <input type="text" name="nome" class="form-control" required value="<?= htmlspecialchars($pessoa['nome']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">CPF <span class="text-danger">*</span></label>
                    <input type="text" name="cpf" class="form-control" required value="<?= htmlspecialchars($pessoa['cpf']) ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">Telefone</label>
                    <input type="text" name="telefone" class="form-control" value="<?= htmlspecialchars($pessoa['telefone'] ?? '') ?>">
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-loja-primary"><i class="bi bi-save"></i> Salvar</button>
                    <a href="pessoas.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

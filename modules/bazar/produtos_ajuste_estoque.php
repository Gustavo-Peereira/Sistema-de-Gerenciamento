<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_produtos');

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: produtos.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM bazar_produtos WHERE id = ?");
$stmt->execute([$id]);
$prod = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$prod) { header('Location: produtos.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo       = $_POST['tipo'] ?? 'entrada';
    $quantidade = intval($_POST['quantidade'] ?? 0);
    $motivo     = trim($_POST['motivo'] ?? '');

    if ($quantidade <= 0) {
        exibirAlerta('Quantidade deve ser maior que zero.', 'danger');
    } else {
        try {
            $pdo->beginTransaction();
            $estoque_anterior = $prod['estoque'];

            if ($tipo === 'entrada') {
                $novo_estoque = $estoque_anterior + $quantidade;
            } else {
                if ($quantidade > $estoque_anterior) throw new Exception('Estoque insuficiente para saída.');
                $novo_estoque = $estoque_anterior - $quantidade;
            }

            $pdo->prepare("UPDATE bazar_produtos SET estoque = ? WHERE id = ?")->execute([$novo_estoque, $id]);
            $pdo->prepare("INSERT INTO bazar_historico_estoque (id_produto, tipo_operacao, quantidade, quantidade_anterior, motivo, data_operacao) VALUES (?, ?, ?, ?, ?, NOW())")
                ->execute([$id, $tipo, $quantidade, $estoque_anterior, $motivo ?: 'Ajuste manual']);

            $pdo->commit();
            exibirAlerta("Estoque atualizado! Novo estoque: $novo_estoque unidades.", 'success');
            header('Location: produtos.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
            $stmt->execute([$id]);
            $prod = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
}

$stmt_hist = $pdo->prepare("SELECT * FROM bazar_historico_estoque WHERE id_produto = ? ORDER BY data_operacao DESC LIMIT 20");
$stmt_hist->execute([$id]);
$historico = $stmt_hist->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:700px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="produtos.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--bazar-dark);">Ajuste de Estoque</h1>
    </div>
    <?php mostrarAlerta(); ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header bazar-panel-header">
            <strong><?= htmlspecialchars($prod['nome_produto']) ?></strong>
            &mdash; Estoque atual: <span class="badge bg-primary"><?= $prod['estoque'] ?></span>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Tipo de operação</label>
                        <select name="tipo" class="form-select">
                            <option value="entrada">Entrada</option>
                            <option value="saida">Saída</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Quantidade <span class="text-danger">*</span></label>
                        <input type="number" name="quantidade" class="form-control" required min="1" placeholder="0">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Motivo</label>
                        <input type="text" name="motivo" class="form-control" placeholder="Ex: Compra, Devolução...">
                    </div>
                </div>
                <button type="submit" class="btn btn-bazar-primary"><i class="bi bi-save"></i> Aplicar Ajuste</button>
            </form>
        </div>
    </div>

    <?php if (!empty($historico)): ?>
    <div class="card shadow-sm">
        <div class="card-header fw-bold bazar-panel-header">
            <i class="bi bi-clock-history"></i> Histórico de Ajustes
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="bazar-thead"><tr><th>Data</th><th>Tipo</th><th>Qtd</th><th>Anterior</th><th>Motivo</th></tr></thead>
                    <tbody>
                    <?php foreach ($historico as $h): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($h['data_operacao'])) ?></td>
                        <td><span class="badge bg-<?= $h['tipo_operacao'] === 'entrada' ? 'success' : 'warning' ?>"><?= $h['tipo_operacao'] ?></span></td>
                        <td><?= $h['quantidade'] ?></td>
                        <td><?= $h['quantidade_anterior'] ?></td>
                        <td><?= htmlspecialchars($h['motivo']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_produtos');

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: produtos.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM loja_produtos WHERE id = ?");
$stmt->execute([$id]);
$prod = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$prod) { header('Location: produtos.php'); exit; }

$hasFornecedorHist = false;
try {
    $hasFornecedorHist = (bool) $pdo->query("SHOW COLUMNS FROM loja_historico_estoque LIKE 'fornecedor_id'")->fetch();
} catch (PDOException $e) {
    $hasFornecedorHist = false;
}

$fornecedores = [];
try {
    $fornecedores = $pdo->query("SELECT id, nome FROM loja_fornecedores WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $fornecedores = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo       = $_POST['tipo'] ?? 'entrada';
    $quantidade = intval($_POST['quantidade'] ?? 0);
    $motivo     = trim($_POST['motivo'] ?? '');
    $fornecedor_id_post = intval($_POST['fornecedor_id'] ?? 0) ?: null;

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

            $motivoGravar = $motivo !== '' ? $motivo : 'Ajuste manual';
            $motivoIndicaCompra = (stripos($motivoGravar, 'compra') !== false);
            $fornecedorIns = (
                $tipo === 'entrada'
                && $hasFornecedorHist
                && $fornecedor_id_post
                && $motivoIndicaCompra
            ) ? $fornecedor_id_post : null;

            $pdo->prepare("UPDATE loja_produtos SET estoque = ? WHERE id = ?")->execute([$novo_estoque, $id]);
            if ($hasFornecedorHist) {
                $pdo->prepare("INSERT INTO loja_historico_estoque (id_produto, tipo_operacao, quantidade, quantidade_anterior, motivo, fornecedor_id, data_operacao) VALUES (?, ?, ?, ?, ?, ?, NOW())")
                    ->execute([$id, $tipo, $quantidade, $estoque_anterior, $motivoGravar, $fornecedorIns]);
            } else {
                $pdo->prepare("INSERT INTO loja_historico_estoque (id_produto, tipo_operacao, quantidade, quantidade_anterior, motivo, data_operacao) VALUES (?, ?, ?, ?, ?, NOW())")
                    ->execute([$id, $tipo, $quantidade, $estoque_anterior, $motivoGravar]);
            }

            $pdo->commit();
            $msgOk = "Estoque atualizado! Novo estoque: $novo_estoque unidades.";
            if ($tipo === 'entrada' && $fornecedor_id_post && !$motivoIndicaCompra) {
                exibirAlerta(
                    $msgOk . ' O fornecedor só é gravado no histórico (e no relatório de compras) quando o motivo contiver a palavra «Compra».',
                    'warning'
                );
            } else {
                exibirAlerta($msgOk, 'success');
            }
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

$stmt_hist = $pdo->prepare("
    SELECT h.*, f.nome AS fornecedor_nome
    FROM loja_historico_estoque h
    LEFT JOIN loja_fornecedores f ON h.fornecedor_id = f.id
    WHERE h.id_produto = ? ORDER BY h.data_operacao DESC LIMIT 20
");
try {
    $stmt_hist->execute([$id]);
    $historico = $stmt_hist->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stmt_hist = $pdo->prepare("SELECT * FROM loja_historico_estoque WHERE id_produto = ? ORDER BY data_operacao DESC LIMIT 20");
    $stmt_hist->execute([$id]);
    $historico = $stmt_hist->fetchAll(PDO::FETCH_ASSOC);
}

include 'includes/header.php';
?>

<div class="container py-4" style="max-width:700px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="produtos.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h3 mb-0" style="color:var(--loja-dark);">Ajuste de Estoque</h1>
    </div>
    <?php mostrarAlerta(); ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header" style="background:var(--loja-dark);color:var(--loja-gold);">
            <strong><?= htmlspecialchars($prod['nome_produto']) ?></strong>
            &mdash; Estoque atual: <span class="badge bg-primary"><?= $prod['estoque'] ?></span>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">Tipo de operação</label>
                        <select name="tipo" id="fldTipoOperacao" class="form-select">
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
                        <input type="text" name="motivo" class="form-control" placeholder="Ex.: Compra — fornecedor X (obrigatório «Compra» para vincular fornecedor)">
                    </div>
                </div>
                <?php if ($hasFornecedorHist && !empty($fornecedores)): ?>
                <div class="mb-3" id="wrapFornecedor">
                    <label class="form-label fw-bold">Fornecedor (entrada / compra)</label>
                    <select name="fornecedor_id" id="fldFornecedor" class="form-select">
                        <option value="">—</option>
                        <?php foreach ($fornecedores as $f): ?>
                        <option value="<?= (int) $f['id'] ?>"><?= htmlspecialchars($f['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted d-block">Só entra no relatório de <strong>compras por fornecedor</strong> se o <strong>motivo</strong> contiver <strong>Compra</strong> (ex.: «Compra fornecedor Fulano»).</small>
                </div>
                <?php endif; ?>
                <button type="submit" class="btn btn-loja-primary"><i class="bi bi-save"></i> Aplicar Ajuste</button>
            </form>
        </div>
    </div>

    <?php if (!empty($historico)): ?>
    <div class="card shadow-sm">
        <div class="card-header fw-bold" style="background:var(--loja-dark);color:var(--loja-gold);">
            <i class="bi bi-clock-history"></i> Histórico de Ajustes
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Data</th><th>Tipo</th><th>Qtd</th><th>Anterior</th><th>Motivo</th><?php if ($hasFornecedorHist): ?><th>Fornecedor</th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($historico as $h): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($h['data_operacao'])) ?></td>
                        <td><span class="badge bg-<?= $h['tipo_operacao'] === 'entrada' ? 'success' : 'warning' ?>"><?= $h['tipo_operacao'] ?></span></td>
                        <td><?= $h['quantidade'] ?></td>
                        <td><?= $h['quantidade_anterior'] ?></td>
                        <td><?= htmlspecialchars($h['motivo']) ?></td>
                        <?php if ($hasFornecedorHist): ?>
                        <td><?= htmlspecialchars($h['fornecedor_nome'] ?? '') ?></td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
(function() {
    var fldTipo = document.getElementById('fldTipoOperacao');
    var wrapFornecedor = document.getElementById('wrapFornecedor');
    var fldFornecedor = document.getElementById('fldFornecedor');
    if (!fldTipo || !wrapFornecedor) return;

    function atualizarFornecedor() {
        var isEntrada = fldTipo.value === 'entrada';
        wrapFornecedor.style.display = isEntrada ? '' : 'none';
        if (fldFornecedor) {
            fldFornecedor.disabled = !isEntrada;
            if (!isEntrada) {
                fldFornecedor.value = '';
            }
        }
    }

    fldTipo.addEventListener('change', atualizarFornecedor);
    atualizarFornecedor();
})();
</script>

<?php include 'includes/footer.php'; ?>

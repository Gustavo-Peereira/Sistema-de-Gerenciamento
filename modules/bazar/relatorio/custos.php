<?php
require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';
require_once '../includes/funcoes.php';

verificarPermissao('visualizar_relatorios');

$data_ini = $_GET['data_ini'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');

$module_path = '../';
require_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="../relatorios.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h2 mb-0" style="color:var(--bazar-dark);">
            <i class="bi bi-calculator" style="color:var(--bazar-gold);"></i> Relatório de Custos
        </h1>
    </div>

    <div class="card mb-3 shadow-sm">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4"><label class="form-label small fw-bold">De</label><input type="date" name="data_ini" class="form-control" value="<?= $data_ini ?>"></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Até</label><input type="date" name="data_fim" class="form-control" value="<?= $data_fim ?>"></div>
                <div class="col-md-4"><button type="submit" class="btn btn-bazar-secondary w-100"><i class="bi bi-search"></i> Gerar</button></div>
            </form>
        </div>
    </div>

    <div id="custos-container">
        <p class="text-muted text-center py-4">Relatório de custos em desenvolvimento. Dados disponíveis em breve.</p>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

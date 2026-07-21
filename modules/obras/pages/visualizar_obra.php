<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/get_arquivos.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: ../index.php?page=relatorios');
    exit;
}

$id = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM obras_servicos WHERE id = ?");
$stmt->execute([$id]);
$obra = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$obra) {
    header('Location: ../index.php?page=relatorios');
    exit;
}

$ob_current_page = 'visualizar_obra';
$ob_page_title = $obra['descricao'];
require_once __DIR__ . '/../includes/header.php';

$statusColor = 'secondary';
switch ($obra['status']) {
    case 'Em Andamento': $statusColor = 'primary'; break;
    case 'Concluído': $statusColor = 'success'; break;
    case 'Pendente': $statusColor = 'warning'; break;
    case 'Cancelado': $statusColor = 'danger'; break;
}
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="../index.php?page=dashboard">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="../index.php?page=relatorios">Relatórios</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($obra['descricao']); ?></li>
    </ol>
</nav>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h4 class="card-title mb-0">Detalhes do serviço</h4>
        <span class="badge bg-<?php echo $statusColor; ?>"><?php echo htmlspecialchars($obra['status']); ?></span>
    </div>
    <div class="card-body ob-dl">
        <div class="row">
            <div class="col-md-6">
                <h5 class="border-bottom pb-2 mb-3">Informações gerais</h5>
                <dl class="row">
                    <dt class="col-sm-4">Descrição</dt>
                    <dd class="col-sm-8"><?php echo htmlspecialchars($obra['descricao']); ?></dd>

                    <dt class="col-sm-4">Responsável</dt>
                    <dd class="col-sm-8"><?php echo htmlspecialchars($obra['responsavel']); ?></dd>
                </dl>
            </div>
            <div class="col-md-6">
                <h5 class="border-bottom pb-2 mb-3">Informações financeiras</h5>
                <dl class="row">
                    <dt class="col-sm-4">Valor total</dt>
                    <dd class="col-sm-8 money-value">R$ <?php echo number_format($obra['total'] ?? 0, 2, ',', '.'); ?></dd>

                    <dt class="col-sm-4">Valor antecipado</dt>
                    <dd class="col-sm-8 money-value">R$ <?php echo number_format($obra['valor_antecipado'] ?? 0, 2, ',', '.'); ?></dd>

                    <dt class="col-sm-4">Valor faltante</dt>
                    <dd class="col-sm-8 money-value">R$ <?php echo number_format(($obra['total'] ?? 0) - ($obra['valor_antecipado'] ?? 0), 2, ',', '.'); ?></dd>
                </dl>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <h5 class="border-bottom pb-2 mb-3">Datas</h5>
                <dl class="row">
                    <dt class="col-sm-5">Ordem de serviço</dt>
                    <dd class="col-sm-7"><?php echo $obra['data_ordem_servico'] ? date('d/m/Y', strtotime($obra['data_ordem_servico'])) : '-'; ?></dd>

                    <dt class="col-sm-5">Previsão de entrega</dt>
                    <dd class="col-sm-7"><?php echo $obra['previsao_entrega'] ? date('d/m/Y', strtotime($obra['previsao_entrega'])) : '-'; ?></dd>
                </dl>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <h5 class="border-bottom pb-2 mb-3">Documentos</h5>
            </div>

            <div class="col-md-4 mt-2">
                <h6><i class="bi bi-receipt"></i> Comprovantes de pagamento</h6>
                <?php
                $arquivos = getArquivosServico($pdo, $id, 'comprovante_pagamento');
                if (!empty($arquivos)): ?>
                    <div class="list-group">
                        <?php foreach ($arquivos as $arquivo): ?>
                            <a href="../<?php echo htmlspecialchars($arquivo['caminho_arquivo']); ?>"
                               target="_blank"
                               class="list-group-item list-group-item-action">
                                <i class="bi bi-file-earmark-text"></i>
                                <?php echo htmlspecialchars($arquivo['nome_arquivo']); ?>
                                <small class="text-muted d-block">
                                    <?php echo date('d/m/Y H:i', strtotime($arquivo['data_upload'])); ?>
                                </small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted"><small>Nenhum comprovante anexado</small></p>
                <?php endif; ?>
            </div>

            <div class="col-md-4 mt-2">
                <h6><i class="bi bi-file-text"></i> Notas fiscais</h6>
                <?php
                $arquivos = getArquivosServico($pdo, $id, 'nota_fiscal');
                if (!empty($arquivos)): ?>
                    <div class="list-group">
                        <?php foreach ($arquivos as $arquivo): ?>
                            <a href="../<?php echo htmlspecialchars($arquivo['caminho_arquivo']); ?>"
                               target="_blank"
                               class="list-group-item list-group-item-action">
                                <i class="bi bi-file-earmark-text"></i>
                                <?php echo htmlspecialchars($arquivo['nome_arquivo']); ?>
                                <small class="text-muted d-block">
                                    <?php echo date('d/m/Y H:i', strtotime($arquivo['data_upload'])); ?>
                                </small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted"><small>Nenhuma nota fiscal anexada</small></p>
                <?php endif; ?>
            </div>

            <div class="col-md-4 mt-2">
                <h6><i class="bi bi-clipboard-check"></i> Ordens de serviço</h6>
                <?php
                $arquivos = getArquivosServico($pdo, $id, 'ordem_servico');
                if (!empty($arquivos)): ?>
                    <div class="list-group">
                        <?php foreach ($arquivos as $arquivo): ?>
                            <a href="../<?php echo htmlspecialchars($arquivo['caminho_arquivo']); ?>"
                               target="_blank"
                               class="list-group-item list-group-item-action">
                                <i class="bi bi-file-earmark-text"></i>
                                <?php echo htmlspecialchars($arquivo['nome_arquivo']); ?>
                                <small class="text-muted d-block">
                                    <?php echo date('d/m/Y H:i', strtotime($arquivo['data_upload'])); ?>
                                </small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted"><small>Nenhuma ordem de serviço anexada</small></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <a href="../index.php?page=dashboard" class="btn btn-secondary">Voltar</a>
        <a href="editar_obra.php?id=<?php echo $obra['id']; ?>" class="btn btn-warning">
            <i class="bi bi-pencil"></i> Editar
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

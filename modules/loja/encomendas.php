<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissaoPaginaLoja('encomendas.php');
$podeEditar = temPermissao('gerenciar_encomendas');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $podeEditar) {
    $action = $_POST['action'] ?? '';
    $idEnc  = intval($_POST['id_encomenda'] ?? 0);
    $redir  = ['tipo' => (string) ($_POST['ret_tipo'] ?? ''), 'status' => (string) ($_POST['ret_status'] ?? '')];
    $redir  = array_filter($redir, static function ($v) { return $v !== ''; });
    $redirUrl = 'encomendas.php' . ($redir ? ('?' . http_build_query($redir)) : '');

    try {
        if ($action === 'toggle_status' && $idEnc) {
            $st = $pdo->prepare('SELECT status FROM loja_encomendas WHERE id = ?');
            $st->execute([$idEnc]);
            $cur = $st->fetchColumn();
            if ($cur === 'pendente') {
                $pdo->prepare("UPDATE loja_encomendas SET status = 'concluido', done_at = NOW() WHERE id = ?")->execute([$idEnc]);
            } else {
                $pdo->prepare("UPDATE loja_encomendas SET status = 'pendente', done_at = NULL WHERE id = ?")->execute([$idEnc]);
            }
            exibirAlerta('Status atualizado.', 'success');
            header('Location: ' . $redirUrl);
            exit;
        }
        if ($action === 'delete' && $idEnc) {
            $pdo->prepare('DELETE FROM loja_encomendas WHERE id = ?')->execute([$idEnc]);
            exibirAlerta('Registro removido.', 'success');
            header('Location: ' . $redirUrl);
            exit;
        }
        if ($action === 'add_update' && $idEnc) {
            $texto = trim($_POST['texto_atualizacao'] ?? '');
            if ($texto === '') {
                exibirAlerta('Digite o texto da atualização.', 'warning');
                header('Location: ' . $redirUrl);
                exit;
            }
            $uid = (int) ($_SESSION['usuario_id'] ?? 0) ?: null;
            $pdo->prepare('INSERT INTO loja_encomenda_atualizacoes (id_encomenda, texto, usuario_id) VALUES (?, ?, ?)')
                ->execute([$idEnc, $texto, $uid]);
            exibirAlerta('Atualização registrada.', 'success');
            header('Location: ' . $redirUrl);
            exit;
        }
    } catch (PDOException $e) {
        exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
    }
}

$filtroTipo   = $_GET['tipo'] ?? '';
$filtroStatus = $_GET['status'] ?? '';
$temColContatoWhatsapp = loja_encomendas_tem_contato_whatsapp($pdo);

if ($temColContatoWhatsapp) {
    $sql = 'SELECT e.*, p.nome AS pessoa_nome, cw.nome AS contato_whatsapp_nome, cw.telefone AS contato_whatsapp_telefone
            FROM loja_encomendas e
            LEFT JOIN loja_pessoas p ON e.id_pessoa = p.id_pessoa
            LEFT JOIN loja_contatos_whatsapp cw ON e.id_contato_whatsapp = cw.id
            WHERE 1=1';
} else {
    $sql = 'SELECT e.*, p.nome AS pessoa_nome, NULL AS contato_whatsapp_nome, NULL AS contato_whatsapp_telefone
            FROM loja_encomendas e
            LEFT JOIN loja_pessoas p ON e.id_pessoa = p.id_pessoa
            WHERE 1=1';
}
$params = [];
if ($filtroTipo === 'encomenda' || $filtroTipo === 'recado') {
    $sql .= ' AND e.tipo = ?';
    $params[] = $filtroTipo;
}
if ($filtroStatus === 'pendente' || $filtroStatus === 'concluido') {
    $sql .= ' AND e.status = ?';
    $params[] = $filtroStatus;
}
$sql .= ' ORDER BY (e.status = \'pendente\') DESC, (e.prioridade = \'urgente\') DESC, e.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lista = $stmt->fetchAll(PDO::FETCH_ASSOC);

$updatesByEnc = [];
if ($lista) {
    $ids = array_map(static function ($r) { return (int) $r['id']; }, $lista);
    $in  = implode(',', $ids);
    $u   = $pdo->query('SELECT a.*, u.nome AS usuario_nome FROM loja_encomenda_atualizacoes a
        LEFT JOIN loja_usuarios u ON a.usuario_id = u.id
        WHERE a.id_encomenda IN (' . $in . ') ORDER BY a.created_at ASC');
    foreach ($u->fetchAll(PDO::FETCH_ASSOC) as $up) {
        $eid = (int) $up['id_encomenda'];
        $updatesByEnc[$eid][] = $up;
    }
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h1 class="h2 mb-0" style="color:var(--loja-dark);">
            <i class="bi bi-clipboard-check" style="color:var(--loja-gold);"></i> Encomendas e recados
        </h1>
        <?php if ($podeEditar): ?>
        <a href="encomendas_novo.php" class="btn btn-loja-primary"><i class="bi bi-plus-circle"></i> Novo</a>
        <?php endif; ?>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-0 fw-bold">Tipo</label>
                    <select name="tipo" class="form-select form-select-sm">
                        <option value="" <?= $filtroTipo === '' ? 'selected' : '' ?>>Todos</option>
                        <option value="encomenda" <?= $filtroTipo === 'encomenda' ? 'selected' : '' ?>>Encomenda</option>
                        <option value="recado" <?= $filtroTipo === 'recado' ? 'selected' : '' ?>>Recado</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-0 fw-bold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="" <?= $filtroStatus === '' ? 'selected' : '' ?>>Todos</option>
                        <option value="pendente" <?= $filtroStatus === 'pendente' ? 'selected' : '' ?>>Pendentes</option>
                        <option value="concluido" <?= $filtroStatus === 'concluido' ? 'selected' : '' ?>>Concluídos</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-loja-secondary w-100">Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <?php mostrarAlerta(); ?>

    <?php if (empty($lista)): ?>
    <div class="alert alert-info">Nenhum registro encontrado.</div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($lista as $e):
            $eid = (int) $e['id'];
            if (!empty($e['contato_whatsapp_nome'])) {
                $cliente = htmlspecialchars($e['contato_whatsapp_nome']);
                if (!empty($e['contato_whatsapp_telefone'])) {
                    $cliente .= ' <span class="text-muted">(' . htmlspecialchars($e['contato_whatsapp_telefone']) . ')</span>';
                }
            } elseif (!empty($e['pessoa_nome'])) {
                $cliente = htmlspecialchars($e['pessoa_nome']);
            } elseif (!empty($e['nome_cliente_manual'])) {
                $cliente = htmlspecialchars($e['nome_cliente_manual']);
            } else {
                $cliente = '—';
            }
            ?>
        <div class="col-12">
            <div class="card shadow-sm h-100 <?= $e['prioridade'] === 'urgente' ? 'border-danger' : '' ?>" style="border-left:4px solid <?= $e['status'] === 'pendente' ? 'var(--loja-gold)' : '#6c757d' ?>;">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start">
                        <div>
                            <span class="badge bg-<?= $e['tipo'] === 'encomenda' ? 'primary' : 'secondary' ?>"><?= htmlspecialchars($e['tipo']) ?></span>
                            <span class="badge bg-<?= $e['status'] === 'pendente' ? 'warning text-dark' : 'success' ?>"><?= htmlspecialchars($e['status']) ?></span>
                            <?php if ($e['prioridade'] === 'urgente'): ?><span class="badge bg-danger">Urgente</span><?php endif; ?>
                            <h5 class="mt-2 mb-1"><?= htmlspecialchars($e['titulo']) ?></h5>
                            <div class="small text-muted">
                                Cliente: <?= $cliente ?>
                                <?php if ($e['quantidade'] !== null && $e['quantidade'] !== ''): ?> · Qtd: <?= (int) $e['quantidade'] ?><?php endif; ?>
                                · Criado: <?= date('d/m/Y H:i', strtotime($e['created_at'])) ?>
                                <?php if (!empty($e['nome_usuario_criador'])): ?> por <?= htmlspecialchars($e['nome_usuario_criador']) ?><?php endif; ?>
                            </div>
                            <?php if (!empty($e['observacao'])): ?>
                            <p class="mb-2 mt-2 small"><?= nl2br(htmlspecialchars($e['observacao'])) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if ($podeEditar): ?>
                        <div class="d-flex flex-wrap gap-1">
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="ret_tipo" value="<?= htmlspecialchars($filtroTipo) ?>">
                                <input type="hidden" name="ret_status" value="<?= htmlspecialchars($filtroStatus) ?>">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id_encomenda" value="<?= $eid ?>">
                                <button type="submit" class="btn btn-sm btn-outline-<?= $e['status'] === 'pendente' ? 'success' : 'warning' ?>">
                                    <?= $e['status'] === 'pendente' ? 'Concluir' : 'Reabrir' ?>
                                </button>
                            </form>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Excluir este registro?');">
                                <input type="hidden" name="ret_tipo" value="<?= htmlspecialchars($filtroTipo) ?>">
                                <input type="hidden" name="ret_status" value="<?= htmlspecialchars($filtroStatus) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id_encomenda" value="<?= $eid ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($updatesByEnc[$eid])): ?>
                    <div class="mt-3 small border-top pt-2">
                        <strong class="d-block mb-1"><i class="bi bi-chat-dots"></i> Atualizações</strong>
                        <ul class="mb-0 ps-3">
                            <?php foreach ($updatesByEnc[$eid] as $up): ?>
                            <li>
                                <?= date('d/m H:i', strtotime($up['created_at'])) ?>
                                <?php if (!empty($up['usuario_nome'])): ?>(<?= htmlspecialchars($up['usuario_nome']) ?>)<?php endif; ?>:
                                <?= nl2br(htmlspecialchars($up['texto'])) ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <?php if ($podeEditar): ?>
                    <form method="POST" class="mt-3 row g-2 align-items-end">
                        <input type="hidden" name="ret_tipo" value="<?= htmlspecialchars($filtroTipo) ?>">
                        <input type="hidden" name="ret_status" value="<?= htmlspecialchars($filtroStatus) ?>">
                        <input type="hidden" name="action" value="add_update">
                        <input type="hidden" name="id_encomenda" value="<?= $eid ?>">
                        <div class="col-md-9">
                            <label class="form-label small mb-0">Nova atualização (recado interno)</label>
                            <input type="text" name="texto_atualizacao" class="form-control form-control-sm" placeholder="Texto…" maxlength="2000">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-loja-primary w-100">Adicionar</button>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';

verificarPermissao('gerenciar_contatos_whatsapp');

$stmt = $pdo->query("SELECT * FROM loja_contatos_whatsapp ORDER BY nome ASC");
$contatos = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="page-hero mb-0">
            <h1><i class="bi bi-whatsapp me-2" style="color:#25D366;"></i> Contatos WhatsApp</h1>
            <p>Gerencie os contatos de clientes para WhatsApp</p>
        </div>
        <button class="btn btn-loja-primary" data-bs-toggle="modal" data-bs-target="#modalContato">
            <i class="bi bi-plus-circle"></i> Novo Contato
        </button>
    </div>

    <?php mostrarAlerta(); ?>

    <!-- Busca -->
    <div class="card mb-3 shadow-sm">
        <div class="card-body py-2">
            <input type="text" id="busca" class="form-control" placeholder="Buscar por nome ou telefone...">
        </div>
    </div>

    <!-- Tabela -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-loja mb-0" id="tabelaContatos">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nome</th>
                            <th>Telefone</th>
                            <th>Cadastrado em</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($contatos)): ?>
                        <tr id="sem-dados"><td colspan="5" class="text-center text-muted py-4">Nenhum contato cadastrado.</td></tr>
                    <?php else: ?>
                    <?php foreach ($contatos as $c): ?>
                        <tr>
                            <td><?= $c['id'] ?></td>
                            <td><strong><?= htmlspecialchars($c['nome']) ?></strong></td>
                            <td>
                                <a href="https://wa.me/55<?= preg_replace('/\D/', '', $c['telefone']) ?>"
                                   target="_blank" class="text-decoration-none">
                                    <i class="bi bi-whatsapp text-success"></i>
                                    <?= htmlspecialchars($c['telefone']) ?>
                                </a>
                            </td>
                            <td><small class="text-muted"><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></small></td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-warning btn-editar"
                                        data-id="<?= $c['id'] ?>"
                                        data-nome="<?= htmlspecialchars($c['nome'], ENT_QUOTES) ?>"
                                        data-telefone="<?= htmlspecialchars($c['telefone'], ENT_QUOTES) ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger btn-excluir" data-id="<?= $c['id'] ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer text-muted small d-flex justify-content-between">
            <span id="contagem"><?= count($contatos) ?> contato(s)</span>
        </div>
    </div>
</div>

<!-- Modal Novo/Editar Contato -->
<div class="modal fade" id="modalContato" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background:var(--loja-dark);color:white;">
                <h5 class="modal-title" id="modalTitulo"><i class="bi bi-whatsapp me-2" style="color:#25D366;"></i> Contato</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="contatoId">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nome <span class="text-danger">*</span></label>
                    <input type="text" id="contatoNome" class="form-control" placeholder="Nome completo" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Telefone / WhatsApp <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-whatsapp text-success"></i></span>
                        <input type="tel" id="contatoTelefone" class="form-control" placeholder="(XX) XXXXX-XXXX" required>
                    </div>
                </div>
                <div id="modalErro" class="alert alert-danger d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnSalvar" class="btn btn-loja-primary"><i class="bi bi-save"></i> Salvar</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
const modalEl = document.getElementById('modalContato');
const modal   = new bootstrap.Modal(modalEl);

document.getElementById('busca').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    let visivel = 0;
    document.querySelectorAll('#tabelaContatos tbody tr:not(#sem-dados)').forEach(tr => {
        const match = tr.textContent.toLowerCase().includes(q);
        tr.style.display = match ? '' : 'none';
        if (match) visivel++;
    });
    document.getElementById('contagem').textContent = visivel + ' contato(s)';
});

document.querySelectorAll('.btn-editar').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('contatoId').value = this.dataset.id;
        document.getElementById('contatoNome').value = this.dataset.nome;
        document.getElementById('contatoTelefone').value = this.dataset.telefone;
        document.getElementById('modalTitulo').innerHTML = '<i class="bi bi-pencil me-2"></i> Editar Contato';
        document.getElementById('modalErro').classList.add('d-none');
        modal.show();
    });
});

document.querySelectorAll('.btn-excluir').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.dataset.id;
        if (!confirm('Excluir este contato?')) return;
        chamarApi({action: 'excluir', id: id})
            .then(data => { if (data.success) location.reload(); else alert(data.message); });
    });
});

document.querySelector('[data-bs-target="#modalContato"]').addEventListener('click', function() {
    document.getElementById('contatoId').value = '';
    document.getElementById('contatoNome').value = '';
    document.getElementById('contatoTelefone').value = '';
    document.getElementById('modalTitulo').innerHTML = '<i class="bi bi-whatsapp me-2" style="color:#25D366;"></i> Novo Contato';
    document.getElementById('modalErro').classList.add('d-none');
});

document.getElementById('btnSalvar').addEventListener('click', function() {
    const id       = document.getElementById('contatoId').value;
    const nome     = document.getElementById('contatoNome').value.trim();
    const telefone = document.getElementById('contatoTelefone').value.trim();
    const erroEl   = document.getElementById('modalErro');

    if (!nome || !telefone) { erroEl.textContent = 'Nome e telefone são obrigatórios.'; erroEl.classList.remove('d-none'); return; }

    const payload = {action: 'salvar', nome, telefone};
    if (id) payload.id = id;

    this.disabled = true;
    chamarApi(payload)
        .then(data => {
            if (data.success) { location.reload(); }
            else { erroEl.textContent = data.message; erroEl.classList.remove('d-none'); this.disabled = false; }
        })
        .catch(() => { erroEl.textContent = 'Erro de comunicação.'; erroEl.classList.remove('d-none'); this.disabled = false; });
});

}); // DOMContentLoaded

function chamarApi(payload) {
    return fetch('api/contatos_whatsapp.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    }).then(r => r.json());
}
</script>

<?php include 'includes/footer.php'; ?>

<?php
/**
 * Calendário de eventos (API Membros) filtrado pela pastoral configurada para o Bazar.
 */
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/verifica_permissao.php';
require_once __DIR__ . '/includes/funcoes.php';

verificarPermissao('visualizar_calendario');

$pastoralUuid = require __DIR__ . '/config/pastoral_agenda.php';
$pastoralUuid = is_string($pastoralUuid) ? trim($pastoralUuid) : '';
$podeGerir = usuarioEhAdministradorBazar() || temPermissao('gerenciar_eventos_agenda');

$membros_api_base = '../membros/api/';

ob_start();
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
<link rel="stylesheet" href="../membros/assets/css/calendario_eventos.css" />
<link rel="stylesheet" href="../pastoral_social/assets/css/calendario_membros_extra.css?v=<?= (int)@filemtime(__DIR__ . '/../pastoral_social/assets/css/calendario_membros_extra.css') ?>" />
<?php
$bazar_extra_head = ob_get_clean();

include 'includes/header.php';
?>

<div class="container-fluid pastoral-membros-calendario-wrap py-3" style="--primary-color:#00508f">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-1 h4" style="color:var(--bazar-dark);">Agenda do Bazar</h2>
            <p class="text-muted small mb-0">Eventos da pastoral vinculada no módulo Membros.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($podeGerir): ?>
            <button type="button" class="btn btn-success btn-sm" id="btn-ps-novo-evento">
                <i class="fas fa-plus"></i> Novo evento
            </button>
            <?php endif; ?>
            <button type="button" class="btn btn-outline-primary btn-sm" id="btn-bazar-cal-atualizar">
                <i class="fas fa-sync-alt"></i> Atualizar
            </button>
        </div>
    </div>

    <div class="events-calendar" id="calendario-eventos">
        <div class="loading-card text-center py-5">
            <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
            <p class="mt-2 mb-0">Carregando eventos...</p>
        </div>
    </div>
</div>

<script>
window.BAZAR_MEMBROS_API_BASE = <?= json_encode($membros_api_base, JSON_UNESCAPED_SLASHES) ?>;
window.BAZAR_PASTORAL_MEMBROS_ID = <?= json_encode($pastoralUuid, JSON_UNESCAPED_SLASHES) ?>;
window.BAZAR_PODE_GERENCIAR_EVENTOS = <?= $podeGerir ? 'true' : 'false' ?>;
</script>
<script src="assets/js/calendario_eventos.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/calendario_eventos.js') ?>"></script>
<script>
(function () {
    var btn = document.getElementById('btn-bazar-cal-atualizar');
    if (btn && typeof window.bazarRecarregarCalendario === 'function') {
        btn.addEventListener('click', function () { window.bazarRecarregarCalendario(); });
    }
})();
</script>

<?php include 'includes/footer.php'; ?>

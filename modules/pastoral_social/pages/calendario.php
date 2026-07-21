<?php
/**
 * Calendário: eventos da Pastoral Social no Membros (filtrados por pastoral).
 * Administradores podem criar/editar/excluir pela API de pastorais.
 */
require_once __DIR__ . '/../../membros/api/utils/Permissions.php';
require_once __DIR__ . '/../includes/auth_guard.php';
ps_require_login();

$membros_api_base = '../membros/api/';
$ps_pode_gerenciar_eventos = isset($_SESSION['tipo_acesso']) && $_SESSION['tipo_acesso'] === 'Administrador';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
<link rel="stylesheet" href="../membros/assets/css/calendario_eventos.css" />
<link rel="stylesheet" href="assets/css/calendario_membros_extra.css?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/css/calendario_membros_extra.css'); ?>" />

<div class="pastoral-membros-calendario-wrap">
    <div class="ps-page-header d-flex flex-wrap justify-content-between align-items-start gap-3 mb-0 pb-3 border-bottom" style="border-color: var(--ps-border) !important;">
        <div>
            <h2 class="mb-1" style="font-size:1.35rem;">Calendário de eventos</h2>
            <p class="ps-lead mb-0">Eventos da Pastoral Social vinculados no módulo Membros.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($ps_pode_gerenciar_eventos): ?>
            <button type="button" class="btn btn-success btn-sm" id="btn-ps-novo-evento">
                <i class="fas fa-plus"></i> Novo evento
            </button>
            <?php endif; ?>
            <button type="button" class="btn btn-outline-primary btn-sm" id="btn-atualizar-cal-membros">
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
window.MEMBROS_API_BASE = <?php echo json_encode($membros_api_base, JSON_UNESCAPED_SLASHES); ?>;
window.PS_PASTORAL_SOCIAL_MEMBROS_ID = <?php echo json_encode(Permissions::pastoralSocialPastoralIdMembros(), JSON_UNESCAPED_SLASHES); ?>;
window.PS_PODE_GERENCIAR_EVENTOS = <?php echo $ps_pode_gerenciar_eventos ? 'true' : 'false'; ?>;
</script>
<script src="assets/js/calendario_membros.js?v=<?php echo (int) filemtime(__DIR__ . '/../assets/js/calendario_membros.js'); ?>"></script>
<script>
(function () {
    var btn = document.getElementById('btn-atualizar-cal-membros');
    if (btn) {
        btn.addEventListener('click', function () {
            if (typeof window.psPastoralRecarregarCalendarioMembros === 'function') {
                window.psPastoralRecarregarCalendarioMembros();
            }
        });
    }
})();
</script>

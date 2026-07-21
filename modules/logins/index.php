<?php
require_once __DIR__ . '/../../config/session_start_safe.php';
gerencial_session_start();

require_once __DIR__ . '/../../config/database_connection.php';
require_once __DIR__ . '/../../config/paths.php';
require_once __DIR__ . '/../../config/module_accounts.php';
require_once __DIR__ . '/../../config/unified_auth.php';
require_once __DIR__ . '/includes/auth_guard.php';

function countActiveSistemaUsers(PDO $pdo): int
{
    if (!function_exists('unified_table_exists') || !unified_table_exists($pdo, 'user_modulos')) {
        return 0;
    }
    return (int) $pdo->query("
        SELECT COUNT(DISTINCT u.id) FROM users u
        INNER JOIN user_modulos um ON um.user_id = u.id AND um.module_slug = 'sistema' AND um.is_active = 1
        WHERE u.is_active = 1
    ")->fetchColumn();
}

function assertUnifiedKeepsSistemaAdmin(PDO $pdo, int $userId, array $modules, int $isActive): void
{
    $total = countActiveSistemaUsers($pdo);
    if ($total === 0) {
        return;
    }

    $hadSistema = unified_user_has_module($pdo, $userId, 'sistema');
    $willSistema = $isActive === 1 && !empty($modules['sistema']['enabled']);
    $after = $total - ($hadSistema ? 1 : 0) + ($willSistema ? 1 : 0);
    if ($after < 1) {
        throw new RuntimeException('E preciso manter pelo menos um usuario ativo com modulo Sistema.');
    }
}

function assertCanDeleteUnifiedUser(PDO $pdo, int $id): void
{
    if (!unified_user_has_module($pdo, $id, 'sistema')) {
        return;
    }
    if (countActiveSistemaUsers($pdo) <= 1) {
        throw new RuntimeException('Nao e possivel excluir o ultimo administrador ativo do modulo Sistema.');
    }
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function isLoginManagerAuthenticated(): bool
{
    return logins_is_authenticated();
}

function ensureCsrfToken(): string
{
    if (empty($_SESSION['login_manager_csrf'])) {
        $_SESSION['login_manager_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['login_manager_csrf'];
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['login_manager_csrf'] ?? '', $token)) {
        throw new RuntimeException('Sessao expirada. Atualize a pagina e tente novamente.');
    }
}

function redirectWithMessage(string $type, string $message, array $params = []): void
{
    $_SESSION['login_manager_flash'] = ['type' => $type, 'message' => $message];
    $query = $params ? '?' . http_build_query($params) : '';
    header('Location: index.php' . $query);
    exit;
}

function getFlash(): ?array
{
    $flash = $_SESSION['login_manager_flash'] ?? null;
    unset($_SESSION['login_manager_flash']);
    return $flash;
}

require_once __DIR__ . '/includes/native_accounts_handlers.php';
require_once __DIR__ . '/includes/unified_accounts_handlers.php';

$csrfToken = ensureCsrfToken();

try {
    $pdo = getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo 'Erro de conexao com o banco de dados.';
    exit;
}

logins_require_authenticated($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        verifyCsrf();

        if ($action === 'logout') {
            header('Location: logout.php');
            exit;
        }

        logins_native_try_post($pdo, $action);
    } catch (Throwable $e) {
        $params = logins_native_redirect_params_from_post($_POST);
        if (!empty($_POST['id']) && ($_POST['action'] ?? '') === 'save') {
            $params['edit'] = (int) $_POST['id'];
        }
        redirectWithMessage('error', $e->getMessage(), $params);
    }
}

$flash = getFlash();
$pool = logins_native_normalize_pool($_GET['pool'] ?? 'unificado');
$tCtqUsuariosTable = ctq_t('usuarios');
$search = trim($_GET['q'] ?? '');
$unifiedModuleFilter = trim($_GET['module'] ?? '');
if ($unifiedModuleFilter !== '' && !in_array($unifiedModuleFilter, gerencial_unified_module_slugs(), true)) {
    $unifiedModuleFilter = '';
}
$cafeGrupos = [];
$editingCafe = null;
$lojinhaUsers = [];
$lojaGrupos = [];
$editingLojinha = null;
$bazarUsers = [];
$bazarGrupos = [];
$editingBazar = null;
$ctqUsers = [];
$editingCtq = null;
$hasCtqMembroCol = false;
$membrosUsers = [];
$editingMembros = null;
$unifiedAccounts = [];
$editingUnified = null;
$formUnifiedModules = [];

if (isLoginManagerAuthenticated() && $pool === 'unificado') {
    $cafeGrupos = logins_native_fetch_cafe_grupos($pdo);
    $lojaGrupos = logins_native_fetch_loja_grupos($pdo);
    $bazarGrupos = logins_native_fetch_bazar_grupos($pdo);
    $unifiedAccounts = logins_unified_fetch_accounts($pdo, $search, $unifiedModuleFilter);
    if (isset($_GET['edit_unificado'])) {
        $uid = (int) $_GET['edit_unificado'];
        if ($uid > 0) {
            $st = $pdo->prepare('SELECT id, email, full_name, membro_id, is_active FROM users WHERE id = ? LIMIT 1');
            $st->execute([$uid]);
            $editingUnified = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($editingUnified) {
                $formUnifiedModules = logins_unified_fetch_user_modulos($pdo, $uid);
            }
        }
    }
}

if (isLoginManagerAuthenticated() && $pool === 'cafe') {
    $cafeGrupos = logins_native_fetch_cafe_grupos($pdo);
    if (logins_native_table_exists($pdo, 'cafe_usuarios')) {
        $sqlCafe = '
            SELECT u.id, u.nome, u.email, u.grupo_id, u.ativo, u.created_at, g.nome AS grupo_nome
            FROM cafe_usuarios u
            LEFT JOIN cafe_grupos g ON u.grupo_id = g.id
        ';
        if ($search !== '') {
            $sqlCafe .= ' WHERE u.nome LIKE ? OR u.email LIKE ? ';
            $tc = '%' . $search . '%';
            $st = $pdo->prepare($sqlCafe . ' ORDER BY u.email ASC');
            $st->execute([$tc, $tc]);
        } else {
            $st = $pdo->query($sqlCafe . ' ORDER BY u.email ASC');
        }
        $cafeUsers = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    }
    if (isset($_GET['edit_cafe'])) {
        $cid = (int) $_GET['edit_cafe'];
        if ($cid > 0 && logins_native_table_exists($pdo, 'cafe_usuarios')) {
            $st = $pdo->prepare('SELECT * FROM cafe_usuarios WHERE id = ?');
            $st->execute([$cid]);
            $editingCafe = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    }
}

if (isLoginManagerAuthenticated() && $pool === 'lojinha') {
    $lojaGrupos = logins_native_fetch_loja_grupos($pdo);
    if (logins_native_table_exists($pdo, 'loja_usuarios')) {
        $sqlLojinha = '
            SELECT u.id, u.nome, u.email, u.grupo_id, u.ativo, u.created_at, g.nome AS grupo_nome
            FROM loja_usuarios u
            LEFT JOIN loja_grupos g ON u.grupo_id = g.id
        ';
        if ($search !== '') {
            $sqlLojinha .= ' WHERE u.nome LIKE ? OR u.email LIKE ? ';
            $tc = '%' . $search . '%';
            $st = $pdo->prepare($sqlLojinha . ' ORDER BY u.email ASC');
            $st->execute([$tc, $tc]);
        } else {
            $st = $pdo->query($sqlLojinha . ' ORDER BY u.email ASC');
        }
        $lojinhaUsers = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    }
    if (isset($_GET['edit_lojinha'])) {
        $lid = (int) $_GET['edit_lojinha'];
        if ($lid > 0 && logins_native_table_exists($pdo, 'loja_usuarios')) {
            $st = $pdo->prepare('SELECT * FROM loja_usuarios WHERE id = ?');
            $st->execute([$lid]);
            $editingLojinha = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    }
}

if (isLoginManagerAuthenticated() && $pool === 'bazar') {
    $bazarGrupos = logins_native_fetch_bazar_grupos($pdo);
    if (logins_native_table_exists($pdo, 'bazar_usuarios')) {
        $sqlBazar = '
            SELECT u.id, u.nome, u.email, u.grupo_id, u.ativo, u.created_at, g.nome AS grupo_nome
            FROM bazar_usuarios u
            LEFT JOIN bazar_grupos g ON u.grupo_id = g.id
        ';
        if ($search !== '') {
            $sqlBazar .= ' WHERE u.nome LIKE ? OR u.email LIKE ? ';
            $tc = '%' . $search . '%';
            $st = $pdo->prepare($sqlBazar . ' ORDER BY u.email ASC');
            $st->execute([$tc, $tc]);
        } else {
            $st = $pdo->query($sqlBazar . ' ORDER BY u.email ASC');
        }
        $bazarUsers = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    }
    if (isset($_GET['edit_bazar'])) {
        $bid = (int) $_GET['edit_bazar'];
        if ($bid > 0 && logins_native_table_exists($pdo, 'bazar_usuarios')) {
            $st = $pdo->prepare('SELECT * FROM bazar_usuarios WHERE id = ?');
            $st->execute([$bid]);
            $editingBazar = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    }
}

if (isLoginManagerAuthenticated() && $pool === 'ctq') {
    require_once __DIR__ . '/../Catequistas/config/ctq_usuario_membro.php';
    $hasCtqMembroCol = ctq_usuarios_tem_coluna_membro($pdo);
    if (logins_native_table_exists($pdo, $tCtqUsuariosTable)) {
        if ($hasCtqMembroCol) {
            $sqlCtq = "
                SELECT u.id, u.usuario, u.nome_completo, u.email, u.tipo_usuario, u.area_acesso, u.ativo,
                       u.membro_id,
                       m.nome_completo AS membro_nome
                FROM `{$tCtqUsuariosTable}` u
                LEFT JOIN membros_membros m ON u.membro_id = m.id
            ";
        } else {
            $sqlCtq = "SELECT id, usuario, nome_completo, email, tipo_usuario, area_acesso, ativo FROM `{$tCtqUsuariosTable}`";
        }
        if ($search !== '') {
            $sqlCtq .= $hasCtqMembroCol
                ? ' WHERE u.usuario LIKE ? OR u.nome_completo LIKE ? OR u.email LIKE ?'
                : ' WHERE usuario LIKE ? OR nome_completo LIKE ? OR email LIKE ?';
            $tc = '%' . $search . '%';
            $st = $pdo->prepare($sqlCtq . ($hasCtqMembroCol ? ' ORDER BY u.usuario ASC' : ' ORDER BY usuario ASC'));
            $st->execute([$tc, $tc, $tc]);
        } else {
            $st = $pdo->query($sqlCtq . ($hasCtqMembroCol ? ' ORDER BY u.usuario ASC' : ' ORDER BY usuario ASC'));
        }
        $ctqUsers = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    }
    if (isset($_GET['edit_ctq'])) {
        $tid = (int) $_GET['edit_ctq'];
        if ($tid > 0 && logins_native_table_exists($pdo, $tCtqUsuariosTable)) {
            $st = $pdo->prepare("SELECT * FROM `{$tCtqUsuariosTable}` WHERE id = ?");
            $st->execute([$tid]);
            $editingCtq = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    }
}

if (isLoginManagerAuthenticated() && $pool === 'membros') {
    if (logins_native_table_exists($pdo, 'membros_modulo_usuarios')) {
        $sqlMem = '
            SELECT u.id, u.username, u.membro_id, u.papel, u.nome_exibicao, u.email, u.ativo,
                   u.created_at, u.last_access,
                   m.nome_completo AS membro_nome
            FROM membros_modulo_usuarios u
            LEFT JOIN membros_membros m ON m.id = u.membro_id
        ';
        if ($search !== '') {
            $sqlMem .= ' WHERE u.username LIKE ? OR u.nome_exibicao LIKE ? OR u.email LIKE ?
                OR m.nome_completo LIKE ?';
            $tc = '%' . $search . '%';
            $st = $pdo->prepare($sqlMem . ' ORDER BY u.username ASC');
            $st->execute([$tc, $tc, $tc, $tc]);
        } else {
            $st = $pdo->query($sqlMem . ' ORDER BY u.username ASC');
        }
        $membrosUsers = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    }
    if (isset($_GET['edit_membros'])) {
        $mid = (int) $_GET['edit_membros'];
        if ($mid > 0 && logins_native_table_exists($pdo, 'membros_modulo_usuarios')) {
            $st = $pdo->prepare('SELECT * FROM membros_modulo_usuarios WHERE id = ?');
            $st->execute([$mid]);
            $editingMembros = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    }
}

$hasCafeMembroCol = false;
if (isLoginManagerAuthenticated() && $pool === 'cafe') {
    require_once __DIR__ . '/../cafe/includes/cafe_usuario_membro.php';
    $hasCafeMembroCol = cafe_usuarios_tem_coluna_membro($pdo);
}

$hasLojinhaMembroCol = false;
if (isLoginManagerAuthenticated() && $pool === 'lojinha') {
    require_once __DIR__ . '/../loja/includes/loja_usuario_membro.php';
    $hasLojinhaMembroCol = loja_usuarios_tem_coluna_membro($pdo);
}

$hasBazarMembroCol = false;
if (isLoginManagerAuthenticated() && $pool === 'bazar') {
    require_once __DIR__ . '/../bazar/includes/bazar_usuario_membro.php';
    $hasBazarMembroCol = bazar_usuarios_tem_coluna_membro($pdo);
}

$formCafe = $editingCafe ?: [
    'id' => '',
    'nome' => '',
    'email' => '',
    'grupo_id' => '',
    'ativo' => 1,
    'membro_id' => '',
];

$formCtq = $editingCtq ?: [
    'id' => '',
    'usuario' => '',
    'nome_completo' => '',
    'email' => '',
    'tipo_usuario' => 'catequista',
    'area_acesso' => 'crisma',
    'ativo' => 1,
    'membro_id' => '',
];

$formLojinha = $editingLojinha ?: [
    'id' => '',
    'nome' => '',
    'email' => '',
    'grupo_id' => '',
    'ativo' => 1,
    'membro_id' => '',
];

$formBazar = $editingBazar ?: [
    'id' => '',
    'nome' => '',
    'email' => '',
    'grupo_id' => '',
    'ativo' => 1,
    'membro_id' => '',
];

$formMembros = $editingMembros ?: [
    'id' => '',
    'username' => '',
    'nome_exibicao' => '',
    'email' => '',
    'papel' => 'coordenador',
    'membro_id' => '',
    'ativo' => 1,
];

$formUnified = $editingUnified ?: [
    'id' => '',
    'email' => '',
    'full_name' => '',
    'membro_id' => '',
    'is_active' => 1,
];
if (!$formUnifiedModules) {
    $formUnifiedModules = logins_unified_fetch_user_modulos($pdo, 0);
}
$hasUnifiedMembroCol = unified_users_has_membro_id($pdo);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Logins - Sistema Paroquial</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #fcf9dc;
            color: #222;
            font-family: Arial, sans-serif;
        }
        .header {
            background: #faf3b9;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            padding: 22px;
        }
        .header-inner, .container {
            max-width: 1180px;
            margin: 0 auto;
        }
        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        h1 { margin: 0; font-size: 1.6rem; }
        .subtitle { color: #555; margin: 6px 0 0; }
        .container { padding: 24px; }
        .card {
            background: #fffef2;
            border: 1px solid rgba(0,0,0,0.08);
            border-radius: 14px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.08);
            margin-bottom: 18px;
            padding: 20px;
        }
        .grid {
            display: grid;
            gap: 16px;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        }
        label {
            display: block;
            font-weight: 700;
            margin-bottom: 6px;
        }
        input, select {
            width: 100%;
            border: 1px solid #d7d1a2;
            border-radius: 10px;
            font-size: 0.95rem;
            padding: 11px;
            background: #fff;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
        }
        th, td {
            border-bottom: 1px solid #eee7b9;
            padding: 12px;
            text-align: left;
            vertical-align: middle;
        }
        th {
            background: #f8efab;
            font-size: 0.85rem;
            text-transform: uppercase;
        }
        tr:last-child td { border-bottom: 0; }
        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }
        .btn {
            border: 0;
            border-radius: 10px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-weight: 700;
            padding: 10px 14px;
            text-decoration: none;
        }
        .btn-primary { background: #2f6fed; color: #fff; }
        .btn-secondary { background: #ebe4b0; color: #222; }
        .btn-danger { background: #d63333; color: #fff; }
        .btn-outline { background: transparent; border: 1px solid #b9ae68; color: #222; }
        .badge {
            border-radius: 999px;
            display: inline-block;
            font-size: 0.8rem;
            font-weight: 700;
            padding: 5px 9px;
        }
        .badge-active { background: #dcf7df; color: #1f7a2e; }
        .badge-inactive { background: #f8d7da; color: #842029; }
        .alert {
            border-radius: 10px;
            margin-bottom: 16px;
            padding: 12px 14px;
        }
        .alert-success { background: #dcf7df; border: 1px solid #9bdda5; }
        .alert-error { background: #f8d7da; border: 1px solid #eba0a8; }
        .muted { color: #666; font-size: 0.9rem; }
        .login-card {
            max-width: 430px;
            margin: 60px auto;
        }
        .checkbox-row {
            align-items: center;
            display: flex;
            gap: 8px;
            margin-top: 27px;
        }
        .checkbox-row input { width: auto; }
        @media (max-width: 760px) {
            .header-inner { align-items: flex-start; flex-direction: column; }
            table { display: block; overflow-x: auto; }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-inner">
            <div>
                <h1><i class="fas fa-key"></i> Gerenciar Logins</h1>
                <p class="subtitle">Central de contas unificadas (<code>users</code> + <code>user_modulos</code>) e espelhos nativos dos modulos.</p>
            </div>
            <div class="actions">
                <?php if (isLoginManagerAuthenticated()): ?>
                    <span class="muted" style="margin-right:4px;">
                        <?= h((string) ($_SESSION['login_manager_name'] ?? $_SESSION['login_manager_username'] ?? '')) ?>
                    </span>
                    <a class="btn btn-outline" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> Sair
                    </a>
                <?php endif; ?>

            </div>
        </div>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= h($flash['type']) ?>">
                <?= h($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (!isLoginManagerAuthenticated()): ?>
            <section class="card login-card">
                <h2>Login unificado nao configurado</h2>
                <p class="muted">Execute a migracao Fase 1 e acesse pelo
                    <a href="<?= h(logins_unified_login_url()) ?>">login unificado</a> (modulo Sistema).</p>
            </section>
        <?php else: ?>
            <?php if ($pool === 'unificado'): ?>
            <?php if (!logins_unified_table_ready($pdo)): ?>
                <section class="card">
                    <p class="muted">Execute <code>database/migracao_unificar_logins_fase1.sql</code> e depois <code>php database/seed_unificar_logins_fase1.php</code>.</p>
                </section>
            <?php else: ?>
            <section class="card">
                <h2><?= $editingUnified ? 'Editar conta unificada' : 'Nova conta unificada' ?></h2>
                <p class="muted">Um e-mail e senha para Cafe, Loja e/ou Bazar. Os registros em <code>cafe_usuarios</code>, <code>loja_usuarios</code> e <code>bazar_usuarios</code> sao sincronizados automaticamente.</p>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_unified_account">
                    <input type="hidden" name="pool" value="unificado">
                    <input type="hidden" name="unified_id" value="<?= h((string) ($formUnified['id'] ?? '')) ?>">

                    <div class="grid">
                        <div>
                            <label for="unified_email">E-mail (login)</label>
                            <input id="unified_email" name="unified_email" type="email" value="<?= h((string) ($formUnified['email'] ?? '')) ?>" required>
                        </div>
                        <div>
                            <label for="unified_full_name">Nome</label>
                            <input id="unified_full_name" name="unified_full_name" value="<?= h((string) ($formUnified['full_name'] ?? '')) ?>">
                        </div>
                        <div>
                            <label for="unified_password"><?= $editingUnified ? 'Nova senha (opcional)' : 'Senha' ?></label>
                            <input id="unified_password" name="unified_password" type="password" autocomplete="new-password" <?= $editingUnified ? '' : 'required' ?>>
                        </div>
                        <?php if ($hasUnifiedMembroCol): ?>
                        <div style="grid-column: 1 / -1;">
                            <label for="unified_membro_id">ID membro (UUID — opcional)</label>
                            <input id="unified_membro_id" name="unified_membro_id" value="<?= h((string) ($formUnified['membro_id'] ?? '')) ?>" list="dl_membros_unificado" autocomplete="off">
                            <datalist id="dl_membros_unificado"></datalist>
                        </div>
                        <?php endif; ?>
                        <label class="checkbox-row">
                            <input type="checkbox" name="unified_is_active" value="1" <?= (int) ($formUnified['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                            Conta ativa
                        </label>
                    </div>

                    <h3 style="margin-top: 24px;">Modulos</h3>
                    <div class="grid">
                        <?php
                        $unifiedLabels = gerencial_unified_module_labels();
                        $gruposPorMod = ['cafe' => $cafeGrupos, 'loja' => $lojaGrupos, 'bazar' => $bazarGrupos];
                        foreach (gerencial_unified_module_slugs() as $slug):
                            $cfg = $formUnifiedModules[$slug] ?? ['enabled' => false, 'grupo_id' => ''];
                            if ($slug === 'secretaria'):
                        ?>
                        <div style="border:1px solid #e8e0a8;border-radius:10px;padding:12px;">
                            <label class="checkbox-row" style="margin-top:0;">
                                <input type="checkbox" name="unified_mod_secretaria" value="1" <?= !empty($cfg['enabled']) ? 'checked' : '' ?>>
                                <?= h($unifiedLabels['secretaria']) ?>
                            </label>
                        </div>
                        <?php
                            continue;
                            endif;
                            if (in_array($slug, ['eventos', 'sistema'], true)):
                        ?>
                        <div style="border:1px solid #e8e0a8;border-radius:10px;padding:12px;">
                            <label class="checkbox-row" style="margin-top:0;">
                                <input type="checkbox" name="unified_mod_<?= h($slug) ?>" value="1" <?= !empty($cfg['enabled']) ? 'checked' : '' ?>>
                                <?= h($unifiedLabels[$slug] ?? $slug) ?>
                            </label>
                            <?php if ($slug === 'sistema'): ?>
                            <p class="muted" style="margin:8px 0 0;font-size:0.9em;">Exige perfil <strong>admin</strong> na conta.</p>
                            <?php endif; ?>
                        </div>
                        <?php
                            continue;
                            endif;
                            if ($slug === 'membros'):
                        ?>
                        <div style="border:1px solid #e8e0a8;border-radius:10px;padding:12px;">
                            <label class="checkbox-row" style="margin-top:0;">
                                <input type="checkbox" name="unified_mod_membros" value="1" <?= !empty($cfg['enabled']) ? 'checked' : '' ?>>
                                <?= h($unifiedLabels['membros']) ?>
                            </label>
                            <label for="unified_membros_login_username" style="margin-top:10px;">Login Membros (username)</label>
                            <input id="unified_membros_login_username" name="unified_membros_login_username" value="<?= h($cfg['login_username'] ?? '') ?>" placeholder="Opcional — padrao: parte do e-mail">
                            <label for="unified_membros_papel" style="margin-top:10px;">Papel</label>
                            <select id="unified_membros_papel" name="unified_membros_papel">
                                <option value="membro" <?= ($cfg['papel'] ?? '') === 'membro' ? 'selected' : '' ?>>Membro</option>
                                <option value="coordenador" <?= ($cfg['papel'] ?? 'coordenador') === 'coordenador' ? 'selected' : '' ?>>Coordenador</option>
                                <option value="admin" <?= ($cfg['papel'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                        </div>
                        <?php
                            continue;
                            endif;
                            if (in_array($slug, ['pastoral_social', 'obras'], true)):
                        ?>
                        <div style="border:1px solid #e8e0a8;border-radius:10px;padding:12px;">
                            <label class="checkbox-row" style="margin-top:0;">
                                <input type="checkbox" name="unified_mod_<?= h($slug) ?>" value="1" <?= !empty($cfg['enabled']) ? 'checked' : '' ?>>
                                <?= h($unifiedLabels[$slug] ?? $slug) ?>
                            </label>
                            <label for="unified_<?= h($slug) ?>_login_username" style="margin-top:10px;">Login (username)</label>
                            <input id="unified_<?= h($slug) ?>_login_username" name="unified_<?= h($slug) ?>_login_username" value="<?= h($cfg['login_username'] ?? '') ?>" placeholder="Opcional — padrao: parte do e-mail">
                            <label for="unified_<?= h($slug) ?>_tipo_acesso" style="margin-top:10px;">Tipo de acesso</label>
                            <select id="unified_<?= h($slug) ?>_tipo_acesso" name="unified_<?= h($slug) ?>_tipo_acesso">
                                <option value="Operador" <?= ($cfg['tipo_acesso'] ?? 'Operador') === 'Operador' ? 'selected' : '' ?>>Operador</option>
                                <option value="Administrador" <?= ($cfg['tipo_acesso'] ?? '') === 'Administrador' ? 'selected' : '' ?>>Administrador</option>
                            </select>
                        </div>
                        <?php
                            continue;
                            endif;
                            if ($slug === 'ctq'):
                        ?>
                        <div style="border:1px solid #e8e0a8;border-radius:10px;padding:12px;">
                            <label class="checkbox-row" style="margin-top:0;">
                                <input type="checkbox" name="unified_mod_ctq" value="1" <?= !empty($cfg['enabled']) ? 'checked' : '' ?>>
                                <?= h($unifiedLabels['ctq']) ?>
                            </label>
                            <label for="unified_ctq_login_usuario" style="margin-top:10px;">Login CTQ (usuario)</label>
                            <input id="unified_ctq_login_usuario" name="unified_ctq_login_usuario" value="<?= h($cfg['login_usuario'] ?? '') ?>" placeholder="Opcional — padrao: parte do e-mail">
                            <label for="unified_ctq_tipo_usuario" style="margin-top:10px;">Tipo</label>
                            <select id="unified_ctq_tipo_usuario" name="unified_ctq_tipo_usuario">
                                <?php foreach (['catequista' => 'Catequista', 'coordenador' => 'Coordenador', 'admin' => 'Admin'] as $tv => $tl): ?>
                                <option value="<?= h($tv) ?>" <?= ($cfg['tipo_usuario'] ?? 'catequista') === $tv ? 'selected' : '' ?>><?= h($tl) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label for="unified_ctq_area_acesso" style="margin-top:10px;">Area</label>
                            <select id="unified_ctq_area_acesso" name="unified_ctq_area_acesso">
                                <option value="crisma" <?= ($cfg['area_acesso'] ?? '') === 'crisma' ? 'selected' : '' ?>>Crisma</option>
                                <option value="catequese" <?= ($cfg['area_acesso'] ?? '') === 'catequese' ? 'selected' : '' ?>>Catequese</option>
                                <option value="geral" <?= ($cfg['area_acesso'] ?? '') === 'geral' ? 'selected' : '' ?>>Geral (admin)</option>
                            </select>
                        </div>
                        <?php
                            continue;
                            endif;
                            $grupos = $gruposPorMod[$slug] ?? [];
                        ?>
                        <div style="border:1px solid #e8e0a8;border-radius:10px;padding:12px;">
                            <label class="checkbox-row" style="margin-top:0;">
                                <input type="checkbox" name="unified_mod_<?= h($slug) ?>" value="1" <?= !empty($cfg['enabled']) ? 'checked' : '' ?>>
                                <?= h($unifiedLabels[$slug] ?? $slug) ?>
                            </label>
                            <label for="unified_grupo_<?= h($slug) ?>" style="margin-top:10px;">Grupo</label>
                            <select id="unified_grupo_<?= h($slug) ?>" name="unified_grupo_<?= h($slug) ?>">
                                <option value="">— Sem grupo —</option>
                                <?php foreach ($grupos as $g): ?>
                                    <option value="<?= (int) $g['id'] ?>" <?= (string) ($cfg['grupo_id'] ?? '') === (string) $g['id'] ? 'selected' : '' ?>>
                                        <?= h($g['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="actions" style="margin-top: 18px;">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-save"></i> Salvar</button>
                        <?php if ($editingUnified): ?>
                            <a class="btn btn-secondary" href="index.php?pool=unificado">Cancelar edicao</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="card">
                <h2>Contas unificadas</h2>
                <?php $unifiedFilterLabels = gerencial_unified_module_labels(); ?>
                <form method="get" class="grid" style="margin-bottom: 16px;">
                    <input type="hidden" name="pool" value="unificado">
                    <div>
                        <label for="q_unificado">Buscar</label>
                        <input id="q_unificado" name="q" value="<?= h($search) ?>" placeholder="E-mail ou nome">
                    </div>
                    <div>
                        <label for="module_unificado">Modulo</label>
                        <select id="module_unificado" name="module">
                            <option value="">Todos</option>
                            <?php foreach ($unifiedFilterLabels as $slug => $label): ?>
                                <option value="<?= h($slug) ?>" <?= $unifiedModuleFilter === $slug ? 'selected' : '' ?>>
                                    <?= h($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="actions" style="align-items: end;">
                        <button class="btn btn-secondary" type="submit"><i class="fas fa-filter"></i> Filtrar</button>
                        <a class="btn btn-outline" href="index.php?pool=unificado">Limpar</a>
                    </div>
                </form>
                <table>
                    <thead>
                        <tr>
                            <th>E-mail</th>
                            <th>Nome</th>
                            <th>Modulos</th>
                            <th>Status</th>
                            <th>Acoes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$unifiedAccounts): ?>
                            <tr><td colspan="5" class="muted">Nenhuma conta encontrada.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($unifiedAccounts as $ua): ?>
                            <tr>
                                <td><strong><?= h($ua['email']) ?></strong></td>
                                <td><?= h($ua['full_name']) ?></td>
                                <td><?= h($ua['modulos'] ?: '—') ?></td>
                                <td><?= (int) $ua['is_active'] === 1 ? '<span class="badge badge-active">Ativo</span>' : '<span class="badge badge-inactive">Inativo</span>' ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-secondary" href="index.php?pool=unificado&amp;edit_unificado=<?= (int) $ua['id'] ?>">
                                            <i class="fas fa-pen"></i> Editar
                                        </a>
                                        <form method="post" onsubmit="return confirm('Desativar esta conta?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="unificado">
                                            <input type="hidden" name="action" value="deactivate_unified_account">
                                            <input type="hidden" name="unified_id" value="<?= (int) $ua['id'] ?>">
                                            <button class="btn btn-outline" type="submit"><i class="fas fa-ban"></i> Desativar</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Excluir permanentemente?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="unificado">
                                            <input type="hidden" name="action" value="delete_unified_account">
                                            <input type="hidden" name="unified_id" value="<?= (int) $ua['id'] ?>">
                                            <button class="btn btn-danger" type="submit"><i class="fas fa-trash"></i> Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php elseif ($pool === 'cafe'): ?>
            <?php if (!logins_native_table_exists($pdo, 'cafe_usuarios')): ?>
                <section class="card">
                    <p class="muted">Tabela <strong>cafe_usuarios</strong> nao existe neste banco. Execute o script de criacao do modulo Cafe.</p>
                </section>
            <?php else: ?>
            <section class="card">
                <h2><?= $editingCafe ? 'Editar usuario do Cafe' : 'Novo usuario do Cafe' ?></h2>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_cafe_native">
                    <input type="hidden" name="pool" value="cafe">
                    <input type="hidden" name="native_id" value="<?= h((string) ($formCafe['id'] ?? '')) ?>">

                    <div class="grid">
                        <div>
                            <label for="cafe_nome">Nome</label>
                            <input id="cafe_nome" name="cafe_nome" value="<?= h((string) ($formCafe['nome'] ?? '')) ?>" required>
                        </div>
                        <div>
                            <label for="cafe_email">E-mail (login)</label>
                            <input id="cafe_email" name="cafe_email" type="email" value="<?= h((string) ($formCafe['email'] ?? '')) ?>" required>
                        </div>
                        <div>
                            <label for="cafe_password"><?= $editingCafe ? 'Nova senha (opcional)' : 'Senha' ?></label>
                            <input id="cafe_password" name="cafe_password" type="password" autocomplete="new-password" <?= $editingCafe ? '' : 'required' ?>>
                        </div>
                        <div>
                            <label for="cafe_grupo_id">Grupo de permissoes</label>
                            <select id="cafe_grupo_id" name="cafe_grupo_id">
                                <option value="">— Sem grupo —</option>
                                <?php foreach ($cafeGrupos as $g): ?>
                                    <option value="<?= (int) $g['id'] ?>" <?= (string) ($formCafe['grupo_id'] ?? '') === (string) $g['id'] ? 'selected' : '' ?>>
                                        <?= h($g['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if ($hasCafeMembroCol): ?>
                        <div style="grid-column: 1 / -1;">
                            <label for="cafe_membro_id">ID membro (UUID — opcional)</label>
                            <input id="cafe_membro_id" name="cafe_membro_id" value="<?= h((string) ($formCafe['membro_id'] ?? '')) ?>" list="dl_membros_cafe" autocomplete="off" placeholder="Digite nome ou CPF para sugestões">
                            <datalist id="dl_membros_cafe"></datalist>
                            <p class="muted" style="margin:6px 0 0;">Sugestões vêm do cadastro Membros (ativos). Ao escolher, o campo guarda o UUID.</p>
                        </div>
                        <?php endif; ?>
                        <label class="checkbox-row">
                            <input type="checkbox" name="cafe_ativo" value="1" <?= (int) ($formCafe['ativo'] ?? 1) === 1 ? 'checked' : '' ?>>
                            Ativo
                        </label>
                    </div>

                    <div class="actions" style="margin-top: 18px;">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                        <?php if ($editingCafe): ?>
                            <a class="btn btn-secondary" href="index.php?pool=cafe">Cancelar edicao</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="card">
                <h2>Usuarios do Cafe</h2>
                <form method="get" class="grid" style="margin-bottom: 16px;">
                    <input type="hidden" name="pool" value="cafe">
                    <div>
                        <label for="q_cafe">Buscar</label>
                        <input id="q_cafe" name="q" value="<?= h($search) ?>" placeholder="Nome ou e-mail">
                    </div>
                    <div class="actions" style="align-items: end;">
                        <button class="btn btn-secondary" type="submit"><i class="fas fa-filter"></i> Filtrar</button>
                        <a class="btn btn-outline" href="index.php?pool=cafe">Limpar</a>
                    </div>
                </form>

                <table>
                    <thead>
                        <tr>
                            <th>E-mail</th>
                            <th>Nome</th>
                            <th>Grupo</th>
                            <th>Status</th>
                            <th>Criado</th>
                            <th>Acoes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$cafeUsers): ?>
                            <tr><td colspan="6" class="muted">Nenhum usuario encontrado.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($cafeUsers as $cu): ?>
                            <tr>
                                <td><strong><?= h($cu['email']) ?></strong></td>
                                <td><?= h($cu['nome']) ?></td>
                                <td><?= h($cu['grupo_nome'] ?: '—') ?></td>
                                <td><?= (int) $cu['ativo'] === 1 ? '<span class="badge badge-active">Ativo</span>' : '<span class="badge badge-inactive">Inativo</span>' ?></td>
                                <td><?= h($cu['created_at'] ?: '-') ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-secondary" href="index.php?pool=cafe&amp;edit_cafe=<?= (int) $cu['id'] ?>">
                                            <i class="fas fa-pen"></i> Editar
                                        </a>
                                        <form method="post" onsubmit="return confirm('Desativar este usuario? Ele nao podera mais entrar no modulo Cafe.');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="cafe">
                                            <input type="hidden" name="action" value="deactivate_cafe_native">
                                            <input type="hidden" name="native_id" value="<?= (int) $cu['id'] ?>">
                                            <button class="btn btn-outline" type="submit"><i class="fas fa-ban"></i> Desativar</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Excluir permanentemente? Pode falhar se houver vendas/caixas vinculados.');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="cafe">
                                            <input type="hidden" name="action" value="delete_cafe_native">
                                            <input type="hidden" name="native_id" value="<?= (int) $cu['id'] ?>">
                                            <button class="btn btn-danger" type="submit"><i class="fas fa-trash"></i> Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php elseif ($pool === 'lojinha'): ?>
            <?php if (!logins_native_table_exists($pdo, 'loja_usuarios')): ?>
                <section class="card">
                    <p class="muted">Tabela <strong>loja_usuarios</strong> ainda nao existe. Execute <code>modules/loja/database/database.sql</code> (ou o instalador do modulo Loja). Login em <code>modules/loja/login.php</code>.</p>
                </section>
            <?php else: ?>
            <section class="card">
                <h2><?= $editingLojinha ? 'Editar usuario da Loja' : 'Novo usuario da Loja' ?></h2>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_lojinha_native">
                    <input type="hidden" name="pool" value="lojinha">
                    <input type="hidden" name="native_id" value="<?= h((string) ($formLojinha['id'] ?? '')) ?>">

                    <div class="grid">
                        <div>
                            <label for="lojinha_nome">Nome</label>
                            <input id="lojinha_nome" name="lojinha_nome" value="<?= h((string) ($formLojinha['nome'] ?? '')) ?>" required>
                        </div>
                        <div>
                            <label for="lojinha_email">E-mail (login)</label>
                            <input id="lojinha_email" name="lojinha_email" type="email" value="<?= h((string) ($formLojinha['email'] ?? '')) ?>" required>
                        </div>
                        <div>
                            <label for="lojinha_password"><?= $editingLojinha ? 'Nova senha (opcional)' : 'Senha' ?></label>
                            <input id="lojinha_password" name="lojinha_password" type="password" autocomplete="new-password" <?= $editingLojinha ? '' : 'required' ?>>
                        </div>
                        <div>
                            <label for="lojinha_grupo_id">Grupo de permissoes</label>
                            <select id="lojinha_grupo_id" name="lojinha_grupo_id">
                                <option value="">— Sem grupo —</option>
                                <?php foreach ($lojaGrupos as $g): ?>
                                    <option value="<?= (int) $g['id'] ?>" <?= (string) ($formLojinha['grupo_id'] ?? '') === (string) $g['id'] ? 'selected' : '' ?>>
                                        <?= h($g['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if ($hasLojinhaMembroCol): ?>
                        <div style="grid-column: 1 / -1;">
                            <label for="lojinha_membro_id">ID membro (UUID — opcional)</label>
                            <input id="lojinha_membro_id" name="lojinha_membro_id" value="<?= h((string) ($formLojinha['membro_id'] ?? '')) ?>" list="dl_membros_lojinha" autocomplete="off" placeholder="Digite nome ou CPF para sugestões">
                            <datalist id="dl_membros_lojinha"></datalist>
                            <p class="muted" style="margin:6px 0 0;">Sugestões do cadastro Membros (ativos).</p>
                        </div>
                        <?php endif; ?>
                        <label class="checkbox-row">
                            <input type="checkbox" name="lojinha_ativo" value="1" <?= (int) ($formLojinha['ativo'] ?? 1) === 1 ? 'checked' : '' ?>>
                            Ativo
                        </label>
                    </div>

                    <div class="actions" style="margin-top: 18px;">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                        <?php if ($editingLojinha): ?>
                            <a class="btn btn-secondary" href="index.php?pool=lojinha">Cancelar edicao</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="card">
                <h2>Usuarios da Loja</h2>
                <form method="get" class="grid" style="margin-bottom: 16px;">
                    <input type="hidden" name="pool" value="lojinha">
                    <div>
                        <label for="q_lojinha">Buscar</label>
                        <input id="q_lojinha" name="q" value="<?= h($search) ?>" placeholder="Nome ou e-mail">
                    </div>
                    <div class="actions" style="align-items: end;">
                        <button class="btn btn-secondary" type="submit"><i class="fas fa-filter"></i> Filtrar</button>
                        <a class="btn btn-outline" href="index.php?pool=lojinha">Limpar</a>
                    </div>
                </form>

                <table>
                    <thead>
                        <tr>
                            <th>E-mail</th>
                            <th>Nome</th>
                            <th>Grupo</th>
                            <th>Status</th>
                            <th>Criado</th>
                            <th>Acoes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$lojinhaUsers): ?>
                            <tr><td colspan="6" class="muted">Nenhum usuario encontrado.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($lojinhaUsers as $lu): ?>
                            <tr>
                                <td><strong><?= h($lu['email']) ?></strong></td>
                                <td><?= h($lu['nome']) ?></td>
                                <td><?= h($lu['grupo_nome'] ?: '—') ?></td>
                                <td><?= (int) $lu['ativo'] === 1 ? '<span class="badge badge-active">Ativo</span>' : '<span class="badge badge-inactive">Inativo</span>' ?></td>
                                <td><?= h($lu['created_at'] ?: '-') ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-secondary" href="index.php?pool=lojinha&amp;edit_lojinha=<?= (int) $lu['id'] ?>">
                                            <i class="fas fa-pen"></i> Editar
                                        </a>
                                        <form method="post" onsubmit="return confirm('Desativar este usuario?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="lojinha">
                                            <input type="hidden" name="action" value="deactivate_lojinha_native">
                                            <input type="hidden" name="native_id" value="<?= (int) $lu['id'] ?>">
                                            <button class="btn btn-outline" type="submit"><i class="fas fa-ban"></i> Desativar</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Excluir permanentemente?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="lojinha">
                                            <input type="hidden" name="action" value="delete_lojinha_native">
                                            <input type="hidden" name="native_id" value="<?= (int) $lu['id'] ?>">
                                            <button class="btn btn-danger" type="submit"><i class="fas fa-trash"></i> Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php elseif ($pool === 'bazar'): ?>
            <?php if (!logins_native_table_exists($pdo, 'bazar_usuarios')): ?>
                <section class="card">
                    <p class="muted">Tabela <strong>bazar_usuarios</strong> ainda nao existe. Execute <code>modules/bazar/database/database.sql</code>. Login em <code>modules/bazar/login.php</code>.</p>
                </section>
            <?php else: ?>
            <section class="card">
                <h2><?= $editingBazar ? 'Editar usuario do Bazar' : 'Novo usuario do Bazar' ?></h2>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_bazar_native">
                    <input type="hidden" name="pool" value="bazar">
                    <input type="hidden" name="native_id" value="<?= h((string) ($formBazar['id'] ?? '')) ?>">

                    <div class="grid">
                        <div>
                            <label for="bazar_nome">Nome</label>
                            <input id="bazar_nome" name="bazar_nome" value="<?= h((string) ($formBazar['nome'] ?? '')) ?>" required>
                        </div>
                        <div>
                            <label for="bazar_email">E-mail (login)</label>
                            <input id="bazar_email" name="bazar_email" type="email" value="<?= h((string) ($formBazar['email'] ?? '')) ?>" required>
                        </div>
                        <div>
                            <label for="bazar_password"><?= $editingBazar ? 'Nova senha (opcional)' : 'Senha' ?></label>
                            <input id="bazar_password" name="bazar_password" type="password" autocomplete="new-password" <?= $editingBazar ? '' : 'required' ?>>
                        </div>
                        <div>
                            <label for="bazar_grupo_id">Grupo de permissoes</label>
                            <select id="bazar_grupo_id" name="bazar_grupo_id">
                                <option value="">— Sem grupo —</option>
                                <?php foreach ($bazarGrupos as $g): ?>
                                    <option value="<?= (int) $g['id'] ?>" <?= (string) ($formBazar['grupo_id'] ?? '') === (string) $g['id'] ? 'selected' : '' ?>>
                                        <?= h($g['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if ($hasBazarMembroCol): ?>
                        <div style="grid-column: 1 / -1;">
                            <label for="bazar_membro_id">ID membro (UUID — opcional)</label>
                            <input id="bazar_membro_id" name="bazar_membro_id" value="<?= h((string) ($formBazar['membro_id'] ?? '')) ?>" list="dl_membros_bazar" autocomplete="off" placeholder="Digite nome ou CPF para sugestões">
                            <datalist id="dl_membros_bazar"></datalist>
                            <p class="muted" style="margin:6px 0 0;">Sugestões do cadastro Membros (ativos).</p>
                        </div>
                        <?php endif; ?>
                        <label class="checkbox-row">
                            <input type="checkbox" name="bazar_ativo" value="1" <?= (int) ($formBazar['ativo'] ?? 1) === 1 ? 'checked' : '' ?>>
                            Ativo
                        </label>
                    </div>

                    <div class="actions" style="margin-top: 18px;">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                        <?php if ($editingBazar): ?>
                            <a class="btn btn-secondary" href="index.php?pool=bazar">Cancelar edicao</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="card">
                <h2>Usuarios do Bazar</h2>
                <form method="get" class="grid" style="margin-bottom: 16px;">
                    <input type="hidden" name="pool" value="bazar">
                    <div>
                        <label for="q_bazar">Buscar</label>
                        <input id="q_bazar" name="q" value="<?= h($search) ?>" placeholder="Nome ou e-mail">
                    </div>
                    <div class="actions" style="align-items: end;">
                        <button class="btn btn-secondary" type="submit"><i class="fas fa-filter"></i> Filtrar</button>
                        <a class="btn btn-outline" href="index.php?pool=bazar">Limpar</a>
                    </div>
                </form>

                <table>
                    <thead>
                        <tr>
                            <th>E-mail</th>
                            <th>Nome</th>
                            <th>Grupo</th>
                            <th>Status</th>
                            <th>Criado</th>
                            <th>Acoes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$bazarUsers): ?>
                            <tr><td colspan="6" class="muted">Nenhum usuario encontrado.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($bazarUsers as $bu): ?>
                            <tr>
                                <td><strong><?= h($bu['email']) ?></strong></td>
                                <td><?= h($bu['nome']) ?></td>
                                <td><?= h($bu['grupo_nome'] ?: '—') ?></td>
                                <td><?= (int) $bu['ativo'] === 1 ? '<span class="badge badge-active">Ativo</span>' : '<span class="badge badge-inactive">Inativo</span>' ?></td>
                                <td><?= h($bu['created_at'] ?: '-') ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-secondary" href="index.php?pool=bazar&amp;edit_bazar=<?= (int) $bu['id'] ?>">
                                            <i class="fas fa-pen"></i> Editar
                                        </a>
                                        <form method="post" onsubmit="return confirm('Desativar este usuario?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="bazar">
                                            <input type="hidden" name="action" value="deactivate_bazar_native">
                                            <input type="hidden" name="native_id" value="<?= (int) $bu['id'] ?>">
                                            <button class="btn btn-outline" type="submit"><i class="fas fa-ban"></i> Desativar</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Excluir permanentemente?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="bazar">
                                            <input type="hidden" name="action" value="delete_bazar_native">
                                            <input type="hidden" name="native_id" value="<?= (int) $bu['id'] ?>">
                                            <button class="btn btn-danger" type="submit"><i class="fas fa-trash"></i> Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php elseif ($pool === 'ctq'): ?>
            <?php if (!logins_native_table_exists($pdo, $tCtqUsuariosTable)): ?>
                <section class="card">
                    <p class="muted">Tabela <strong><?= h($tCtqUsuariosTable) ?></strong> nao existe. Abra o modulo Catequistas uma vez para criar as tabelas (<code>ensureSistemaDinamico</code>).</p>
                </section>
            <?php else: ?>
            <section class="card">
                <h2><?= $editingCtq ? 'Editar usuario Catequistas' : 'Novo usuario Catequistas' ?></h2>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_ctq_native">
                    <input type="hidden" name="pool" value="ctq">
                    <input type="hidden" name="native_id" value="<?= h((string) ($formCtq['id'] ?? '')) ?>">

                    <div class="grid">
                        <div>
                            <label for="ctq_usuario">Usuario (login)</label>
                            <input id="ctq_usuario" name="ctq_usuario" value="<?= h((string) ($formCtq['usuario'] ?? '')) ?>" required>
                        </div>
                        <div>
                            <label for="ctq_nome_completo">Nome completo</label>
                            <input id="ctq_nome_completo" name="ctq_nome_completo" value="<?= h((string) ($formCtq['nome_completo'] ?? '')) ?>" required>
                        </div>
                        <div>
                            <label for="ctq_email">E-mail (opcional)</label>
                            <input id="ctq_email" name="ctq_email" type="email" value="<?= h((string) ($formCtq['email'] ?? '')) ?>">
                        </div>
                        <div>
                            <label for="ctq_password"><?= $editingCtq ? 'Nova senha (opcional)' : 'Senha' ?></label>
                            <input id="ctq_password" name="ctq_password" type="password" autocomplete="new-password" <?= $editingCtq ? '' : 'required' ?>>
                        </div>
                        <div>
                            <label for="ctq_tipo_usuario">Tipo</label>
                            <select id="ctq_tipo_usuario" name="ctq_tipo_usuario">
                                <option value="admin" <?= ($formCtq['tipo_usuario'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                                <option value="coordenador" <?= ($formCtq['tipo_usuario'] ?? '') === 'coordenador' ? 'selected' : '' ?>>Coordenador</option>
                                <option value="catequista" <?= ($formCtq['tipo_usuario'] ?? '') === 'catequista' ? 'selected' : '' ?>>Catequista</option>
                            </select>
                        </div>
                        <div id="ctq_area_wrap">
                            <label for="ctq_area_acesso">Area de acesso</label>
                            <select id="ctq_area_acesso" name="ctq_area_acesso">
                                <option value="crisma" <?= ($formCtq['area_acesso'] ?? '') === 'crisma' ? 'selected' : '' ?>>Crisma</option>
                                <option value="catequese" <?= ($formCtq['area_acesso'] ?? '') === 'catequese' ? 'selected' : '' ?>>Catequese</option>
                            </select>
                            <p class="muted" style="margin:6px 0 0;">Administradores usam automaticamente a area <strong>Geral</strong>.</p>
                        </div>
                        <?php if ($hasCtqMembroCol): ?>
                        <div style="grid-column: 1 / -1;">
                            <label for="ctq_membro_id">Vinculo ao cadastro Membros (UUID)</label>
                            <input id="ctq_membro_id" name="ctq_membro_id" value="<?= h((string) ($formCtq['membro_id'] ?? '')) ?>" list="dl_membros_ctq" autocomplete="off" placeholder="Digite nome ou CPF para sugestoes">
                            <datalist id="dl_membros_ctq"></datalist>
                            <p class="muted" style="margin:6px 0 0;">Obrigatorio para <strong>Coordenador</strong> e <strong>Catequista</strong> (o nome completo segue o cadastro do membro ao salvar). Opcional para <strong>Administrador</strong>.</p>
                        </div>
                        <?php else: ?>
                        <p class="muted" style="grid-column: 1 / -1;">Coluna <code>membro_id</code> ausente na tabela de usuarios Catequistas. Abra o modulo Catequistas uma vez para atualizar o banco.</p>
                        <?php endif; ?>
                        <label class="checkbox-row">
                            <input type="checkbox" name="ctq_ativo" value="1" <?= (int) ($formCtq['ativo'] ?? 1) === 1 ? 'checked' : '' ?>>
                            Ativo
                        </label>
                    </div>

                    <div class="actions" style="margin-top: 18px;">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                        <?php if ($editingCtq): ?>
                            <a class="btn btn-secondary" href="index.php?pool=ctq">Cancelar edicao</a>
                        <?php endif; ?>
                    </div>
                </form>
                <script>
                (function () {
                    var sel = document.getElementById('ctq_tipo_usuario');
                    var wrap = document.getElementById('ctq_area_wrap');
                    var membroInp = document.getElementById('ctq_membro_id');
                    if (!sel || !wrap) return;
                    function sync() {
                        var adm = sel.value === 'admin';
                        wrap.style.opacity = adm ? '0.65' : '1';
                        var area = document.getElementById('ctq_area_acesso');
                        if (area) area.disabled = adm;
                        if (membroInp) membroInp.required = !adm;
                    }
                    sel.addEventListener('change', sync);
                    sync();
                })();
                </script>
            </section>

            <section class="card">
                <h2>Usuarios Catequistas</h2>
                <form method="get" class="grid" style="margin-bottom: 16px;">
                    <input type="hidden" name="pool" value="ctq">
                    <div>
                        <label for="q_ctq">Buscar</label>
                        <input id="q_ctq" name="q" value="<?= h($search) ?>" placeholder="Usuario, nome ou e-mail">
                    </div>
                    <div class="actions" style="align-items: end;">
                        <button class="btn btn-secondary" type="submit"><i class="fas fa-filter"></i> Filtrar</button>
                        <a class="btn btn-outline" href="index.php?pool=ctq">Limpar</a>
                    </div>
                </form>

                <table>
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Nome</th>
                            <?php if ($hasCtqMembroCol): ?><th>Membro</th><?php endif; ?>
                            <th>Tipo</th>
                            <th>Area</th>
                            <th>Status</th>
                            <th>Acoes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$ctqUsers): ?>
                            <tr><td colspan="<?= $hasCtqMembroCol ? '7' : '6' ?>" class="muted">Nenhum usuario encontrado.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($ctqUsers as $tu): ?>
                            <tr>
                                <td><strong><?= h($tu['usuario']) ?></strong></td>
                                <td><?= h($tu['nome_completo']) ?></td>
                                <?php if ($hasCtqMembroCol): ?>
                                <td><?= !empty($tu['membro_nome']) ? h((string) $tu['membro_nome']) : (!empty($tu['membro_id']) ? '<span class="muted">' . h((string) $tu['membro_id']) . '</span>' : '—') ?></td>
                                <?php endif; ?>
                                <td><?= h($tu['tipo_usuario']) ?></td>
                                <td><?= h($tu['area_acesso']) ?></td>
                                <td><?= (int) $tu['ativo'] === 1 ? '<span class="badge badge-active">Ativo</span>' : '<span class="badge badge-inactive">Inativo</span>' ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-secondary" href="index.php?pool=ctq&amp;edit_ctq=<?= (int) $tu['id'] ?>">
                                            <i class="fas fa-pen"></i> Editar
                                        </a>
                                        <form method="post" onsubmit="return confirm('Desativar este usuario?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="ctq">
                                            <input type="hidden" name="action" value="deactivate_ctq_native">
                                            <input type="hidden" name="native_id" value="<?= (int) $tu['id'] ?>">
                                            <button class="btn btn-outline" type="submit"><i class="fas fa-ban"></i> Desativar</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Excluir permanentemente?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="ctq">
                                            <input type="hidden" name="action" value="delete_ctq_native">
                                            <input type="hidden" name="native_id" value="<?= (int) $tu['id'] ?>">
                                            <button class="btn btn-danger" type="submit"><i class="fas fa-trash"></i> Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php elseif ($pool === 'membros'): ?>
            <?php if (!logins_native_table_exists($pdo, 'membros_modulo_usuarios')): ?>
                <section class="card">
                    <p class="muted">Tabela <strong>membros_modulo_usuarios</strong> nao existe. Execute <code>modules/membros/database/criar_tabela_membros_modulo_usuarios.sql</code>. Login do modulo: <code>module_login.html?module=membros</code> ou <code>auth/login.php</code> (prioriza esta tabela).</p>
                </section>
            <?php else: ?>
            <section class="card">
                <h2><?= $editingMembros ? 'Editar login Membros' : 'Novo login Membros' ?></h2>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_membros_native">
                    <input type="hidden" name="pool" value="membros">
                    <input type="hidden" name="native_id" value="<?= h((string) ($formMembros['id'] ?? '')) ?>">

                    <div class="grid">
                        <div>
                            <label for="membros_username">Usuario (login)</label>
                            <input id="membros_username" name="membros_username" value="<?= h((string) ($formMembros['username'] ?? '')) ?>" required autocomplete="username">
                        </div>
                        <div>
                            <label for="membros_password"><?= $editingMembros ? 'Nova senha (opcional)' : 'Senha' ?></label>
                            <input id="membros_password" name="membros_password" type="password" autocomplete="new-password" <?= $editingMembros ? '' : 'required' ?>>
                        </div>
                        <div>
                            <label for="membros_papel">Papel</label>
                            <select id="membros_papel" name="membros_papel">
                                <option value="admin" <?= ($formMembros['papel'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador (gestao total)</option>
                                <option value="coordenador" <?= ($formMembros['papel'] ?? '') === 'coordenador' ? 'selected' : '' ?>>Coordenador</option>
                                <option value="membro" <?= ($formMembros['papel'] ?? '') === 'membro' ? 'selected' : '' ?>>Membro (somente leitura + perfil)</option>
                            </select>
                        </div>
                        <div>
                            <label for="membros_nome_exibicao">Nome de exibicao (opcional)</label>
                            <input id="membros_nome_exibicao" name="membros_nome_exibicao" value="<?= h((string) ($formMembros['nome_exibicao'] ?? '')) ?>">
                        </div>
                        <div>
                            <label for="membros_email">E-mail (opcional)</label>
                            <input id="membros_email" name="membros_email" type="email" value="<?= h((string) ($formMembros['email'] ?? '')) ?>">
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label for="membros_membro_id">Vinculo ao cadastro Membros (UUID — opcional)</label>
                            <input id="membros_membro_id" name="membros_membro_id" value="<?= h((string) ($formMembros['membro_id'] ?? '')) ?>" list="dl_membros_modulo" autocomplete="off" placeholder="Digite nome ou CPF para sugestoes">
                            <datalist id="dl_membros_modulo"></datalist>
                            <p class="muted" style="margin:6px 0 0;">Um membro so pode estar vinculado a um login. Deixe em branco para conta apenas de gestao.</p>
                        </div>
                        <label class="checkbox-row">
                            <input type="checkbox" name="membros_ativo" value="1" <?= (int) ($formMembros['ativo'] ?? 1) === 1 ? 'checked' : '' ?>>
                            Ativo
                        </label>
                    </div>

                    <div class="actions" style="margin-top: 18px;">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                        <?php if ($editingMembros): ?>
                            <a class="btn btn-secondary" href="index.php?pool=membros">Cancelar edicao</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="card">
                <h2>Logins do modulo Membros</h2>
                <form method="get" class="grid" style="margin-bottom: 16px;">
                    <input type="hidden" name="pool" value="membros">
                    <div>
                        <label for="q_membros">Buscar</label>
                        <input id="q_membros" name="q" value="<?= h($search) ?>" placeholder="Usuario, nome, e-mail ou membro">
                    </div>
                    <div class="actions" style="align-items: end;">
                        <button class="btn btn-secondary" type="submit"><i class="fas fa-filter"></i> Filtrar</button>
                        <a class="btn btn-outline" href="index.php?pool=membros">Limpar</a>
                    </div>
                </form>

                <table>
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Papel</th>
                            <th>Nome exibicao</th>
                            <th>Membro</th>
                            <th>Ultimo acesso</th>
                            <th>Status</th>
                            <th>Acoes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$membrosUsers): ?>
                            <tr><td colspan="7" class="muted">Nenhum usuario encontrado.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($membrosUsers as $mu): ?>
                            <tr>
                                <td><strong><?= h($mu['username']) ?></strong>
                                    <?php if (!empty($mu['email'])): ?><div class="muted"><?= h((string) $mu['email']) ?></div><?php endif; ?>
                                </td>
                                <td><?= h((string) ($mu['papel'] ?? '')) ?></td>
                                <td><?= h((string) ($mu['nome_exibicao'] ?? '')) ?: '—' ?></td>
                                <td><?= !empty($mu['membro_nome']) ? h((string) $mu['membro_nome']) : (!empty($mu['membro_id']) ? '<span class="muted">' . h((string) $mu['membro_id']) . '</span>' : '—') ?></td>
                                <td><?= h((string) ($mu['last_access'] ?? '') ?: '-') ?></td>
                                <td><?= (int) ($mu['ativo'] ?? 0) === 1 ? '<span class="badge badge-active">Ativo</span>' : '<span class="badge badge-inactive">Inativo</span>' ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-secondary" href="index.php?pool=membros&amp;edit_membros=<?= (int) $mu['id'] ?>">
                                            <i class="fas fa-pen"></i> Editar
                                        </a>
                                        <form method="post" onsubmit="return confirm('Desativar este usuario?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="membros">
                                            <input type="hidden" name="action" value="deactivate_membros_native">
                                            <input type="hidden" name="native_id" value="<?= (int) $mu['id'] ?>">
                                            <button class="btn btn-outline" type="submit"><i class="fas fa-ban"></i> Desativar</button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Excluir permanentemente?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="pool" value="membros">
                                            <input type="hidden" name="action" value="delete_membros_native">
                                            <input type="hidden" name="native_id" value="<?= (int) $mu['id'] ?>">
                                            <button class="btn btn-danger" type="submit"><i class="fas fa-trash"></i> Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php endif; ?>
        <?php endif; ?>

        <?php if (isLoginManagerAuthenticated() && ($pool === 'unificado' || $pool === 'cafe' || $pool === 'lojinha' || $pool === 'bazar' || $pool === 'ctq' || $pool === 'membros')): ?>
        <script>
        (function () {
            var api = 'ajax/membro_suggestions.php';
            function bind(inputId, datalistId) {
                var inp = document.getElementById(inputId);
                var dl = document.getElementById(datalistId);
                if (!inp || !dl) return;
                var t = null;
                inp.addEventListener('input', function () {
                    var q = inp.value.trim();
                    clearTimeout(t);
                    if (q.length < 2 && !/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i.test(q)) {
                        dl.innerHTML = '';
                        return;
                    }
                    t = setTimeout(function () {
                        fetch(api + '?q=' + encodeURIComponent(q))
                            .then(function (r) { return r.json(); })
                            .then(function (rows) {
                                dl.innerHTML = '';
                                if (!Array.isArray(rows)) return;
                                rows.forEach(function (row) {
                                    var opt = document.createElement('option');
                                    opt.value = row.id;
                                    opt.appendChild(document.createTextNode(row.label || row.id));
                                    dl.appendChild(opt);
                                });
                            })
                            .catch(function () {});
                    }, 280);
                });
            }
            bind('cafe_membro_id', 'dl_membros_cafe');
            bind('unified_membro_id', 'dl_membros_unificado');
            bind('bazar_membro_id', 'dl_membros_bazar');
            bind('ctq_membro_id', 'dl_membros_ctq');
            bind('membros_membro_id', 'dl_membros_modulo');
        })();
        </script>
        <?php endif; ?>
    </main>
</body>
</html>

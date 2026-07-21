<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap_web.php';
require_once __DIR__ . '/../config/session_start_safe.php';
gerencial_session_start();

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/module_accounts.php';
require_once __DIR__ . '/../config/unified_auth.php';
require_once __DIR__ . '/../config/paths.php';

try {
    $pdo = getConnection();
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Erro de conexao com o banco.';
    exit;
}

$isJson = isset($_GET['format']) && $_GET['format'] === 'json';
$prefModule = gerencial_resolve_unified_pref_module($_GET['module'] ?? $_POST['module'] ?? '');
$returnUrl = trim((string) ($_GET['return'] ?? $_POST['return'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $step = $_POST['step'] ?? 'auth';
    header('Content-Type: application/json; charset=utf-8');

    if (!unified_is_enabled($pdo)) {
        echo json_encode(['success' => false, 'message' => 'Login unificado ainda nao configurado. Execute a migracao Fase 1.']);
        exit;
    }

    if ($step === 'auth') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($email === '' || $password === '') {
            echo json_encode(['success' => false, 'message' => 'Informe e-mail e senha.']);
            exit;
        }

        $user = unified_authenticate($pdo, $email, $password);
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'E-mail ou senha invalidos.']);
            exit;
        }

        $modules = unified_list_modules($pdo, (int) $user['id']);
        if (!$modules) {
            echo json_encode(['success' => false, 'message' => 'Conta sem modulos ativos.']);
            exit;
        }

        $_SESSION['unified_pending_user_id'] = (int) $user['id'];
        $_SESSION['unified_pending_email'] = (string) $user['email'];

        if ($prefModule) {
            if (!unified_user_has_module($pdo, (int) $user['id'], $prefModule)) {
                unset($_SESSION['unified_pending_user_id'], $_SESSION['unified_pending_email']);
                $labels = gerencial_unified_module_labels();
                $label = $labels[$prefModule] ?? $prefModule;
                echo json_encode([
                    'success' => false,
                    'message' => 'Esta conta nao tem acesso ao modulo ' . $label . '.',
                ]);
                exit;
            }

            try {
                unified_start_module_session($pdo, (int) $user['id'], $prefModule);
                unset($_SESSION['unified_pending_user_id'], $_SESSION['unified_pending_email']);
                echo json_encode([
                    'success' => true,
                    'redirect' => '../' . unified_module_index_path($prefModule),
                ]);
                exit;
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
        }

        if (count($modules) === 1) {
            $only = $modules[0]['slug'];
            try {
                unified_start_module_session($pdo, (int) $user['id'], $only);
                unset($_SESSION['unified_pending_user_id'], $_SESSION['unified_pending_email']);
                echo json_encode([
                    'success' => true,
                    'redirect' => '../' . unified_module_index_path($only),
                ]);
                exit;
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
        }

        echo json_encode([
            'success' => true,
            'choose_module' => true,
            'modules' => $modules,
        ]);
        exit;
    }

    if ($step === 'module') {
        $userId = (int) ($_SESSION['unified_pending_user_id'] ?? 0);
        $moduleSlug = gerencial_resolve_unified_pref_module($_POST['module'] ?? '') ?? '';
        if ($userId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Sessao expirada. Faca login novamente.']);
            exit;
        }
        if ($moduleSlug === '' || !in_array($moduleSlug, gerencial_unified_module_slugs(), true)) {
            echo json_encode(['success' => false, 'message' => 'Modulo invalido.']);
            exit;
        }
        if (!unified_user_has_module($pdo, $userId, $moduleSlug)) {
            $labels = gerencial_unified_module_labels();
            $label = $labels[$moduleSlug] ?? $moduleSlug;
            echo json_encode(['success' => false, 'message' => 'Esta conta nao tem acesso ao modulo ' . $label . '.']);
            exit;
        }
        try {
            unified_start_module_session($pdo, $userId, $moduleSlug);
            unset($_SESSION['unified_pending_user_id'], $_SESSION['unified_pending_email']);
            echo json_encode([
                'success' => true,
                'redirect' => '../' . unified_module_index_path($moduleSlug),
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Passo invalido.']);
    exit;
}

$moduleLabels = gerencial_unified_module_labels();
$hrefDashboard = gerencial_dashboard_href();
$pendingUserId = (int) ($_SESSION['unified_pending_user_id'] ?? 0);
$pendingModules = $pendingUserId > 0 ? unified_list_modules($pdo, $pendingUserId) : [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login unificado — Gerencial Paroquial</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a365d 0%, #2c5282 100%);
            padding: 20px;
        }
        .back {
            position: absolute;
            top: 20px;
            left: 20px;
            color: #fff;
            text-decoration: none;
            opacity: 0.9;
        }
        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            max-width: 420px;
            width: 100%;
            padding: 32px;
        }
        h1 { margin: 0 0 8px; font-size: 1.5rem; color: #1a365d; }
        p.sub { margin: 0 0 24px; color: #666; font-size: 0.95rem; }
        label { display: block; font-weight: 600; margin-bottom: 6px; color: #333; }
        input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 16px; }
        .btn {
            width: 100%;
            padding: 14px;
            border: 0;
            border-radius: 8px;
            background: #2c5282;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; }
        .msg { padding: 10px; border-radius: 8px; margin-bottom: 16px; display: none; }
        .msg.error { background: #fee; color: #c33; display: block; }
        .module-grid { display: grid; gap: 10px; margin-top: 12px; }
        .module-btn {
            padding: 14px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            cursor: pointer;
            text-align: left;
            font-weight: 600;
        }
        .module-btn:hover { border-color: #2c5282; background: #ebf4ff; }
        .hidden { display: none; }
    </style>
</head>
<body>
    <a href="<?= htmlspecialchars($hrefDashboard, ENT_QUOTES, 'UTF-8') ?>" class="back">
        <i class="fas fa-arrow-left"></i> Voltar ao painel
    </a>

    <div class="card">
        <div id="stepAuth" class="<?= $pendingUserId > 0 && count($pendingModules) > 1 ? 'hidden' : '' ?>">
            <h1><i class="fas fa-user-shield"></i> Entrar no sistema</h1>
            <p class="sub">Um e-mail e senha para todos os modulos unificados.</p>
            <div id="authError" class="msg"></div>
            <form id="formAuth">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required autocomplete="email"
                       value="<?= htmlspecialchars((string) ($_SESSION['unified_pending_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <label for="password">Senha</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
                <button type="submit" class="btn" id="btnAuth">Continuar</button>
            </form>
        </div>

        <div id="stepModule" class="<?= ($pendingUserId > 0 && count($pendingModules) > 1) ? '' : 'hidden' ?>">
            <h1>Escolha o modulo</h1>
            <p class="sub">Sua conta tem acesso a mais de um modulo.</p>
            <div id="moduleError" class="msg"></div>
            <div class="module-grid" id="moduleGrid">
                <?php foreach ($pendingModules as $m): ?>
                <button type="button" class="module-btn" data-module="<?= htmlspecialchars($m['slug'], ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($m['label'], ENT_QUOTES, 'UTF-8') ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
    const prefModule = <?= json_encode($prefModule) ?>;
    const formAuth = document.getElementById('formAuth');
    const stepAuth = document.getElementById('stepAuth');
    const stepModule = document.getElementById('stepModule');
    const authError = document.getElementById('authError');
    const moduleError = document.getElementById('moduleError');
    const moduleGrid = document.getElementById('moduleGrid');

    function showError(el, msg) {
        el.textContent = msg;
        el.className = 'msg error';
    }

    formAuth.addEventListener('submit', async (e) => {
        e.preventDefault();
        authError.className = 'msg';
        const fd = new FormData(formAuth);
        fd.append('step', 'auth');
        if (prefModule) fd.append('module', prefModule);
        const btn = document.getElementById('btnAuth');
        btn.disabled = true;
        try {
            const res = await fetch('unified_login.php?format=json', { method: 'POST', body: fd, credentials: 'same-origin' });
            const data = await res.json();
            if (!data.success) {
                showError(authError, data.message || 'Erro ao autenticar.');
                return;
            }
            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            if (data.choose_module && data.modules) {
                moduleGrid.innerHTML = '';
                data.modules.forEach(m => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'module-btn';
                    b.dataset.module = m.slug;
                    b.textContent = m.label;
                    b.addEventListener('click', () => selectModule(m.slug));
                    moduleGrid.appendChild(b);
                });
                stepAuth.classList.add('hidden');
                stepModule.classList.remove('hidden');
            }
        } catch (err) {
            showError(authError, 'Erro de conexao.');
        } finally {
            btn.disabled = false;
        }
    });

    async function selectModule(slug) {
        moduleError.className = 'msg';
        const fd = new FormData();
        fd.append('step', 'module');
        fd.append('module', slug);
        try {
            const res = await fetch('unified_login.php?format=json', { method: 'POST', body: fd, credentials: 'same-origin' });
            const data = await res.json();
            if (data.success && data.redirect) {
                window.location.href = data.redirect;
            } else {
                showError(moduleError, data.message || 'Nao foi possivel entrar no modulo.');
            }
        } catch (err) {
            showError(moduleError, 'Erro de conexao.');
        }
    }

    document.querySelectorAll('.module-btn[data-module]').forEach(btn => {
        btn.addEventListener('click', () => selectModule(btn.dataset.module));
    });
    </script>
</body>
</html>

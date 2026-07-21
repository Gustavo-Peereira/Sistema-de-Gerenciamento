<?php
require_once 'includes/conexao.php';
require_once __DIR__ . '/../../config/session_start_safe.php';
require_once __DIR__ . '/../../config/unified_auth.php';
require_once __DIR__ . '/../../config/unified_transition.php';

gerencial_session_start();

if (isset($_SESSION['loja_usuario_id'])) {
    header('Location: index.php'); exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || empty($senha)) {
        $erro = 'Preencha e-mail e senha.';
    } else {
        try {
            $unified = unified_try_module_login($pdo, $email, $senha, 'loja');
            if ($unified['handled']) {
                if ($unified['error'] === null) {
                    header('Location: index.php');
                    exit;
                }
                $erro = $unified['error'];
            } elseif ($unified['fallback'] && unified_native_fallback_allowed()) {
            $stmt = $pdo->prepare("SELECT * FROM loja_usuarios WHERE email = ? AND ativo = 1 LIMIT 1");
            $stmt->execute([$email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario && password_verify($senha, $usuario['senha'])) {
                if (empty($usuario['grupo_id'])) {
                    $stmtG = $pdo->query("SELECT id FROM loja_grupos WHERE nome = 'Administrador' LIMIT 1");
                    $gid   = $stmtG ? $stmtG->fetchColumn() : null;
                    if ($gid) {
                        $pdo->prepare("UPDATE loja_usuarios SET grupo_id = ? WHERE id = ?")->execute([$gid, $usuario['id']]);
                        $usuario['grupo_id'] = $gid;
                    }
                }

                $_SESSION['loja_usuario_id']   = $usuario['id'];
                $_SESSION['usuario_id']        = $usuario['id'];
                $_SESSION['usuario_nome']      = $usuario['nome'];
                $_SESSION['usuario_email']     = $usuario['email'];
                $_SESSION['usuario_grupo_id']  = $usuario['grupo_id'];
                $_SESSION['projeto']           = 'paroquianspraga';

                if ($usuario['grupo_id']) {
                    $stmt_g = $pdo->prepare("SELECT nome FROM loja_grupos WHERE id = ?");
                    $stmt_g->execute([$usuario['grupo_id']]);
                    $grupo = $stmt_g->fetchColumn();
                    $_SESSION['usuario_grupo'] = $grupo ?: '';
                }

                header('Location: index.php'); exit;
            } else {
                $erro = 'E-mail ou senha inválidos.';
            }
            } else {
                $erro = 'E-mail ou senha inválidos.';
            }
        } catch (Exception $e) {
            $erro = 'Erro ao acessar o banco de dados.';
            error_log($e->getMessage());
        }
    }
}

require_once __DIR__ . '/../../config/paths.php';
$hrefDashboardPrincipal = gerencial_dashboard_href();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>São Pedro Store — Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="css/loja-theme.css" rel="stylesheet">
</head>
<body class="loja-login-page">
<div class="loja-login-back-wrap">
    <a href="<?= htmlspecialchars($hrefDashboardPrincipal, ENT_QUOTES, 'UTF-8') ?>" class="loja-login-back">
        <i class="bi bi-arrow-left-circle" aria-hidden="true"></i> Voltar ao painel principal
    </a>
</div>
<div class="loja-login-card">
    <div class="brand-logo">
        <div class="icon"><i class="bi bi-shop"></i></div>
        <h1>São Pedro Store</h1>
        <small>Artigos Religiosos</small>
    </div>

    <?php if ($erro): ?>
    <div class="alert alert-danger alert-sm d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($erro) ?>
    </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label fw-bold small">E-mail</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" name="email" class="form-control" placeholder="seu@email.com" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label fw-bold small">Senha</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" name="senha" class="form-control" placeholder="••••••" required>
            </div>
        </div>
        <button type="submit" class="btn btn-login w-100">
            <i class="bi bi-box-arrow-in-right"></i> Entrar
        </button>
    </form>
</div>
</body>
</html>

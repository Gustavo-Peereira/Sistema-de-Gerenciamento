<?php
/**
 * Página de Login - Sistema de Catequistas
 */
session_start();

// Se já estiver logado, redireciona para o dashboard
if (isset($_SESSION['usuario_id'])) {
    header("Location: pages/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema Catequistas</title>
    <link rel="stylesheet" href="assets/css/login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="login-top-actions" aria-label="Navegação do portal">
        <a href="../../dashboard.html" class="btn-voltar-dashboard-principal" title="Voltar ao portal principal" aria-label="Voltar ao dashboard principal dos módulos">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span>Dashboard principal</span>
        </a>
    </nav>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>Faça seu Login.</h1>
            </div>

            <form id="loginForm" class="login-form" action="controllers/login_controller.php" method="POST">
                <div class="form-group">
                    <label for="usuario">Usuário</label>
                    <div class="input-icon">
                        <input type="text" id="usuario" name="usuario" placeholder="" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="senha">Senha</label>
                    <div class="input-icon">
                        <input type="password" id="senha" name="senha" placeholder="" required>
                        <button type="button" class="toggle-password" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="remember-group">
                    <a href="#" class="forgot-password">Esqueci minha senha</a>
                </div>

                <button type="submit" class="btn-login">
                    <span>Entrar</span>
                    <i class="fas fa-arrow-right"></i>
                </button>

                <div id="mensagem-erro" class="mensagem-erro" style="display: none;"></div>
            </form>

            <div class="login-footer">
                <p>Ainda não tenho uma conta</p>
                <p>2025 | Desenvolvido para Pastoral de Catequistas</p>
            </div>
        </div>

        <div class="decoration-circle circle-1"></div>
        <div class="decoration-circle circle-2"></div>
        <div class="decoration-circle circle-3"></div>
    </div>

    <script src="assets/js/login.js"></script>
</body>
</html>


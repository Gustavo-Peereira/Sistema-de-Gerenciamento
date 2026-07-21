<?php
// Painel de entrada aos módulos (autenticação apenas no login de cada módulo)
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Gestão Paroquial</title>
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/paginas/painel-principal.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="cabecalho-painel">
        <div class="conteudo-cabecalho">
            <div class="secao-logo">
                <h1><i class="fas fa-church"></i> Sistema de Gestão Paroquial</h1>
                <p>Portal dos módulos</p>
            </div>
            <div class="secao-usuario">
                <div class="info-usuario">
                    <div class="nome-usuario">Portal dos módulos</div>
                    <div class="modulo">Escolha um módulo para entrar</div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-painel">
        <div class="secao-bem-vindo">
            <h2>Bem-vindo ao Sistema de Gestão Paroquial</h2>
            <p>Gerencie todos os módulos e atividades da sua paróquia de forma integrada e eficiente.</p>
        </div>

        <div class="grade-modulos" id="gradeModulos">
            <div class="carregando">
                <div class="spinner"></div>
                <p>Carregando módulos...</p>
            </div>
        </div>

        <div class="secao-estatisticas">
            <h3>Estatísticas do Sistema</h3>
            <div class="grade-estatisticas">
                <div class="cartao-estatistica">
                    <div class="icone-estatistica">👥</div>
                    <div class="numero-estatistica">24</div>
                    <div class="rotulo-estatistica">Usuários Ativos</div>
                </div>
                <div class="cartao-estatistica">
                    <div class="icone-estatistica">⚙️</div>
                    <div class="numero-estatistica">10</div>
                    <div class="rotulo-estatistica">Módulos Disponíveis</div>
                </div>
                <div class="cartao-estatistica">
                    <div class="icone-estatistica">📈</div>
                    <div class="numero-estatistica">100%</div>
                    <div class="rotulo-estatistica">Sistema Operacional</div>
                </div>
                <div class="cartao-estatistica">
                    <div class="icone-estatistica">🔒</div>
                    <div class="numero-estatistica">24/7</div>
                    <div class="rotulo-estatistica">Proteção Ativa</div>
                </div>
            </div>
        </div>

        <div class="secao-credenciais">
            <p class="aviso-login-unificado">
                <i class="fas fa-sign-in-alt"></i>
                Acesse os módulos com sua conta centralizada pelo
                <a href="auth/unified_login.php">login unificado</a>.
            </p>
        </div>
    </div>

    <script src="assets/js/paginas/painel-principal.js?v=3.5"></script>
</body>
</html>

<?php
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/permissoes_paginas.php';
require_once __DIR__ . '/../../../config/session_start_safe.php';
require_once __DIR__ . '/../../../config/paths.php';
gerencial_session_start();

// Função para verificar se o usuário está logado
function verificarLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        $_SESSION['alerta'] = [
            'tipo' => 'warning',
            'mensagem' => 'Por favor, faça login para continuar.'
        ];
        gerencial_redirecionar_login_modulo('cafe');
    }
}

// Função para verificar permissão específica
function verificarPermissao($permissaoNecessaria) {
    global $pdo;

    verificarLogin();
    if (isset($_SESSION['projeto']) && $_SESSION['projeto'] == 'paroquianspraga') {
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as tem_permissao
                FROM cafe_usuarios u
                JOIN cafe_grupos_permissoes gp ON u.grupo_id = gp.grupo_id
                JOIN cafe_permissoes p ON gp.permissao_id = p.id
                WHERE u.id = ? AND p.nome = ? AND u.ativo = 1
            ");

            $stmt->execute([$_SESSION['usuario_id'], $permissaoNecessaria]);
            $resultado = $stmt->fetch();
            if (!$resultado['tem_permissao']) {
                $_SESSION['alerta'] = [
                    'tipo' => 'danger',
                    'mensagem' => 'Você não tem permissão para acessar esta página.'
                ];
                header("Location: index.php");
                exit;
            }
        } catch (PDOException $e) {
            die("Erro ao verificar permissão: " . $e->getMessage());
        }
    } else {
        $_SESSION['alerta'] = [
            'tipo' => 'warning',
            'mensagem' => 'Por favor, faça login para continuar.'
        ];
        gerencial_redirecionar_login_modulo('cafe');
    }
}

// Função para verificar permissão específica (para APIs - não faz redirect)
function verificarPermissaoApi($permissaoNecessaria) {
    global $pdo;

    if (!isset($_SESSION['usuario_id'])) {
        return ['tem_permissao' => 0];
    }

    if (!isset($_SESSION['projeto']) || $_SESSION['projeto'] != 'paroquianspraga') {
        error_log("Projeto não configurado na sessão. Projeto: " . ($_SESSION['projeto'] ?? 'não definido'));
        return ['tem_permissao' => 0, 'erro' => 'Projeto não configurado'];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as tem_permissao
            FROM cafe_usuarios u
            JOIN cafe_grupos_permissoes gp ON u.grupo_id = gp.grupo_id
            JOIN cafe_permissoes p ON gp.permissao_id = p.id
            WHERE u.id = ? AND p.nome = ? AND u.ativo = 1
        ");

        $stmt->execute([$_SESSION['usuario_id'], $permissaoNecessaria]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$resultado) {
            return ['tem_permissao' => 0];
        }

        return $resultado;
    } catch (PDOException $e) {
        error_log("Erro ao verificar permissão API: " . $e->getMessage());
        return ['tem_permissao' => 0, 'erro' => $e->getMessage()];
    }
}

// Função para verificar se tem permissão (sem redirecionar)
function temPermissao($permissao) {
    global $pdo;

    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as tem_permissao
            FROM cafe_usuarios u
            JOIN cafe_grupos_permissoes gp ON u.grupo_id = gp.grupo_id
            JOIN cafe_permissoes p ON gp.permissao_id = p.id
            WHERE u.id = ? AND p.nome = ? AND u.ativo = 1
        ");

        $stmt->execute([$_SESSION['usuario_id'], $permissao]);
        $resultado = $stmt->fetch();

        return (bool) $resultado['tem_permissao'];
    } catch (PDOException $e) {
        return false;
    }
}

function verificaGrupoPermissao() {
    global $pdo;

    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT g.nome
            FROM cafe_usuarios u
            JOIN cafe_grupos g ON u.grupo_id = g.id
            WHERE u.id = ? AND u.ativo = 1
            LIMIT 1
        ");
        $stmt->execute([$_SESSION['usuario_id']]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($resultado && isset($resultado['nome'])) {
            return $resultado['nome'];
        }

        return false;
    } catch (PDOException $e) {
        error_log("Erro ao verificar grupo: " . $e->getMessage());
        return false;
    }
}

// Verificar automaticamente a permissão necessária para a página atual
// $pagina_atual = basename($_SERVER['SCRIPT_NAME']);
// if (isset($PERMISSOES_PAGINAS[$pagina_atual])) {
//     verificarPermissao($PERMISSOES_PAGINAS[$pagina_atual]);
// }

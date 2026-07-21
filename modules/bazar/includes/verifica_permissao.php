<?php
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/permissoes_paginas.php';
require_once __DIR__ . '/../../../config/session_start_safe.php';
require_once __DIR__ . '/../../../config/paths.php';
gerencial_session_start();

function verificarLogin() {
    if (!isset($_SESSION['bazar_usuario_id'])) {
        $_SESSION['alerta'] = [
            'tipo' => 'warning',
            'mensagem' => 'Por favor, faça login para continuar.'
        ];
        gerencial_redirecionar_login_modulo('bazar');
    }
}

/**
 * Administrador tem acesso total ao módulo Bazar mesmo sem todas as linhas em bazar_grupos_permissoes.
 */
function usuarioEhAdministradorBazar() {
    global $pdo;
    if (!isset($_SESSION['bazar_usuario_id'])) {
        return false;
    }
    try {
        $stmt = $pdo->prepare("
            SELECT 1
            FROM bazar_usuarios u
            INNER JOIN bazar_grupos g ON g.id = u.grupo_id
            WHERE u.id = ? AND u.ativo = 1 AND LOWER(TRIM(g.nome)) = 'administrador'
            LIMIT 1
        ");
        $stmt->execute([$_SESSION['bazar_usuario_id']]);
        return (bool) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return false;
    }
}

function verificarPermissao($permissaoNecessaria) {
    global $pdo;
    verificarLogin();

    if (isset($_SESSION['projeto']) && $_SESSION['projeto'] == 'paroquianspraga') {
        if (usuarioEhAdministradorBazar()) {
            return;
        }
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as tem_permissao
                FROM bazar_usuarios u
                JOIN bazar_grupos_permissoes gp ON u.grupo_id = gp.grupo_id
                JOIN bazar_permissoes p ON gp.permissao_id = p.id
                WHERE u.id = ? AND p.nome = ? AND u.ativo = 1
            ");
            $stmt->execute([$_SESSION['bazar_usuario_id'], $permissaoNecessaria]);
            $resultado = $stmt->fetch();
            if (!$resultado['tem_permissao']) {
                $_SESSION['alerta'] = [
                    'tipo' => 'danger',
                    'mensagem' => 'Você não tem permissão para acessar esta página.'
                ];
                header("Location: index.php");
                exit;
            }
        } catch(PDOException $e) {
            die("Erro ao verificar permissão: " . $e->getMessage());
        }
    } else {
        $_SESSION['alerta'] = [
            'tipo' => 'warning',
            'mensagem' => 'Por favor, faça login para continuar.'
        ];
        gerencial_redirecionar_login_modulo('bazar');
    }
}

function verificarPermissaoApi($permissaoNecessaria) {
    global $pdo;

    if (!isset($_SESSION['bazar_usuario_id'])) {
        return ['tem_permissao' => 0];
    }

    if (!isset($_SESSION['projeto']) || $_SESSION['projeto'] != 'paroquianspraga') {
        return ['tem_permissao' => 0, 'erro' => 'Projeto não configurado'];
    }

    if (usuarioEhAdministradorBazar()) {
        return ['tem_permissao' => 1];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as tem_permissao
            FROM bazar_usuarios u
            JOIN bazar_grupos_permissoes gp ON u.grupo_id = gp.grupo_id
            JOIN bazar_permissoes p ON gp.permissao_id = p.id
            WHERE u.id = ? AND p.nome = ? AND u.ativo = 1
        ");
        $stmt->execute([$_SESSION['bazar_usuario_id'], $permissaoNecessaria]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado ?: ['tem_permissao' => 0];
    } catch(PDOException $e) {
        error_log("Erro ao verificar permissão API: " . $e->getMessage());
        return ['tem_permissao' => 0, 'erro' => $e->getMessage()];
    }
}

function temPermissao($permissao) {
    global $pdo;

    if (!isset($_SESSION['bazar_usuario_id'])) {
        return false;
    }

    if (usuarioEhAdministradorBazar()) {
        return true;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as tem_permissao
            FROM bazar_usuarios u
            JOIN bazar_grupos_permissoes gp ON u.grupo_id = gp.grupo_id
            JOIN bazar_permissoes p ON gp.permissao_id = p.id
            WHERE u.id = ? AND p.nome = ? AND u.ativo = 1
        ");
        $stmt->execute([$_SESSION['bazar_usuario_id'], $permissao]);
        $resultado = $stmt->fetch();
        return (bool)$resultado['tem_permissao'];
    } catch(PDOException $e) {
        return false;
    }
}

function verificaGrupoPermissao() {
    global $pdo;

    if (!isset($_SESSION['bazar_usuario_id'])) {
        return false;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT g.nome
            FROM bazar_usuarios u
            JOIN bazar_grupos g ON u.grupo_id = g.id
            WHERE u.id = ? AND u.ativo = 1
            LIMIT 1
        ");
        $stmt->execute([$_SESSION['bazar_usuario_id']]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return ($resultado && isset($resultado['nome'])) ? $resultado['nome'] : false;
    } catch(PDOException $e) {
        return false;
    }
}

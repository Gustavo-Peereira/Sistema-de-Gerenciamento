<?php
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/permissoes_paginas.php';
require_once __DIR__ . '/../../../config/session_start_safe.php';
require_once __DIR__ . '/../../../config/paths.php';
gerencial_session_start();

function verificarLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        $_SESSION['alerta'] = [
            'tipo' => 'warning',
            'mensagem' => 'Por favor, faça login para continuar.'
        ];
        gerencial_redirecionar_login_modulo('lojinha');
    }
}

/**
 * Usuários do grupo "Administrador" têm acesso total ao módulo loja (menu, páginas e APIs),
 * sem depender de cada linha em loja_grupos_permissoes (útil quando o vínculo ainda não foi gerado).
 */
function usuarioEhAdministradorLoja() {
    global $pdo;
    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }
    try {
        $stmt = $pdo->prepare("
            SELECT 1
            FROM loja_usuarios u
            INNER JOIN loja_grupos g ON g.id = u.grupo_id
            WHERE u.id = ? AND u.ativo = 1 AND LOWER(TRIM(g.nome)) = 'administrador'
            LIMIT 1
        ");
        $stmt->execute([$_SESSION['usuario_id']]);
        return (bool) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return false;
    }
}

function verificarPermissao($permissaoNecessaria) {
    global $pdo;
    verificarLogin();

    if (isset($_SESSION['projeto']) && $_SESSION['projeto'] == 'paroquianspraga') {
        if (usuarioEhAdministradorLoja()) {
            return;
        }
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as tem_permissao
                FROM loja_usuarios u
                JOIN loja_grupos_permissoes gp ON u.grupo_id = gp.grupo_id
                JOIN loja_permissoes p ON gp.permissao_id = p.id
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
        } catch(PDOException $e) {
            die("Erro ao verificar permissão: " . $e->getMessage());
        }
    } else {
        $_SESSION['alerta'] = [
            'tipo' => 'warning',
            'mensagem' => 'Por favor, faça login para continuar.'
        ];
        gerencial_redirecionar_login_modulo('lojinha');
    }
}

function verificarPermissaoApi($permissaoNecessaria) {
    global $pdo;

    if (!isset($_SESSION['usuario_id'])) {
        return ['tem_permissao' => 0];
    }

    if (!isset($_SESSION['projeto']) || $_SESSION['projeto'] != 'paroquianspraga') {
        return ['tem_permissao' => 0, 'erro' => 'Projeto não configurado'];
    }

    if (usuarioEhAdministradorLoja()) {
        return ['tem_permissao' => 1];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as tem_permissao
            FROM loja_usuarios u
            JOIN loja_grupos_permissoes gp ON u.grupo_id = gp.grupo_id
            JOIN loja_permissoes p ON gp.permissao_id = p.id
            WHERE u.id = ? AND p.nome = ? AND u.ativo = 1
        ");
        $stmt->execute([$_SESSION['usuario_id'], $permissaoNecessaria]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado ?: ['tem_permissao' => 0];
    } catch(PDOException $e) {
        error_log("Erro ao verificar permissão API: " . $e->getMessage());
        return ['tem_permissao' => 0, 'erro' => $e->getMessage()];
    }
}

function temPermissao($permissao) {
    global $pdo;

    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }

    if (usuarioEhAdministradorLoja()) {
        return true;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as tem_permissao
            FROM loja_usuarios u
            JOIN loja_grupos_permissoes gp ON u.grupo_id = gp.grupo_id
            JOIN loja_permissoes p ON gp.permissao_id = p.id
            WHERE u.id = ? AND p.nome = ? AND u.ativo = 1
        ");
        $stmt->execute([$_SESSION['usuario_id'], $permissao]);
        $resultado = $stmt->fetch();
        return (bool)$resultado['tem_permissao'];
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Verifica acesso a um arquivo do módulo loja usando $PERMISSOES_PAGINAS_OR (OR) ou $PERMISSOES_PAGINAS (uma permissão).
 */
function temPermissaoParaPaginaLoja(string $arquivo): bool {
    global $PERMISSOES_PAGINAS, $PERMISSOES_PAGINAS_OR;

    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }

    if (usuarioEhAdministradorLoja()) {
        return true;
    }

    $orMap = $PERMISSOES_PAGINAS_OR ?? [];
    if (!empty($orMap[$arquivo])) {
        foreach ($orMap[$arquivo] as $perm) {
            if (temPermissao($perm)) {
                return true;
            }
        }
        return false;
    }

    if (isset($PERMISSOES_PAGINAS[$arquivo]) && is_string($PERMISSOES_PAGINAS[$arquivo])) {
        return temPermissao($PERMISSOES_PAGINAS[$arquivo]);
    }

    return false;
}

/**
 * Redireciona com alerta se o usuário não tiver nenhuma das permissões exigidas pela página.
 */
function verificarPermissaoPaginaLoja(string $arquivo): void {
    verificarLogin();

    if (!isset($_SESSION['projeto']) || $_SESSION['projeto'] != 'paroquianspraga') {
        $_SESSION['alerta'] = [
            'tipo' => 'warning',
            'mensagem' => 'Por favor, faça login para continuar.'
        ];
        gerencial_redirecionar_login_modulo('lojinha');
    }

    if (usuarioEhAdministradorLoja()) {
        return;
    }

    if (temPermissaoParaPaginaLoja($arquivo)) {
        return;
    }

    $_SESSION['alerta'] = [
        'tipo' => 'danger',
        'mensagem' => 'Você não tem permissão para acessar esta página.'
    ];
    header('Location: index.php');
    exit;
}

function verificaGrupoPermissao() {
    global $pdo;

    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT g.nome
            FROM loja_usuarios u
            JOIN loja_grupos g ON u.grupo_id = g.id
            WHERE u.id = ? AND u.ativo = 1
            LIMIT 1
        ");
        $stmt->execute([$_SESSION['usuario_id']]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return ($resultado && isset($resultado['nome'])) ? $resultado['nome'] : false;
    } catch(PDOException $e) {
        return false;
    }
}

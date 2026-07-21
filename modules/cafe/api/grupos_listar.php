<?php
/**
 * API para listar grupos de usuários
 *
 * Endpoint: GET api/grupos_listar.php
 * Permissão requerida: gerenciar_usuarios
 */

require_once '../includes/conexao.php';
require_once '../includes/verifica_permissao.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Usuário não autenticado'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $permissao = verificarPermissaoApi('gerenciar_usuarios');

    if (!isset($permissao['tem_permissao']) || $permissao['tem_permissao'] == 0) {
        http_response_code(403);
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Sem permissão para acessar esta funcionalidade'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (Exception $e) {
    error_log("Erro ao verificar permissão: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Erro ao verificar permissão: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $grupoLogado = verificaGrupoPermissao();

    if ($grupoLogado === false) {
        error_log("Não foi possível determinar o grupo do usuário ID: " . $_SESSION['usuario_id']);
        $grupoLogado = '';
    }

    $where = "";
    if ($grupoLogado !== 'Administrador') {
        $where = "WHERE nome NOT LIKE 'Administrador'";
    }

    $sql = "
        SELECT
            g.id,
            g.nome,
            COUNT(DISTINCT gp.permissao_id) as total_permissoes,
            COUNT(DISTINCT u.id) as total_usuarios
        FROM cafe_grupos g
        LEFT JOIN cafe_grupos_permissoes gp ON g.id = gp.grupo_id
        LEFT JOIN cafe_usuarios u ON g.id = u.grupo_id AND u.ativo = 1
        $where
        GROUP BY g.id, g.nome
        ORDER BY g.nome
    ";

    $stmt = $pdo->query($sql);
    $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($grupos as &$grupo) {
        $grupo['id'] = (int) $grupo['id'];
        $grupo['total_permissoes'] = (int) $grupo['total_permissoes'];
        $grupo['total_usuarios'] = (int) $grupo['total_usuarios'];
    }

    echo json_encode([
        'sucesso' => true,
        'grupos' => $grupos
    ], JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
} catch (PDOException $e) {
    error_log("Erro ao listar grupos: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Erro ao listar grupos: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log("Erro geral ao listar grupos: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Erro ao processar requisição: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

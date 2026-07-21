<?php
/**
 * GET /api/membros-modulo-usuarios
 * Lista contas do módulo (tabela membros_modulo_usuarios). Somente administrador.
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Permissions.php';

Permissions::requireAdmin('gerenciar usuários do módulo');

try {
    $db = new MembrosDatabase();
    $pdo = $db->getConnection();

    $sql = "
        SELECT u.id, u.username, u.membro_id, u.papel, u.nome_exibicao, u.email, u.ativo,
               u.created_at, u.last_access,
               m.nome_completo AS membro_nome
        FROM membros_modulo_usuarios u
        LEFT JOIN membros_membros m ON m.id = u.membro_id
        ORDER BY u.username ASC
    ";
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    Response::success($rows);
} catch (Throwable $e) {
    if (strpos($e->getMessage(), 'membros_modulo_usuarios') !== false
        || (int) $e->getCode() === 1146) {
        Response::error(
            'Tabela membros_modulo_usuarios não encontrada. Execute o script SQL em database/criar_tabela_membros_modulo_usuarios.sql.',
            503
        );
    }
    error_log('membros_modulo_usuarios_listar: ' . $e->getMessage());
    Response::error('Erro ao listar usuários do módulo.', 500);
}

<?php
/**
 * Lista funções cadastradas (membros_funcoes) para uso em pastorais.
 * GET /api/funcoes/listar
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Permissions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!Permissions::canViewPastorais()) {
    Response::error('Acesso negado', 403);
}

try {
    $db = new MembrosDatabase();
    // Apenas id e nome: bases antigas podem não ter colunas tipo/ordem (ver criar_tabelas_membros.sql).
    $stmt = $db->query('
        SELECT id, nome
        FROM membros_funcoes
        WHERE ativo = 1
        ORDER BY nome ASC
    ');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    Response::success($rows);
} catch (Exception $e) {
    error_log('funcoes_listar.php: ' . $e->getMessage());
    Response::error('Erro ao carregar funções', 500);
}

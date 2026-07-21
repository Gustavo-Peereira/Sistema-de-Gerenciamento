<?php
/**
 * Lista todos os usuários do sistema
 */

header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['usuario_tipo'], ['admin', 'coordenador'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';
require_once __DIR__ . '/../config/ctq_usuario_membro.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);
    
    $tipo_usuario_logado = $_SESSION['usuario_tipo'];
    
    // Se for coordenador, não mostra administradores
    $where_clause = "";
    if ($tipo_usuario_logado === 'coordenador') {
        $area = $_SESSION['area_acesso'] ?? 'crisma';
        $where_clause = "WHERE u.tipo_usuario != 'admin' AND u.area_acesso = " . $conn->quote($area);
    }
    
    // Busca todos os usuários com suas permissões
    $temColunaMembro = ctq_usuarios_tem_coluna_membro($conn);
    $joinMembro = $temColunaMembro
        ? 'LEFT JOIN membros_membros m ON u.membro_id = m.id'
        : '';
    $camposMembro = $temColunaMembro
        ? "u.membro_id,
            m.nome_completo AS membro_nome_completo,
            m.cpf AS membro_cpf,
            m.sexo AS membro_sexo,
            m.celular_whatsapp AS membro_celular,
            m.telefone_fixo AS membro_telefone,"
        : "NULL AS membro_id,
            NULL AS membro_nome_completo,
            NULL AS membro_cpf,
            NULL AS membro_sexo,
            NULL AS membro_celular,
            NULL AS membro_telefone,";

    $sql = "
        SELECT 
            u.id,
            u.usuario,
            u.nome_completo,
            u.email,
            u.tipo_usuario,
            u.area_acesso,
            u.ativo,
            {$camposMembro}
            COALESCE(p.acesso_dashboard, 1) as acesso_dashboard,
            COALESCE(p.acesso_lista_presenca, 1) as acesso_lista_presenca,
            COALESCE(p.acesso_encontros, 1) as acesso_encontros,
            COALESCE(p.acesso_documentacao, 1) as acesso_documentacao,
            COALESCE(p.acesso_configuracoes, 0) as acesso_configuracoes,
            COALESCE(p.mostrar_importar_csv_documentacao, 0) as mostrar_importar_csv_documentacao,
            COALESCE(p.mostrar_importar_csv_presenca, 0) as mostrar_importar_csv_presenca,
            COALESCE(p.criar_crismando, 1) as criar_crismando,
            COALESCE(p.editar_crismando, 1) as editar_crismando,
            COALESCE(p.excluir_crismando, 0) as excluir_crismando,
            COALESCE(p.criar_encontro, 1) as criar_encontro,
            COALESCE(p.editar_encontro, 1) as editar_encontro,
            COALESCE(p.excluir_encontro, 0) as excluir_encontro,
            COALESCE(p.marcar_presenca, 1) as marcar_presenca,
            COALESCE(p.concluir_encontro, 1) as concluir_encontro
        FROM `ctq_usuarios` u
        {$joinMembro}
        LEFT JOIN `ctq_permissoes_usuarios` p ON u.id = p.usuario_id
        {$where_clause}
        ORDER BY u.nome_completo
    ";
    
    $stmt = $conn->query($sql);
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $usuarios
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar usuários: ' . $e->getMessage()
    ]);
}
?>


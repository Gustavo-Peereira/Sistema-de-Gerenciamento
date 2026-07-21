<?php
/**
 * Cria um novo usuário
 */

header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['usuario_tipo'], ['admin', 'coordenador'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';
require_once __DIR__ . '/../config/ctq_usuario_membro.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Dados inválidos');
    }
    
    $usuario = trim($input['usuario'] ?? '');
    $senha = $input['senha'] ?? '';
    $nome_completo = trim($input['nome_completo'] ?? '');
    $email = trim($input['email'] ?? '');
    $tipo_usuario = $input['tipo_usuario'] ?? 'gerente';
    $area_acesso = $tipo_usuario === 'admin' ? 'geral' : ($input['area_acesso'] ?? 'crisma');
    if (($_SESSION['usuario_tipo'] ?? '') !== 'admin') {
        $area_acesso = $_SESSION['area_acesso'] ?? 'crisma';
    }
    $ativo = isset($input['ativo']) ? (int)$input['ativo'] : 1;
    $membro_id = trim((string) ($input['membro_id'] ?? ''));
    
    // Validações
    if (empty($usuario) || empty($senha)) {
        throw new Exception('Usuário e senha são obrigatórios');
    }

    if (!ctq_usuarios_tem_coluna_membro($conn)) {
        throw new Exception('Estrutura do banco desatualizada: execute novamente o acesso ao módulo para criar membro_id em ctq_usuarios.');
    }
    if ($membro_id === '') {
        throw new Exception('Selecione um membro na lista de sugestões (cadastro Membros)');
    }
    [$verr, $membro] = ctq_validar_membro_para_usuario($conn, $membro_id);
    if (!empty($verr)) {
        throw new Exception(implode(' ', $verr));
    }
    $nome_completo = trim((string) ($membro['nome_completo'] ?? ''));
    
    if (!in_array($tipo_usuario, ['coordenador', 'catequista'])) {
        throw new Exception('Tipo de usuário inválido');
    }
    if (!in_array($area_acesso, ['crisma', 'catequese'], true)) {
        throw new Exception('Área de acesso inválida');
    }
    
    if (strlen($senha) < 6) {
        throw new Exception('A senha deve ter no mínimo 6 caracteres');
    }
    
    // Verifica se o usuário já existe
    $stmt = $conn->prepare("SELECT id FROM `ctq_usuarios` WHERE usuario = ?");
    $stmt->execute([$usuario]);
    if ($stmt->fetch()) {
        throw new Exception('Usuário já existe');
    }

    $stmt = $conn->prepare('SELECT id FROM `ctq_usuarios` WHERE membro_id = ?');
    $stmt->execute([$membro_id]);
    if ($stmt->fetch()) {
        throw new Exception('Este membro já está vinculado a outro usuário do módulo Catequistas');
    }
    
    // Hash da senha
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    
    // Insere o usuário
    $stmt = $conn->prepare("
        INSERT INTO `ctq_usuarios` (membro_id, usuario, senha, nome_completo, email, tipo_usuario, area_acesso, ativo) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$membro_id, $usuario, $senha_hash, $nome_completo, $email, $tipo_usuario, $area_acesso, $ativo]);
    
    $usuario_id = $conn->lastInsertId();
    
    // Cria permissões padrão
    $permissoes = $input['permissoes'] ?? [];
    criarPermissoesUsuario($conn, $usuario_id, $permissoes, $tipo_usuario);
    
    echo json_encode([
        'success' => true,
        'message' => 'Usuário criado com sucesso',
        'data' => ['usuario_id' => $usuario_id]
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no banco de dados: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function criarPermissoesUsuario($conn, $usuario_id, $permissoes, $tipo_usuario) {
    // Valores padrão baseados no tipo
    // Catequista não pode excluir crismando nem excluir encontro
    $excluir_crismando = ($tipo_usuario === 'catequista') ? 0 : 1;
    $excluir_encontro = ($tipo_usuario === 'catequista') ? 0 : 1;
    
    // Se não for admin, remove permissões de mostrar importação CSV (não podem ser alteradas)
    if ($_SESSION['usuario_tipo'] !== 'admin') {
        unset($permissoes['mostrar_importar_csv_documentacao']);
        unset($permissoes['mostrar_importar_csv_presenca']);
    }
    
    $defaults = [
        'acesso_dashboard' => 1,
        'acesso_lista_presenca' => 1,
        'acesso_encontros' => 1,
        'acesso_documentacao' => 1,
        'acesso_configuracoes' => 0, // Apenas admin tem acesso
        'mostrar_importar_csv_documentacao' => 0, // Por padrão, não mostra
        'mostrar_importar_csv_presenca' => 0, // Por padrão, não mostra
        'criar_crismando' => 1,
        'editar_crismando' => 1,
        'excluir_crismando' => $excluir_crismando,
        'criar_encontro' => 1,
        'editar_encontro' => 1,
        'excluir_encontro' => $excluir_encontro,
        'marcar_presenca' => 1,
        'concluir_encontro' => 1
    ];
    
    // Mescla com permissões fornecidas
    $permissoes_finais = array_merge($defaults, $permissoes);
    
    // Insere ou atualiza permissões
    $sql = "INSERT INTO `ctq_permissoes_usuarios` (
        usuario_id, acesso_dashboard, acesso_lista_presenca, acesso_encontros,
        acesso_documentacao, acesso_configuracoes, mostrar_importar_csv_documentacao,
        mostrar_importar_csv_presenca, criar_crismando, editar_crismando, excluir_crismando,
        criar_encontro, editar_encontro, excluir_encontro, marcar_presenca, concluir_encontro
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        acesso_dashboard = VALUES(acesso_dashboard),
        acesso_lista_presenca = VALUES(acesso_lista_presenca),
        acesso_encontros = VALUES(acesso_encontros),
        acesso_documentacao = VALUES(acesso_documentacao),
        acesso_configuracoes = VALUES(acesso_configuracoes),
        mostrar_importar_csv_documentacao = VALUES(mostrar_importar_csv_documentacao),
        mostrar_importar_csv_presenca = VALUES(mostrar_importar_csv_presenca),
        criar_crismando = VALUES(criar_crismando),
        editar_crismando = VALUES(editar_crismando),
        excluir_crismando = VALUES(excluir_crismando),
        criar_encontro = VALUES(criar_encontro),
        editar_encontro = VALUES(editar_encontro),
        excluir_encontro = VALUES(excluir_encontro),
        marcar_presenca = VALUES(marcar_presenca),
        concluir_encontro = VALUES(concluir_encontro)";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $usuario_id,
        $permissoes_finais['acesso_dashboard'],
        $permissoes_finais['acesso_lista_presenca'],
        $permissoes_finais['acesso_encontros'],
        $permissoes_finais['acesso_documentacao'],
        $permissoes_finais['acesso_configuracoes'],
        $permissoes_finais['mostrar_importar_csv_documentacao'],
        $permissoes_finais['mostrar_importar_csv_presenca'],
        $permissoes_finais['criar_crismando'],
        $permissoes_finais['editar_crismando'],
        $permissoes_finais['excluir_crismando'],
        $permissoes_finais['criar_encontro'],
        $permissoes_finais['editar_encontro'],
        $permissoes_finais['excluir_encontro'],
        $permissoes_finais['marcar_presenca'],
        $permissoes_finais['concluir_encontro']
    ]);
}
?>


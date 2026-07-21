<?php
/**
 * Atualiza um usuário existente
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
    
    $usuario_id = $input['usuario_id'] ?? null;
    $usuario = trim($input['usuario'] ?? '');
    $nome_completo_input = trim($input['nome_completo'] ?? '');
    $email = trim($input['email'] ?? '');
    $tipo_input = $input['tipo_usuario'] ?? 'catequista';
    $area_input = trim((string) ($input['area_acesso'] ?? ''));
    $ativo = isset($input['ativo']) ? (int)$input['ativo'] : 1;
    $senha = $input['senha'] ?? '';
    $membro_id_req = trim((string) ($input['membro_id'] ?? ''));

    if (!$usuario_id || !is_numeric($usuario_id)) {
        throw new Exception('ID do usuário inválido');
    }

    if (empty($usuario)) {
        throw new Exception('Nome de usuário é obrigatório');
    }

    // Verifica se o usuário existe (inclui tipo, área e membro atual)
    $stmt = $conn->prepare("SELECT id, usuario, tipo_usuario, area_acesso, membro_id, nome_completo, ativo FROM `ctq_usuarios` WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $usuario_atual = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$usuario_atual) {
        throw new Exception('Usuário não encontrado');
    }

    if (($_SESSION['usuario_tipo'] ?? '') === 'coordenador'
        && ($usuario_atual['tipo_usuario'] ?? '') === 'admin') {
        throw new Exception('Coordenadores não podem alterar usuários administradores');
    }

    $areasValidas = ['geral', 'crisma', 'catequese'];
    $tiposTodos = ['admin', 'gerente', 'coordenador', 'catequista'];
    $sessaoAdmin = ($_SESSION['usuario_tipo'] ?? '') === 'admin';

    if (!$sessaoAdmin) {
        if (!in_array($tipo_input, ['coordenador', 'catequista'], true)) {
            throw new Exception('Tipo de usuário inválido');
        }
        $tipo_efetivo = $tipo_input;
        $area_efetiva = (string) ($_SESSION['area_acesso'] ?? 'crisma');
        if (!in_array($area_efetiva, $areasValidas, true)) {
            $area_efetiva = 'crisma';
        }
    } else {
        if (!in_array($tipo_input, $tiposTodos, true)) {
            throw new Exception('Tipo de usuário inválido');
        }
        $tipo_efetivo = $tipo_input;
        if ($tipo_efetivo === 'admin') {
            $area_efetiva = 'geral';
        } else {
            if (!in_array($area_input, $areasValidas, true)) {
                throw new Exception('Área de acesso inválida');
            }
            $area_efetiva = $area_input;
        }
    }

    if (!ctq_usuarios_tem_coluna_membro($conn)) {
        throw new Exception('Estrutura do banco desatualizada: falta vínculo com Membros em ctq_usuarios.');
    }

    $semMembroObrigatorio = in_array($tipo_efetivo, ['admin', 'gerente'], true);
    $membro_id_final = null;
    $nome_completo = '';

    if (!$semMembroObrigatorio) {
        if ($membro_id_req === '') {
            throw new Exception('Selecione um membro na lista de sugestões (cadastro Membros)');
        }
        [$verr, $membro] = ctq_validar_membro_para_usuario($conn, $membro_id_req);
        if (!empty($verr)) {
            throw new Exception(implode(' ', $verr));
        }
        $membro_id_final = $membro_id_req;
        $nome_completo = trim((string) ($membro['nome_completo'] ?? ''));
    } else {
        if ($membro_id_req !== '') {
            [$verr, $membro] = ctq_validar_membro_para_usuario($conn, $membro_id_req);
            if (!empty($verr)) {
                throw new Exception(implode(' ', $verr));
            }
            $membro_id_final = $membro_id_req;
            $nome_completo = trim((string) ($membro['nome_completo'] ?? ''));
        } else {
            $midAtual = $usuario_atual['membro_id'] ?? null;
            $membro_id_final = ($midAtual !== null && $midAtual !== '') ? (string) $midAtual : null;
            $nome_completo = trim($nome_completo_input !== ''
                ? $nome_completo_input
                : (string) ($usuario_atual['nome_completo'] ?? ''));
        }
    }

    if ($nome_completo === '') {
        throw new Exception('Nome completo é obrigatório');
    }

    $eraAdministradorAtivo = (($usuario_atual['tipo_usuario'] ?? '') === 'admin')
        && ((int) ($usuario_atual['ativo'] ?? 1) === 1);
    $permaneceAdministradorAtivo = ($tipo_efetivo === 'admin') && ($ativo === 1);

    if ($eraAdministradorAtivo && !$permaneceAdministradorAtivo) {
        $stmt = $conn->prepare("
            SELECT COUNT(*) FROM `ctq_usuarios`
            WHERE tipo_usuario = 'admin' AND ativo = 1 AND id <> ?
        ");
        $stmt->execute([(int) $usuario_id]);
        $outrosAdmins = (int) $stmt->fetchColumn();
        if ($outrosAdmins < 1) {
            throw new Exception(
                'Não é possível concluir: é obrigatório existir pelo menos outro usuário Administrador ativo antes de rebaixar o tipo ou desativar este administrador.'
            );
        }
    }

    
    // Verifica se o novo nome de usuário já está sendo usado por outro usuário
    if ($usuario !== $usuario_atual['usuario']) {
        $stmt = $conn->prepare("SELECT id FROM `ctq_usuarios` WHERE usuario = ? AND id != ?");
        $stmt->execute([$usuario, $usuario_id]);
        if ($stmt->fetch()) {
            throw new Exception('Nome de usuário já está em uso');
        }
    }

    if ($membro_id_final !== null && $membro_id_final !== '') {
        $stmt = $conn->prepare('SELECT id FROM `ctq_usuarios` WHERE membro_id = ? AND id != ?');
        $stmt->execute([$membro_id_final, $usuario_id]);
        if ($stmt->fetch()) {
            throw new Exception('Este membro já está vinculado a outro usuário do módulo Catequistas');
        }
    }
    
    // Atualiza o usuário
    if (!empty($senha)) {
        if (strlen($senha) < 6) {
            throw new Exception('A senha deve ter no mínimo 6 caracteres');
        }
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("
            UPDATE `ctq_usuarios` 
            SET membro_id = ?, usuario = ?, nome_completo = ?, email = ?, tipo_usuario = ?, area_acesso = ?, ativo = ?, senha = ?
            WHERE id = ?
        ");
        $stmt->execute([$membro_id_final, $usuario, $nome_completo, $email, $tipo_efetivo, $area_efetiva, $ativo, $senha_hash, $usuario_id]);
    } else {
        $stmt = $conn->prepare("
            UPDATE `ctq_usuarios` 
            SET membro_id = ?, usuario = ?, nome_completo = ?, email = ?, tipo_usuario = ?, area_acesso = ?, ativo = ?
            WHERE id = ?
        ");
        $stmt->execute([$membro_id_final, $usuario, $nome_completo, $email, $tipo_efetivo, $area_efetiva, $ativo, $usuario_id]);
    }
    
    // Atualiza permissões
    $permissoes = $input['permissoes'] ?? [];
    atualizarPermissoesUsuario($conn, $usuario_id, $permissoes, $tipo_efetivo);
    
    echo json_encode([
        'success' => true,
        'message' => 'Usuário atualizado com sucesso'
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

function atualizarPermissoesUsuario($conn, $usuario_id, $permissoes, $tipo_usuario) {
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
    
    // Atualiza permissões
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


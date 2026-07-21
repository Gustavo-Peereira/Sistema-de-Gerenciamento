<?php
/**
 * API para criar usuário do Bazar (vinculado a membros_membros quando a migração estiver aplicada).
 * POST JSON: membro_id, email, senha, grupo_id, ativo, nome_funcao (opcional)
 */
require_once __DIR__ . '/../includes/conexao.php';
require_once __DIR__ . '/../includes/verifica_permissao.php';
require_once __DIR__ . '/../includes/bazar_usuario_membro.php';
require_once __DIR__ . '/../../membros/includes/auto_link_sao_pedro_store.php';

header('Content-Type: application/json; charset=utf-8');

$permissao = verificarPermissaoApi('gerenciar_usuarios');
if (!$permissao['tem_permissao']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'sucesso' => false, 'message' => 'Sem permissão', 'mensagem' => 'Sem permissão'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'sucesso' => false, 'message' => 'Método não permitido', 'mensagem' => 'Método não permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $dados = json_decode(file_get_contents('php://input'), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Dados JSON inválidos');
    }

    if (!bazar_usuarios_tem_coluna_membro($pdo)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'sucesso' => false,
            'message' => 'Execute a migração SQL: database/migracao_bazar_usuario_membro_id.sql',
            'mensagem' => 'Execute a migração SQL: database/migracao_bazar_usuario_membro_id.sql',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $membro_id = trim($dados['membro_id'] ?? '');
    $nome_funcao = trim($dados['nome_funcao'] ?? '');
    $email = trim($dados['email'] ?? '');
    $senha = $dados['senha'] ?? '';
    $grupo_id = $dados['grupo_id'] ?? null;
    $ativo = isset($dados['ativo']) ? (int) $dados['ativo'] : 1;

    $erros = [];
    if ($membro_id === '') {
        $erros[] = 'Selecione um membro na lista de sugestões';
    }
    if (empty($email)) {
        $erros[] = 'E-mail (login) é obrigatório';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'E-mail inválido';
    }
    if (empty($senha)) {
        $erros[] = 'Senha é obrigatória';
    } elseif (strlen($senha) < 6) {
        $erros[] = 'Senha deve ter no mínimo 6 caracteres';
    }
    if (empty($grupo_id)) {
        $erros[] = 'Grupo é obrigatório';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM bazar_grupos WHERE id = ?');
        $stmt->execute([$grupo_id]);
        if (!$stmt->fetch()) {
            $erros[] = 'Grupo selecionado não existe';
        }
    }

    $membro = null;
    if ($membro_id !== '') {
        [$verr, $membro] = bazar_validar_membro_para_usuario($pdo, $membro_id);
        $erros = array_merge($erros, $verr);
    }

    if (!empty($erros)) {
        $txt = implode('; ', $erros);
        echo json_encode(['success' => false, 'sucesso' => false, 'message' => $txt, 'mensagem' => $txt], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id FROM bazar_usuarios WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'sucesso' => false, 'message' => 'Este e-mail já está cadastrado', 'mensagem' => 'Este e-mail já está cadastrado'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id FROM bazar_usuarios WHERE membro_id = ?');
    $stmt->execute([$membro_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'sucesso' => false, 'message' => 'Este membro já possui usuário do Bazar', 'mensagem' => 'Este membro já possui usuário do Bazar'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $grupoLogado = verificaGrupoPermissao();
    if ($grupoLogado !== 'Administrador') {
        $stmt = $pdo->prepare('SELECT nome FROM bazar_grupos WHERE id = ?');
        $stmt->execute([$grupo_id]);
        $grupoSelecionado = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($grupoSelecionado && ($grupoSelecionado['nome'] ?? '') === 'Administrador') {
            echo json_encode(['success' => false, 'sucesso' => false, 'message' => 'Você não tem permissão para criar usuários administradores', 'mensagem' => 'Você não tem permissão para criar usuários administradores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $nomeExibicao = $membro['nome_completo'];
    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
    $nomeFuncaoSql = $nome_funcao !== '' ? $nome_funcao : null;

    $stmt = $pdo->prepare('
        INSERT INTO bazar_usuarios (membro_id, nome, nome_funcao, email, senha, grupo_id, ativo)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $membro_id,
        $nomeExibicao,
        $nomeFuncaoSql,
        $email,
        $senhaHash,
        $grupo_id,
        $ativo,
    ]);

    membros_sync_login_membro_pastoral_bazar($pdo, null, $membro_id);

    $usuarioId = $pdo->lastInsertId();

    try {
        $stmt = $pdo->prepare('
            INSERT INTO bazar_historico_transacoes_sistema
            (nome_usuario, grupo_usuario, tipo, tipo_transacao, id_pessoa)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $_SESSION['usuario_nome'] ?? 'Sistema',
            $_SESSION['usuario_grupo'] ?? 'Sistema',
            'Usuario',
            'Criação de usuário',
            $usuarioId,
        ]);
    } catch (PDOException $e) {
        error_log('usuarios_criar bazar histórico: ' . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'sucesso' => true,
        'message' => 'Usuário criado com sucesso.',
        'mensagem' => 'Usuário criado com sucesso.',
        'id' => $usuarioId,
        'usuario_id' => $usuarioId,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('Erro ao criar usuário bazar: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'sucesso' => false,
        'message' => 'Erro ao criar usuário.',
        'mensagem' => 'Erro ao criar usuário.',
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    $msg = str_contains($e->getMessage(), 'Duplicate') ? 'E-mail já cadastrado.' : $e->getMessage();
    http_response_code(400);
    echo json_encode(['success' => false, 'sucesso' => false, 'message' => $msg, 'mensagem' => $msg], JSON_UNESCAPED_UNICODE);
}

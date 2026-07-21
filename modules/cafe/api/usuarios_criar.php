<?php
/**
 * API para criar novo usuário (vinculado a membros_membros quando migração aplicada)
 * POST JSON: membro_id, email, senha, grupo_id, ativo, nome_funcao (opcional)
 */
require_once __DIR__ . '/../includes/conexao.php';
require_once __DIR__ . '/../includes/verifica_permissao.php';
require_once __DIR__ . '/../includes/cafe_usuario_membro.php';
require_once __DIR__ . '/../../membros/includes/auto_link_sao_pedro_store.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id']) || !temPermissao('gerenciar_usuarios')) {
    http_response_code(403);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não autorizado'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido. Use POST.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $input = file_get_contents('php://input');
    $dados = json_decode($input, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Dados JSON inválidos');
    }

    $membro_id = trim($dados['membro_id'] ?? '');
    $nome_funcao = trim($dados['nome_funcao'] ?? '');
    $email = trim($dados['email'] ?? '');
    $senha = $dados['senha'] ?? '';
    $grupo_id = $dados['grupo_id'] ?? null;
    $ativo = isset($dados['ativo']) ? (int)$dados['ativo'] : 1;

    $erros = [];

    if (!cafe_usuarios_tem_coluna_membro($pdo)) {
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Execute a migração SQL: modules/cafe/database/migracao_cafe_usuario_membro_id.sql'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($membro_id === '') {
        $erros[] = 'Selecione um membro na lista de sugestões';
    }

    if (empty($email)) {
        $erros[] = 'Email (login) é obrigatório';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Email inválido';
    }

    if (empty($senha)) {
        $erros[] = 'Senha é obrigatória';
    } elseif (strlen($senha) < 6) {
        $erros[] = 'Senha deve ter no mínimo 6 caracteres';
    }

    if (empty($grupo_id)) {
        $erros[] = 'Grupo é obrigatório';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM cafe_grupos WHERE id = ?');
        $stmt->execute([$grupo_id]);
        if (!$stmt->fetch()) {
            $erros[] = 'Grupo selecionado não existe';
        }
    }

    $membro = null;
    if ($membro_id !== '') {
        [$verr, $membro] = cafe_validar_membro_para_usuario($pdo, $membro_id);
        $erros = array_merge($erros, $verr);
    }

    if (!empty($erros)) {
        echo json_encode(['sucesso' => false, 'mensagem' => implode('; ', $erros)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id FROM cafe_usuarios WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Este email já está cadastrado'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id FROM cafe_usuarios WHERE membro_id = ?');
    $stmt->execute([$membro_id]);
    if ($stmt->fetch()) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Este membro já possui usuário do Café'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $grupoLogado = verificaGrupoPermissao();
    if ($grupoLogado !== 'Administrador') {
        $stmt = $pdo->prepare('SELECT nome FROM cafe_grupos WHERE id = ?');
        $stmt->execute([$grupo_id]);
        $grupoSelecionado = $stmt->fetch();
        if ($grupoSelecionado && $grupoSelecionado['nome'] === 'Administrador') {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Você não tem permissão para criar usuários administradores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $nomeExibicao = $membro['nome_completo'];
    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
    $nomeFuncaoSql = $nome_funcao !== '' ? $nome_funcao : null;

    $stmt = $pdo->prepare('
        INSERT INTO cafe_usuarios (membro_id, nome, nome_funcao, email, senha, grupo_id, ativo)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $membro_id,
        $nomeExibicao,
        $nomeFuncaoSql,
        $email,
        $senhaHash,
        $grupo_id,
        $ativo
    ]);

    membros_sync_login_membro_pastoral_cafe($pdo, null, $membro_id);

    $usuarioId = $pdo->lastInsertId();

    try {
        $stmt = $pdo->prepare('
            INSERT INTO cafe_historico_transacoes_sistema 
            (nome_usuario, grupo_usuario, tipo, tipo_transacao, id_pessoa)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $_SESSION['usuario_nome'] ?? 'Sistema',
            $_SESSION['usuario_grupo'] ?? 'Sistema',
            'Usuario',
            'Criação de usuário',
            $usuarioId
        ]);
    } catch (PDOException $e) {
        error_log('usuarios_criar histórico: ' . $e->getMessage());
    }

    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Usuário criado com sucesso',
        'usuario_id' => $usuarioId
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('Erro ao criar usuário: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Erro ao criar usuário. Tente novamente ou contate o suporte.'
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'mensagem' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

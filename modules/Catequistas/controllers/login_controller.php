<?php
/**
 * Controlador de Login
 */
require_once __DIR__ . '/../../../config/session_start_safe.php';
gerencial_session_start();
require_once '../config/database.php';
require_once '../config/database_helper.php';
require_once '../config/ctq_usuario_membro.php';
require_once __DIR__ . '/../../../config/unified_auth.php';
require_once __DIR__ . '/../../../config/unified_transition.php';

header('Content-Type: application/json');

// Verifica se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

// Recebe dados do formulário
$usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
$senha = isset($_POST['senha']) ? trim($_POST['senha']) : '';
$lembrar = isset($_POST['lembrar']) ? true : false;

// Validação básica
if (empty($usuario) || empty($senha)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, preencha todos os campos!']);
    exit();
}

try {
    // Conecta ao banco de dados
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);

    if (unified_is_enabled($conn)) {
        if (filter_var($usuario, FILTER_VALIDATE_EMAIL)) {
            $unified = unified_try_module_login($conn, $usuario, $senha, 'ctq');
        } else {
            $unified = unified_try_ctq_login_by_usuario($conn, $usuario, $senha);
        }

        if ($unified['handled']) {
            if ($unified['error'] === null) {
                if ($lembrar) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
                }
                echo json_encode([
                    'success' => true,
                    'message' => 'Login realizado com sucesso!',
                    'redirect' => 'pages/dashboard.php',
                ]);
                exit();
            }
            echo json_encode(['success' => false, 'message' => $unified['error']]);
            exit();
        }

        if (!$unified['fallback'] || !unified_native_fallback_allowed()) {
            echo json_encode(['success' => false, 'message' => 'Usuario ou senha invalidos!']);
            exit();
        }
    }

    // Prepara query para buscar usuário (fallback nativo)
    if (ctq_usuarios_tem_coluna_membro($conn)) {
        $query = "SELECT u.id, u.usuario, u.senha, u.tipo_usuario, u.nome_completo, u.ativo, u.area_acesso,
                         m.nome_completo AS membro_nome_completo
                  FROM `ctq_usuarios` u
                  LEFT JOIN membros_membros m ON u.membro_id = m.id
                  WHERE u.usuario = :usuario AND u.ativo = 1";
    } else {
        $query = "SELECT u.id, u.usuario, u.senha, u.tipo_usuario, u.nome_completo, u.ativo, u.area_acesso,
                         NULL AS membro_nome_completo
                  FROM `ctq_usuarios` u
                  WHERE u.usuario = :usuario AND u.ativo = 1";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':usuario', $usuario);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        // Verifica a senha (usando password_verify para senhas criptografadas)
        if (password_verify($senha, $row['senha'])) {
            // Login bem-sucedido
            $_SESSION['usuario_id'] = $row['id'];
            $nomeSessao = !empty(trim((string) ($row['membro_nome_completo'] ?? '')))
                ? trim((string) $row['membro_nome_completo'])
                : (string) ($row['nome_completo'] ?? '');
            $_SESSION['usuario_nome'] = $nomeSessao;
            $_SESSION['usuario_tipo'] = $row['tipo_usuario'];
            $_SESSION['usuario_login'] = $row['usuario'];
            $_SESSION['area_acesso'] = $row['area_acesso'] ?: 'crisma';
            
            // Se marcou lembrar-me, cria cookie (válido por 30 dias)
            if ($lembrar) {
                $token = bin2hex(random_bytes(32));
                setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
                
                // Salva token no banco (você pode criar uma tabela para isso posteriormente)
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Login realizado com sucesso!',
                'redirect' => 'pages/dashboard.php'
            ]);
        } else {
            // Senha incorreta
            echo json_encode([
                'success' => false,
                'message' => 'Usuário ou senha incorretos!'
            ]);
        }
    } else {
        // Usuário não encontrado
        echo json_encode([
            'success' => false,
            'message' => 'Usuário ou senha incorretos!'
        ]);
    }
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao processar login. Tente novamente.'
    ]);
    error_log("Erro no login: " . $e->getMessage());
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao processar login. Tente novamente.'
    ]);
    error_log("Erro no login: " . $e->getMessage());
}
?>


<?php
/**
 * Endpoint: Criar Pastoral
 * Método: POST
 * URL: /api/pastorais
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Cache.php';
require_once __DIR__ . '/../utils/Validation.php';
require_once __DIR__ . '/../utils/Permissions.php';
require_once __DIR__ . '/escalas_helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!Permissions::canCreatePastorais()) {
    Permissions::denyAccess('criar pastorais');
}

ob_start();

try {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        Response::error('Dados inválidos', 400);
    }

    error_log("pastorais_criar.php: Dados recebidos - " . json_encode($input));

    if (empty($input['nome']) || !isset($input['nome'])) {
        Response::error('Nome da pastoral é obrigatório', 400);
    }

    if (!isset($input['tipo']) || trim((string) $input['tipo']) === '') {
        Response::error('Tipo da pastoral é obrigatório', 400);
    }

    $tipo = trim((string) $input['tipo']);
    $tipoLen = function_exists('mb_strlen') ? mb_strlen($tipo, 'UTF-8') : strlen($tipo);
    if ($tipoLen > 20) {
        Response::error('Tipo deve ter no máximo 20 caracteres', 400);
    }

    if (isset($input['email_grupo']) && !empty($input['email_grupo'])) {
        $validation = new Validation();
        if (!$validation->isValidEmail($input['email_grupo'])) {
            Response::error('Email do grupo inválido. Por favor, informe um endereço de email válido.', 400);
        }
    }

    if (isset($input['whatsapp_grupo_link']) && !empty($input['whatsapp_grupo_link'])) {
        if (!filter_var($input['whatsapp_grupo_link'], FILTER_VALIDATE_URL)) {
            Response::error('Link do WhatsApp inválido. Por favor, informe uma URL válida (ex: https://chat.whatsapp.com/...).', 400);
        }
        if (strpos($input['whatsapp_grupo_link'], 'whatsapp.com') === false &&
            strpos($input['whatsapp_grupo_link'], 'wa.me') === false) {
            Response::error('Link do WhatsApp inválido. O link deve ser do WhatsApp (whatsapp.com ou wa.me).', 400);
        }
    }

    $db = new MembrosDatabase();
    $pastoral_id = uuid_v4();

    $campos = ['id', 'nome', 'tipo'];
    $valores = [$pastoral_id, trim($input['nome']), $tipo];

    $camposOpcionais = [
        'comunidade_ou_capelania',
        'finalidade_descricao',
        'whatsapp_grupo_link',
        'email_grupo',
        'dia_semana',
        'horario',
        'local_reuniao',
        'coordenador_id',
        'vice_coordenador_id',
        'ativo',
    ];

    foreach ($camposOpcionais as $campo) {
        if (isset($input[$campo])) {
            $campos[] = $campo;
            $valores[] = $input[$campo] === '' ? null : $input[$campo];
        }
    }

    if (!isset($input['ativo'])) {
        $campos[] = 'ativo';
        $valores[] = 1;
    }

    $placeholders = implode(',', array_fill(0, count($valores), '?'));
    $camposStr = implode(', ', $campos);

    $query = "INSERT INTO membros_pastorais ($camposStr) VALUES ($placeholders)";

    error_log("pastorais_criar.php: Query - " . $query);
    error_log("pastorais_criar.php: Valores - " . json_encode($valores));

    $stmt = $db->prepare($query);
    $success = $stmt->execute($valores);

    if (!$success) {
        error_log("pastorais_criar.php: Erro ao executar query");
        Response::error('Erro ao criar pastoral', 500);
    }

    $buscarQuery = "SELECT * FROM membros_pastorais WHERE id = ?";
    $buscarStmt = $db->prepare($buscarQuery);
    $buscarStmt->execute([$pastoral_id]);
    $pastoral = $buscarStmt->fetch(PDO::FETCH_ASSOC);

    if (!$pastoral) {
        Response::error('Erro ao recuperar pastoral criada', 500);
    }

    try {
        $cache = new Cache();
        $cacheFiles = glob($cache->getCacheDir() . '*pastorais*');
        foreach ($cacheFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        error_log("pastorais_criar.php: Cache de pastorais invalidado");
    } catch (Exception $cacheError) {
        error_log("pastorais_criar.php: Erro ao invalidar cache: " . $cacheError->getMessage());
    }

    if (!empty($pastoral['coordenador_id'])) {
        $coordQuery = "SELECT nome_completo, apelido FROM membros_membros WHERE id = ?";
        $coordStmt = $db->prepare($coordQuery);
        $coordStmt->execute([$pastoral['coordenador_id']]);
        $coordenador = $coordStmt->fetch(PDO::FETCH_ASSOC);
        if ($coordenador) {
            $pastoral['coordenador_nome'] = $coordenador['nome_completo'] ?: $coordenador['apelido'];
        }
    }

    if (!empty($pastoral['vice_coordenador_id'])) {
        $viceCoordQuery = "SELECT nome_completo, apelido FROM membros_membros WHERE id = ?";
        $viceCoordStmt = $db->prepare($viceCoordQuery);
        $viceCoordStmt->execute([$pastoral['vice_coordenador_id']]);
        $vice_coordenador = $viceCoordStmt->fetch(PDO::FETCH_ASSOC);
        if ($vice_coordenador) {
            $pastoral['vice_coordenador_nome'] = $vice_coordenador['nome_completo'] ?: $vice_coordenador['apelido'];
        }
    }

    ob_end_clean();
    Response::success($pastoral, 'Pastoral criada com sucesso');
} catch (PDOException $e) {
    ob_end_clean();
    error_log("Erro ao criar pastoral (PDO): " . $e->getMessage());
    Response::error('Erro ao conectar com banco de dados', 500);
} catch (Exception $e) {
    ob_end_clean();
    error_log("Erro ao criar pastoral: " . $e->getMessage());
    error_log("Erro ao criar pastoral trace: " . $e->getTraceAsString());
    Response::error('Erro interno do servidor: ' . $e->getMessage(), 500);
} catch (Throwable $e) {
    ob_end_clean();
    error_log("Erro fatal ao criar pastoral: " . $e->getMessage());
    Response::error('Erro interno do servidor', 500);
}

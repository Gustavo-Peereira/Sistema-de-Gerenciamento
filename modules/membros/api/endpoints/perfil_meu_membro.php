<?php
/**
 * Perfil do cadastro de membro vinculado ao login (coordenador / conta com membro_id)
 * GET /api/perfil/meu-membro
 * PUT /api/perfil/meu-membro
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Permissions.php';
require_once __DIR__ . '/../utils/Validation.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!Permissions::isAuthenticated()) {
    Response::error('Usuário não autenticado', 401);
}

$membroId = isset($_SESSION['module_membro_id']) ? trim((string) $_SESSION['module_membro_id']) : '';
$linked = ($membroId !== '' && preg_match('/^[a-f0-9\-]{36}$/i', $membroId));

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'PUT' && !$linked) {
    Response::error('Nenhum cadastro de membro vinculado a este login.', 403);
}

$campoEditaveis = [
    'nome_completo', 'apelido', 'email', 'celular_whatsapp', 'telefone_fixo',
    'rua', 'numero', 'bairro', 'cidade', 'uf', 'cep', 'observacoes_pastorais',
    'comunidade_ou_capelania',
];

if ($method === 'GET') {
    if (!$linked) {
        Response::success([
            'vinculado' => false,
            'mensagem' => 'Nenhum cadastro de membro vinculado a este login.',
        ]);
    }
    try {
        $db = new MembrosDatabase();
        $st = $db->prepare(
            'SELECT id, nome_completo, apelido, email, celular_whatsapp, telefone_fixo,
                    rua, numero, bairro, cidade, uf, cep, observacoes_pastorais, status, data_entrada, comunidade_ou_capelania
             FROM membros_membros WHERE id = ?'
        );
        $st->execute([$membroId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            Response::success(['vinculado' => false, 'mensagem' => 'Cadastro de membro não encontrado.']);
        }
        Response::success([
            'vinculado' => true,
            'membro' => $row,
        ]);
    } catch (Throwable $e) {
        error_log('perfil_meu_membro GET: ' . $e->getMessage());
        Response::error('Erro ao carregar cadastro.', 500);
    }
}

if ($method !== 'PUT') {
    Response::error('Método não permitido', 405);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    Response::error('JSON inválido', 400);
}

try {
    $db = new MembrosDatabase();
    $chk = $db->prepare('SELECT id FROM membros_membros WHERE id = ?');
    $chk->execute([$membroId]);
    if (!$chk->fetch()) {
        Response::error('Cadastro não encontrado', 404);
    }

    $validation = new Validation();
    $sets = [];
    $params = [];

    foreach ($campoEditaveis as $campo) {
        if (!array_key_exists($campo, $data)) {
            continue;
        }
        $val = $data[$campo];
        if ($val === null) {
            $sets[] = "$campo = NULL";
            continue;
        }
        if (is_string($val)) {
            $val = trim($val);
        }

        if ($campo === 'nome_completo' && $val === '') {
            Response::error('Nome completo não pode ficar vazio.', 400);
        }

        if ($campo === 'email' && $val !== '') {
            if (!$validation->isValidEmail($val)) {
                Response::error('E-mail inválido', 400);
            }
            $dup = $db->prepare('SELECT id FROM membros_membros WHERE email = ? AND id != ?');
            $dup->execute([$val, $membroId]);
            if ($dup->fetch()) {
                Response::error('E-mail já usado por outro cadastro.', 409);
            }
        }

        if ($campo === 'uf' && $val !== '' && strlen($val) > 2) {
            Response::error('UF inválida', 400);
        }

        $sets[] = "$campo = ?";
        $params[] = $val === '' ? null : $val;
    }

    if ($sets === []) {
        Response::error('Nenhum campo reconhecido para atualizar.', 400);
    }

    $params[] = $membroId;
    $sql = 'UPDATE membros_membros SET ' . implode(', ', $sets) . ' WHERE id = ?';
    $db->prepare($sql)->execute($params);

    Response::success(['updated' => true]);
} catch (Throwable $e) {
    error_log('perfil_meu_membro PUT: ' . $e->getMessage());
    Response::error('Erro ao atualizar cadastro.', 500);
}

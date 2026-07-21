<?php
/**
 * Controlador para Salvar Crismando
 */
session_start();

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit();
}

header('Content-Type: application/json');

// Verifica se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

// Recebe dados (JSON ou FormData)
$data = [];
if ($_SERVER['CONTENT_TYPE'] === 'application/json') {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
} else {
    $data = $_POST;
}

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    exit();
}

// Validação básica
if (empty($data['nome_completo'])) {
    echo json_encode(['success' => false, 'message' => 'Nome completo é obrigatório']);
    exit();
}

require_once '../config/database.php';
require_once '../config/configuracoes_helper.php';
require_once '../config/database_helper.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);
    $contexto = normalizarContexto($data['contexto'] ?? getAreaUsuarioLogado());
    if (!usuarioPodeAcessarContexto($contexto)) {
        throw new Exception('Sem permissão para acessar este contexto');
    }
    $tabela_alunos = getTabelaAlunos($contexto);

    // Verifica se é criação ou edição
    $is_edit = !empty($data['id']);
    $permissao_necessaria = $is_edit ? 'editar_crismando' : 'criar_crismando';

    // Verifica permissão
    if (!temPermissao($conn, $_SESSION['usuario_id'], $permissao_necessaria, true)) {
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para ' . ($is_edit ? 'editar' : 'criar') . ' crismandos']);
        exit();
    }

    $turma_resolver = isset($data['turma']) ? trim((string)$data['turma']) : '';
    $turma_row_id = null;
    $turma_label_norm = null;
    if ($turma_resolver !== '') {
        $metaTurma = ctqResolverTurmaFrontend($conn, $contexto, $turma_resolver);
        $turma_row_id = (int)$metaTurma['id'];
        $turma_label_norm = normalizeTurma($metaTurma['turma_label'] ?? '');
    } elseif ($is_edit && !empty($data['id'])) {
        $stTu = $conn->prepare(
            "SELECT turma_id, turma FROM `{$tabela_alunos}` WHERE id = ? AND ativo = 1 LIMIT 1"
        );
        $stTu->execute([(int)$data['id']]);
        $rowTu = $stTu->fetch(PDO::FETCH_ASSOC);
        if ($rowTu && isset($rowTu['turma_id'])) {
            $turma_row_id = (int)$rowTu['turma_id'];
            $turma_label_norm = normalizeTurma($rowTu['turma'] ?? '');
        }
    }
    if (!$is_edit && !$turma_row_id) {
        throw new Exception('Turma não informada');
    }

    // Trata idade: usa a informada, senão calcula pela data de nascimento
    $idade = null;
    
    // Se idade foi informada diretamente, usa ela
    if (isset($data['idade']) && $data['idade'] !== '') {
        $idade = intval($data['idade']);
    }
    // Se não foi informada mas tem data de nascimento, calcula
    elseif (!empty($data['data_nascimento'])) {
        $nascimento = new DateTime($data['data_nascimento']);
        $hoje = new DateTime();
        $idade = $hoje->diff($nascimento)->y;
    }
    // Se não tem nem idade nem data, e é uma edição, mantém a idade atual
    elseif (!empty($data['id'])) {
        $stmt_idade = $conn->prepare("SELECT idade FROM `{$tabela_alunos}` WHERE id = ?");
        $stmt_idade->execute([intval($data['id'])]);
        $idade_atual = $stmt_idade->fetchColumn();
        if ($idade_atual !== false) {
            $idade = $idade_atual;
        }
    }
    
    // Função auxiliar para converter taxa_paga para texto
    function converterTaxaPaga($valor) {
        if (empty($valor) || $valor === 'Pendente' || $valor === 'pendente') {
            return 'Pendente';
        }
        // Converte 1/0 ou Sim/Não para texto
        if ($valor === '1' || $valor === 1 || strtolower($valor) === 'sim' || strtolower($valor) === 'true') {
            return 'Sim';
        }
        if ($valor === '0' || $valor === 0 || strtolower($valor) === 'não' || strtolower($valor) === 'nao' || strtolower($valor) === 'false') {
            return 'Não';
        }
        // ⭐ Se já é texto livre, retorna como está (ex: "ISENTO - PADRE", "Encontrar", etc.)
        return $valor;
    }
    
    // Prepara dados para inserção/atualização
    $campos = [
        'nome_completo' => $data['nome_completo'],
        'tem_foto' => isset($data['tem_foto']) ? intval($data['tem_foto']) : 0,
        'data_nascimento' => !empty($data['data_nascimento']) ? $data['data_nascimento'] : null,
        'idade' => $idade,
        'telefone_crismando' => !empty($data['telefone_crismando']) ? $data['telefone_crismando'] : null,
        'telefone_responsavel' => !empty($data['telefone_responsavel']) ? $data['telefone_responsavel'] : null,
        'turma' => $turma_label_norm ?? (!empty($data['turma']) ? normalizeTurma($data['turma']) : null),
        'whatsapp_crismando' => isset($data['whatsapp_crismando']) ? intval($data['whatsapp_crismando']) : 0,
        'whatsapp_responsavel' => isset($data['whatsapp_responsavel']) ? intval($data['whatsapp_responsavel']) : 0,
        'nome_pai' => !empty($data['nome_pai']) ? $data['nome_pai'] : null,
        'nome_mae' => !empty($data['nome_mae']) ? $data['nome_mae'] : null,
        'padrinho_madrinha' => !empty($data['padrinho_madrinha']) ? $data['padrinho_madrinha'] : null,
        'rg_padrinho_madrinha' => !empty($data['rg_padrinho_madrinha']) ? $data['rg_padrinho_madrinha'] : null,
        'comp_residencia_padrinho_madrinha' => !empty($data['comp_residencia_padrinho_madrinha']) ? $data['comp_residencia_padrinho_madrinha'] : null,
        'cert_crisma_padrinho_madrinha' => !empty($data['cert_crisma_padrinho_madrinha']) ? $data['cert_crisma_padrinho_madrinha'] : null,
        'rg_crismando' => !empty($data['rg_crismando']) ? $data['rg_crismando'] : null,
        'rg_pais' => !empty($data['rg_pais']) ? $data['rg_pais'] : null,
        'comp_endereco' => !empty($data['comp_endereco']) ? $data['comp_endereco'] : null,
        'cert_batismo' => !empty($data['cert_batismo']) ? $data['cert_batismo'] : null,
        'cert_primeira_comunhao' => !empty($data['cert_primeira_comunhao']) ? $data['cert_primeira_comunhao'] : null,
        'taxa_paga' => converterTaxaPaga($data['taxa_paga'] ?? null),  // ⭐ APENAS ESTE É TEXTO
        'valor_taxa' => !empty($data['valor_taxa']) ? floatval($data['valor_taxa']) : null,
        'observacoes' => !empty($data['observacoes']) ? $data['observacoes'] : null
    ];
    if ($turma_row_id && colunaExiste($conn, $tabela_alunos, 'turma_id')) {
        $campos['turma_id'] = $turma_row_id;
    }
    $campos = array_filter(
        $campos,
        function($campo) use ($conn, $tabela_alunos) {
            return colunaExiste($conn, $tabela_alunos, $campo);
        },
        ARRAY_FILTER_USE_KEY
    );
    
    if (!empty($data['id'])) {
        // Atualização
        $id = intval($data['id']);
        
        $campos_sql = [];
        $valores = [];
        
        foreach ($campos as $campo => $valor) {
            $campos_sql[] = "$campo = :$campo";
            $valores[":$campo"] = $valor;
        }
        
        $query = "UPDATE `{$tabela_alunos}` SET " . implode(', ', $campos_sql) . ", data_atualizacao = NOW() WHERE id = :id";
        $valores[':id'] = $id;
        
        $stmt = $conn->prepare($query);
        $result = $stmt->execute($valores);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => ($contexto === 'catequese' ? 'Catequisando' : 'Crismando') . ' atualizado com sucesso!',
                'id' => $id
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Erro ao atualizar crismando'
            ]);
        }
        
    } else {
        // Inserção
        $campos_sql = array_keys($campos);
        $placeholders = array_map(function($campo) { return ":$campo"; }, $campos_sql);
        
        $query = "INSERT INTO `{$tabela_alunos}` (" . implode(', ', $campos_sql) . ", data_cadastro, data_atualizacao) 
                  VALUES (" . implode(', ', $placeholders) . ", NOW(), NOW())";
        
        $stmt = $conn->prepare($query);
        $result = $stmt->execute($campos);
        
        if ($result) {
            $novo_id = $conn->lastInsertId();
            echo json_encode([
                'success' => true,
                'message' => ($contexto === 'catequese' ? 'Catequisando' : 'Crismando') . ' cadastrado com sucesso!',
                'id' => $novo_id
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Erro ao cadastrar crismando'
            ]);
        }
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao salvar crismando. Tente novamente.'
    ]);
    
    error_log("Erro ao salvar crismando: " . $e->getMessage());
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);

    error_log('Erro ao salvar crismando: ' . $e->getMessage());
}
?>

<?php
/**
 * Importar CSV para Crismandos - Página de Documentação
 * Processa arquivo CSV enviado via formulário com mapeamento dinâmico de headers
 */

header('Content-Type: application/json');
session_start();

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado']);
    exit();
}

// Verifica se é POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

// Conecta ao banco de dados
require_once '../config/database.php';
require_once '../config/configuracoes_helper.php';
require_once '../config/database_helper.php';

$database = new Database();
$conn = $database->getConnection();
ensureSistemaDinamico($conn);
$contexto = normalizarContexto($_POST['contexto'] ?? getAreaUsuarioLogado());
if (!usuarioPodeAcessarContexto($contexto)) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão para acessar este contexto']);
    exit();
}
$tabela_alunos = getTabelaAlunos($contexto);

// Verifica permissão de importar CSV de documentação
if (!temPermissao($conn, $_SESSION['usuario_id'], 'importar_csv_documentacao', true)) {
    echo json_encode(['success' => false, 'message' => 'Você não tem permissão para importar CSV de documentação']);
    exit();
}

try {
    // Validações
    $arquivo = $_FILES['arquivo_csv'] ?? null;
    $turma_selecionada = $_POST['turma'] ?? '';
    
    if (!$arquivo || $arquivo['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Arquivo CSV não fornecido ou com erro');
    }
    
    if (trim($turma_selecionada) === '') {
        throw new Exception('Turma inválida. Selecione uma turma.');
    }

    try {
        $metaTurma = ctqResolverTurmaFrontend($conn, $contexto, $turma_selecionada);
    } catch (Exception $e) {
        throw new Exception('Turma inválida: ' . $turma_selecionada);
    }
    $turmaRowId = (int)$metaTurma['id'];
    $turmaLabel = normalizeTurma($metaTurma['turma_label'] ?? $turma_selecionada);
    
    // Lê o arquivo CSV
    $csv_content = file_get_contents($arquivo['tmp_name']);
    
    // Detecta encoding e converte para UTF-8 se necessário
    $encoding = mb_detect_encoding($csv_content, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);
    if ($encoding !== 'UTF-8') {
        $csv_content = mb_convert_encoding($csv_content, 'UTF-8', $encoding);
    }
    
    $lines = explode("\n", $csv_content);
    
    if (count($lines) < 2) {
        throw new Exception('Arquivo CSV deve ter pelo menos 2 linhas (cabeçalho + dados)');
    }
    
    // Processa cabeçalho
    $header_line = trim($lines[0]);
    // Remove BOM se existir
    $header_line = str_replace("\xEF\xBB\xBF", '', $header_line);
    
    // Lê headers usando ponto e vírgula como separador
    $headers = str_getcsv($header_line, ';');
    
    // Limpa headers (remove espaços extras)
    $headers = array_map('trim', $headers);
    
    // Mapeia headers do CSV para campos do banco de dados
    // Os headers do CSV devem corresponder exatamente aos nomes das colunas do banco
    $mapeamento_campos = [
        'nome_completo' => 'nome_completo',
        'nome_crismando' => 'nome_completo', // Alias comum
        'tem_foto' => 'tem_foto',
        'data_nascimento' => 'data_nascimento',
        'idade' => 'idade',
        'turma' => 'turma',
        'telefone_crismando' => 'telefone_crismando',
        'tel_crismando' => 'telefone_crismando', // Alias comum
        'whatsapp_crismando' => 'whatsapp_crismando',
        'crismando_add_wpp' => 'whatsapp_crismando', // Alias comum
        'telefone_responsavel' => 'telefone_responsavel',
        'tel_responsavel' => 'telefone_responsavel', // Alias comum
        'whatsapp_responsavel' => 'whatsapp_responsavel',
        'responsavel_add_wpp' => 'whatsapp_responsavel', // Alias comum
        'nome_pai' => 'nome_pai',
        'nome_mae' => 'nome_mae',
        'rg_crismando' => 'rg_crismando',
        'rg_pais' => 'rg_pais',
        'comp_endereco' => 'comp_endereco',
        'comp_endereco_crismando' => 'comp_endereco', // Alias comum
        'cert_batismo' => 'cert_batismo',
        'cert_batismo_crismando' => 'cert_batismo', // Alias comum
        'cert_primeira_comunhao' => 'cert_primeira_comunhao',
        'cert_1_comunhao' => 'cert_primeira_comunhao', // Alias comum
        'cert_1_comunhao_crismando' => 'cert_primeira_comunhao', // Alias comum
        'taxa_paga' => 'taxa_paga',
        'taxa' => 'taxa_paga', // Alias comum
        'valor_taxa' => 'valor_taxa',
        'valor' => 'valor_taxa', // Alias comum
        'padrinho_madrinha' => 'padrinho_madrinha',
        'rg_padrinho_madrinha' => 'rg_padrinho_madrinha',
        'comp_residencia_padrinho_madrinha' => 'comp_residencia_padrinho_madrinha',
        'comp_endereco_padrinho_madrinha' => 'comp_residencia_padrinho_madrinha', // Alias comum
        'cert_crisma_padrinho_madrinha' => 'cert_crisma_padrinho_madrinha',
        'observacoes' => 'observacoes'
    ];
    
    // Cria mapeamento posicional (índice do header => campo do banco)
    $mapeamento_posicional = [];
    foreach ($headers as $idx => $header) {
        $header_limpo = trim(strtolower($header));
        // Tenta encontrar o campo correspondente
        if (isset($mapeamento_campos[$header_limpo])) {
            $mapeamento_posicional[$idx] = $mapeamento_campos[$header_limpo];
        } elseif (isset($mapeamento_campos[$header])) {
            $mapeamento_posicional[$idx] = $mapeamento_campos[$header];
        }
    }
    
    // Contadores e logs detalhados
    $criados = 0;
    $atualizados = 0;
    $erros = 0;
    $detalhes_erros = [];
    $lista_criados = [];
    $lista_atualizados = [];
    $lista_sem_alteracao = [];

    $tTu = ctq_t('turmas_encontros');
    $stmtExist = $conn->prepare("
        SELECT c.*
        FROM `{$tabela_alunos}` c
        INNER JOIN `{$tTu}` tu ON tu.id = c.turma_id
        WHERE c.ativo = 1 AND tu.contexto = ? AND c.turma_id = ?
    ");
    $stmtExist->execute([$contexto, $turmaRowId]);
    $mapExistNome = [];
    foreach ($stmtExist->fetchAll(PDO::FETCH_ASSOC) as $rowExist) {
        $nomeKey = mb_strtolower(trim((string)$rowExist['nome_completo']));
        $mapExistNome[$nomeKey] = $rowExist;
    }

    $conn->beginTransaction();

    // Processa cada linha do CSV (pula o cabeçalho)
    for ($i = 1; $i < count($lines); $i++) {
        $line = trim($lines[$i]);
        
        // Pula linhas vazias
        if (empty($line)) {
            continue;
        }
        
        // Lê dados da linha usando ponto e vírgula
        $data = str_getcsv($line, ';');
        
        // Mapeia os dados da linha para campos do banco
        $dados_crismando = [];
        foreach ($data as $idx => $valor) {
            if (isset($mapeamento_posicional[$idx])) {
                $campo = $mapeamento_posicional[$idx];
                // Remove aspas e espaços extras
                $valor_limpo = trim($valor, '"\' ');
                $dados_crismando[$campo] = $valor_limpo;
            }
        }
        
        // Valida se tem nome (obrigatório)
        if (empty($dados_crismando['nome_completo'])) {
            $erros++;
            $detalhes_erros[] = "Linha " . ($i + 1) . ": Nome do crismando é obrigatório";
            continue;
        }
        
        $nome_completo = $dados_crismando['nome_completo'];
        
        try {
            $nomeKey = mb_strtolower($nome_completo);
            $dados_atuais = $mapExistNome[$nomeKey] ?? null;
            $crismando_existe = $dados_atuais ? ['id' => (int)$dados_atuais['id']] : null;

            // Prepara os dados para inserção/atualização
            $campos_db = [];
            
            // Adiciona nome_completo primeiro (obrigatório)
            $campos_db['nome_completo'] = $nome_completo;
            
            // Lista completa de todos os campos que podem ser importados
            $todos_campos = [
                'tem_foto', 'data_nascimento', 'idade', 'turma',
                'telefone_crismando', 'whatsapp_crismando',
                'telefone_responsavel', 'whatsapp_responsavel',
                'nome_pai', 'nome_mae',
                'rg_crismando', 'rg_pais', 'comp_endereco',
                'cert_batismo', 'cert_primeira_comunhao',
                'taxa_paga', 'valor_taxa',
                'padrinho_madrinha', 'rg_padrinho_madrinha',
                'comp_residencia_padrinho_madrinha', 'cert_crisma_padrinho_madrinha',
                'observacoes'
            ];
            
            // Processa TODOS os campos, mesmo que não venham no CSV (serão NULL)
            foreach ($todos_campos as $campo) {
                $valor = isset($dados_crismando[$campo]) ? $dados_crismando[$campo] : null;
                
                // Converte vazio para NULL
                if ($valor === '' || $valor === null) {
                    $campos_db[$campo] = null;
                } else {
                    // Converte campos específicos
                    if ($campo === 'data_nascimento') {
                        // Converte data para formato MySQL (YYYY-MM-DD)
                        $data_formatada = converterData($valor);
                        $campos_db[$campo] = $data_formatada;
                    } elseif ($campo === 'idade') {
                        // Converte idade para inteiro
                        $campos_db[$campo] = !empty($valor) ? intval($valor) : null;
                    } elseif ($campo === 'valor_taxa') {
                        // Converte valor monetário
                        $campos_db[$campo] = !empty($valor) ? floatval(str_replace(',', '.', $valor)) : null;
                    } elseif (in_array($campo, ['tem_foto', 'whatsapp_crismando', 'whatsapp_responsavel'])) {
                        // Converte campos booleanos
                        $campos_db[$campo] = converterParaBoolean($valor);
                    } else {
                        // Salva como texto
                        $campos_db[$campo] = $valor;
                    }
                }
            }
            
            // GARANTE que a turma seja sempre a selecionada (SOBRESCREVE)
            $campos_db['turma_id'] = $turmaRowId;
            $campos_db['turma'] = $turmaLabel;
            
            // Garante que campos obrigatórios tenham valores padrão apenas para novos registros
            if (!$crismando_existe) {
                $campos_db['ativo'] = 1;
            }
            
            if ($crismando_existe) {
                // ATUALIZA crismando existente - SOBRESCREVE TODOS OS DADOS
                // Usa a mesma lista de campos processados acima para garantir que TODOS sejam atualizados
                $campos_update = [];
                $valores_update = [];
                $houve_alteracao = false;
                
                // Atualiza TODOS os campos processados, garantindo sobrescrita completa
                foreach ($campos_db as $campo => $valor) {
                    // Não atualiza nome_completo (usado como identificador) nem ativo
                    if ($campo !== 'nome_completo' && $campo !== 'ativo') {
                        // Compara valor atual com novo valor para detectar alterações
                        $valor_atual = $dados_atuais[$campo] ?? null;
                        $valor_novo = $valor;
                        
                        // Normaliza para comparação
                        if ($valor_atual === '' || $valor_atual === null) $valor_atual = null;
                        if ($valor_novo === '' || $valor_novo === null) $valor_novo = null;
                        
                        // Verifica se houve alteração
                        if ($valor_atual != $valor_novo) {
                            $houve_alteracao = true;
                        }
                        
                        $campos_update[] = "{$campo} = ?";
                        $valores_update[] = $valor; // Pode ser NULL se não veio no CSV
                    }
                }
                
                // Adiciona data_atualizacao e id para WHERE
                $campos_update[] = "data_atualizacao = NOW()";
                $valores_update[] = $crismando_existe['id'];
                
                $sql = "UPDATE `{$tabela_alunos}` SET " . implode(', ', $campos_update) . " WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->execute($valores_update);
                
                // Classifica como atualizado ou sem alteração
                if ($houve_alteracao) {
                    $atualizados++;
                    $lista_atualizados[] = [
                        'nome' => $nome_completo,
                        'id' => $crismando_existe['id']
                    ];
                    foreach ($campos_db as $campoUp => $valorUp) {
                        if ($campoUp !== 'nome_completo' && $campoUp !== 'ativo') {
                            $dados_atuais[$campoUp] = $valorUp;
                        }
                    }
                    $mapExistNome[$nomeKey] = $dados_atuais;
                } else {
                    $lista_sem_alteracao[] = [
                        'nome' => $nome_completo,
                        'id' => $crismando_existe['id']
                    ];
                }
            } else {
                // CRIA novo crismando - adiciona todos os campos processados
                // O nome_completo já foi adicionado acima
                // O campo ativo já foi definido acima para novos registros
                
                // Prepara campos e valores para inserção
                $campos_insert = array_keys($campos_db);
                $valores_insert = array_values($campos_db);
                $placeholders = array_fill(0, count($campos_insert), '?');
                
                // Adiciona campos de data
                $campos_insert[] = 'data_cadastro';
                $campos_insert[] = 'data_atualizacao';
                $placeholders[] = 'NOW()';
                $placeholders[] = 'NOW()';
                
                $sql = "INSERT INTO `{$tabela_alunos}` (" . implode(', ', $campos_insert) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $conn->prepare($sql);
                
                // Executa com os valores (sem incluir NOW() que já está no SQL)
                $stmt->execute($valores_insert);
                
                $novo_id = (int)$conn->lastInsertId();
                $criados++;
                $lista_criados[] = [
                    'nome' => $nome_completo,
                    'id' => $novo_id
                ];
                $rowNovo = $campos_db;
                $rowNovo['id'] = $novo_id;
                $rowNovo['nome_completo'] = $nome_completo;
                $rowNovo['ativo'] = 1;
                $mapExistNome[$nomeKey] = $rowNovo;
            }
            
        } catch (PDOException $e) {
            $erros++;
            $detalhes_erros[] = "Linha " . ($i + 1) . " ({$nome_completo}): " . $e->getMessage();
        }
    }

    $conn->commit();

    // Resposta
    $mensagem = "Importação concluída! ";
    $mensagem .= "✅ {$criados} crismando(s) criado(s), ";
    $mensagem .= "📝 {$atualizados} atualizado(s)";
    
    if ($erros > 0) {
        $mensagem .= ", ⚠️ {$erros} erro(s)";
    }
    
    echo json_encode([
        'success' => true,
        'message' => $mensagem,
        'criados' => $criados,
        'atualizados' => $atualizados,
        'erros' => $erros,
        'detalhes_erros' => $detalhes_erros
    ]);
    
} catch (Exception $e) {
    if (isset($conn) && $conn instanceof PDO && $conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao importar CSV: ' . $e->getMessage()
    ]);
}

/**
 * Converte data para formato MySQL (YYYY-MM-DD)
 */
function converterData($data) {
    if (empty($data)) return null;
    
    // Remove espaços extras
    $data = trim($data);
    
    // Tenta diferentes formatos
    $formatos = [
        'd/m/Y',      // DD/MM/YYYY (brasileiro)
        'm/d/Y',      // MM/DD/YYYY (americano)
        'Y-m-d',      // YYYY-MM-DD (MySQL)
        'd-m-Y',      // DD-MM-YYYY
        'Y/m/d'       // YYYY/MM/DD
    ];
    
    foreach ($formatos as $formato) {
        $data_obj = DateTime::createFromFormat($formato, $data);
        if ($data_obj) {
            return $data_obj->format('Y-m-d');
        }
    }
    
    // Se não conseguiu converter, retorna NULL
    return null;
}

/**
 * Converte valor para boolean (0 ou 1)
 */
function converterParaBoolean($valor) {
    if (empty($valor)) return 0;
    
    $valor = strtolower(trim($valor));
    
    // Valores que representam "sim"
    if (in_array($valor, ['1', 'sim', 'true', 's', 'yes', 'y', 'ok'])) {
        return 1;
    }
    
    return 0;
}
?>


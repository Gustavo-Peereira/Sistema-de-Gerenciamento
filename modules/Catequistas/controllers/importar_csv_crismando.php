<?php
/**
 * Importar CSV para Crismandos - Sistema de Catequistas
 * Processa arquivo CSV e cria/atualiza múltiplos crismandos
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
require_once '../config/database_helper.php';
$database = new Database();
$conn = $database->getConnection();

try {
    ensureSistemaDinamico($conn);
    $ctxImport = normalizarContexto($_POST['contexto'] ?? getAreaUsuarioLogado());
    if (!usuarioPodeAcessarContexto($ctxImport)) {
        throw new Exception('Sem permissão para este contexto');
    }
    // Validações
    $arquivo = $_FILES['arquivo_csv'] ?? null;
    $tipo_importacao = $_POST['tipo_importacao'] ?? 'domingo';  // Padrão: domingo
    
    if (!$arquivo || $arquivo['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Arquivo CSV não fornecido ou com erro');
    }
    
    // Valida tipo de importação
    if (!in_array($tipo_importacao, ['domingo', 'terca'])) {
        throw new Exception('Tipo de importação inválido');
    }
    
    // Lê o arquivo CSV
    $csv_content = file_get_contents($arquivo['tmp_name']);
    $lines = str_getcsv($csv_content, "\n");
    
    if (count($lines) < 2) {
        throw new Exception('Arquivo CSV deve ter pelo menos 2 linhas (cabeçalho + dados)');
    }
    
    // Processa cabeçalho
    $headers = str_getcsv($lines[0], ';');
    
    // Remove BOM se existir
    $headers[0] = str_replace("\xEF\xBB\xBF", '', $headers[0]);
    
    // ============================================
    // MAPEAMENTO SIMPLES E DIRETO
    // Headers EXATOS que virão do CSV (sem normalização)
    // ============================================
    
    if ($tipo_importacao === 'domingo') {
        // DOMINGO: 23 colunas
        $mapeamento = [
            'nome_completo' => 'nome_completo',
            'tem_foto' => 'tem_foto',
            'observacoes' => 'observacoes',
            'data_nascimento' => 'data_nascimento',
            'idade' => 'idade',
            'turma' => 'turma',
            'tel_crismando' => 'telefone_crismando',
            'crismando_add_wpp' => 'whatsapp_crismando',
            'tel_responsavel' => 'telefone_responsavel',
            'responsavel_add_wpp' => 'whatsapp_responsavel',
            'nome_pai' => 'nome_pai',
            'nome_mae' => 'nome_mae',
            'rg_crismando' => 'rg_crismando',
            'rg_pais' => 'rg_pais',
            'comp_endereco' => 'comp_endereco',
            'cert_batismo' => 'cert_batismo',
            'cert_1_comunhao' => 'cert_primeira_comunhao',
            'taxa' => 'taxa_paga',
            'valor' => 'valor_taxa',
            'padrinho_madrinha' => 'padrinho_madrinha',
            'rg_padrinho_madrinha' => 'rg_padrinho_madrinha',
            'comp_endereco_padrinho_madrinha' => 'comp_residencia_padrinho_madrinha',
            'cert_crisma_padrinho_madrinha' => 'cert_crisma_padrinho_madrinha'
        ];
    } else {
        // TERÇA: 21 colunas
        $mapeamento = [
            'nome_completo' => 'nome_completo',
            'observacoes' => 'observacoes',
            'data_nascimento' => 'data_nascimento',
            'idade' => 'idade',
            'turma' => 'turma',
            'tel_crismando' => 'telefone_crismando',
            'crismando_add_wpp' => 'whatsapp_crismando',
            'tel_responsavel' => 'telefone_responsavel',
            'nome_pai' => 'nome_pai',
            'nome_mae' => 'nome_mae',
            'rg_crismando' => 'rg_crismando',
            'rg_pais' => 'rg_pais',
            'comp_endereco_crismando' => 'comp_endereco',
            'cert_batismo_crismando' => 'cert_batismo',
            'cert_1_comunhao_crismando' => 'cert_primeira_comunhao',
            'taxa' => 'taxa_paga',
            'valor' => 'valor_taxa',
            'padrinho_madrinha' => 'padrinho_madrinha',
            'rg_padrinho_madrinha' => 'rg_padrinho_madrinha',
            'comp_endereco_padrinho_madrinha' => 'comp_residencia_padrinho_madrinha',
            'cert_crisma_padrinho_madrinha' => 'cert_crisma_padrinho_madrinha'
        ];
    }
    
    // Mapeia headers do CSV EXATAMENTE como vêm
    $mapeamento_posicional = [];
    foreach ($headers as $idx => $header) {
        $header_limpo = trim($header);
        if (isset($mapeamento[$header_limpo])) {
            $mapeamento_posicional[$idx] = $mapeamento[$header_limpo];
        }
    }
    
    // Contadores
    $criados = 0;
    $atualizados = 0;
    $erros = 0;
    $detalhes_erros = [];

    $tCand = ctq_t('catequizandos');
    $tTu = ctq_t('turmas_encontros');
    $cacheTurmaMeta = [];
    $turmasRows = ctqTurmaRowPorId($conn, $ctxImport);
    $mapTurmaFrontend = ctqTurmasMapFrontend($conn, $ctxImport);

    $resolveTurmaImport = function (string $turSlug) use ($conn, $ctxImport, &$cacheTurmaMeta, $mapTurmaFrontend, $turmasRows) {
        $key = mb_strtolower(trim($turSlug));
        if (isset($cacheTurmaMeta[$key])) {
            return $cacheTurmaMeta[$key];
        }
        if (isset($mapTurmaFrontend[$turSlug])) {
            $tid = (int)$mapTurmaFrontend[$turSlug]['turma_id'];
            if ($tid > 0 && isset($turmasRows[$tid])) {
                $cacheTurmaMeta[$key] = $turmasRows[$tid];
                return $cacheTurmaMeta[$key];
            }
        }
        $row = buscarTurmaDinamica($conn, $ctxImport, $turSlug);
        $cacheTurmaMeta[$key] = $row;
        return $row;
    };

    $stmtExist = $conn->prepare("
        SELECT c.id, c.nome_completo, c.turma_id
        FROM `{$tCand}` c
        INNER JOIN `{$tTu}` tu ON tu.id = c.turma_id
        WHERE c.ativo = 1 AND tu.contexto = ?
    ");
    $stmtExist->execute([$ctxImport]);
    $mapExistNome = [];
    foreach ($stmtExist->fetchAll(PDO::FETCH_ASSOC) as $rowExist) {
        $tidEx = (int)$rowExist['turma_id'];
        $nomeKey = mb_strtolower(trim((string)$rowExist['nome_completo']));
        $mapExistNome[$tidEx][$nomeKey] = (int)$rowExist['id'];
    }

    $conn->beginTransaction();

    // Processa cada linha do CSV (pula o cabeçalho)
    for ($i = 1; $i < count($lines); $i++) {
        $line = trim($lines[$i]);
        
        // Pula linhas vazias
        if (empty($line)) {
            continue;
        }
        
        $data = str_getcsv($line, ';');
        
        // Mapeia os dados da linha - SIMPLES E DIRETO
        $dados_crismando = [];
        foreach ($data as $idx => $valor) {
            if (isset($mapeamento_posicional[$idx])) {
                $campo = $mapeamento_posicional[$idx];
                // Remove aspas e espaços extras
                $valor_limpo = trim($valor, '"\' ');
                // Salva o valor como está (TEXTO)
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

        $turSlug = trim((string)($dados_crismando['turma'] ?? ''));
        if ($turSlug === '') {
            $erros++;
            $detalhes_erros[] = 'Linha ' . ($i + 1) . ': turma é obrigatória';
            continue;
        }

        try {
            $metaT = $resolveTurmaImport($turSlug);
        } catch (Exception $e) {
            $erros++;
            $detalhes_erros[] = 'Linha ' . ($i + 1) . ': turma inválida (' . $turSlug . ')';
            continue;
        }
        $turmaRowId = (int)$metaT['id'];

        try {
            $nomeKey = mb_strtolower($nome_completo);
            $crismandoId = $mapExistNome[$turmaRowId][$nomeKey] ?? null;
            
            // Prepara os dados - TUDO COMO TEXTO (exceto data)
            $campos_db = [];
            
            foreach ($dados_crismando as $campo => $valor) {
                // Converte vazio para NULL
                if ($valor === '' || $valor === null) {
                    $campos_db[$campo] = null;
                } else {
                    // EXCEÇÃO: Converte data_nascimento para formato MySQL (YYYY-MM-DD)
                    if ($campo === 'data_nascimento') {
                        try {
                            // Tenta converter qualquer formato de data para YYYY-MM-DD
                            $data_obj = DateTime::createFromFormat('n/j/Y', $valor); // M/D/YYYY (americano)
                            if (!$data_obj) {
                                $data_obj = DateTime::createFromFormat('d/m/Y', $valor); // DD/MM/YYYY (brasileiro)
                            }
                            if (!$data_obj) {
                                $data_obj = DateTime::createFromFormat('Y-m-d', $valor); // YYYY-MM-DD (já MySQL)
                            }
                            
                            if ($data_obj) {
                                $campos_db[$campo] = $data_obj->format('Y-m-d');
                            } else {
                                // Se não conseguiu converter, salva NULL
                                $campos_db[$campo] = null;
                            }
                        } catch (Exception $e) {
                            // Em caso de erro, salva NULL
                            $campos_db[$campo] = null;
                        }
                    } else {
                        // Salva como TEXTO (sem conversões)
                        $campos_db[$campo] = $valor;
                    }
                }
            }
            
            // Se for importação TERÇA, garante NULL para campos não incluídos
            if ($tipo_importacao === 'terca') {
                if (!isset($campos_db['tem_foto'])) {
                    $campos_db['tem_foto'] = null;
                }
                if (!isset($campos_db['whatsapp_responsavel'])) {
                    $campos_db['whatsapp_responsavel'] = null;
                }
            }

            $campos_db['turma_id'] = $turmaRowId;
            $campos_db['turma'] = normalizeTurma($metaT['turma_label'] ?? $turSlug);

            if ($crismandoId) {
                // ATUALIZA crismando existente
                $campos_update = [];
                $valores_update = [];
                
                foreach ($campos_db as $campo => $valor) {
                    if ($campo !== 'nome_completo') {
                        $campos_update[] = "{$campo} = ?";
                        $valores_update[] = $valor;
                    }
                }
                
                if (!empty($campos_update)) {
                    $campos_update[] = "data_atualizacao = NOW()";
                    $valores_update[] = $crismandoId;
                    
                    $sql = "UPDATE `{$tCand}` SET " . implode(', ', $campos_update) . " WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute($valores_update);
                    
                    $atualizados++;
                }
            } else {
                // CRIA novo crismando
                $campos_insert = array_keys($campos_db);
                $placeholders = array_fill(0, count($campos_insert), '?');
                
                $campos_insert[] = 'ativo';
                $campos_insert[] = 'data_cadastro';
                $campos_insert[] = 'data_atualizacao';
                
                $placeholders[] = '1';
                $placeholders[] = 'NOW()';
                $placeholders[] = 'NOW()';
                
                $sql = "INSERT INTO `{$tCand}` (" . implode(', ', $campos_insert) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $conn->prepare($sql);
                $stmt->execute(array_values($campos_db));
                $novoId = (int)$conn->lastInsertId();
                if ($novoId > 0) {
                    if (!isset($mapExistNome[$turmaRowId])) {
                        $mapExistNome[$turmaRowId] = [];
                    }
                    $mapExistNome[$turmaRowId][$nomeKey] = $novoId;
                }
                
                $criados++;
            }
            
        } catch (PDOException $e) {
            $erros++;
            $detalhes_erros[] = "Linha " . ($i + 1) . " ({$nome_completo}): " . $e->getMessage();
        }
    }

    $conn->commit();
    
        // Log da operação
        $stmt_log = $conn->prepare("
            INSERT INTO logs_sistema (usuario_id, acao, detalhes, data_acao) 
        VALUES (?, 'importar_csv_massa', ?, NOW())
        ");
        $stmt_log->execute([
            $_SESSION['usuario_id'],
        "Importação em massa: {$criados} criados, {$atualizados} atualizados, {$erros} erros"
    ]);
    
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
?>

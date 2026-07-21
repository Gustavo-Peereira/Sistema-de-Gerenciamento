<?php
/**
 * Gerador de CSV - Documentação dos Crismandos
 * Sistema de Catequistas
 */

// Inicia sessão
session_start();

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    die('Acesso negado. Faça login primeiro.');
}

// Conecta ao banco de dados
require_once 'config/database.php';
require_once 'config/database_helper.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);
    $contexto = normalizarContexto($_GET['contexto'] ?? getAreaUsuarioLogado());
    if (!usuarioPodeAcessarContexto($contexto)) {
        die('Acesso negado.');
    }
    $tabela_alunos = ctq_t('catequizandos');
    $tTuCsv = ctq_t('turmas_encontros');

    // Pega os filtros aplicados
    $filtro_nome = $_GET['buscar'] ?? '';
    $filtro_turma = $_GET['turma'] ?? '';
    $crismando_id = $_GET['crismando_id'] ?? '';

    // Cria condições WHERE baseadas nos filtros
    $where_conditions = ['c.ativo = 1'];
    $params = [];

    if ($contexto !== 'geral') {
        $where_conditions[] = 'tu.contexto = ?';
        $params[] = $contexto;
    }

    // Se foi especificado um crismando específico
    if ($crismando_id) {
        $where_conditions[] = 'c.id = ?';
        $params[] = $crismando_id;
    } else {
        // Aplica filtros normais apenas se não for crismando específico
        if ($filtro_nome) {
            $where_conditions[] = 'c.nome_completo LIKE ?';
            $params[] = "%{$filtro_nome}%";
        }

        if ($filtro_turma) {
            $where_conditions[] = 'c.turma = ?';
            $params[] = $filtro_turma;
        }
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Busca crismandos com filtros aplicados
    $stmt = $conn->prepare("
        SELECT
            c.nome_completo,
            c.tem_foto,
            c.data_nascimento,
            c.idade,
            c.turma,
            c.telefone_crismando,
            c.add_grupo_wpp_crismando,
            c.telefone_responsavel,
            c.add_grupo_wpp_responsavel,
            c.nome_pai,
            c.nome_mae,
            c.rg_crismando,
            c.rg_pais,
            c.comp_endereco,
            c.cert_batismo,
            c.cert_primeira_comunhao,
            c.taxa_paga,
            c.valor_taxa,
            c.padrinho_madrinha,
            c.rg_padrinho_madrinha,
            c.comp_residencia_padrinho_madrinha,
            c.cert_crisma_padrinho_madrinha,
            c.observacoes
        FROM `{$tabela_alunos}` c
        INNER JOIN `{$tTuCsv}` tu ON tu.id = c.turma_id
        WHERE {$where_clause}
        ORDER BY c.nome_completo ASC
    ");

    $stmt->execute($params);

    $crismandos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cria nome do arquivo baseado nos filtros
    $sufixo = '';
    if ($crismando_id) {
        $nome_crismando = isset($crismandos[0]['nome_completo']) ? $crismandos[0]['nome_completo'] : null;
        if ($nome_crismando) {
            $sufixo = '_' . substr(str_replace(' ', '_', (string)$nome_crismando), 0, 20);
        }
    } else {
        if ($filtro_nome) {
            $sufixo .= '_busca_' . substr(str_replace(' ', '_', $filtro_nome), 0, 10);
        }
        if ($filtro_turma) {
            $sufixo .= '_turma_' . str_replace(' ', '_', $filtro_turma);
        }
    }
    $filename = 'documentacao_crismandos' . $sufixo . '_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Abre output para escrita
    $output = fopen('php://output', 'w');
    
    // Adiciona BOM para UTF-8 (para Excel reconhecer acentos)
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers do CSV (ordem EXATA da planilha do usuário - 23 colunas)
    $headers = [
        'NOME DO CRISMANDO',
        'Foto',
        'DATA NASC',
        'Idade',
        'TURMA',
        'TEL CRISMANDO',
        'Add grupo wpp?',
        'TEL RESPONSAVEL',
        'Add grupo wpp?',
        'NOME DO PAI',
        'NOME DA MAE',
        'RG CRISMANDO',
        'RG DOS PAIS',
        'COMP ENDEREÇO',
        'CERT. BATISMO',
        'CERT 1A COMUNHAO',
        'TAXA',
        'VALOR',
        'PADRINHO / MADRINHA',
        'RG PADRINHO / MADRINHA',
        'COMP RESIDENCIA PADRINHO / MADRINHA',
        'CERTIDÃO CRISMA PADRINHO / MADRINHA',
        'OBSERVACOES'
    ];
    
    // Escreve headers
    fputcsv($output, $headers, ';');
    
    // Escreve dados
    foreach ($crismandos as $crismando) {
        // Usa idade do banco de dados
        $idade = $crismando['idade'] ?: '';
        
        // Converte valores booleanos para 1 ou 0
        $tem_foto = $crismando['tem_foto'] ? '1' : '0';
        $add_wpp_crismando = $crismando['add_grupo_wpp_crismando'] ? '1' : '0';
        $add_wpp_responsavel = $crismando['add_grupo_wpp_responsavel'] ? '1' : '0';
        $taxa_paga = $crismando['taxa_paga'] ? '1' : '0';
        
        // Formata data de nascimento
        $data_nascimento = '';
        if ($crismando['data_nascimento']) {
            $data_nascimento = date('d/m/Y', strtotime($crismando['data_nascimento']));
        }
        
        // Formata valor da taxa (sem R$, apenas número)
        $valor_taxa = '';
        if ($crismando['valor_taxa']) {
            $valor_taxa = number_format($crismando['valor_taxa'], 2, '.', '');
        }
        
        // Monta linha na ordem EXATA da planilha do usuário (23 colunas)
        $row = [
            $crismando['nome_completo'] ?? '',                      // NOME DO CRISMANDO
            $tem_foto,                                               // Foto
            $data_nascimento,                                        // DATA NASC
            $idade,                                                  // Idade
            $crismando['turma'] ?? '',                              // TURMA
            $crismando['telefone_crismando'] ?? '',                 // TEL CRISMANDO
            $add_wpp_crismando,                                      // Add grupo wpp?
            $crismando['telefone_responsavel'] ?? '',               // TEL RESPONSAVEL
            $add_wpp_responsavel,                                    // Add grupo wpp?
            $crismando['nome_pai'] ?? '',                           // NOME DO PAI
            $crismando['nome_mae'] ?? '',                           // NOME DA MAE
            $crismando['rg_crismando'] ?? '',                       // RG CRISMANDO
            $crismando['rg_pais'] ?? '',                            // RG DOS PAIS
            $crismando['comp_endereco'] ?? '',                      // COMP ENDEREÇO
            $crismando['cert_batismo'] ?? '',                       // CERT. BATISMO
            $crismando['cert_primeira_comunhao'] ?? '',             // CERT 1A COMUNHAO
            $taxa_paga,                                              // TAXA
            $valor_taxa,                                             // VALOR
            $crismando['padrinho_madrinha'] ?? '',                  // PADRINHO / MADRINHA
            $crismando['rg_padrinho_madrinha'] ?? '',               // RG PADRINHO / MADRINHA
            $crismando['comp_residencia_padrinho_madrinha'] ?? '',  // COMP RESIDENCIA PADRINHO / MADRINHA
            $crismando['cert_crisma_padrinho_madrinha'] ?? '',      // CERTIDÃO CRISMA PADRINHO / MADRINHA
            $crismando['observacoes'] ?? ''                         // OBSERVACOES
        ];
        
        fputcsv($output, $row, ';');
    }
    
    fclose($output);
    
} catch (Exception $e) {
    die('Erro ao gerar CSV: ' . $e->getMessage());
}
?>

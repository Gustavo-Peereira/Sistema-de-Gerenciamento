<?php
/**
 * Controller para importar presenças via CSV
 * Estrutura esperada: nome_completo;data1;data2;data3...
 * Valores: TRUE ou FALSE
 */

ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['usuario_id'])) {
    ob_clean();
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    ob_end_flush();
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    ob_end_flush();
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';
require_once __DIR__ . '/../config/configuracoes_helper.php';

try {
    $csv_content = $_POST['csv_content'] ?? '';
    $turma = $_POST['turma'] ?? '';
    
    if (empty($csv_content)) {
        throw new Exception('Conteúdo CSV vazio');
    }
    
    if (empty($turma)) {
        throw new Exception('Turma não especificada');
    }
    
    // Normaliza turma e resolve tabelas unificadas
    $turma_post = trim((string)$_POST['turma']);
    $contexto = normalizarContexto($_POST['contexto'] ?? getAreaUsuarioLogado());

    // Conecta ao banco
    $database = new Database();
    $conn = $database->getConnection();
    ensureSistemaDinamico($conn);
    if (!usuarioPodeAcessarContexto($contexto)) {
        throw new Exception('Sem permissão para este contexto');
    }
    $meta = ctqResolverTurmaFrontend($conn, $contexto, $turma_post);
    $turma_id = (int)$meta['id'];
    $tabela_encontros = ctq_t('encontros');
    $tabela_presencas = ctq_t('presencas');
    
    // Verifica permissão de importar CSV de presença
    if (!temPermissao($conn, $_SESSION['usuario_id'], 'importar_csv_presenca', true)) {
        ob_clean();
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Você não tem permissão para importar CSV de presença']);
        ob_end_flush();
        exit();
    }
    
    // Parse do CSV
    $linhas = explode("\n", $csv_content);
    $linhas = array_filter($linhas, function($linha) {
        return trim($linha) !== '';
    });
    
    if (count($linhas) < 2) {
        throw new Exception('CSV deve ter pelo menos o cabeçalho e uma linha de dados');
    }
    
    // Detecta delimitador (ponto e vírgula ou vírgula)
    $primeira_linha = $linhas[0];
    $delimitador = (strpos($primeira_linha, ';') !== false) ? ';' : ',';
    
    // Processa cabeçalho
    $cabecalho = str_getcsv(array_shift($linhas), $delimitador);
    $cabecalho = array_map('trim', $cabecalho);
    
    // Primeira coluna deve ser nome_completo
    if (strtolower($cabecalho[0]) !== 'nome_completo') {
        throw new Exception('Primeira coluna deve ser "nome_completo"');
    }
    
    // Extrai as datas do cabeçalho (colunas 1 em diante)
    $datas_csv = array_slice($cabecalho, 1);
    
    // Converte datas do formato dd/mm/yyyy para yyyy-mm-dd
    $datas_formatadas = [];
    foreach ($datas_csv as $data_str) {
        $data_str = trim($data_str);
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $data_str, $matches)) {
            $dia = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            $mes = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
            $ano = $matches[3];
            $datas_formatadas[] = "{$ano}-{$mes}-{$dia}";
        } else {
            throw new Exception("Formato de data inválido: {$data_str}. Use dd/mm/yyyy");
        }
    }
    
    // Busca encontros pelas datas (uma ida ao banco)
    $encontros_por_data = [];
    if ($datas_formatadas !== []) {
        $ph = ctqInPlaceholders(count($datas_formatadas));
        $stmt = $conn->prepare(
            "SELECT id AS encontro_id, data_encontro, concluido FROM `{$tabela_encontros}`
             WHERE turma_id = ? AND ativo = 1 AND data_encontro IN ({$ph})"
        );
        $stmt->execute(array_merge([$turma_id], $datas_formatadas));
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $encontro) {
            $encontros_por_data[$encontro['data_encontro']] = $encontro;
        }
    }

    $tAlunos = ctq_t('catequizandos');
    $stmt = $conn->prepare("SELECT id, nome_completo FROM `{$tAlunos}` WHERE turma_id = ? AND ativo = 1");
    $stmt->execute([$turma_id]);
    $crismandos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Cria mapa de crismandos por nome (normalizado)
    $crismandos_map = [];
    foreach ($crismandos as $c) {
        $nome_normalizado = mb_strtolower(trim($c['nome_completo']));
        $crismandos_map[$nome_normalizado] = $c['id'];
    }
    
    // Contadores
    $presencas_atualizadas = 0;
    $encontros_concluidos = 0;
    $crismandos_processados = 0;
    $erros = [];
    $encontros_para_concluir = [];

    $stmtUpsertPres = $conn->prepare("
        INSERT INTO `{$tabela_presencas}` (catequizando_id, encontro_id, presente)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE presente = VALUES(presente)
    ");

    $conn->beginTransaction();

    // Processa cada linha de dados
    foreach ($linhas as $num_linha => $linha) {
        $linha = trim($linha);
        if (empty($linha)) continue;
        
        $colunas = str_getcsv($linha, $delimitador);
        $colunas = array_map('trim', $colunas);
        
        if (count($colunas) < 2) continue;
        
        $nome_crismando = trim($colunas[0]);
        $nome_normalizado = mb_strtolower($nome_crismando);
        
        // Busca ID do crismando
        if (!isset($crismandos_map[$nome_normalizado])) {
            $erros[] = "Crismando não encontrado: {$nome_crismando}";
            continue;
        }
        
        $crismando_id = $crismandos_map[$nome_normalizado];
        $crismandos_processados++;
        
        // Processa presenças para cada data
        for ($i = 0; $i < count($datas_formatadas); $i++) {
            $data = $datas_formatadas[$i];
            $valor_presenca = isset($colunas[$i + 1]) ? strtoupper(trim($colunas[$i + 1])) : '';
            
            // Verifica se existe encontro para essa data
            if (!isset($encontros_por_data[$data])) {
                continue; // Ignora datas sem encontro
            }
            
            $encontro = $encontros_por_data[$data];
            $encontro_id = $encontro['encontro_id'];
            
            // Marca encontro para ser concluído
            if (!$encontro['concluido']) {
                $encontros_para_concluir[$encontro_id] = true;
            }
            
            $presente = ($valor_presenca === 'TRUE' || $valor_presenca === '1' || $valor_presenca === 'SIM' || $valor_presenca === 'S') ? 1 : 0;

            $stmtUpsertPres->execute([$crismando_id, $encontro_id, $presente]);
            $presencas_atualizadas++;
        }
    }

    // Conclui encontros que não estavam concluídos
    $idsTodo = array_map('intval', array_keys($encontros_para_concluir));
    if ($idsTodo !== []) {
        $ph = ctqInPlaceholders(count($idsTodo));
        $stmt = $conn->prepare(
            "UPDATE `{$tabela_encontros}` SET concluido = 1 WHERE turma_id = ? AND id IN ({$ph})"
        );
        $stmt->execute(array_merge([$turma_id], $idsTodo));
        $encontros_concluidos = count($idsTodo);
    }

    $conn->commit();
    
    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Importação concluída com sucesso',
        'presencas_atualizadas' => $presencas_atualizadas,
        'encontros_concluidos' => $encontros_concluidos,
        'crismandos_processados' => $crismandos_processados,
        'erros' => $erros
    ]);
    ob_end_flush();
    
} catch (Exception $e) {
    if (isset($conn) && $conn instanceof PDO && $conn->inTransaction()) {
        $conn->rollBack();
    }
    ob_clean();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    ob_end_flush();
} catch (PDOException $e) {
    if (isset($conn) && $conn instanceof PDO && $conn->inTransaction()) {
        $conn->rollBack();
    }
    ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no banco de dados: ' . $e->getMessage()
    ]);
    ob_end_flush();
}
?>


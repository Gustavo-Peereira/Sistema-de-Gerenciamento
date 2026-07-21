<?php
/**
 * Controlador para Gerar PDF da Lista de Presença
 * Gera um HTML formatado para impressão que pode ser salvo como PDF
 */

session_start();

// Verifica se está logado
if (!isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_helper.php';

// Recebe parâmetros
$encontro_id = isset($_GET['encontro_id']) ? intval($_GET['encontro_id']) : 0;
$turma = isset($_GET['turma']) ? trim($_GET['turma']) : '';

if (!$encontro_id || !$turma) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
    exit();
}

try {
    $database = new Database();
    $conn = $database->getConnection();

    if ($conn === null) {
        throw new Exception('Erro ao conectar com o banco de dados');
    }
    ensureSistemaDinamico($conn);
    $ctx = normalizarContexto($_GET['contexto'] ?? getAreaUsuarioLogado());
    if (!usuarioPodeAcessarContexto($ctx)) {
        throw new Exception('Sem permissão para este contexto');
    }

    $meta = ctqResolverTurmaFrontend($conn, $ctx, $turma);
    $turma_id = (int)$meta['id'];
    $turma_normalizada = normalizeTurma($meta['turma_label'] ?? $turma);
    $tabela_encontros = ctq_t('encontros');

    $stmt = $conn->prepare(
        "SELECT id, data_encontro, tema_completo FROM `{$tabela_encontros}`
         WHERE id = ? AND turma_id = ? AND ativo = 1"
    );
    $stmt->execute([(int)$encontro_id, $turma_id]);
    $encontro = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$encontro) {
        throw new Exception('Encontro não encontrado');
    }

    $tAlunos = ctq_t('catequizandos');
    $stmt = $conn->prepare(
        "SELECT id, nome_completo FROM `{$tAlunos}` WHERE turma_id = ? AND ativo = 1 ORDER BY nome_completo ASC"
    );
    $stmt->execute([$turma_id]);
    $crismandos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($crismandos)) {
        throw new Exception("Nenhum crismando encontrado para esta turma");
    }
    
    // Formata a data
    $data_formatada = date('d/m/Y', strtotime($encontro['data_encontro']));
    $dia_semana = strftime('%A', strtotime($encontro['data_encontro']));
    
    // Mapeamento de dias da semana
    $dias = [
        'Sunday' => 'Domingo',
        'Monday' => 'Segunda-feira',
        'Tuesday' => 'Terça-feira',
        'Wednesday' => 'Quarta-feira',
        'Thursday' => 'Quinta-feira',
        'Friday' => 'Sexta-feira',
        'Saturday' => 'Sábado'
    ];
    $dia_semana_pt = $dias[date('l', strtotime($encontro['data_encontro']))] ?? $dia_semana;
    
    // Tema do encontro
    $tema = $encontro['tema_completo'] ?: 'Encontro de Catequese';
    
    // Gera o HTML para impressão
    $html = gerarHTMLListaPresenca($tema, $data_formatada, $dia_semana_pt, $turma_normalizada, $crismandos);
    
    // Retorna o HTML
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    
} catch (Exception $e) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit();
}

/**
 * Gera o HTML formatado para impressão
 */
function gerarHTMLListaPresenca($tema, $data, $dia_semana, $turma, $crismandos) {
    $total_crismandos = count($crismandos);
    
    $html = '<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Presença</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        @page {
            size: A4;
            margin: 10mm 12mm;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.2;
            color: #333;
            background: #fff;
            padding: 10px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #333;
        }
        
        .header h1 {
            font-size: 13pt;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .header .subtitle {
            font-size: 10pt;
            color: #555;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 12px;
            background: #f5f5f5;
            border-radius: 4px;
            border: 1px solid #ddd;
            font-size: 9pt;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .info-label {
            font-weight: 600;
            color: #555;
        }
        
        .info-value {
            font-weight: 700;
            color: #1a1a1a;
        }
        
        .turma-badge {
            display: inline-block;
            padding: 2px 10px;
            background: #333;
            color: #fff;
            border-radius: 12px;
            font-size: 9pt;
            font-weight: 600;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        
        th {
            background: #333;
            color: #fff;
            padding: 6px 10px;
            text-align: left;
            font-weight: 600;
            font-size: 9pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        th:first-child {
            width: 35px;
            text-align: center;
        }
        
        th:last-child {
            width: 220px;
            text-align: center;
        }
        
        td {
            padding: 5px 10px;
            border-bottom: 1px solid #ccc;
            vertical-align: middle;
        }
        
        td:first-child {
            text-align: center;
            font-weight: 600;
            color: #666;
            width: 35px;
            font-size: 9pt;
        }
        
        td:last-child {
            width: 220px;
            border-bottom: 1px solid #999;
        }
        
        tr:nth-child(even) {
            background: #fafafa;
        }
        
        .nome-crismando {
            font-weight: 500;
            font-size: 9pt;
        }
        
        .assinatura-cell {
            height: 22px;
            min-height: 22px;
        }
        
        @media print {
            body {
                padding: 0;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .no-print {
                display: none !important;
            }
            
            tr {
                page-break-inside: avoid;
            }
            
            /* Remove cabeçalho e rodapé do navegador */
            @page {
                size: A4;
                margin: 10mm 12mm;
            }
        }
        
        /* Força remoção de headers/footers do navegador */
        @page {
            margin-top: 10mm;
            margin-bottom: 10mm;
            margin-left: 12mm;
            margin-right: 12mm;
        }
        
        .btn-imprimir {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 24px;
            background: #333;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .btn-imprimir:hover {
            background: #555;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <button class="btn-imprimir no-print" onclick="window.print()">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        Imprimir / Salvar PDF
    </button>
    
    <div class="header">
        <h1>' . htmlspecialchars($tema) . '</h1>
        <p class="subtitle">Lista de Presença</p>
    </div>
    
    <div class="info-row">
        <div class="info-item">
            <span class="info-label">Data:</span>
            <span class="info-value">' . htmlspecialchars($data) . ' (' . htmlspecialchars($dia_semana) . ')</span>
        </div>
        <div class="info-item">
            <span class="info-label">Turma:</span>
            <span class="turma-badge">' . htmlspecialchars($turma) . '</span>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Nº</th>
                <th>Nome do Crismando</th>
                <th>Assinatura</th>
            </tr>
        </thead>
        <tbody>';
    
    $numero = 1;
    foreach ($crismandos as $crismando) {
        $html .= '
            <tr>
                <td>' . $numero . '</td>
                <td class="nome-crismando">' . htmlspecialchars($crismando['nome_completo']) . '</td>
                <td class="assinatura-cell"></td>
            </tr>';
        $numero++;
    }
    
    $html .= '
        </tbody>
    </table>
</body>
</html>';
    
    return $html;
}
?>


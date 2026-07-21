<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/utils/Response.php';
require_once __DIR__ . '/utils/Permissions.php';
require_once __DIR__ . '/utils/Audit.php';
require_once __DIR__ . '/utils/Upload.php';
require_once __DIR__ . '/utils/CsvExporter.php';
require_once __DIR__ . '/notas_fiscais_handlers.php';
require_once __DIR__ . '/contas_pagar_handlers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$apiPos = strrpos($uri, '/api/');
$path = $apiPos !== false ? trim(substr($uri, $apiPos + 5), '/') : ($_GET['route'] ?? '');
$path = strtok($path, '?') ?: '';
if (strpos($path, 'index.php/') === 0) {
    $path = substr($path, strlen('index.php/'));
} elseif ($path === 'index.php') {
    $path = $_GET['route'] ?? '';
}

$isDownload = strpos($path, 'download') !== false || strpos($path, 'exportar') !== false;
if (!$isDownload) {
    header('Content-Type: application/json; charset=utf-8');
}

SecretariaPermissions::requireAccess();
$pdo = secretaria_db();
secretaria_ensure_schema($pdo);

try {
    switch ($path) {
        case 'meta':
            requireMethod('GET');
            Response::success(secretaria_meta($pdo));
            break;
        case 'dashboard/resumo':
            requireMethod('GET');
            Response::success(secretaria_dashboard($pdo, $_GET));
            break;
        case 'arquivamentos/listar':
            requireMethod('GET');
            Response::success(secretaria_arquivamentos_listar($pdo, $_GET));
            break;
        case 'arquivamentos/visualizar':
            requireMethod('GET');
            Response::success(secretaria_arquivamento_visualizar($pdo, (int)($_GET['id'] ?? 0)));
            break;
        case 'arquivamentos/salvar':
            requireMethod('POST');
            Response::success(secretaria_arquivamento_salvar($pdo, inputData()));
            break;
        case 'arquivamentos/status':
            requireMethod('POST');
            Response::success(secretaria_arquivamento_status($pdo, inputData()));
            break;
        case 'arquivamentos/taxa':
            requireMethod('POST');
            Response::success(secretaria_arquivamento_taxa_salvar($pdo, inputData()));
            break;
        case 'arquivamentos/exportar':
            requireMethod('GET');
            secretaria_exportar_arquivamentos($pdo, $_GET, 'arquivamentos_secretaria.csv');
            break;
        case 'checklist/listar':
            requireMethod('GET');
            Response::success(secretaria_checklist_listar($pdo, (int)($_GET['arquivamento_id'] ?? 0)));
            break;
        case 'checklist/marcar-recebido':
            requireMethod('POST');
            Response::success(secretaria_checklist_recebido($pdo, inputData()));
            break;
        case 'anexos/upload':
            requireMethod('POST');
            Response::success(secretaria_anexo_upload($pdo));
            break;
        case 'anexos/listar':
            requireMethod('GET');
            Response::success(secretaria_anexos_listar($pdo, (int)($_GET['checklist_id'] ?? 0)));
            break;
        case 'anexos/download':
            requireMethod('GET');
            secretaria_anexo_download($pdo, (int)($_GET['id'] ?? 0));
            break;
        case 'anexos/remover-logico':
            requireMethod('POST');
            Response::success(secretaria_anexo_remover($pdo, inputData()));
            break;
        case 'inscricoes-mes/listar':
            requireMethod('GET');
            Response::success(secretaria_inscricoes_mes($pdo, $_GET));
            break;
        case 'inscricoes-mes/exportar':
            requireMethod('GET');
            secretaria_exportar_arquivamentos($pdo, $_GET, 'inscricoes_mes.csv');
            break;
        case 'notas/dashboard':
            requireMethod('GET');
            Response::success(secretaria_notas_dashboard($pdo, $_GET));
            break;
        case 'notas/listar':
            requireMethod('GET');
            Response::success(secretaria_notas_listar($pdo, $_GET));
            break;
        case 'notas/nao-entregues':
            requireMethod('GET');
            Response::success(secretaria_notas_nao_entregues($pdo, $_GET));
            break;
        case 'notas/salvar':
            requireMethod('POST');
            Response::success(secretaria_nota_salvar($pdo, inputData(), $_FILES['foto'] ?? null));
            break;
        case 'notas/upload-foto':
            requireMethod('POST');
            Response::success(secretaria_nota_upload_foto($pdo));
            break;
        case 'notas/download-foto':
            requireMethod('GET');
            secretaria_nota_download($pdo, (int)($_GET['id'] ?? 0));
            break;
        case 'notas/exportar':
            requireMethod('GET');
            secretaria_notas_exportar($pdo, $_GET);
            break;
        case 'contas/dashboard':
            requireMethod('GET');
            Response::success(secretaria_contas_dashboard($pdo, $_GET));
            break;
        case 'contas/listar':
            requireMethod('GET');
            Response::success(secretaria_contas_listar($pdo, $_GET));
            break;
        case 'contas/cadastros':
            requireMethod('GET');
            Response::success(secretaria_contas_cadastros($pdo));
            break;
        case 'contas/vencidas':
            requireMethod('GET');
            Response::success(secretaria_contas_vencidas($pdo, $_GET));
            break;
        case 'contas/salvar':
            requireMethod('POST');
            Response::success(secretaria_conta_salvar($pdo, inputData(), $_FILES['foto'] ?? null));
            break;
        case 'contas/pagar':
            requireMethod('POST');
            Response::success(secretaria_conta_pagar($pdo, inputData(), $_FILES['foto'] ?? null));
            break;
        case 'contas/logs':
            requireMethod('GET');
            Response::success(secretaria_contas_logs($pdo, $_GET));
            break;
        case 'contas/download-foto':
            requireMethod('GET');
            secretaria_conta_download_foto($pdo, (int)($_GET['id'] ?? 0), (string)($_GET['tipo'] ?? 'conta'));
            break;
        case 'contas/exportar-mes':
            requireMethod('GET');
            secretaria_contas_exportar_mes($pdo, $_GET);
            break;
        case 'contas/exportar-logs':
            requireMethod('GET');
            secretaria_contas_exportar_logs_csv($pdo, $_GET);
            break;
        case 'config/armarios':
            if ($method === 'GET') {
                Response::success(secretaria_armarios_listar($pdo));
            }
            requireMethod('POST');
            Response::success(secretaria_armario_salvar($pdo, inputData()));
            break;
        case 'config/livros':
            if ($method === 'GET') {
                Response::success(secretaria_livros_listar($pdo));
            }
            requireMethod('POST');
            Response::success(secretaria_livro_salvar($pdo, inputData()));
            break;
        case 'config/documentos-obrigatorios':
            if ($method === 'GET') {
                Response::success(secretaria_documentos_obrigatorios($pdo, (int)($_GET['tipo_id'] ?? 0)));
            }
            requireMethod('POST');
            Response::success(secretaria_documento_obrigatorio_salvar($pdo, inputData()));
            break;
        case 'config/documentos-obrigatorios/remover':
            requireMethod('POST');
            Response::success(secretaria_documento_obrigatorio_remover($pdo, inputData()));
            break;
        case 'config/armarios/remover':
            requireMethod('POST');
            Response::success(secretaria_armario_remover($pdo, inputData()));
            break;
        case 'config/livros/remover':
            requireMethod('POST');
            Response::success(secretaria_livro_remover($pdo, inputData()));
            break;
        case 'config/taxas-sacramentos':
            if ($method === 'GET') {
                Response::success(secretaria_taxas_sacramentos_listar($pdo));
            }
            requireMethod('POST');
            Response::success(secretaria_taxas_sacramentos_salvar($pdo, inputData()));
            break;
        default:
            Response::error('Rota não encontrada: ' . $path, 404);
    }
} catch (Throwable $e) {
    error_log('Secretaria API error: ' . $e->getMessage());
    Response::error('Erro interno ao processar a solicitação.', 500);
}

function requireMethod(string $expected): void {
    if ($_SERVER['REQUEST_METHOD'] !== $expected) {
        Response::error('Método não permitido', 405);
    }
}

function inputData(): array {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (is_array($json)) {
        return $json;
    }
    return $_POST;
}

/** Intervalo inclusivo em DATE para filtros por mês/ano em data_celebracao (permite uso de índice). */
function secretaria_intervalo_mes_ano(int $mes, int $ano): array {
    $mes = max(1, min(12, $mes));
    $ini = sprintf('%04d-%02d-01', $ano, $mes);
    $fim = date('Y-m-t', strtotime($ini));
    return [$ini, $fim];
}

/** Nome do livro cadastrado ou texto legado da coluna livro. */
function secretaria_arquivamento_livro_rotulo(array $row): string {
    $nome = trim((string)($row['livro_nome'] ?? ''));
    return $nome !== '' ? $nome : trim((string)($row['livro'] ?? ''));
}

/** Batismos com duas taxas na tabela (individual + coletiva). */
function secretaria_tipos_batismo_dual_taxa(): array {
    return ['Batismo Criança', 'Batismo Adulto'];
}

function secretaria_tipo_batismo_dual_taxa(?string $tipoNome): bool {
    return $tipoNome !== null && $tipoNome !== '' && in_array($tipoNome, secretaria_tipos_batismo_dual_taxa(), true);
}

function secretaria_taxa_valor_por_tipo(PDO $pdo, int $tipoId): ?string {
    if ($tipoId <= 0) {
        return null;
    }
    $tipoNome = secretaria_tipo_nome($pdo, $tipoId);
    return secretaria_taxa_valor_efetivo($pdo, $tipoId, $tipoNome, false);
}

/** Valor aplicado ao arquivamento: para batismo, $batismoColetivo escolhe entre valor e valor_coletivo. */
function secretaria_taxa_valor_efetivo(PDO $pdo, int $tipoId, ?string $tipoNome, bool $batismoColetivo): ?string {
    if ($tipoId <= 0) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT valor, valor_coletivo FROM secretaria_arquivo_taxas WHERE tipo_id = ? AND ativo = 1 LIMIT 1');
    $stmt->execute([$tipoId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $ind = $row['valor'] ?? null;
    $col = $row['valor_coletivo'] ?? null;

    if ($tipoNome !== null && secretaria_tipo_batismo_dual_taxa($tipoNome)) {
        if ($batismoColetivo) {
            if ($col !== null && $col !== '') {
                $f = (float)$col;
                return $f > 0 ? (string)$col : null;
            }

            return null;
        }
        if ($ind !== null && $ind !== '') {
            $f = (float)$ind;
            return $f > 0 ? (string)$ind : null;
        }

        return null;
    }

    if ($ind !== null && $ind !== '') {
        $f = (float)$ind;
        return $f > 0 ? (string)$ind : null;
    }

    return null;
}

function secretaria_taxas_sacramentos_listar(PDO $pdo): array {
    $stmt = $pdo->query("
        SELECT t.id tipo_id, t.nome tipo_nome, COALESCE(tx.valor, 0) valor, tx.valor_coletivo valor_coletivo
        FROM secretaria_arquivo_tipos t
        LEFT JOIN secretaria_arquivo_taxas tx ON tx.tipo_id = t.id AND tx.ativo = 1
        WHERE t.ativo = 1
        ORDER BY t.id
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function secretaria_meta(PDO $pdo): array {
    return [
        'categorias' => $pdo->query("SELECT * FROM secretaria_arquivo_categorias WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC),
        'tipos' => $pdo->query("SELECT * FROM secretaria_arquivo_tipos WHERE ativo = 1 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC),
        'parish_category_id' => secretaria_parish_category_id($pdo),
        'armarios' => secretaria_armarios_listar($pdo),
        'livros' => secretaria_livros_listar($pdo),
        'taxas_sacramentos' => secretaria_taxas_sacramentos_listar($pdo),
        'statuses' => secretaria_statuses(),
        'nota_statuses' => secretaria_nota_statuses()
    ];
}

function secretaria_dashboard_taxas_mes(PDO $pdo, int $mes, int $ano): array {
    $params = [$mes, $ano];

    $stmtSum = $pdo->prepare("
        SELECT COUNT(*) AS quantidade, COALESCE(SUM(a.valor_taxa), 0) AS total
        FROM secretaria_arquivamentos a
        WHERE a.ativo = 1
          AND a.taxa_paga = 1
          AND a.data_pagamento IS NOT NULL
          AND MONTH(a.data_pagamento) = ?
          AND YEAR(a.data_pagamento) = ?
          AND COALESCE(a.valor_taxa, 0) > 0
    ");
    $stmtSum->execute($params);
    $resumo = $stmtSum->fetch(PDO::FETCH_ASSOC) ?: ['quantidade' => 0, 'total' => 0];

    $stmt = $pdo->prepare("
        SELECT a.id, a.nome_principal, a.responsavel, a.valor_taxa, a.data_pagamento,
               t.nome AS tipo_nome
        FROM secretaria_arquivamentos a
        LEFT JOIN secretaria_arquivo_tipos t ON t.id = a.tipo_id
        WHERE a.ativo = 1
          AND a.taxa_paga = 1
          AND a.data_pagamento IS NOT NULL
          AND MONTH(a.data_pagamento) = ?
          AND YEAR(a.data_pagamento) = ?
          AND COALESCE(a.valor_taxa, 0) > 0
        ORDER BY a.data_pagamento DESC, a.nome_principal
        LIMIT 50
    ");
    $stmt->execute($params);
    $itens = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $itens[] = [
            'id' => (int)$row['id'],
            'nome_principal' => $row['nome_principal'],
            'responsavel' => $row['responsavel'],
            'tipo_nome' => $row['tipo_nome'] ?? '',
            'valor_taxa' => round((float)$row['valor_taxa'], 2),
            'data_pagamento' => $row['data_pagamento'],
        ];
    }

    return [
        'mes' => $mes,
        'ano' => $ano,
        'total' => round((float)($resumo['total'] ?? 0), 2),
        'quantidade' => (int)($resumo['quantidade'] ?? 0),
        'itens' => $itens,
    ];
}

function secretaria_dashboard_parse_periodo(array $filters): array {
    $mes = (int)($filters['mes'] ?? date('m'));
    $ano = (int)($filters['ano'] ?? date('Y'));
    $mes = max(1, min(12, $mes));
    if ($ano < 1900 || $ano > 2100) {
        $ano = (int)date('Y');
    }
    return [$mes, $ano];
}

function secretaria_dashboard(PDO $pdo, array $filters = []): array {
    [$mes, $ano] = secretaria_dashboard_parse_periodo($filters);
    $taxasMes = secretaria_dashboard_taxas_mes($pdo, $mes, $ano);

    $porTipo = $pdo->query("
        SELECT t.nome, COUNT(a.id) AS total
        FROM secretaria_arquivo_tipos t
        LEFT JOIN secretaria_arquivamentos a ON a.tipo_id = t.id AND a.ativo = 1
        GROUP BY t.id, t.nome
        ORDER BY t.id
    ")->fetchAll(PDO::FETCH_ASSOC);

    $notasNaoEntregues = (int)$pdo->query("SELECT COUNT(*) FROM secretaria_notas_fiscais WHERE status = 'Não entregue'")->fetchColumn();
    // Contas críticas sempre referem o mês corrente (independente do período filtrado no dashboard).
    $contasAtuais = secretaria_contas_dashboard($pdo, []);

    return [
        'arquivamentos_total' => (int)$pdo->query("SELECT COUNT(*) FROM secretaria_arquivamentos WHERE ativo = 1")->fetchColumn(),
        'pendentes' => (int)$pdo->query("SELECT COUNT(*) FROM secretaria_arquivamentos WHERE ativo = 1 AND status = 'Documentação pendente'")->fetchColumn(),
        'completos' => (int)$pdo->query("SELECT COUNT(*) FROM secretaria_arquivamentos WHERE ativo = 1 AND status = 'Confirmado'")->fetchColumn(),
        'arquivados' => (int)$pdo->query("SELECT COUNT(*) FROM secretaria_arquivamentos WHERE ativo = 1 AND status = 'Arquivado'")->fetchColumn(),
        'documentos_mortos' => (int)$pdo->query("SELECT COUNT(*) FROM secretaria_arquivamentos WHERE ativo = 1 AND ano_referencia < YEAR(CURDATE())")->fetchColumn(),
        'periodo' => ['mes' => $mes, 'ano' => $ano],
        'taxas_mes' => $taxasMes,
        'taxas_total' => $taxasMes['total'],
        'notas_mes' => secretaria_notas_dashboard($pdo, ['mes' => $mes, 'ano' => $ano]),
        'notas_nao_entregues' => $notasNaoEntregues,
        'contas_a_pagar_mes' => $contasAtuais['a_pagar'],
        'contas_proximas_vencimento' => $contasAtuais['proximas_vencimento'],
        'por_tipo' => $porTipo
    ];
}

function secretaria_sql_from_pendencias_join(): string {
    $cond = secretaria_checklist_condition_sql('ch', 'a_p');
    return "LEFT JOIN (
        SELECT ch.arquivamento_id, COUNT(*) AS pend_cnt
        FROM secretaria_arquivamento_checklist ch
        INNER JOIN secretaria_arquivamentos a_p ON a_p.id = ch.arquivamento_id AND a_p.ativo = 1
        WHERE ch.ativo = 1 AND ch.obrigatorio = 1 AND ch.recebido = 0
          AND {$cond}
        GROUP BY ch.arquivamento_id
    ) pend ON pend.arquivamento_id = a.id";
}

/** Agrupa por arquivamento; evita/substitui várias subconsultas correlacionadas em lista por linha. */
function secretaria_sql_from_subtitulo_pessoas_subquery(): string {
    return "LEFT JOIN (
        SELECT p.arquivamento_id,
            GROUP_CONCAT(
                CASE WHEN p.tipo_pessoa IN ('noivo', 'noiva') AND TRIM(p.nome) <> ''
                    THEN TRIM(p.nome) END
                ORDER BY FIELD(p.tipo_pessoa, 'noivo', 'noiva')
                SEPARATOR ' e '
            ) AS g_casamento,
            SUBSTRING_INDEX(GROUP_CONCAT(
                CASE WHEN p.tipo_pessoa = 'batizando' AND TRIM(p.nome) <> '' THEN TRIM(p.nome) END
                ORDER BY p.id SEPARATOR '|'), '|', 1) AS g_batismo,
            SUBSTRING_INDEX(GROUP_CONCAT(
                CASE WHEN p.tipo_pessoa = 'catequizando' AND TRIM(p.nome) <> '' THEN TRIM(p.nome) END
                ORDER BY p.id SEPARATOR '|'), '|', 1) AS g_catequizando,
            SUBSTRING_INDEX(GROUP_CONCAT(
                CASE WHEN p.tipo_pessoa = 'crismando' AND TRIM(p.nome) <> '' THEN TRIM(p.nome) END
                ORDER BY p.id SEPARATOR '|'), '|', 1) AS g_crismando
        FROM secretaria_arquivamento_pessoas p
        GROUP BY p.arquivamento_id
    ) subp ON subp.arquivamento_id = a.id";
}

function secretaria_sql_select_lista_subtitulo(): string {
    return "(CASE t.nome
            WHEN 'Casamento' THEN NULLIF(TRIM(subp.g_casamento), '')
            WHEN 'Batismo Criança' THEN NULLIF(TRIM(subp.g_batismo), '')
            WHEN 'Batismo Adulto' THEN NULLIF(TRIM(subp.g_batismo), '')
            WHEN 'Primeira Comunhão' THEN NULLIF(TRIM(subp.g_catequizando), '')
            WHEN 'Crisma' THEN NULLIF(TRIM(subp.g_crismando), '')
            ELSE NULL END)";
}

function secretaria_arquivamentos_listar(PDO $pdo, array $filters, bool $useLimit = true): array {
    [$where, $params] = secretaria_build_filters($filters);
    $limitSql = $useLimit ? 'LIMIT 300' : '';
    $pendJoin = secretaria_sql_from_pendencias_join();
    $subpJoin = secretaria_sql_from_subtitulo_pessoas_subquery();
    $taxaPendExpr = secretaria_sql_expr_taxa_pendente($pdo);
    $sql = "
        SELECT a.*, c.nome categoria_nome, t.nome tipo_nome, ar.nome armario_nome, lv.nome livro_nome,
            COALESCE(pend.pend_cnt, 0) AS pendencias_docs,
            {$taxaPendExpr} AS taxa_pendente,
            COALESCE(pend.pend_cnt, 0) + {$taxaPendExpr} AS pendencias,
            " . secretaria_sql_select_lista_subtitulo() . " AS lista_subtitulo
        FROM secretaria_arquivamentos a
        LEFT JOIN secretaria_arquivo_categorias c ON c.id = a.categoria_id
        LEFT JOIN secretaria_arquivo_tipos t ON t.id = a.tipo_id
        LEFT JOIN secretaria_arquivo_armarios ar ON ar.id = a.armario_id
        LEFT JOIN secretaria_arquivo_livros lv ON lv.id = a.livro_id
        {$pendJoin}
        {$subpJoin}
        {$where}
        ORDER BY COALESCE(a.data_celebracao, a.data_cadastro) DESC, a.id DESC
        {$limitSql}
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function secretaria_build_filters(array $filters): array {
    $where = ['a.ativo = 1'];
    $params = [];

    if (!empty($filters['nome'])) {
        $term = '%' . $filters['nome'] . '%';
        $where[] = '(a.nome_principal LIKE ? OR a.responsavel LIKE ? OR EXISTS (
            SELECT 1 FROM secretaria_arquivamento_pessoas p WHERE p.arquivamento_id = a.id AND p.nome LIKE ?
        ))';
        array_push($params, $term, $term, $term);
    }
    foreach (['tipo_id', 'categoria_id', 'armario_id', 'livro_id'] as $field) {
        if (!empty($filters[$field])) {
            $where[] = "a.{$field} = ?";
            $params[] = (int)$filters[$field];
        }
    }
    $statusFiltro = trim((string)($filters['status'] ?? ''));
    if ($statusFiltro !== '') {
        $where[] = 'a.status = ?';
        $params[] = $statusFiltro;
    } else {
        $where[] = "a.status <> 'Cancelado'";
    }
    if (!empty($filters['ano'])) {
        $where[] = 'a.ano_referencia = ?';
        $params[] = (int)$filters['ano'];
    }
    if (!empty($filters['mes']) && !empty($filters['ano'])) {
        [$iniMes, $fimMes] = secretaria_intervalo_mes_ano((int)$filters['mes'], (int)$filters['ano']);
        $where[] = 'a.data_celebracao >= ? AND a.data_celebracao <= ?';
        array_push($params, $iniMes, $fimMes);
    }
    if (!empty($filters['livro'])) {
        $where[] = '(lv.nome LIKE ? OR a.livro LIKE ?)';
        $term = '%' . $filters['livro'] . '%';
        array_push($params, $term, $term);
    }
    if (!empty($filters['pagina'])) {
        $where[] = 'a.pagina = ?';
        $params[] = $filters['pagina'];
    }
    if (!empty($filters['mortos'])) {
        $where[] = 'a.ano_referencia < YEAR(CURDATE())';
    }
    if (!empty($filters['pendentes'])) {
        $conditionSql = secretaria_checklist_condition_sql('ch', 'a');
        $where[] = "EXISTS (
            SELECT 1 FROM secretaria_arquivamento_checklist ch
            WHERE ch.arquivamento_id = a.id AND ch.ativo = 1 AND ch.obrigatorio = 1 AND ch.recebido = 0
              AND {$conditionSql}
        )";
    }

    return ['WHERE ' . implode(' AND ', $where), $params];
}

function secretaria_checklist_condition_sql(string $checkAlias = 'ch', string $arqAlias = 'a'): string {
    return "(
        {$checkAlias}.condicional = 0
        OR {$checkAlias}.condicao_campo IS NULL
        OR ({$checkAlias}.condicao_campo = 'estado_civil' AND BINARY {$arqAlias}.estado_civil = BINARY {$checkAlias}.condicao_valor)
        OR ({$checkAlias}.condicao_campo = 'status' AND BINARY {$arqAlias}.status = BINARY {$checkAlias}.condicao_valor)
        OR ({$checkAlias}.condicao_campo = 'possui_taxa' AND BINARY CAST({$arqAlias}.possui_taxa AS CHAR) = BINARY {$checkAlias}.condicao_valor)
    )";
}

function secretaria_parish_category_id(PDO $pdo): ?int {
    static $resolved = false;
    static $pid = null;
    if (!$resolved) {
        $stmt = $pdo->prepare('SELECT id FROM secretaria_arquivo_categorias WHERE nome = ? LIMIT 1');
        $stmt->execute(['Documentos da paróquia']);
        $row = $stmt->fetchColumn();
        $pid = $row ? (int)$row : null;
        $resolved = true;
    }
    return $pid;
}

function secretaria_dead_category_id(PDO $pdo): ?int {
    static $resolved = false;
    static $did = null;
    if (!$resolved) {
        $stmt = $pdo->prepare('SELECT id FROM secretaria_arquivo_categorias WHERE nome = ? LIMIT 1');
        $stmt->execute(['Documentos mortos']);
        $row = $stmt->fetchColumn();
        $did = $row ? (int)$row : null;
        $resolved = true;
    }
    return $did;
}

function secretaria_categoria_nome(PDO $pdo, ?int $categoriaId): string {
    if (!$categoriaId) return '';
    $stmt = $pdo->prepare('SELECT nome FROM secretaria_arquivo_categorias WHERE id = ?');
    $stmt->execute([$categoriaId]);
    return (string)($stmt->fetchColumn() ?: '');
}

function secretaria_documentos_obrigatorios_por_tipo(PDO $pdo, int $tipoId): array {
    $stmt = $pdo->prepare('SELECT * FROM secretaria_documentos_obrigatorios WHERE tipo_id = ? AND ativo = 1 ORDER BY grupo, ordem, nome');
    $stmt->execute([$tipoId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function secretaria_documentos_filtrados_escopo(PDO $pdo, array $docs, ?int $arquivamentoCategoriaId): array {
    $parishId = secretaria_parish_category_id($pdo);
    $out = [];
    foreach ($docs as $doc) {
        $dc = array_key_exists('categoria_id', $doc) && $doc['categoria_id'] !== null && $doc['categoria_id'] !== ''
            ? (int)$doc['categoria_id'] : null;
        if ($parishId && $arquivamentoCategoriaId === $parishId) {
            if ($dc === $parishId) {
                $out[] = $doc;
            }
        } elseif ($dc === null) {
            $out[] = $doc;
        }
    }
    return $out;
}

function secretaria_arquivamento_visualizar(PDO $pdo, int $id): array {
    if ($id <= 0) {
        throw new Exception('Arquivamento inválido.');
    }
    $stmt = $pdo->prepare("
        SELECT a.*, c.nome categoria_nome, t.nome tipo_nome, ar.nome armario_nome, lv.nome livro_nome
        FROM secretaria_arquivamentos a
        LEFT JOIN secretaria_arquivo_categorias c ON c.id = a.categoria_id
        LEFT JOIN secretaria_arquivo_tipos t ON t.id = a.tipo_id
        LEFT JOIN secretaria_arquivo_armarios ar ON ar.id = a.armario_id
        LEFT JOIN secretaria_arquivo_livros lv ON lv.id = a.livro_id
        WHERE a.id = ? AND a.ativo = 1
    ");
    $stmt->execute([$id]);
    $arquivamento = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$arquivamento) {
        throw new Exception('Arquivamento não encontrado.');
    }
    return [
        'arquivamento' => $arquivamento,
        'pessoas' => secretaria_pessoas_listar($pdo, $id),
        'checklist' => secretaria_checklist_listar($pdo, $id),
        'historico' => secretaria_historico_listar($pdo, 'arquivamento', $id)
    ];
}

function secretaria_normalizar_origem_cadastro(PDO $pdo, array $data): array {
    if ((int)($data['id'] ?? 0) > 0) {
        return $data;
    }
    $arqCat = isset($data['categoria_id']) && $data['categoria_id'] !== '' ? (int)$data['categoria_id'] : null;
    $catDead = secretaria_dead_category_id($pdo);
    $ehMorto = $catDead && $arqCat === $catDead;

    $data['status'] = $ehMorto ? 'Arquivado' : 'Documentação pendente';
    return $data;
}

function secretaria_marcar_checklist_obrigatorios_recebidos(PDO $pdo, int $arquivamentoId): void {
    if ($arquivamentoId <= 0) {
        return;
    }
    $sql = '
        UPDATE secretaria_arquivamento_checklist ch
        INNER JOIN secretaria_arquivamentos a ON a.id = ch.arquivamento_id
        SET ch.recebido = 1, ch.data_recebimento = CURDATE()
        WHERE ch.arquivamento_id = ?
          AND ch.ativo = 1
          AND ch.obrigatorio = 1
          AND ch.recebido = 0
          AND ' . secretaria_checklist_condition_sql('ch', 'a');
    $pdo->prepare($sql)->execute([$arquivamentoId]);
}

function secretaria_arquivamento_salvar(PDO $pdo, array $data): array {
    $insertNovo = (int)($data['id'] ?? 0) <= 0;
    $data = secretaria_normalizar_origem_cadastro($pdo, $data);
    $id = (int)($data['id'] ?? 0);
    $errors = secretaria_validar_arquivamento($pdo, $data);
    if ($errors) {
        Response::validation($errors);
    }

    $fields = [
        'categoria_id', 'tipo_id', 'armario_id', 'livro_id', 'nome_principal', 'responsavel',
        'telefone', 'email', 'cpf', 'data_cadastro', 'data_celebracao', 'ano_referencia', 'status',
        'livro', 'pagina', 'celebrante', 'bispo', 'estado_civil',
        'data_casamento_civil', 'isencao_taxa', 'batismo_coletivo', 'possui_taxa', 'valor_taxa', 'taxa_paga', 'data_pagamento',
        'observacao_pagamento', 'observacoes'
    ];
    $payload = [];
    foreach ($fields as $field) {
        $v = $data[$field] ?? null;
        if (($field === 'armario_id' || $field === 'livro_id') && ($v === '' || $v === false)) {
            $v = null;
        }
        $payload[$field] = $v;
    }

    if (!empty($payload['livro_id'])) {
        $payload['livro'] = null;
    }

    $catId = isset($payload['categoria_id']) && $payload['categoria_id'] !== '' ? (int)$payload['categoria_id'] : null;
    $catNome = secretaria_categoria_nome($pdo, $catId);
    $tipoNome = secretaria_tipo_nome($pdo, (int)($payload['tipo_id'] ?? 0));
    $deadId = secretaria_dead_category_id($pdo);
    $parishId = secretaria_parish_category_id($pdo);

    $payload['data_cadastro'] = $payload['data_cadastro'] ?: date('Y-m-d');
    $payload['ano_referencia'] = $payload['ano_referencia'] ?: (int)date('Y', strtotime($payload['data_celebracao'] ?: $payload['data_cadastro']));
    $payload['taxa_paga'] = !empty($payload['taxa_paga']) ? 1 : 0;
    $payload['isencao_taxa'] = !empty($payload['isencao_taxa']) ? 1 : 0;
    $payload['batismo_coletivo'] = !empty($payload['batismo_coletivo']) ? 1 : 0;

    if ($deadId && $catId === $deadId) {
        $payload['status'] = 'Arquivado';
    }

    if ($parishId && $catId === $parishId) {
        $payload['tipo_id'] = null;
        $payload['celebrante'] = null;
        $payload['bispo'] = null;
        $payload['data_casamento_civil'] = null;
    } else {
        if ($tipoNome !== 'Casamento') {
            $payload['data_casamento_civil'] = null;
        }
        if ($tipoNome !== 'Crisma') {
            $payload['bispo'] = null;
        }
    }
    // Coluna estado_civil é NOT NULL no banco; Solteiros é placeholder para tipos sem esse atributo.
    if (!in_array($payload['estado_civil'] ?? '', ['Casados', 'Solteiros', 'Sem documentos'], true)) {
        $payload['estado_civil'] = 'Solteiros';
    }
    if (($payload['estado_civil'] ?? '') === 'Sem documentos') {
        $payload['data_casamento_civil'] = null;
    }

    $tidTaxa = isset($payload['tipo_id']) && $payload['tipo_id'] !== '' && $payload['tipo_id'] !== null
        ? (int)$payload['tipo_id'] : 0;
    $tipoComTaxaSacramento = $tidTaxa > 0 && secretaria_tipo_exige_taxa_sacramento($tipoNome);

    if ($parishId && $catId === $parishId) {
        $payload['isencao_taxa'] = 0;
        $payload['batismo_coletivo'] = 0;
        $payload['possui_taxa'] = 0;
        $payload['valor_taxa'] = null;
        $payload['taxa_paga'] = 0;
        $payload['data_pagamento'] = null;
        $payload['observacao_pagamento'] = null;
    } elseif (!$tipoComTaxaSacramento) {
        $payload['isencao_taxa'] = 0;
        $payload['batismo_coletivo'] = 0;
        $payload['possui_taxa'] = 0;
        $payload['valor_taxa'] = null;
        $payload['taxa_paga'] = 0;
        $payload['data_pagamento'] = null;
        $payload['observacao_pagamento'] = null;
    } elseif (!empty($payload['isencao_taxa'])) {
        $payload['possui_taxa'] = 0;
        $payload['valor_taxa'] = null;
        $payload['taxa_paga'] = 0;
        $payload['data_pagamento'] = null;
        $payload['observacao_pagamento'] = null;
        $payload['batismo_coletivo'] = 0;
    } else {
        if (!secretaria_tipo_batismo_dual_taxa($tipoNome)) {
            $payload['batismo_coletivo'] = 0;
        }
        $payload['possui_taxa'] = 1;
        $vc = secretaria_taxa_valor_efetivo(
            $pdo,
            $tidTaxa,
            $tipoNome,
            !empty($payload['batismo_coletivo'])
        );
        $payload['valor_taxa'] = ($vc !== null && (float)$vc > 0) ? $vc : null;
        if (!$payload['taxa_paga']) {
            $payload['data_pagamento'] = null;
            $payload['observacao_pagamento'] = null;
        }
    }

    $pdo->beginTransaction();
    try {
        if ($id > 0) {
            unset($payload['status']);
            $anterior = secretaria_arquivamento_visualizar($pdo, $id)['arquivamento'];
            $tipoAnterior = (int)($anterior['tipo_id'] ?? 0);
            $catAnterior = isset($anterior['categoria_id']) && $anterior['categoria_id'] !== '' ? (int)$anterior['categoria_id'] : null;
            $catNova = isset($payload['categoria_id']) && $payload['categoria_id'] !== '' ? (int)$payload['categoria_id'] : null;
            $mudouEscopo = ($tipoAnterior !== (int)$payload['tipo_id']) || ($catAnterior !== $catNova);
            $sets = implode(', ', array_map(fn($f) => "{$f} = ?", array_keys($payload)));
            $stmt = $pdo->prepare("UPDATE secretaria_arquivamentos SET {$sets}, atualizado_por = ? WHERE id = ? AND ativo = 1");
            $stmt->execute([...array_values($payload), secretaria_current_user_id(), $id]);
            secretaria_sincronizar_checklist($pdo, $id, (int)$payload['tipo_id'], $catNova, $mudouEscopo);
            SecretariaAudit::log($pdo, 'arquivamento', $id, 'editou dados gerais', 'Atualizou arquivamento.', $anterior, $payload);
        } else {
            $cols = implode(', ', array_keys($payload)) . ', criado_por, atualizado_por';
            $marks = implode(', ', array_fill(0, count($payload) + 2, '?'));
            $stmt = $pdo->prepare("INSERT INTO secretaria_arquivamentos ({$cols}) VALUES ({$marks})");
            $stmt->execute([...array_values($payload), secretaria_current_user_id(), secretaria_current_user_id()]);
            $id = (int)$pdo->lastInsertId();
            $catIni = isset($payload['categoria_id']) && $payload['categoria_id'] !== '' ? (int)$payload['categoria_id'] : null;
            secretaria_criar_checklist($pdo, $id, (int)$payload['tipo_id'], $catIni);
            SecretariaAudit::log($pdo, 'arquivamento', $id, 'criou arquivamento', 'Criou novo arquivamento.', null, $payload);
        }

        secretaria_pessoas_salvar($pdo, $id, $data['pessoas'] ?? []);
        secretaria_atualizar_status_documentacao($pdo, $id);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return secretaria_arquivamento_visualizar($pdo, $id);
}

/** Tipos que exigem taxa de sacramento (celebração + cadastro em Configurações). */
function secretaria_tipos_sacramento_com_taxa(): array {
    return ['Casamento', 'Batismo Criança', 'Batismo Adulto', 'Primeira Comunhão', 'Crisma'];
}

function secretaria_tipo_exige_taxa_sacramento(?string $tipoNome): bool {
    return $tipoNome !== null && $tipoNome !== '' && in_array($tipoNome, secretaria_tipos_sacramento_com_taxa(), true);
}

/** Sacramentos com taxa obrigatória ainda não quitada (nem isenta). */
function secretaria_arquivamento_taxa_pendente(PDO $pdo, array $arq): bool {
    $parishId = secretaria_parish_category_id($pdo);
    $catId = isset($arq['categoria_id']) && $arq['categoria_id'] !== '' ? (int)$arq['categoria_id'] : null;
    if ($parishId && $catId === $parishId) {
        return false;
    }
    $tipoNome = trim((string)($arq['tipo_nome'] ?? ''));
    if ($tipoNome === '') {
        $tipoId = (int)($arq['tipo_id'] ?? 0);
        $tipoNome = trim((string)(secretaria_tipo_nome($pdo, $tipoId) ?? ''));
    }
    if (!secretaria_tipo_exige_taxa_sacramento($tipoNome)) {
        return false;
    }
    if (!empty($arq['isencao_taxa'])) {
        return false;
    }

    return (int)($arq['taxa_paga'] ?? 0) !== 1;
}

function secretaria_sql_expr_taxa_pendente(PDO $pdo): string {
    $parishId = secretaria_parish_category_id($pdo);
    $tipos = implode(', ', array_map(fn($t) => $pdo->quote($t), secretaria_tipos_sacramento_com_taxa()));
    $parishSql = $parishId ? 'a.categoria_id = ' . (int)$parishId : '0 = 1';

    return "(CASE
        WHEN {$parishSql} THEN 0
        WHEN t.nome IS NULL OR t.nome NOT IN ({$tipos}) THEN 0
        WHEN COALESCE(a.isencao_taxa, 0) = 1 THEN 0
        WHEN COALESCE(a.taxa_paga, 0) = 1 THEN 0
        ELSE 1
    END)";
}

/** Taxa de sacramento: paróquia não usa; $tipoId só é validado quando o tipo é sacramento com taxa. */
function secretaria_validar_taxa_arquivamento(PDO $pdo, array $data, bool $ehParish, int $tipoId): array {
    $errors = [];
    if ($ehParish) {
        return $errors;
    }
    if ($tipoId <= 0) {
        return $errors;
    }
    if (!empty($data['isencao_taxa'])) {
        return $errors;
    }
    $tipoNomeVal = secretaria_tipo_nome($pdo, $tipoId);
    $batismoCol = secretaria_tipo_batismo_dual_taxa($tipoNomeVal) && !empty($data['batismo_coletivo']);
    $valorCat = secretaria_taxa_valor_efetivo($pdo, $tipoId, $tipoNomeVal, $batismoCol);
    if ($valorCat === null || (float)$valorCat <= 0) {
        if (secretaria_tipo_batismo_dual_taxa($tipoNomeVal)) {
            $errors['valor_taxa'] = $batismoCol
                ? 'Cadastre o valor da taxa de batismo coletivo em Configurações (taxas por sacramento).'
                : 'Cadastre o valor da taxa de batismo individual em Configurações (taxas por sacramento).';
        } else {
            $errors['valor_taxa'] = 'Cadastre o valor da taxa para este sacramento em Configurações (taxas por sacramento).';
        }
        return $errors;
    }
    if (!empty($data['taxa_paga']) && empty(trim($data['data_pagamento'] ?? ''))) {
        $errors['data_pagamento'] = 'Informe a data do pagamento.';
    }
    return $errors;
}

function secretaria_validar_arquivamento(PDO $pdo, array $data): array {
    $errors = [];
    $tipo = secretaria_tipo_nome($pdo, (int)($data['tipo_id'] ?? 0));
    $pessoas = $data['pessoas'] ?? [];
    $nome = trim($data['nome_principal'] ?? '');

    $catParish = secretaria_parish_category_id($pdo);
    $catDead = secretaria_dead_category_id($pdo);
    $arqCat = isset($data['categoria_id']) && $data['categoria_id'] !== '' ? (int)$data['categoria_id'] : null;
    $ehParish = $catParish && $arqCat === $catParish;
    $ehMorto = $catDead && $arqCat === $catDead;
    $ehNovoRegistro = (int)($data['id'] ?? 0) <= 0;
    $status = $ehNovoRegistro ? ($data['status'] ?? 'Documentação pendente') : null;

    if ($nome === '') {
        $errors['nome_principal'] = 'Informe o título.';
    }
    if (!$arqCat) {
        $errors['categoria_id'] = 'Informe a categoria.';
    }
    if (!$ehParish && !$tipo) {
        $errors['tipo_id'] = 'Informe o tipo de processo.';
    }

    $livroInformado = !empty($data['livro_id']) || trim($data['livro'] ?? '') !== '';
    if (($status === 'Arquivado' || $ehMorto) && (!$livroInformado || empty(trim($data['pagina'] ?? '')))) {
        $errors['localizacao'] = 'Para arquivar, informe livro e página.';
    }

    if ($ehParish) {
        if (trim($data['responsavel'] ?? '') === '') {
            $errors['responsavel'] = 'Informe o responsável pelo processo.';
        }
        if (empty($data['data_celebracao'])) {
            $errors['data_celebracao'] = 'Informe a data de conclusão.';
        }
        $ano = $data['ano_referencia'] ?? '';
        if ($ano === '' || $ano === null || (int)$ano <= 0) {
            $errors['ano_referencia'] = 'Informe o ano de referência.';
        }
        if (empty($data['armario_id'])) {
            $errors['armario_id'] = 'Selecione o armário.';
        }
        if (empty($data['livro_id'])) {
            $errors['livro_id'] = 'Selecione o livro.';
        }
        return array_merge($errors, secretaria_validar_taxa_arquivamento($pdo, $data, true, 0));
    }

    if ($tipo) {
        if (trim($data['responsavel'] ?? '') === '') {
            $errors['responsavel'] = 'Informe o responsável.';
        }
        $ano = $data['ano_referencia'] ?? '';
        if ($ano === '' || $ano === null || (int)$ano <= 0) {
            $errors['ano_referencia'] = 'Informe o ano de referência.';
        }
        if (empty($data['armario_id'])) {
            $errors['armario_id'] = 'Selecione o armário.';
        }
        if (empty($data['livro_id'])) {
            $errors['livro_id'] = 'Selecione o livro.';
        }
    }

    $requiresCelebration = secretaria_tipos_sacramento_com_taxa();
    if (in_array($tipo, $requiresCelebration, true)) {
        if (empty($data['data_celebracao'])) {
            $errors['data_celebracao'] = 'Informe a data da celebração.';
        }
        if ($tipo !== 'Crisma' && trim($data['celebrante'] ?? '') === '') {
            $errors['celebrante'] = 'Informe o celebrante.';
        }
    }

    if ($tipo === 'Casamento') {
        if (!secretaria_pessoa_nome($pessoas, 'noivo')) $errors['noivo'] = 'Informe o nome do noivo.';
        if (!secretaria_pessoa_nome($pessoas, 'noiva')) $errors['noiva'] = 'Informe o nome da noiva.';
        $estado = $data['estado_civil'] ?? '';
        $estadosValidos = $ehMorto
            ? ['Casados', 'Sem documentos']
            : ['Casados', 'Solteiros'];
        if (!in_array($estado, $estadosValidos, true)) {
            $errors['estado_civil'] = $ehMorto
                ? 'Informe o estado civil (Casados ou Sem documentos).'
                : 'Informe o estado civil (Casados ou Solteiros).';
        }
        if ($estado !== 'Sem documentos') {
            if (empty($data['data_casamento_civil'])) {
                $errors['data_casamento_civil'] = 'Informe a data do casamento civil.';
            } elseif (!empty($data['data_celebracao']) && !$ehMorto) {
                $erroCivil = secretaria_validar_data_casamento_civil($data['data_celebracao'], $data['data_casamento_civil']);
                if ($erroCivil) {
                    $errors['data_casamento_civil'] = $erroCivil;
                }
            }
        }
    } elseif ($tipo === 'Batismo Criança') {
        if ($nome === '') $errors['nome_principal'] = 'Informe o título.';
        if (!secretaria_pessoa_nome($pessoas, 'batizando')) {
            $errors['batizando'] = 'Informe o nome do(a) batizando(a).';
        }
        if (!secretaria_pessoa_nome($pessoas, 'pai') && !secretaria_pessoa_nome($pessoas, 'mae')) {
            $errors['pais'] = 'Informe pai ou mãe.';
        }
        if (!secretaria_pessoa_nome($pessoas, 'padrinho') && !secretaria_pessoa_nome($pessoas, 'madrinha')) {
            $errors['padrinhos'] = 'Informe padrinho ou madrinha.';
        }
    } elseif ($tipo === 'Batismo Adulto') {
        if (!secretaria_pessoa_nome($pessoas, 'batizando')) {
            $errors['batizando'] = 'Informe o nome do(a) batizando(a).';
        }
    } elseif ($tipo === 'Primeira Comunhão') {
        if (!secretaria_pessoa_nome($pessoas, 'catequizando')) {
            $errors['catequizando'] = 'Informe o nome do(a) catequizando(a).';
        }
    } elseif ($tipo === 'Crisma') {
        if (empty(trim($data['bispo'] ?? ''))) $errors['bispo'] = 'Informe o bispo celebrante.';
        if (!secretaria_pessoa_nome($pessoas, 'crismando')) {
            $errors['crismando'] = 'Informe o nome do(a) crismando(a).';
        }
        if (!secretaria_pessoa_nome($pessoas, 'padrinho') && !secretaria_pessoa_nome($pessoas, 'madrinha')) {
            $errors['padrinhos'] = 'Informe padrinho ou madrinha.';
        }
    }

    $tipoIdParaTaxa = secretaria_tipo_exige_taxa_sacramento($tipo) ? (int)($data['tipo_id'] ?? 0) : 0;

    return array_merge($errors, secretaria_validar_taxa_arquivamento($pdo, $data, false, $tipoIdParaTaxa));
}

/**
 * Casamento civil precisa ser:
 *  - no MESMO dia da celebração religiosa, OU
 *  - pelo menos 10 dias antes.
 * Não é permitido no intervalo (até 9 dias antes) nem depois da celebração.
 */
function secretaria_validar_data_casamento_civil(string $dataCelebracao, string $dataCivil): ?string {
    $cel = DateTime::createFromFormat('Y-m-d', substr($dataCelebracao, 0, 10));
    $civ = DateTime::createFromFormat('Y-m-d', substr($dataCivil, 0, 10));
    if (!$cel || !$civ) {
        return 'Datas inválidas.';
    }
    $cel->setTime(0, 0); $civ->setTime(0, 0);
    if ($civ == $cel) {
        return null;
    }
    if ($civ > $cel) {
        return 'Casamento civil não pode ser depois da celebração religiosa.';
    }
    $diff = (int)$cel->diff($civ)->days;
    if ($diff < 10) {
        return 'Casamento civil deve ocorrer no mesmo dia da celebração ou pelo menos 10 dias antes.';
    }
    return null;
}

function secretaria_tipo_nome(PDO $pdo, int $tipoId): ?string {
    if ($tipoId <= 0) return null;
    $stmt = $pdo->prepare("SELECT nome FROM secretaria_arquivo_tipos WHERE id = ?");
    $stmt->execute([$tipoId]);
    return $stmt->fetchColumn() ?: null;
}

function secretaria_pessoa_nome(array $pessoas, string $tipo): bool {
    foreach ($pessoas as $pessoa) {
        if (($pessoa['tipo_pessoa'] ?? '') === $tipo && trim($pessoa['nome'] ?? '') !== '') {
            return true;
        }
    }
    return false;
}

function secretaria_pessoas_salvar(PDO $pdo, int $arquivamentoId, array $pessoas): void {
    $pdo->prepare("DELETE FROM secretaria_arquivamento_pessoas WHERE arquivamento_id = ?")->execute([$arquivamentoId]);
    $stmt = $pdo->prepare("
        INSERT INTO secretaria_arquivamento_pessoas
            (arquivamento_id, tipo_pessoa, nome, cpf, telefone, email, observacao)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($pessoas as $pessoa) {
        if (trim($pessoa['nome'] ?? '') === '') {
            continue;
        }
        $stmt->execute([
            $arquivamentoId,
            $pessoa['tipo_pessoa'] ?? 'outro',
            $pessoa['nome'],
            $pessoa['cpf'] ?? null,
            $pessoa['telefone'] ?? null,
            $pessoa['email'] ?? null,
            $pessoa['observacao'] ?? null
        ]);
    }
}

function secretaria_pessoas_listar(PDO $pdo, int $arquivamentoId): array {
    $stmt = $pdo->prepare("SELECT * FROM secretaria_arquivamento_pessoas WHERE arquivamento_id = ? ORDER BY id");
    $stmt->execute([$arquivamentoId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function secretaria_criar_checklist(PDO $pdo, int $arquivamentoId, int $tipoId, ?int $categoriaArquivamentoId): void {
    $docs = secretaria_documentos_filtrados_escopo($pdo, secretaria_documentos_obrigatorios_por_tipo($pdo, $tipoId), $categoriaArquivamentoId);
    $insert = $pdo->prepare("
        INSERT INTO secretaria_arquivamento_checklist
            (arquivamento_id, documento_obrigatorio_id, nome_documento, grupo, obrigatorio, tipo_esperado, condicional, condicao_campo, condicao_valor)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($docs as $doc) {
        $insert->execute([
            $arquivamentoId,
            $doc['id'],
            $doc['nome'],
            $doc['grupo'],
            $doc['obrigatorio'],
            $doc['tipo_esperado'],
            $doc['condicional'],
            $doc['condicao_campo'],
            $doc['condicao_valor']
        ]);
    }
}

function secretaria_sincronizar_checklist(PDO $pdo, int $arquivamentoId, int $tipoId, ?int $categoriaArquivamentoId, bool $mudouEscopo): void {
    $docsValidos = secretaria_documentos_filtrados_escopo($pdo, secretaria_documentos_obrigatorios_por_tipo($pdo, $tipoId), $categoriaArquivamentoId);
    $idsPermitidos = array_column($docsValidos, 'id');

    if ($mudouEscopo) {
        $stmt = $pdo->prepare('SELECT id, documento_obrigatorio_id FROM secretaria_arquivamento_checklist WHERE arquivamento_id = ? AND ativo = 1');
        $stmt->execute([$arquivamentoId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $did = (int)$row['documento_obrigatorio_id'];
            if (!$did || !in_array($did, $idsPermitidos, true)) {
                $pdo->prepare('UPDATE secretaria_arquivamento_checklist SET ativo = 0 WHERE id = ?')->execute([(int)$row['id']]);
            }
        }
    }

    $pdo->prepare('
        UPDATE secretaria_arquivamento_checklist ch
        INNER JOIN secretaria_documentos_obrigatorios d ON d.id = ch.documento_obrigatorio_id
        SET ch.ativo = 0
        WHERE ch.arquivamento_id = ? AND d.tipo_id = ? AND d.ativo = 0
    ')->execute([$arquivamentoId, $tipoId]);

    $exists = $pdo->prepare('
        SELECT id FROM secretaria_arquivamento_checklist
        WHERE arquivamento_id = ? AND documento_obrigatorio_id = ?
        LIMIT 1
    ');
    $insert = $pdo->prepare('
        INSERT INTO secretaria_arquivamento_checklist
            (arquivamento_id, documento_obrigatorio_id, nome_documento, grupo, obrigatorio, tipo_esperado, condicional, condicao_campo, condicao_valor, ativo)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
    ');
    $reactivate = $pdo->prepare('
        UPDATE secretaria_arquivamento_checklist
        SET nome_documento = ?, grupo = ?, obrigatorio = ?, tipo_esperado = ?, condicional = ?, condicao_campo = ?, condicao_valor = ?, ativo = 1
        WHERE id = ?
    ');

    foreach ($docsValidos as $doc) {
        $exists->execute([$arquivamentoId, $doc['id']]);
        $checkId = $exists->fetchColumn();
        if ($checkId) {
            $reactivate->execute([
                $doc['nome'],
                $doc['grupo'],
                $doc['obrigatorio'],
                $doc['tipo_esperado'],
                $doc['condicional'],
                $doc['condicao_campo'],
                $doc['condicao_valor'],
                $checkId
            ]);
            continue;
        }
        $insert->execute([
            $arquivamentoId,
            $doc['id'],
            $doc['nome'],
            $doc['grupo'],
            $doc['obrigatorio'],
            $doc['tipo_esperado'],
            $doc['condicional'],
            $doc['condicao_campo'],
            $doc['condicao_valor']
        ]);
    }
}

function secretaria_checklist_listar(PDO $pdo, int $arquivamentoId): array {
    $stmt = $pdo->prepare("
        SELECT ch.*,
            COALESCE(axc.anexos_cnt, 0) AS anexos_total
        FROM secretaria_arquivamento_checklist ch
        LEFT JOIN (
            SELECT arquivamento_checklist_id, COUNT(*) AS anexos_cnt
            FROM secretaria_arquivamento_anexos
            WHERE ativo = 1
            GROUP BY arquivamento_checklist_id
        ) axc ON axc.arquivamento_checklist_id = ch.id
        WHERE ch.arquivamento_id = ? AND ch.ativo = 1
        ORDER BY ch.grupo, ch.id
    ");
    $stmt->execute([$arquivamentoId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function secretaria_checklist_recebido(PDO $pdo, array $data): array {
    $id = (int)($data['id'] ?? 0);
    $recebido = !empty($data['recebido']) ? 1 : 0;
    $stmt = $pdo->prepare("
        UPDATE secretaria_arquivamento_checklist
        SET recebido = ?, data_recebimento = ?, observacao = ?
        WHERE id = ? AND ativo = 1
    ");
    $stmt->execute([
        $recebido,
        $recebido ? ($data['data_recebimento'] ?? date('Y-m-d')) : null,
        $data['observacao'] ?? null,
        $id
    ]);
    $stmt = $pdo->prepare("SELECT arquivamento_id FROM secretaria_arquivamento_checklist WHERE id = ? AND ativo = 1");
    $stmt->execute([$id]);
    $arquivamentoId = (int)$stmt->fetchColumn();
    secretaria_atualizar_status_documentacao($pdo, $arquivamentoId);
    SecretariaAudit::log($pdo, 'arquivamento', $arquivamentoId, 'marcou documento como recebido', 'Atualizou checklist.');
    return ['id' => $id, 'arquivamento_id' => $arquivamentoId];
}

function secretaria_atualizar_status_documentacao(PDO $pdo, int $arquivamentoId): void {
    if ($arquivamentoId <= 0) {
        return;
    }
    $arq = $pdo->prepare("
        SELECT a.status, a.categoria_id, a.tipo_id, a.isencao_taxa, a.taxa_paga, t.nome tipo_nome
        FROM secretaria_arquivamentos a
        LEFT JOIN secretaria_arquivo_tipos t ON t.id = a.tipo_id
        WHERE a.id = ? AND a.ativo = 1
    ");
    $arq->execute([$arquivamentoId]);
    $row = $arq->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return;
    }
    $statusAtual = (string)$row['status'];
    if (in_array($statusAtual, ['Arquivado', 'Cancelado'], true)) {
        return;
    }
    $deadId = secretaria_dead_category_id($pdo);
    $catId = isset($row['categoria_id']) && $row['categoria_id'] !== '' ? (int)$row['categoria_id'] : null;
    if ($deadId && $catId === $deadId) {
        return;
    }
    $cond = secretaria_checklist_condition_sql('ch', 'a');
    $stmtPend = $pdo->prepare("
        SELECT COUNT(*)
        FROM secretaria_arquivamento_checklist ch
        INNER JOIN secretaria_arquivamentos a ON a.id = ch.arquivamento_id
        WHERE ch.arquivamento_id = ?
          AND ch.ativo = 1
          AND ch.obrigatorio = 1
          AND ch.recebido = 0
          AND {$cond}
    ");
    $stmtPend->execute([$arquivamentoId]);
    $pendentes = (int)$stmtPend->fetchColumn();
    $taxaPend = secretaria_arquivamento_taxa_pendente($pdo, $row);
    $novo = ($pendentes > 0 || $taxaPend) ? 'Documentação pendente' : 'Confirmado';
    if ($statusAtual !== $novo) {
        $pdo->prepare("UPDATE secretaria_arquivamentos SET status = ? WHERE id = ?")->execute([$novo, $arquivamentoId]);
    }
}

function secretaria_arquivamento_taxa_salvar(PDO $pdo, array $data): array {
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        Response::validation(['id' => 'Arquivamento inválido.']);
    }
    $view = secretaria_arquivamento_visualizar($pdo, $id);
    $a = $view['arquivamento'];
    $catParish = secretaria_parish_category_id($pdo);
    $catId = isset($a['categoria_id']) && $a['categoria_id'] !== '' ? (int)$a['categoria_id'] : null;
    if ($catParish && $catId === $catParish) {
        Response::validation(['taxa' => 'Documentos da paróquia não possuem taxa de sacramento.']);
    }
    $tipoId = (int)($a['tipo_id'] ?? 0);
    $tipoNome = secretaria_tipo_nome($pdo, $tipoId);
    if (!secretaria_tipo_exige_taxa_sacramento($tipoNome)) {
        Response::validation(['taxa' => 'Este tipo não possui taxa de sacramento.']);
    }
    if ((int)($a['taxa_paga'] ?? 0) === 1) {
        Response::validation(['taxa' => 'Taxa já registrada como paga.']);
    }
    if ((int)($a['isencao_taxa'] ?? 0) === 1) {
        Response::validation(['taxa' => 'Taxa já registrada como isenta.']);
    }

    $taxaData = [
        'tipo_id' => $tipoId,
        'isencao_taxa' => !empty($data['isencao_taxa']) ? 1 : 0,
        'batismo_coletivo' => !empty($data['batismo_coletivo']) ? 1 : 0,
        'taxa_paga' => !empty($data['taxa_paga']) ? 1 : 0,
        'data_pagamento' => $data['data_pagamento'] ?? null,
        'observacao_pagamento' => $data['observacao_pagamento'] ?? null,
    ];
    $errors = secretaria_validar_taxa_arquivamento($pdo, $taxaData, false, $tipoId);
    if ($errors) {
        Response::validation($errors);
    }

    if (!empty($taxaData['isencao_taxa'])) {
        $payload = [
            'isencao_taxa' => 1,
            'batismo_coletivo' => 0,
            'possui_taxa' => 0,
            'valor_taxa' => null,
            'taxa_paga' => 0,
            'data_pagamento' => null,
            'observacao_pagamento' => null,
        ];
    } else {
        if (!secretaria_tipo_batismo_dual_taxa($tipoNome)) {
            $taxaData['batismo_coletivo'] = 0;
        }
        $vc = secretaria_taxa_valor_efetivo(
            $pdo,
            $tipoId,
            $tipoNome,
            !empty($taxaData['batismo_coletivo'])
        );
        $payload = [
            'isencao_taxa' => 0,
            'batismo_coletivo' => (int)$taxaData['batismo_coletivo'],
            'possui_taxa' => 1,
            'valor_taxa' => ($vc !== null && (float)$vc > 0) ? $vc : null,
            'taxa_paga' => (int)$taxaData['taxa_paga'],
            'data_pagamento' => !empty($taxaData['taxa_paga']) ? ($taxaData['data_pagamento'] ?: date('Y-m-d')) : null,
            'observacao_pagamento' => !empty($taxaData['taxa_paga']) ? ($taxaData['observacao_pagamento'] ?? null) : null,
        ];
        if (!$payload['taxa_paga']) {
            $payload['data_pagamento'] = null;
            $payload['observacao_pagamento'] = null;
        }
    }

    $sets = implode(', ', array_map(fn($f) => "{$f} = ?", array_keys($payload)));
    $pdo->prepare("UPDATE secretaria_arquivamentos SET {$sets}, atualizado_por = ? WHERE id = ? AND ativo = 1")
        ->execute([...array_values($payload), secretaria_current_user_id(), $id]);
    SecretariaAudit::log($pdo, 'arquivamento', $id, 'atualizou taxa', 'Atualizou taxa do sacramento.', $a, $payload);
    secretaria_atualizar_status_documentacao($pdo, $id);

    return secretaria_arquivamento_visualizar($pdo, $id);
}

function secretaria_arquivamento_status(PDO $pdo, array $data): array {
    $id = (int)($data['id'] ?? 0);
    $status = $data['status'] ?? '';
    if (!in_array($status, secretaria_statuses(), true)) {
        Response::validation(['status' => 'Status inválido.']);
    }
    $stmtAtual = $pdo->prepare("
        SELECT a.status, a.pagina, a.livro_id, a.livro, a.categoria_id
        FROM secretaria_arquivamentos a
        WHERE a.id = ? AND a.ativo = 1
    ");
    $stmtAtual->execute([$id]);
    $atual = $stmtAtual->fetch(PDO::FETCH_ASSOC);
    if (!$atual) {
        Response::validation(['id' => 'Arquivamento não encontrado.']);
    }
    $statusAtual = (string)$atual['status'];
    $deadId = secretaria_dead_category_id($pdo);
    $catId = isset($atual['categoria_id']) && $atual['categoria_id'] !== '' ? (int)$atual['categoria_id'] : null;
    $ehMorto = $deadId && $catId === $deadId;

    if ($status === 'Arquivado') {
        if (!$ehMorto && $statusAtual !== 'Confirmado') {
            Response::validation(['status' => 'Somente registros confirmados podem ser arquivados.']);
        }
        $livroOk = !empty($atual['livro_id']) || trim((string)($atual['livro'] ?? '')) !== '';
        if (!$livroOk || trim((string)($atual['pagina'] ?? '')) === '') {
            Response::validation(['localizacao' => 'Para arquivar, informe livro e página.']);
        }
    }
    if ($status === 'Cancelado' && in_array($statusAtual, ['Arquivado', 'Cancelado'], true)) {
        Response::validation(['status' => 'Este registro não pode ser cancelado.']);
    }
    $pdo->prepare("UPDATE secretaria_arquivamentos SET status = ?, atualizado_por = ? WHERE id = ? AND ativo = 1")
        ->execute([$status, secretaria_current_user_id(), $id]);
    SecretariaAudit::log($pdo, 'arquivamento', $id, 'alterou status', 'Alterou status para ' . $status);
    return ['id' => $id, 'status' => $status];
}

function secretaria_anexo_upload(PDO $pdo): array {
    $checklistId = (int)($_POST['checklist_id'] ?? 0);
    if ($checklistId <= 0 || empty($_FILES['arquivo'])) {
        Response::validation(['arquivo' => 'Informe o documento e o arquivo.']);
    }
    $upload = SecretariaUpload::saveChecklistFile($_FILES['arquivo']);
    $stmt = $pdo->prepare("
        INSERT INTO secretaria_arquivamento_anexos
            (arquivamento_checklist_id, nome_original, caminho_arquivo, tipo_arquivo, tamanho, enviado_por)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $checklistId,
        $upload['nome_original'],
        $upload['caminho_arquivo'],
        $upload['tipo_arquivo'],
        $upload['tamanho'],
        secretaria_current_user_id()
    ]);
    $stmt = $pdo->prepare("SELECT arquivamento_id FROM secretaria_arquivamento_checklist WHERE id = ? AND ativo = 1");
    $stmt->execute([$checklistId]);
    $arquivamentoId = (int)$stmt->fetchColumn();
    SecretariaAudit::log($pdo, 'arquivamento', $arquivamentoId, 'anexou arquivo', 'Anexou documento ao checklist.');
    return ['id' => (int)$pdo->lastInsertId(), ...$upload];
}

function secretaria_anexos_listar(PDO $pdo, int $checklistId): array {
    $stmt = $pdo->prepare("SELECT * FROM secretaria_arquivamento_anexos WHERE arquivamento_checklist_id = ? AND ativo = 1 ORDER BY created_at DESC");
    $stmt->execute([$checklistId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function secretaria_anexo_download(PDO $pdo, int $id): void {
    $stmt = $pdo->prepare("
        SELECT ax.*
        FROM secretaria_arquivamento_anexos ax
        INNER JOIN secretaria_arquivamento_checklist ch ON ch.id = ax.arquivamento_checklist_id
        INNER JOIN secretaria_arquivamentos a ON a.id = ch.arquivamento_id
        WHERE ax.id = ? AND ax.ativo = 1 AND ch.ativo = 1 AND a.ativo = 1
    ");
    $stmt->execute([$id]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$file) {
        http_response_code(404);
        exit('Arquivo não encontrado.');
    }
    secretaria_send_file($file['caminho_arquivo'], $file['nome_original'], $file['tipo_arquivo']);
}

function secretaria_anexo_remover(PDO $pdo, array $data): array {
    $id = (int)($data['id'] ?? 0);
    $stmt = $pdo->prepare("
        SELECT ch.arquivamento_id
        FROM secretaria_arquivamento_anexos ax
        INNER JOIN secretaria_arquivamento_checklist ch ON ch.id = ax.arquivamento_checklist_id
        WHERE ax.id = ?
    ");
    $stmt->execute([$id]);
    $arquivamentoId = (int)$stmt->fetchColumn();
    $pdo->prepare("UPDATE secretaria_arquivamento_anexos SET ativo = 0 WHERE id = ?")->execute([$id]);
    if ($arquivamentoId > 0) {
        SecretariaAudit::log($pdo, 'arquivamento', $arquivamentoId, 'removeu anexo', 'Removeu anexo do checklist.');
    }
    return ['id' => $id];
}

function secretaria_send_file(string $relativePath, string $downloadName, string $mime): void {
    $secretariaRoot = realpath(__DIR__ . '/..');
    if ($secretariaRoot === false) {
        http_response_code(500);
        exit('Configuração inválida.');
    }
    secretaria_send_uploaded_file($secretariaRoot, $relativePath, $downloadName, $mime);
}

function secretaria_inscricoes_mes(PDO $pdo, array $filters): array {
    $filters['mes'] = $filters['mes'] ?? date('m');
    $filters['ano'] = $filters['ano'] ?? date('Y');
    return [
        'kpis' => secretaria_inscricoes_kpis($pdo, $filters),
        'registros' => secretaria_arquivamentos_listar($pdo, $filters)
    ];
}

function secretaria_inscricoes_kpis(PDO $pdo, array $filters): array {
    $mes = (int)($filters['mes'] ?? date('m'));
    $ano = (int)($filters['ano'] ?? date('Y'));
    [$iniMes, $fimMes] = secretaria_intervalo_mes_ano($mes, $ano);
    $stmt = $pdo->prepare("
        SELECT status, COUNT(*) total
        FROM secretaria_arquivamentos
        WHERE ativo = 1 AND data_celebracao >= ? AND data_celebracao <= ?
        GROUP BY status
    ");
    $stmt->execute([$iniMes, $fimMes]);
    $status = array_fill_keys(secretaria_statuses(), 0);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $status[$row['status']] = (int)$row['total'];
    }
    $stmt = $pdo->prepare("
        SELECT t.nome, COUNT(a.id) total
        FROM secretaria_arquivo_tipos t
        LEFT JOIN secretaria_arquivamentos a ON a.tipo_id = t.id AND a.ativo = 1
            AND a.data_celebracao >= ? AND a.data_celebracao <= ?
        GROUP BY t.id, t.nome
    ");
    $stmt->execute([$iniMes, $fimMes]);
    return [
        'total' => array_sum($status),
        'status' => $status,
        'por_tipo' => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ];
}

function secretaria_armarios_listar(PDO $pdo): array {
    return $pdo->query("SELECT * FROM secretaria_arquivo_armarios WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
}

function secretaria_armario_salvar(PDO $pdo, array $data): array {
    $nome = trim($data['nome'] ?? '');
    if ($nome === '') {
        Response::validation(['nome' => 'Informe o nome do armário.']);
    }
    $id = (int)($data['id'] ?? 0);
    if ($id > 0) {
        $anterior = $pdo->prepare("SELECT * FROM secretaria_arquivo_armarios WHERE id = ?");
        $anterior->execute([$id]);
        $dadosAnteriores = $anterior->fetch(PDO::FETCH_ASSOC);
        $pdo->prepare("UPDATE secretaria_arquivo_armarios SET nome = ?, descricao = ?, ativo = ? WHERE id = ?")
            ->execute([$nome, $data['descricao'] ?? null, !empty($data['ativo']) ? 1 : 0, $id]);
        SecretariaAudit::log($pdo, 'armario', $id, 'alterou armário', 'Atualizou cadastro de armário.', $dadosAnteriores, $data);
    } else {
        $pdo->prepare("INSERT INTO secretaria_arquivo_armarios (nome, descricao) VALUES (?, ?)")
            ->execute([$nome, $data['descricao'] ?? null]);
        $id = (int)$pdo->lastInsertId();
        SecretariaAudit::log($pdo, 'armario', $id, 'cadastrou armário', 'Cadastrou armário.', null, $data);
    }
    return ['id' => $id];
}

function secretaria_armario_remover(PDO $pdo, array $data): array {
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        Response::validation(['id' => 'Armário inválido.']);
    }
    $stmt = $pdo->prepare('SELECT * FROM secretaria_arquivo_armarios WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        Response::validation(['id' => 'Armário não encontrado.']);
    }
    $pdo->prepare('UPDATE secretaria_arquivo_armarios SET ativo = 0 WHERE id = ?')->execute([$id]);
    SecretariaAudit::log($pdo, 'armario', $id, 'excluiu armário', 'Desativou armário.', $row, $data);
    return ['id' => $id];
}

function secretaria_livros_listar(PDO $pdo): array {
    return $pdo->query("SELECT * FROM secretaria_arquivo_livros WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
}

function secretaria_livro_salvar(PDO $pdo, array $data): array {
    $nome = trim($data['nome'] ?? '');
    if ($nome === '') {
        Response::validation(['nome' => 'Informe o nome do livro.']);
    }
    $id = (int)($data['id'] ?? 0);
    if ($id > 0) {
        $anterior = $pdo->prepare("SELECT * FROM secretaria_arquivo_livros WHERE id = ?");
        $anterior->execute([$id]);
        $dadosAnteriores = $anterior->fetch(PDO::FETCH_ASSOC);
        $pdo->prepare("UPDATE secretaria_arquivo_livros SET nome = ?, descricao = ?, ativo = ? WHERE id = ?")
            ->execute([$nome, $data['descricao'] ?? null, !empty($data['ativo']) ? 1 : 0, $id]);
        SecretariaAudit::log($pdo, 'livro', $id, 'alterou livro', 'Atualizou cadastro de livro.', $dadosAnteriores, $data);
    } else {
        $pdo->prepare("INSERT INTO secretaria_arquivo_livros (nome, descricao) VALUES (?, ?)")
            ->execute([$nome, $data['descricao'] ?? null]);
        $id = (int)$pdo->lastInsertId();
        SecretariaAudit::log($pdo, 'livro', $id, 'cadastrou livro', 'Cadastrou livro.', null, $data);
    }
    return ['id' => $id];
}

function secretaria_livro_remover(PDO $pdo, array $data): array {
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        Response::validation(['id' => 'Livro inválido.']);
    }
    $stmt = $pdo->prepare('SELECT * FROM secretaria_arquivo_livros WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        Response::validation(['id' => 'Livro não encontrado.']);
    }
    $pdo->prepare('UPDATE secretaria_arquivo_livros SET ativo = 0 WHERE id = ?')->execute([$id]);
    SecretariaAudit::log($pdo, 'livro', $id, 'excluiu livro', 'Desativou livro.', $row, $data);
    return ['id' => $id];
}

function secretaria_taxas_sacramentos_salvar(PDO $pdo, array $data): array {
    $taxas = $data['taxas'] ?? null;
    if (!is_array($taxas)) {
        Response::validation(['taxas' => 'Envie a lista de taxas (taxas: [{ tipo_id, valor [, valor_coletivo] }, ...]).']);
    }
    foreach ($taxas as $row) {
        $tid = (int)($row['tipo_id'] ?? 0);
        if ($tid <= 0) {
            continue;
        }
        $nomeTipo = secretaria_tipo_nome($pdo, $tid);
        if (!secretaria_tipo_exige_taxa_sacramento($nomeTipo)) {
            continue;
        }
        $valor = isset($row['valor']) ? round((float)$row['valor'], 2) : 0;
        if ($valor < 0) {
            $valor = 0;
        }
        $valorCol = null;
        if (secretaria_tipo_batismo_dual_taxa($nomeTipo) && isset($row['valor_coletivo'])) {
            $raw = $row['valor_coletivo'];
            if ($raw !== '' && $raw !== null) {
                $valorCol = round((float)$raw, 2);
                if ($valorCol < 0) {
                    $valorCol = 0;
                }
                if ($valorCol === (float)0) {
                    $valorCol = 0;
                }
            }
        }
        $stmt = $pdo->prepare('SELECT id FROM secretaria_arquivo_taxas WHERE tipo_id = ? LIMIT 1');
        $stmt->execute([$tid]);
        $rid = $stmt->fetchColumn();
        if ($rid) {
            if (secretaria_tipo_batismo_dual_taxa($nomeTipo)) {
                $pdo->prepare('UPDATE secretaria_arquivo_taxas SET valor = ?, valor_coletivo = ?, ativo = 1 WHERE id = ?')->execute([
                    $valor,
                    $valorCol,
                    $rid
                ]);
            } else {
                $pdo->prepare('UPDATE secretaria_arquivo_taxas SET valor = ?, valor_coletivo = NULL, ativo = 1 WHERE id = ?')->execute([$valor, $rid]);
            }
        } else {
            if (secretaria_tipo_batismo_dual_taxa($nomeTipo)) {
                $pdo->prepare('INSERT INTO secretaria_arquivo_taxas (tipo_id, valor, valor_coletivo) VALUES (?, ?, ?)')->execute([$tid, $valor, $valorCol]);
            } else {
                $pdo->prepare('INSERT INTO secretaria_arquivo_taxas (tipo_id, valor) VALUES (?, ?)')->execute([$tid, $valor]);
            }
        }
    }
    return secretaria_taxas_sacramentos_listar($pdo);
}

/** Grupos de checklist por sacramento (alinhar com `secretaria_seed_documentos`). */
function secretaria_grupos_documento_obrigatorio(PDO $pdo, int $tipoId, ?int $categoriaId): array {
    $parishId = secretaria_parish_category_id($pdo);
    if ($parishId && $categoriaId === $parishId) {
        return ['Documentação da paróquia'];
    }
    $tipoNome = secretaria_tipo_nome($pdo, $tipoId) ?? '';
    $map = [
        'Casamento' => ['Noivo', 'Noiva', 'Civil', 'Padrinhos/Testemunhas'],
        'Batismo Criança' => ['Criança', 'Pais', 'Padrinhos'],
        'Batismo Adulto' => ['Batizando'],
        'Primeira Comunhão' => ['Catequizando', 'Responsável'],
        'Crisma' => ['Crismando', 'Condicional', 'Padrinho/Madrinha'],
    ];

    return $map[$tipoNome] ?? [];
}

function secretaria_documentos_obrigatorios(PDO $pdo, int $tipoId): array {
    $params = [];
    $where = 'WHERE d.ativo = 1';
    if ($tipoId > 0) {
        $where .= ' AND d.tipo_id = ?';
        $params[] = $tipoId;
    }
    $stmt = $pdo->prepare("
        SELECT d.*, t.nome tipo_nome
        FROM secretaria_documentos_obrigatorios d
        INNER JOIN secretaria_arquivo_tipos t ON t.id = d.tipo_id
        {$where}
        ORDER BY t.id, d.grupo, d.ordem, d.nome
    ");
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function secretaria_documento_obrigatorio_salvar(PDO $pdo, array $data): array {
    $id = (int)($data['id'] ?? 0);
    $cid = isset($data['categoria_id']) && $data['categoria_id'] !== '' ? (int)$data['categoria_id'] : null;
    $payload = [
        (int)($data['tipo_id'] ?? 0),
        $cid,
        trim($data['nome'] ?? ''),
        trim($data['grupo'] ?? ''),
        !empty($data['obrigatorio']) ? 1 : 0,
        $data['tipo_esperado'] ?? 'Qualquer',
        !empty($data['condicional']) ? 1 : 0,
        $data['condicao_campo'] ?? null,
        $data['condicao_valor'] ?? null,
        (int)($data['ordem'] ?? 0),
        !empty($data['ativo']) ? 1 : 0
    ];
    if (!$payload[0] || $payload[2] === '' || $payload[3] === '') {
        Response::validation(['documento' => 'Informe tipo, grupo e nome do documento.']);
    }
    $gruposPermitidos = secretaria_grupos_documento_obrigatorio($pdo, $payload[0], $cid);
    if ($gruposPermitidos && !in_array($payload[3], $gruposPermitidos, true)) {
        Response::validation(['grupo' => 'Grupo inválido para este sacramento ou escopo.']);
    }
    if ($payload[6]) {
        $camposValidos = ['estado_civil', 'status', 'possui_taxa'];
        if (!in_array($payload[7], $camposValidos, true) || trim((string)$payload[8]) === '') {
            Response::validation(['condicao' => 'Escolha o campo e o valor que tornam o documento condicional.']);
        }
    } else {
        $payload[7] = null;
        $payload[8] = null;
    }
    if ($id > 0) {
        $anterior = $pdo->prepare("SELECT * FROM secretaria_documentos_obrigatorios WHERE id = ?");
        $anterior->execute([$id]);
        $dadosAnteriores = $anterior->fetch(PDO::FETCH_ASSOC);
        if (!$dadosAnteriores) {
            Response::validation(['id' => 'Documento não encontrado.']);
        }
        $stmt = $pdo->prepare("
            UPDATE secretaria_documentos_obrigatorios
            SET tipo_id=?, categoria_id=?, nome=?, grupo=?, obrigatorio=?, tipo_esperado=?, condicional=?, condicao_campo=?, condicao_valor=?, ordem=?, ativo=?
            WHERE id=?
        ");
        $stmt->execute([...$payload, $id]);
        SecretariaAudit::log($pdo, 'documento_obrigatorio', $id, 'alterou documento obrigatório', 'Atualizou documento obrigatório.', $dadosAnteriores, $data);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO secretaria_documentos_obrigatorios
            (tipo_id, categoria_id, nome, grupo, obrigatorio, tipo_esperado, condicional, condicao_campo, condicao_valor, ordem, ativo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute($payload);
        $id = (int)$pdo->lastInsertId();
        SecretariaAudit::log($pdo, 'documento_obrigatorio', $id, 'cadastrou documento obrigatório', 'Cadastrou documento obrigatório.', null, $data);
    }
    secretaria_sincronizar_checklists_por_tipo($pdo, $payload[0]);
    return ['id' => $id];
}

function secretaria_documento_obrigatorio_remover(PDO $pdo, array $data): array {
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        Response::validation(['id' => 'Documento inválido.']);
    }
    $stmt = $pdo->prepare('SELECT * FROM secretaria_documentos_obrigatorios WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        Response::validation(['id' => 'Documento não encontrado.']);
    }
    $tipoId = (int)$row['tipo_id'];
    $pdo->prepare('UPDATE secretaria_documentos_obrigatorios SET ativo = 0 WHERE id = ?')->execute([$id]);
    SecretariaAudit::log($pdo, 'documento_obrigatorio', $id, 'excluiu documento obrigatório', 'Desativou documento obrigatório.', $row, $data);
    secretaria_sincronizar_checklists_por_tipo($pdo, $tipoId);
    return ['id' => $id];
}

function secretaria_sincronizar_checklists_por_tipo(PDO $pdo, int $tipoId): void {
    if ($tipoId <= 0) {
        return;
    }
    @set_time_limit(240);
    $stmt = $pdo->prepare('SELECT id, categoria_id FROM secretaria_arquivamentos WHERE tipo_id = ? AND ativo = 1');
    $stmt->execute([$tipoId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cat = isset($row['categoria_id']) && $row['categoria_id'] !== '' ? (int)$row['categoria_id'] : null;
        secretaria_sincronizar_checklist($pdo, (int)$row['id'], $tipoId, $cat, false);
        secretaria_atualizar_status_documentacao($pdo, (int)$row['id']);
    }
}

function secretaria_exportar_arquivamentos(PDO $pdo, array $filters, string $filename): void {
    $rows = array_map(function ($a) {
        $linhaNome = trim((string)($a['lista_subtitulo'] ?? '')) !== ''
            ? $a['lista_subtitulo']
            : ($a['responsavel'] ?? '');
        return [
            $a['nome_principal'],
            $a['categoria_nome'] ?? '',
            $a['tipo_nome'],
            $linhaNome,
            $a['data_celebracao'],
            $a['status'],
            $a['pendencias'],
            secretaria_arquivamento_livro_rotulo($a),
            $a['pagina']
        ];
    }, secretaria_arquivamentos_listar($pdo, $filters, false));
    CsvExporter::output($filename, ['Título', 'Categoria', 'Tipo', 'Participantes ou responsável', 'Data celebração', 'Status', 'Pendências', 'Livro', 'Página'], $rows);
}

function secretaria_historico_listar(PDO $pdo, string $entidadeTipo, int $entidadeId): array {
    $stmt = $pdo->prepare("
        SELECT h.*, u.username
        FROM secretaria_historicos h
        LEFT JOIN users u ON u.id = h.usuario_id
        WHERE h.entidade_tipo = ? AND h.entidade_id = ?
        ORDER BY h.created_at DESC
        LIMIT 100
    ");
    $stmt->execute([$entidadeTipo, $entidadeId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

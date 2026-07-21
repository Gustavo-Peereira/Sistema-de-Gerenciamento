<?php
/**
 * Contas a pagar da paróquia.
 */

function secretaria_contas_mes_referencia(array $filters): string {
    $mes = (int)($filters['mes'] ?? date('m'));
    $ano = (int)($filters['ano'] ?? date('Y'));
    $mes = max(1, min(12, $mes));
    return sprintf('%04d-%02d-01', $ano, $mes);
}

function secretaria_contas_normalizar_mes(?string $value): ?string {
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }
    if (preg_match('/^\d{4}-\d{2}$/', $value)) {
        return $value . '-01';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return substr($value, 0, 7) . '-01';
    }
    return null;
}

/**
 * Conta fixa repete indefinidamente; conta variável com `parcelas_total` > 1 repete
 * mensalmente por um número limitado de meses (parcelas), a partir de `mes_referente`.
 */
function secretaria_contas_vencimento_no_mes(string $dataVencimento, string $mesReferencia, bool $fixa, int $parcelasTotal = 1): string {
    $recorrente = $fixa || $parcelasTotal > 1;
    if (!$recorrente) {
        return $dataVencimento;
    }
    $dia = (int)date('d', strtotime($dataVencimento));
    $ultimoDia = (int)date('t', strtotime($mesReferencia));
    return date('Y-m-', strtotime($mesReferencia)) . str_pad((string)min($dia, $ultimoDia), 2, '0', STR_PAD_LEFT);
}

/** Número da parcela (1-based) exibida no mês filtrado, ou null se não for conta parcelada. */
function secretaria_contas_parcela_numero(string $mesReferente, string $mesReferencia, int $parcelasTotal): ?int {
    if ($parcelasTotal <= 1) {
        return null;
    }
    $inicio = new DateTime($mesReferente);
    $atual = new DateTime($mesReferencia);
    $diffMeses = ((int)$atual->format('Y') - (int)$inicio->format('Y')) * 12 + ((int)$atual->format('n') - (int)$inicio->format('n'));
    return max(1, min($parcelasTotal, $diffMeses + 1));
}

/**
 * Cláusulas WHERE comuns à listagem/dashboard (filtros de cadastro no mês).
 * Params na ordem: [mesReferencia fixa, mesReferencia variável (início), mesReferencia variável (fim), …opcionais (LIKE nome)].
 */
function secretaria_contas_where_padrao(array $filters, string $mesReferencia, bool $incluirFiltroStatus): array {
    $where = [
        'c.ativo = 1',
        '(
            (c.fixa = 1 AND c.mes_referente <= ?)
            OR (c.fixa = 0 AND ? >= c.mes_referente AND ? <= DATE_ADD(c.mes_referente, INTERVAL (COALESCE(c.parcelas_total, 1) - 1) MONTH))
        )',
    ];
    $params = [$mesReferencia, $mesReferencia, $mesReferencia];
    if (!empty($filters['nome'])) {
        $where[] = 'c.nome LIKE ?';
        $params[] = '%' . $filters['nome'] . '%';
    }
    if (($filters['tipo'] ?? '') === 'fixa') {
        $where[] = 'c.fixa = 1';
    } elseif (($filters['tipo'] ?? '') === 'variavel') {
        $where[] = 'c.fixa = 0';
    }
    if ($incluirFiltroStatus) {
        $st = $filters['status'] ?? '';
        if ($st === 'paga') {
            $where[] = 'p.id IS NOT NULL';
        } elseif ($st === 'pendente') {
            $where[] = 'p.id IS NULL';
        }
    }
    return [$where, $params];
}

/** Espelha secretaria_contas_vencimento_no_mes em SQL (MySQL). Dois placeholders iguais ao mês referência. */
function secretaria_contas_sql_vencimento_no_mes(): string {
    return '(CASE WHEN c.fixa = 0 AND COALESCE(c.parcelas_total, 1) <= 1 THEN c.data_vencimento ELSE '
        . 'DATE_ADD(DATE(?), INTERVAL (LEAST(DAY(c.data_vencimento), DAY(LAST_DAY(DATE(?)))) - 1) DAY) END)';
}

function secretaria_contas_preparar_linha(array $row, string $mesReferencia): array {
    $fixa = (int)($row['fixa'] ?? 0) === 1;
    $parcelasTotal = max(1, (int)($row['parcelas_total'] ?? 1));
    $paga = !empty($row['pagamento_id']);
    $vencimento = secretaria_contas_vencimento_no_mes($row['data_vencimento'], $mesReferencia, $fixa, $parcelasTotal);
    $hoje = date('Y-m-d');
    $limite = date('Y-m-d', strtotime('+10 days'));
    $alerta = (int)($row['alerta'] ?? 0) === 1 && !$paga && $vencimento >= $hoje && $vencimento <= $limite;
    $row['mes_referencia_exibicao'] = $mesReferencia;
    $row['vencimento_mes'] = $vencimento;
    $row['paga'] = $paga ? 1 : 0;
    $row['status'] = $paga ? 'Paga' : 'Pendente';
    $row['alerta_vencimento'] = $alerta ? 1 : 0;
    $row['parcelas_total'] = $parcelasTotal;
    $row['parcela_numero'] = $fixa ? null : secretaria_contas_parcela_numero($row['mes_referente'], $mesReferencia, $parcelasTotal);
    return $row;
}

function secretaria_contas_listar(PDO $pdo, array $filters, bool $useLimit = true): array {
    $mesReferencia = secretaria_contas_mes_referencia($filters);
    [$where, $wParams] = secretaria_contas_where_padrao($filters, $mesReferencia, true);
    $params = array_merge([$mesReferencia], $wParams);
    $limitSql = $useLimit ? ' LIMIT 300' : '';
    $stmt = $pdo->prepare("
        SELECT c.*, p.id pagamento_id, p.valor_pago, p.data_pagamento, p.observacao_pagamento,
               p.foto pagamento_foto, p.foto_nome_original pagamento_foto_nome_original
        FROM secretaria_contas_pagar c
        LEFT JOIN secretaria_contas_pagar_pagamentos p
          ON p.conta_id = c.id AND p.mes_referente = ?
        WHERE " . implode(' AND ', $where) . "
        ORDER BY c.fixa DESC, c.nome ASC
        {$limitSql}
    ");
    $stmt->execute($params);
    $rows = array_map(fn($row) => secretaria_contas_preparar_linha($row, $mesReferencia), $stmt->fetchAll(PDO::FETCH_ASSOC));
    return $rows;
}

function secretaria_contas_dashboard(PDO $pdo, array $filters): array {
    $mesReferencia = secretaria_contas_mes_referencia($filters);
    [$where, $wParams] = secretaria_contas_where_padrao($filters, $mesReferencia, true);
    $vencSql = secretaria_contas_sql_vencimento_no_mes();
    $params = array_merge(
        [$mesReferencia, $mesReferencia],
        [$mesReferencia],
        $wParams
    );
    $sql = "
        SELECT
            COALESCE(SUM(CASE WHEN p.id IS NULL THEN 1 ELSE 0 END), 0) AS a_pagar,
            COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN 1 ELSE 0 END), 0) AS pagas,
            COALESCE(SUM(CASE WHEN p.id IS NULL THEN c.valor ELSE 0 END), 0) AS valor_a_pagar,
            COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN COALESCE(p.valor_pago, c.valor) ELSE 0 END), 0) AS valor_pago,
            COALESCE(SUM(
                CASE
                    WHEN p.id IS NULL AND c.alerta = 1
                        AND {$vencSql} BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 10 DAY)
                    THEN 1 ELSE 0 END
            ), 0) AS proximas_vencimento
        FROM secretaria_contas_pagar c
        LEFT JOIN secretaria_contas_pagar_pagamentos p
            ON p.conta_id = c.id AND p.mes_referente = ?
        WHERE " . implode(' AND ', $where);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    return [
        'a_pagar' => (int)($row['a_pagar'] ?? 0),
        'pagas' => (int)($row['pagas'] ?? 0),
        'proximas_vencimento' => (int)($row['proximas_vencimento'] ?? 0),
        'valor_a_pagar' => round((float)($row['valor_a_pagar'] ?? 0), 2),
        'valor_pago' => round((float)($row['valor_pago'] ?? 0), 2),
    ];
}

function secretaria_contas_cadastros(PDO $pdo): array {
    $rows = $pdo->query("
        SELECT c.*, um.ultimo_pagamento
        FROM secretaria_contas_pagar c
        LEFT JOIN (
            SELECT conta_id, MAX(data_pagamento) AS ultimo_pagamento
            FROM secretaria_contas_pagar_pagamentos
            GROUP BY conta_id
        ) um ON um.conta_id = c.id
        WHERE c.ativo = 1
        ORDER BY c.fixa DESC, c.nome ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
    return [
        'fixas' => array_values(array_filter($rows, fn($row) => (int)$row['fixa'] === 1)),
        'variaveis' => array_values(array_filter($rows, fn($row) => (int)$row['fixa'] === 0)),
    ];
}

/**
 * Todas as ocorrências (mês a mês) vencidas e não pagas de contas ativas, independente do
 * filtro de mês da aba — considera fixa (recorrência indefinida) e variável parcelada
 * (recorrência limitada às parcelas), cada mês não pago e já vencido gera 1 linha.
 * Histórico limitado a `$limiteMesesPassado` meses para evitar iteração ilimitada em contas
 * fixas muito antigas.
 */
function secretaria_contas_vencidas(PDO $pdo, array $filters = [], int $limiteMesesPassado = 36): array {
    $hoje = date('Y-m-d');
    $mesAtual = date('Y-m-01');

    $where = ['c.ativo = 1'];
    $params = [];
    if (!empty($filters['nome'])) {
        $where[] = 'c.nome LIKE ?';
        $params[] = '%' . $filters['nome'] . '%';
    }
    if (($filters['tipo'] ?? '') === 'fixa') {
        $where[] = 'c.fixa = 1';
    } elseif (($filters['tipo'] ?? '') === 'variavel') {
        $where[] = 'c.fixa = 0';
    }
    $stmt = $pdo->prepare("SELECT c.* FROM secretaria_contas_pagar c WHERE " . implode(' AND ', $where) . " ORDER BY c.nome ASC");
    $stmt->execute($params);
    $contas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$contas) {
        return [];
    }

    $ids = array_map(fn($c) => (int)$c['id'], $contas);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pagStmt = $pdo->prepare("
        SELECT conta_id, mes_referente
        FROM secretaria_contas_pagar_pagamentos
        WHERE conta_id IN ({$placeholders})
    ");
    $pagStmt->execute($ids);
    $pagosPorConta = [];
    foreach ($pagStmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $pagosPorConta[(int)$p['conta_id']][] = date('Y-m-01', strtotime($p['mes_referente']));
    }

    $vencidas = [];
    foreach ($contas as $conta) {
        $fixa = (int)($conta['fixa'] ?? 0) === 1;
        $parcelasTotal = max(1, (int)($conta['parcelas_total'] ?? 1));
        $inicio = date('Y-m-01', strtotime($conta['mes_referente']));
        if ($inicio > $mesAtual) {
            continue;
        }
        if ($fixa) {
            $fimLimite = $mesAtual;
        } elseif ($parcelasTotal > 1) {
            $fimParcelas = date('Y-m-01', strtotime($inicio . ' +' . ($parcelasTotal - 1) . ' months'));
            $fimLimite = min($fimParcelas, $mesAtual);
        } else {
            $fimLimite = $inicio;
        }
        $inicioIteracao = max($inicio, date('Y-m-01', strtotime($mesAtual . ' -' . $limiteMesesPassado . ' months')));

        $pagos = $pagosPorConta[(int)$conta['id']] ?? [];
        $mesCursor = $inicioIteracao;
        while ($mesCursor <= $fimLimite) {
            if (!in_array($mesCursor, $pagos, true)) {
                $vencimento = secretaria_contas_vencimento_no_mes($conta['data_vencimento'], $mesCursor, $fixa, $parcelasTotal);
                if ($vencimento < $hoje) {
                    $vencidas[] = [
                        'id' => (int)$conta['id'],
                        'nome' => $conta['nome'],
                        'valor' => $conta['valor'],
                        'fixa' => $fixa ? 1 : 0,
                        'parcelas_total' => $parcelasTotal,
                        'parcela_numero' => $fixa ? null : secretaria_contas_parcela_numero($conta['mes_referente'], $mesCursor, $parcelasTotal),
                        'mes_referente' => $mesCursor,
                        'vencimento_mes' => $vencimento,
                        'dias_atraso' => (int)round((strtotime($hoje) - strtotime($vencimento)) / 86400),
                        'observacoes' => $conta['observacoes'],
                    ];
                }
            }
            $mesCursor = date('Y-m-01', strtotime($mesCursor . ' +1 month'));
        }
    }

    usort($vencidas, fn($a, $b) => $b['dias_atraso'] <=> $a['dias_atraso']);
    return array_slice($vencidas, 0, 500);
}

function secretaria_conta_salvar(PDO $pdo, array $data, ?array $foto = null): array {
    $errors = [];
    foreach (['nome', 'valor', 'data_vencimento', 'mes_referente'] as $field) {
        if (trim((string)($data[$field] ?? '')) === '') {
            $errors[$field] = 'Campo obrigatório.';
        }
    }
    $mesReferencia = secretaria_contas_normalizar_mes($data['mes_referente'] ?? null);
    if (!$mesReferencia) {
        $errors['mes_referente'] = 'Mês referente inválido.';
    }
    $fixa = !empty($data['fixa']) ? 1 : 0;
    $parcelasTotal = $fixa ? 1 : max(1, min(60, (int)($data['parcelas_total'] ?? 1)));
    if ($errors) {
        Response::validation($errors);
    }

    $id = (int)($data['id'] ?? 0);

    $alertExplicit = array_key_exists('alerta', $data);
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM secretaria_contas_pagar WHERE id = ? AND ativo = 1');
        $stmt->execute([$id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            Response::validation(['id' => 'Conta não encontrada.']);
        }
        $alerta = $alertExplicit ? (!empty($data['alerta']) ? 1 : 0) : (int)($existing['alerta'] ?? 1);
    } else {
        $alerta = $alertExplicit ? (!empty($data['alerta']) ? 1 : 0) : 1;
    }

    $payload = [
        trim((string)$data['nome']),
        (float)str_replace(',', '.', (string)$data['valor']),
        $fixa,
        $parcelasTotal,
        $data['data_vencimento'],
        $mesReferencia,
        $alerta,
        $data['observacoes'] ?? null,
        secretaria_current_user_id()
    ];

    $pdo->beginTransaction();
    try {
        if ($id > 0) {
            $old = $existing;
            $stmt = $pdo->prepare("
                UPDATE secretaria_contas_pagar
                SET nome=?, valor=?, fixa=?, parcelas_total=?, data_vencimento=?, mes_referente=?, alerta=?, observacoes=?, atualizado_por=?
                WHERE id=?
            ");
            $stmt->execute([...$payload, $id]);
            SecretariaAudit::log($pdo, 'conta_pagar', $id, 'alterou conta a pagar', 'Atualizou dados cadastrais da conta.', $old, $data);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO secretaria_contas_pagar
                    (nome, valor, fixa, parcelas_total, data_vencimento, mes_referente, alerta, observacoes, criado_por, atualizado_por)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([...$payload, secretaria_current_user_id()]);
            $id = (int)$pdo->lastInsertId();
            SecretariaAudit::log($pdo, 'conta_pagar', $id, 'cadastrou conta a pagar', 'Cadastrou conta a pagar.');
        }
        if ($foto && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            secretaria_conta_salvar_foto($pdo, $id, $foto, false);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id];
}

function secretaria_conta_pagar(PDO $pdo, array $data, ?array $foto = null): array {
    $errors = [];
    foreach (['conta_id', 'mes_referente', 'valor_pago', 'data_pagamento'] as $field) {
        if (trim((string)($data[$field] ?? '')) === '') {
            $errors[$field] = 'Campo obrigatório.';
        }
    }
    $mesReferencia = secretaria_contas_normalizar_mes($data['mes_referente'] ?? null);
    if (!$mesReferencia) {
        $errors['mes_referente'] = 'Mês referente inválido.';
    }
    if ($errors) {
        Response::validation($errors);
    }

    $contaId = (int)$data['conta_id'];
    $stmt = $pdo->prepare('SELECT * FROM secretaria_contas_pagar WHERE id = ? AND ativo = 1');
    $stmt->execute([$contaId]);
    $conta = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$conta) {
        throw new Exception('Conta não encontrada.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id FROM secretaria_contas_pagar_pagamentos WHERE conta_id = ? AND mes_referente = ? LIMIT 1');
        $stmt->execute([$contaId, $mesReferencia]);
        $pagamentoId = (int)$stmt->fetchColumn();
        $payload = [
            (float)str_replace(',', '.', (string)$data['valor_pago']),
            $data['data_pagamento'],
            $data['observacao_pagamento'] ?? null,
            secretaria_current_user_id()
        ];
        if ($pagamentoId > 0) {
            $stmt = $pdo->prepare("
                UPDATE secretaria_contas_pagar_pagamentos
                SET valor_pago=?, data_pagamento=?, observacao_pagamento=?, criado_por=?
                WHERE id=?
            ");
            $stmt->execute([...$payload, $pagamentoId]);
            SecretariaAudit::log($pdo, 'conta_pagar', $contaId, 'alterou pagamento', 'Atualizou pagamento da conta.');
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO secretaria_contas_pagar_pagamentos
                    (conta_id, mes_referente, valor_pago, data_pagamento, observacao_pagamento, criado_por)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$contaId, $mesReferencia, ...$payload]);
            $pagamentoId = (int)$pdo->lastInsertId();
            SecretariaAudit::log($pdo, 'conta_pagar', $contaId, 'registrou pagamento', 'Registrou pagamento da conta.');
        }
        if ($foto && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            secretaria_conta_salvar_foto($pdo, $pagamentoId, $foto, true);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $pagamentoId];
}

function secretaria_conta_salvar_foto(PDO $pdo, int $id, array $foto, bool $pagamento): array {
    $upload = $pagamento
        ? SecretariaUpload::saveContaPagarPagamentoFoto($foto)
        : SecretariaUpload::saveContaPagarFoto($foto);
    $table = $pagamento ? 'secretaria_contas_pagar_pagamentos' : 'secretaria_contas_pagar';
    $stmt = $pdo->prepare("
        UPDATE {$table}
        SET foto = ?, foto_nome_original = ?, foto_tipo = ?, foto_tamanho = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $upload['caminho_arquivo'],
        $upload['nome_original'],
        $upload['tipo_arquivo'],
        $upload['tamanho'],
        $id
    ]);
    return $upload;
}

function secretaria_contas_logs_query(PDO $pdo, array $filters, int $limit = 100): array {
    $where = ['1=1'];
    $params = [];
    if (!empty($filters['mes']) && !empty($filters['ano'])) {
        $mesReferencia = secretaria_contas_mes_referencia($filters);
        $where[] = 'p.mes_referente = ?';
        $params[] = $mesReferencia;
    }
    if (!empty($filters['nome'])) {
        $where[] = 'c.nome LIKE ?';
        $params[] = '%' . $filters['nome'] . '%';
    }
    $buscaLogs = trim((string)($filters['busca_logs'] ?? ''));
    if ($buscaLogs !== '') {
        $term = '%' . $buscaLogs . '%';
        $where[] = '(c.nome LIKE ? OR IFNULL(p.observacao_pagamento,\'\') LIKE ? OR IFNULL(u.username,\'\') LIKE ? OR CAST(p.valor_pago AS CHAR) LIKE ?)';
        array_push($params, $term, $term, $term, $term);
    }
    $limit = max(1, min(10000, $limit));
    $stmt = $pdo->prepare("
        SELECT p.*, c.nome conta_nome, c.fixa, u.username
        FROM secretaria_contas_pagar_pagamentos p
        INNER JOIN secretaria_contas_pagar c ON c.id = p.conta_id
        LEFT JOIN users u ON u.id = p.criado_por
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.data_pagamento DESC, p.created_at DESC
        LIMIT {$limit}
    ");
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function secretaria_contas_logs(PDO $pdo, array $filters): array {
    return secretaria_contas_logs_query($pdo, $filters, 100);
}

function secretaria_contas_exportar_mes(PDO $pdo, array $filters): void {
    $rows = secretaria_contas_listar($pdo, $filters, false);
    $out = array_map(static function (array $r): array {
        return [
            $r['nome'] ?? '',
            (int)($r['fixa'] ?? 0) === 1 ? 'Fixa' : 'Variável',
            !empty($r['parcela_numero']) ? ($r['parcela_numero'] . '/' . $r['parcelas_total']) : '-',
            isset($r['valor']) ? number_format((float)$r['valor'], 2, ',', '.') : '',
            $r['vencimento_mes'] ?? $r['data_vencimento'] ?? '',
            $r['mes_referencia_exibicao'] ?? $r['mes_referente'] ?? '',
            $r['status'] ?? '',
            $r['data_pagamento'] ?? '',
            isset($r['valor_pago']) && $r['valor_pago'] !== '' && $r['valor_pago'] !== null
                ? number_format((float)$r['valor_pago'], 2, ',', '.') : '',
            $r['observacao_pagamento'] ?? '',
            $r['observacoes'] ?? '',
        ];
    }, $rows);
    CsvExporter::output(
        'contas_a_pagar_posicao_mes.csv',
        ['Conta', 'Tipo', 'Parcela', 'Valor', 'Vencimento', 'Mês referente', 'Status', 'Data pagamento', 'Valor pago', 'Obs. pagamento', 'Obs. cadastro'],
        $out
    );
}

function secretaria_contas_exportar_logs_csv(PDO $pdo, array $filters): void {
    $rows = secretaria_contas_logs_query($pdo, $filters, 10000);
    $out = array_map(static function (array $row): array {
        return [
            $row['data_pagamento'] ?? '',
            $row['conta_nome'] ?? '',
            (int)($row['fixa'] ?? 0) === 1 ? 'Fixa' : 'Variável',
            isset($row['valor_pago']) ? number_format((float)$row['valor_pago'], 2, ',', '.') : '',
            $row['mes_referente'] ?? '',
            $row['observacao_pagamento'] ?? '',
            $row['username'] ?? '',
            $row['created_at'] ?? '',
        ];
    }, $rows);
    CsvExporter::output(
        'contas_a_pagar_historico_pagamentos.csv',
        ['Data pagamento', 'Conta', 'Tipo', 'Valor pago', 'Mês referente', 'Observação', 'Usuário', 'Registrado em'],
        $out
    );
}

function secretaria_conta_download_foto(PDO $pdo, int $id, string $tipo): void {
    $table = $tipo === 'pagamento' ? 'secretaria_contas_pagar_pagamentos' : 'secretaria_contas_pagar';
    $stmt = $pdo->prepare("SELECT foto, foto_nome_original, foto_tipo FROM {$table} WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row['foto'])) {
        http_response_code(404);
        exit('Foto não encontrada.');
    }
    $root = realpath(__DIR__ . '/..');
    secretaria_send_uploaded_file($root, $row['foto'], $row['foto_nome_original'] ?: 'conta_pagar.jpg', $row['foto_tipo'] ?: 'image/jpeg');
}
?>

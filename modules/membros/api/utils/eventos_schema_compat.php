<?php
/**
 * Compatibilidade de schema: membros_eventos pode ter horario OU hora_inicio (bases antigas).
 */

/** @param string $table Whitelist: membros_eventos | membros_eventos_pastorais */
function eventos_schema_listar_campos(PDO $pdo, string $table): array
{
    $allowed = ['membros_eventos', 'membros_eventos_pastorais'];
    if (!in_array($table, $allowed, true)) {
        return [];
    }
    $stmt = $pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '`');
    if (!$stmt) {
        return [];
    }

    return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
}

/**
 * Expressão SQL (alias.col) para exibir horário em SELECT.
 */
function eventos_schema_expr_horario(PDO $pdo, string $table, string $alias): string
{
    $fields = eventos_schema_listar_campos($pdo, $table);
    $p = $alias . '.';
    $hasH = in_array('horario', $fields, true);
    $hasHi = in_array('hora_inicio', $fields, true);

    if ($hasH && $hasHi) {
        return "COALESCE({$p}horario, {$p}hora_inicio)";
    }
    if ($hasH) {
        return "{$p}horario";
    }
    if ($hasHi) {
        return "{$p}hora_inicio";
    }

    return 'NULL';
}

/**
 * True se membros_eventos_pastorais usa N:N (coluna evento_id apontando para membros_eventos).
 */
function eventos_schema_junction_pastorais(PDO $pdo): bool
{
    return in_array('evento_id', eventos_schema_listar_campos($pdo, 'membros_eventos_pastorais'), true);
}

/**
 * Coluna física de horário em uma tabela (horario ou hora_inicio).
 */
function eventos_schema_coluna_horario_tabela(PDO $pdo, string $table): ?string
{
    $fields = eventos_schema_listar_campos($pdo, $table);
    if (in_array('horario', $fields, true)) {
        return 'horario';
    }
    if (in_array('hora_inicio', $fields, true)) {
        return 'hora_inicio';
    }

    return null;
}

/**
 * Nome da coluna física para gravar horário em membros_eventos (INSERT/UPDATE), ou null se não houver.
 */
function eventos_schema_coluna_horario_membros_eventos(PDO $pdo): ?string
{
    return eventos_schema_coluna_horario_tabela($pdo, 'membros_eventos');
}

/**
 * Base híbrida: tabela N:N com colunas legadas (nome, data_evento) ainda presentes.
 */
function eventos_schema_hibrido_pastorais(PDO $pdo): bool
{
    $fields = eventos_schema_listar_campos($pdo, 'membros_eventos_pastorais');

    return in_array('evento_id', $fields, true)
        && in_array('nome', $fields, true)
        && in_array('data_evento', $fields, true);
}

/**
 * Condição SQL para linhas legadas órfãs (sem vínculo em membros_eventos).
 */
function eventos_schema_sql_fat_orfa(string $alias = 'e'): string
{
    return "({$alias}.evento_id IS NULL OR {$alias}.evento_id = '')"
        . " AND {$alias}.nome IS NOT NULL AND TRIM({$alias}.nome) != ''"
        . " AND {$alias}.data_evento IS NOT NULL AND {$alias}.data_evento > '0000-00-00'";
}

/**
 * Normaliza data para chave Y-m-d (calendário).
 */
function eventos_schema_normalizar_data($data): ?string
{
    if ($data === null || $data === '') {
        return null;
    }

    $s = (string) $data;
    if ($s === '0000-00-00' || str_starts_with($s, '0000-00-00')) {
        return null;
    }

    if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $s, $m)) {
        return $m[1];
    }

    return null;
}

/**
 * Resolve ano/mês do calendário e intervalo de datas do mês.
 *
 * @return array{ano: int, mes: int, inicio: string, fim: string}
 */
function eventos_schema_periodo_calendario(?int $ano, ?int $mes): array
{
    $anoAtual = (int) date('Y');
    $mesAtual = (int) date('n');
    $ano = ($ano !== null && $ano >= 1970 && $ano <= 2100) ? $ano : $anoAtual;
    $mes = ($mes !== null && $mes >= 1 && $mes <= 12) ? $mes : $mesAtual;
    $inicio = sprintf('%04d-%02d-01', $ano, $mes);
    $fim = date('Y-m-t', strtotime($inicio));

    return ['ano' => $ano, 'mes' => $mes, 'inicio' => $inicio, 'fim' => $fim];
}

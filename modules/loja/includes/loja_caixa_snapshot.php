<?php
/**
 * Agregação de vendas por caixa (tipos normalizados: LOWER(TRIM(Tipo_venda))).
 * Mantido em PHP para reutilizar a mesma lógica ao fechar o caixa (snapshot).
 */

/**
 * @return array{
 *   total_dinheiro: float,
 *   total_credito: float,
 *   total_debito: float,
 *   total_pix: float,
 *   total_cortesia: float,
 *   total_cartao: float,
 *   total_outros: float,
 *   total_geral: float,
 *   total_vendas: int
 * }
 */
function loja_caixa_agregar_vendas(PDO $pdo, int $caixaId): array
{
    $sql = "
        SELECT
            COALESCE(SUM(CASE
                WHEN (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'dinheiro'
                THEN v.valor_total ELSE 0 END), 0) AS total_dinheiro,
            COALESCE(SUM(CASE
                WHEN (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'credito'
                THEN v.valor_total ELSE 0 END), 0) AS total_credito,
            COALESCE(SUM(CASE
                WHEN (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'debito'
                THEN v.valor_total ELSE 0 END), 0) AS total_debito,
            COALESCE(SUM(CASE
                WHEN (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'pix'
                THEN v.valor_total ELSE 0 END), 0) AS total_pix,
            COALESCE(SUM(CASE
                WHEN (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'cortesia'
                THEN v.valor_total ELSE 0 END), 0) AS total_cortesia,
            COALESCE(SUM(CASE
                WHEN (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) IN ('cartao','saldo')
                THEN v.valor_total ELSE 0 END), 0) AS total_cartao,
            COALESCE(SUM(CASE
                WHEN (v.estornada IS NULL OR v.estornada = 0)
                 AND LOWER(TRIM(COALESCE(v.Tipo_venda, ''))) <> ''
                 AND LOWER(TRIM(v.Tipo_venda)) NOT IN ('dinheiro','credito','debito','pix','cortesia','cartao','saldo')
                THEN v.valor_total ELSE 0 END), 0) AS total_outros,
            COALESCE(SUM(CASE
                WHEN (v.estornada IS NULL OR v.estornada = 0) THEN v.valor_total ELSE 0 END), 0) AS total_geral,
            COALESCE(COUNT(CASE WHEN (v.estornada IS NULL OR v.estornada = 0) THEN 1 END), 0) AS total_vendas
        FROM loja_vendas v
        WHERE v.caixa_id = ?
    ";
    $st = $pdo->prepare($sql);
    $st->execute([$caixaId]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];

    return [
        'total_dinheiro' => (float) ($row['total_dinheiro'] ?? 0),
        'total_credito'  => (float) ($row['total_credito'] ?? 0),
        'total_debito'   => (float) ($row['total_debito'] ?? 0),
        'total_pix'      => (float) ($row['total_pix'] ?? 0),
        'total_cortesia' => (float) ($row['total_cortesia'] ?? 0),
        'total_cartao'   => (float) ($row['total_cartao'] ?? 0),
        'total_outros'   => (float) ($row['total_outros'] ?? 0),
        'total_geral'    => (float) ($row['total_geral'] ?? 0),
        'total_vendas'   => (int) ($row['total_vendas'] ?? 0),
    ];
}

/**
 * @return array{total_sangrias: float, total_suprimentos: float}
 */
function loja_caixa_agregar_movimentos(PDO $pdo, int $caixaId): array
{
    $st = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN tipo = 'sangria' THEN valor ELSE 0 END), 0) AS total_sangrias,
            COALESCE(SUM(CASE WHEN tipo = 'suprimento' THEN valor ELSE 0 END), 0) AS total_suprimentos
        FROM loja_caixa_movimentos
        WHERE caixa_id = ?
    ");
    $st->execute([$caixaId]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];

    return [
        'total_sangrias'     => (float) ($row['total_sangrias'] ?? 0),
        'total_suprimentos'  => (float) ($row['total_suprimentos'] ?? 0),
    ];
}

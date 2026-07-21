<?php
/**
 * Modelo de pagamento São Pedro Store / SP Store (especificação híbrida).
 *
 * Regras acordadas para o módulo PHP:
 * - Pré-pago (saldo no cartão): debita `loja_saldos_cartao`, grava `loja_vendas.Tipo_venda = 'cartao'`
 *   via API `api/processar_venda.php`. Vincula `caixa_id` quando existir caixa aberto (conferência).
 * - Venda direta no caixa (dinheiro, PIX, débito, crédito, cortesia): `api/finalizar_venda.php`,
 *   exige caixa aberto; não debita saldo do cartão (exceto se futuramente unificar fluxos).
 * - Multipagamento (várias formas numa única venda): ainda não implementado no PDV; tabela
 *   `loja_venda_formas_pagamento` está na migração `migracao_loja_sp_store_plano.sql` para evolução.
 *
 * Não usar o PWA Dexie como fonte de verdade; este arquivo documenta o contrato servidor.
 */

/** Formas aceitas em finalizar_venda (caixa) — valores normalizados em minúsculas. */
const LOJA_TIPOS_VENDA_CAIXA = ['dinheiro', 'pix', 'debito', 'credito', 'cortesia'];

/** Débito de saldo cartão (processar_venda). */
const LOJA_TIPO_VENDA_CARTAO_SALDO = 'cartao';

function loja_normalizar_tipo_venda(string $tipo): string
{
    return strtolower(trim($tipo));
}

function loja_tipo_venda_caixa_valido(string $tipo): bool
{
    return in_array(loja_normalizar_tipo_venda($tipo), LOJA_TIPOS_VENDA_CAIXA, true);
}

/**
 * ID do caixa aberto mais recente, ou null.
 */
function loja_obter_caixa_aberto_id(PDO $pdo): ?int
{
    $st = $pdo->query("SELECT id FROM loja_caixas WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
    if (!$st) {
        return null;
    }
    $id = $st->fetchColumn();
    return $id !== false ? (int) $id : null;
}

/**
 * Resumo para diagnóstico / painel interno (opcional).
 */
function loja_resumo_modelo_pagamento(): array
{
    return [
        'fonte_verdade' => 'MySQL (GerencialParoq)',
        'pre_pago' => [
            'endpoint' => 'api/processar_venda.php',
            'tipo_venda' => LOJA_TIPO_VENDA_CARTAO_SALDO,
            'efeito' => 'Debita loja_saldos_cartao; histórico em loja_historico_saldo',
        ],
        'caixa' => [
            'endpoint' => 'api/finalizar_venda.php',
            'tipos' => LOJA_TIPOS_VENDA_CAIXA,
            'efeito' => 'Registra venda no caixa aberto; ajusta trocos se dinheiro',
        ],
        'multipagamento' => [
            'status' => 'previsto_em_loja_venda_formas_pagamento',
        ],
    ];
}

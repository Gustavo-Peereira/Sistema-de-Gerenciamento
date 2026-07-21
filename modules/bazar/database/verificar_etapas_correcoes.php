<?php
/**
 * Verificação mínima pós-deploy: coluna troco_dado + coluna audit create_at.
 * Uso (na pasta atual): php verificar_etapas_correcoes.php
 */
declare(strict_types=1);

$base = dirname(__DIR__);
require_once $base . '/includes/conexao.php';

exit(main($pdo) ? 0 : 1);

function main(PDO $pdo): bool
{
    echo "=== Verificação Bazar (etapas de correção) ===\n\n";

    $ok = true;

    $c = $pdo->query("SHOW COLUMNS FROM bazar_vendas LIKE 'troco_dado'")->fetch(PDO::FETCH_ASSOC);
    if ($c) {
        echo "Etapa 1: OK — coluna bazar_vendas.troco_dado existe ({$c['Type']})\n";
    } else {
        echo "Etapa 1: FALHA — rode migracao_bazar_vendas_troco_dado.sql antes de usar o PDV com troco revisado.\n";
        $ok = false;
    }

    $hc = $pdo->query(
        'SHOW FULL COLUMNS FROM bazar_historico_transacoes_sistema WHERE Field = ' . $pdo->quote('create_at')
    )->fetch(PDO::FETCH_ASSOC);

    if ($hc) {
        $extra = strtolower((string)$hc['Extra']);
        if (strpos($extra, 'on update') !== false) {
            echo "Etapa 4: AVISO — create_at em bazar_historico_transacoes_sistema ainda tem ON UPDATE. Rode migracao_bazar_hist_trans_create_at.sql\n";
            $ok = false;
        } else {
            echo "Etapa 4: OK — create_at sem ON UPDATE indesejado (Extra: " . trim($extra ?: 'none') . ")\n";
        }
    } else {
        echo "Etapa 4: IGNORADO — coluna create_at não encontrada (schema antigo).\n";
    }

    echo "\n" . ($ok ? "Resultado global: PASS\n" : "Resultado global: REVISAR ACIMA\n");
    return $ok;
}

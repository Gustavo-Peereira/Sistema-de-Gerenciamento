<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';

verificarPermissao('visualizar_relatorios');

$data_ini = $_GET['data_ini'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');

$stmt = $pdo->prepare("
    SELECT v.id_venda, v.data_venda, v.Tipo_venda, v.valor_total, v.Atendente, v.estornada
    FROM loja_vendas v
    WHERE DATE(v.data_venda) BETWEEN ? AND ?
    ORDER BY v.data_venda ASC, v.id_venda ASC
");
$stmt->execute([$data_ini, $data_fim]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$filename = 'relatorio_vendas_' . $data_ini . '_' . $data_fim . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
fputcsv($out, ['id_venda', 'data_venda', 'Tipo_venda', 'valor_total', 'Atendente', 'estornada'], ';');
foreach ($rows as $r) {
    fputcsv($out, [
        $r['id_venda'],
        $r['data_venda'],
        $r['Tipo_venda'],
        $r['valor_total'],
        $r['Atendente'],
        $r['estornada'],
    ], ';');
}
fclose($out);
exit;

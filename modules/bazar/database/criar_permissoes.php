<?php
/**
 * Insere permissões padrão e vincula ao grupo Administrador.
 * Rode após criar_admin.php ou database.sql.
 */

require_once __DIR__ . '/../../../config/database_connection.php';

$pdo = DatabaseConnection::getInstance()->getConnection();

$permissoes_padrao = [
    ['visualizar_dashboard', 'Visualizar o painel principal'],
    ['visualizar_relatorios', 'Visualizar relatórios de vendas'],
    ['visualizar_calendario', 'Visualizar calendário'],
    ['gerenciar_eventos_agenda', 'Gerenciar eventos na agenda Membros (pastoral configurada)'],
    ['gerenciar_categorias', 'Gerenciar categorias'],
    ['gerenciar_produtos', 'Gerenciar produtos'],
    ['ajustar_estoque', 'Ajustes de estoque'],
    ['gerenciar_vendas', 'Vendas e histórico'],
    ['vendas_mobile', 'Acesso opcional ao PDV no navegador'],
    ['api_finalizar_venda', 'API finalizar venda'],
    ['api_processar_venda', 'API processar venda (compatibilidade)'],
    ['visualizar_caixa', 'Visualizar e operar caixa'],
    ['abrir_caixa', 'Abrir caixa'],
    ['fechar_caixa', 'Fechar caixa'],
    ['gerenciar_caixas', 'Relatório de caixas'],
    ['gerenciar_usuarios', 'Gerenciar usuários'],
    ['gerenciar_grupos', 'Gerenciar grupos'],
    ['gerenciar_permissoes', 'Gerenciar permissões'],
    ['estornar_vendas', 'Estornar vendas'],
];

$inseridos = 0;
$existentes = 0;

$chk = $pdo->prepare('SELECT COUNT(*) FROM bazar_permissoes WHERE nome = ?');
$ins = $pdo->prepare('INSERT INTO bazar_permissoes (nome, descricao, pagina) VALUES (?, ?, ?)');

foreach ($permissoes_padrao as [$nome, $descricao]) {
    $chk->execute([$nome]);
    if ($chk->fetchColumn() == 0) {
        $ins->execute([$nome, $descricao, '']);
        $inseridos++;
    } else {
        $existentes++;
    }
}

$grupo_id = $pdo->query("SELECT id FROM bazar_grupos WHERE nome = 'Administrador' LIMIT 1")->fetchColumn();

if ($grupo_id) {
    $stmt_link = $pdo->prepare('INSERT IGNORE INTO bazar_grupos_permissoes (grupo_id, permissao_id) VALUES (?, ?)');
    foreach ($pdo->query('SELECT id FROM bazar_permissoes')->fetchAll(PDO::FETCH_COLUMN) as $perm_id) {
        $stmt_link->execute([(int) $grupo_id, (int) $perm_id]);
    }
}

?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Permissões — Bazar</title></head>
<body style="font-family:system-ui;max-width:700px;margin:40px auto;">
<h1>Bazar — permissões</h1>
<p>Inseridas: <?= (int)$inseridos ?> · Já existentes: <?= (int)$existentes ?></p>
<p><a href="../login.php">Ir ao login</a></p>
</body></html>

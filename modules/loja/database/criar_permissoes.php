<?php
/**
 * Script para inserir as permissões padrão do módulo São Pedro Store.
 * Execute APÓS criar_tabelas.php e criar_admin.php.
 * URL: http://localhost/PROJETOS/GerencialParoq/modules/loja/database/criar_permissoes.php
 */

require_once __DIR__ . '/../../../config/database_connection.php';

$pdo = DatabaseConnection::getInstance()->getConnection();

$permissoes_padrao = [
    // Dashboard e relatórios
    ['visualizar_dashboard',         'Visualizar o painel principal'],
    ['visualizar_relatorios',        'Visualizar relatórios de vendas'],

    // Categorias e produtos
    ['gerenciar_categorias',         'Criar, editar e excluir categorias'],
    ['gerenciar_produtos',           'Criar, editar e excluir produtos'],
    ['ajustar_estoque',              'Realizar ajustes manuais de estoque'],

    // Pessoas
    ['gerenciar_pessoas',            'Criar e editar clientes/pessoas'],

    // Saldos e cartões
    ['gerenciar_transacoes',         'Adicionar crédito e débito em saldos'],
    ['consultar_saldo',              'Consultar saldo de cartões'],
    ['gerenciar_cartoes',            'Gerar e alocar cartões QR'],
    ['alocar_cartao',                'Alocar cartões a clientes'],
    ['gerar_cartoes',                'Gerar novos cartões QR'],

    // Vendas
    ['gerenciar_vendas',             'Realizar e visualizar vendas desktop'],
    ['visualizar_vendas',            'Visualizar histórico de vendas'],
    ['vendas_mobile',                'Acessar PDV mobile'],
    ['estornar_vendas',              'Estornar vendas realizadas'],
    ['realizar_vendas',              'Realizar vendas desktop (cartão/QR)'],

    // Caixa
    ['visualizar_caixa',             'Visualizar e operar caixa'],
    ['gerenciar_caixa',              'Abrir e fechar caixa'],

    // Usuários e RBAC
    ['gerenciar_usuarios',           'Criar e editar usuários do sistema'],
    ['gerenciar_grupos',             'Gerenciar grupos de acesso'],
    ['gerenciar_permissoes',         'Gerenciar permissões do sistema'],

    // WhatsApp
    ['gerenciar_contatos_whatsapp',  'Gerenciar contatos WhatsApp'],
    ['visualizar_auditoria',         'Visualizar log de auditoria (ações críticas)'],

    ['gerenciar_fornecedores',       'Cadastrar e editar fornecedores'],
    ['gerenciar_encomendas',         'Gerenciar encomendas e recados'],
    ['visualizar_encomendas',        'Visualizar encomendas (somente leitura)'],

    // APIs internas
    ['api_finalizar_venda',          'API: finalizar venda (PDV mobile)'],
    ['api_processar_venda',          'API: processar venda (cartão/QR)'],
];

$inseridos = 0;
$existentes = 0;
$erros = [];

$stmt_check = $pdo->prepare("SELECT COUNT(*) FROM loja_permissoes WHERE nome = ?");
$stmt_ins   = $pdo->prepare("INSERT INTO loja_permissoes (nome, descricao, pagina) VALUES (?, ?, '')");

foreach ($permissoes_padrao as [$nome, $descricao]) {
    try {
        $stmt_check->execute([$nome]);
        if ($stmt_check->fetchColumn() == 0) {
            $stmt_ins->execute([$nome, $descricao]);
            $inseridos++;
        } else {
            $existentes++;
        }
    } catch (Exception $e) {
        $erros[] = $nome . ': ' . $e->getMessage();
    }
}

$grupo_id = $pdo->query("SELECT id FROM loja_grupos WHERE nome = 'Administrador' LIMIT 1")->fetchColumn();
$perms_vinculadas = 0;

if ($grupo_id) {
    $stmt_all = $pdo->query("SELECT id FROM loja_permissoes");
    $stmt_link = $pdo->prepare("INSERT IGNORE INTO loja_grupos_permissoes (grupo_id, permissao_id) VALUES (?, ?)");
    foreach ($stmt_all->fetchAll(PDO::FETCH_COLUMN) as $perm_id) {
        $stmt_link->execute([$grupo_id, $perm_id]);
        $perms_vinculadas++;
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Criar Permissões - São Pedro Store</title>
    <style>
        body { font-family:system-ui,sans-serif; max-width:700px; margin:40px auto; padding:0 20px; }
        h1  { color:#1B2A4A; }
        .ok   { color:#28a745; }
        .info { color:#0d6efd; }
        .erro { color:#dc3545; }
        .badge { background:#C9A84C; color:#1B2A4A; padding:3px 8px; border-radius:20px; font-weight:700; }
    </style>
</head>
<body>
<h1>🔐 São Pedro Store — Permissões Padrão</h1>

<ul>
    <li class="ok">✅ Permissões inseridas: <span class="badge"><?= $inseridos ?></span></li>
    <li class="info">ℹ️ Já existiam: <span class="badge"><?= $existentes ?></span></li>
    <?php if ($grupo_id): ?>
    <li class="ok">✅ Permissões vinculadas ao grupo Administrador: <span class="badge"><?= $perms_vinculadas ?></span></li>
    <?php else: ?>
    <li class="info">ℹ️ Grupo Administrador não encontrado. Execute criar_admin.php primeiro.</li>
    <?php endif; ?>
    <?php foreach ($erros as $e): ?><li class="erro">❌ <?= htmlspecialchars($e) ?></li><?php endforeach; ?>
</ul>

<p class="ok" style="margin-top:20px;font-size:1.1rem;">✅ Instalação concluída!</p>
<p><strong><a href="../login.php">→ Acessar o sistema São Pedro Store</a></strong></p>
</body>
</html>

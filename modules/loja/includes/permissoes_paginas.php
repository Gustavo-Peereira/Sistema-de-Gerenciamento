<?php
/**
 * Mapeamento arquivo PHP → uma permissão obrigatória.
 * Quando a página aceita mais de um perfil (OR), use $PERMISSOES_PAGINAS_OR e
 * temPermissaoParaPaginaLoja() / verificarPermissaoPaginaLoja() no código.
 */
$PERMISSOES_PAGINAS = [
    // Usuários
    'usuarios_lista.php'        => 'gerenciar_usuarios',
    'usuarios_novo.php'         => 'gerenciar_usuarios',
    'usuarios_editar.php'       => 'gerenciar_usuarios',
    'usuarios_excluir.php'      => 'gerenciar_usuarios',

    // Grupos e Permissões
    'gerenciar_grupos.php'      => 'gerenciar_grupos',
    'grupo_permissao.php'       => 'gerenciar_grupos',
    'gerenciar_permissoes.php'  => 'gerenciar_permissoes',

    // Pessoas
    'pessoas.php'               => 'gerenciar_pessoas',
    'pessoas_novo.php'          => 'gerenciar_pessoas',
    'pessoas_editar.php'        => 'gerenciar_pessoas',

    // Categorias
    'categorias.php'            => 'gerenciar_categorias',
    'categorias_novo.php'       => 'gerenciar_categorias',
    'categorias_editar.php'     => 'gerenciar_categorias',
    'categorias_mobile.php'     => 'gerenciar_categorias',

    // Produtos
    'produtos.php'              => 'gerenciar_produtos',
    'produtos_novo.php'         => 'gerenciar_produtos',
    'produtos_editar.php'       => 'gerenciar_produtos',
    'produtos_ajuste_estoque.php' => 'gerenciar_produtos',
    'produtos_estoque.php'      => 'gerenciar_produtos',
    'produtos_alertas_estoque.php' => 'gerenciar_produtos',
    'produtos_etiquetas.php'    => 'gerenciar_produtos',

    'fornecedores.php'          => 'gerenciar_fornecedores',
    'fornecedores_novo.php'     => 'gerenciar_fornecedores',
    'fornecedores_editar.php'   => 'gerenciar_fornecedores',

    'encomendas_novo.php'       => 'gerenciar_encomendas',

    'relatorio_compras_fornecedor.php' => 'gerenciar_produtos',

    // Vendas
    'vendas.php'                => 'gerenciar_vendas',
    'vendas_novo.php'           => 'gerenciar_vendas',
    'vendas_detalhes.php'       => 'gerenciar_vendas',
    'vendas_mobile.php'         => 'vendas_mobile',

    // Relatórios
    'relatorio_categorias.php'  => 'visualizar_relatorios',
    'relatorios.php'            => 'visualizar_relatorios',
    'relatorios_mobile.php'     => 'visualizar_relatorios',
    'relatorios_export.php'     => 'visualizar_relatorios',

    // Cartões
    'gerar_cartoes_impressao.php' => 'gerenciar_cartoes',
    'alocar_cartao_mobile.php'  => 'gerenciar_cartoes',

    // Caixa
    'caixa.php'                 => 'visualizar_caixa',

    // Dashboard
    'index.php'                 => 'visualizar_dashboard',

    // Saldos
    'saldos.php'                => 'gerenciar_transacoes',
    'saldos_adicionar.php'      => 'gerenciar_transacoes',
    'saldos_credito.php'        => 'gerenciar_transacoes',
    'saldos_historico.php'      => 'gerenciar_transacoes',
    'saldos_mobile.php'         => 'gerenciar_transacoes',
    'consulta_saldo.php'        => 'consultar_saldo',

    // Contatos WhatsApp
    'contatos_whatsapp.php'     => 'gerenciar_contatos_whatsapp',

    // Auditoria
    'auditoria.php'             => 'visualizar_auditoria',
];

/** @var array<string, list<string>> Basta uma das permissões (OR). */
$PERMISSOES_PAGINAS_OR = [
    'encomendas.php' => ['visualizar_encomendas', 'gerenciar_encomendas'],
];

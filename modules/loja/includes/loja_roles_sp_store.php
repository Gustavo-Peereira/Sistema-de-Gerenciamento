<?php
/**
 * Mapeamento perfis SP Store (especificação §12) → permissões `loja_permissoes.nome`.
 * Grupos sugeridos são criados em `database/seed_grupos_perfis_sp_store.php`.
 *
 * | Perfil doc        | Grupo MySQL (nome)     |
 * |-------------------|------------------------|
 * | Administrador     | Administrador          |
 * | Supervisor        | Supervisor SP Store    |
 * | Operador de Caixa | Operador Caixa         |
 * | Estoquista        | Estoquista             |
 */
const LOJA_SP_STORE_ROLE_PERMISSIONS = [
    'Supervisor SP Store' => [
        'visualizar_dashboard', 'visualizar_relatorios', 'visualizar_auditoria',
        'gerenciar_vendas', 'visualizar_vendas', 'vendas_mobile', 'realizar_vendas',
        'estornar_vendas', 'api_finalizar_venda', 'api_processar_venda',
        'visualizar_caixa', 'gerenciar_caixa', 'abrir_caixa', 'fechar_caixa',
        'gerenciar_pessoas', 'gerenciar_produtos', 'gerenciar_categorias',
        'consultar_saldo', 'gerenciar_transacoes', 'gerenciar_cartoes',
        'gerenciar_contatos_whatsapp', 'ajustar_estoque',
        'gerenciar_fornecedores', 'gerenciar_encomendas', 'visualizar_encomendas',
    ],
    'Operador Caixa' => [
        'vendas_mobile', 'realizar_vendas', 'api_finalizar_venda', 'api_processar_venda',
        'visualizar_caixa', 'gerenciar_caixa', 'abrir_caixa', 'fechar_caixa',
        'gerenciar_pessoas', 'consultar_saldo', 'visualizar_vendas',
        'gerenciar_cartoes', 'alocar_cartao',
        'visualizar_encomendas',
    ],
    'Estoquista' => [
        'visualizar_dashboard', 'gerenciar_produtos', 'gerenciar_categorias', 'ajustar_estoque',
        'gerenciar_fornecedores',
    ],
];

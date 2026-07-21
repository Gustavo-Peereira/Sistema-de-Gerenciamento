-- ==================================================
-- BANCO DE DADOS COMPLETO - MÓDULO SÃO PEDRO STORE
-- ==================================================
-- Versão: 1.0.0
-- Data: 07/05/2026
-- Descrição: Estrutura completa do banco de dados do módulo São Pedro Store
--            Loja de artigos religiosos: vendas, estoque, cartões,
--            permissões, caixa, históricos e contatos WhatsApp
-- ==================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- ==================================================
-- 1. TABELAS DE AUTENTICAÇÃO E PERMISSÕES
-- ==================================================

-- Tabela: loja_grupos
CREATE TABLE IF NOT EXISTS `loja_grupos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabela: loja_permissoes
CREATE TABLE IF NOT EXISTS `loja_permissoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `pagina` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabela: loja_grupos_permissoes
CREATE TABLE IF NOT EXISTS `loja_grupos_permissoes` (
  `grupo_id` int(11) NOT NULL,
  `permissao_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`grupo_id`,`permissao_id`),
  KEY `permissao_id` (`permissao_id`),
  CONSTRAINT `fk_loja_grupos_permissoes_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `loja_grupos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_grupos_permissoes_permissao` FOREIGN KEY (`permissao_id`) REFERENCES `loja_permissoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabela: loja_usuarios
CREATE TABLE IF NOT EXISTS `loja_usuarios` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `membro_id` varchar(36) DEFAULT NULL COMMENT 'FK lógica membros_membros.id',
  `nome` varchar(100) NOT NULL,
  `nome_funcao` varchar(100) DEFAULT NULL COMMENT 'Função / papel na loja',
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uk_loja_usuarios_membro_id` (`membro_id`),
  KEY `grupo_id` (`grupo_id`),
  CONSTRAINT `fk_loja_usuarios_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `loja_grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ==================================================
-- 2. TABELAS DE CADASTROS
-- ==================================================

-- Tabela: loja_categorias
CREATE TABLE IF NOT EXISTS `loja_categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `icone` varchar(50) NOT NULL,
  `ordem` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabela: loja_fornecedores
CREATE TABLE IF NOT EXISTS `loja_fornecedores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(200) NOT NULL COMMENT 'Razão social ou nome principal',
  `nome_fantasia` varchar(200) DEFAULT NULL,
  `cnpj` varchar(18) DEFAULT NULL,
  `contato` varchar(120) DEFAULT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `endereco` varchar(500) DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_loja_fornecedores_cnpj` (`cnpj`),
  KEY `idx_loja_fornecedores_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabela: loja_produtos
CREATE TABLE IF NOT EXISTS `loja_produtos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_produto` varchar(100) NOT NULL,
  `codigo_barras` varchar(32) DEFAULT NULL COMMENT 'EAN / código principal',
  `descricao` text DEFAULT NULL,
  `imagem_path` varchar(500) DEFAULT NULL COMMENT 'Relativo ao módulo loja/',
  `preco` decimal(10,2) NOT NULL,
  `preco_custo` decimal(10,2) DEFAULT NULL,
  `estoque` int(11) NOT NULL DEFAULT 0,
  `estoque_minimo` int(11) NOT NULL DEFAULT 0,
  `estoque_maximo` int(11) DEFAULT NULL,
  `categoria_id` int(11) DEFAULT NULL,
  `fornecedor_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `bloqueado` tinyint(1) DEFAULT 0 COMMENT '1=bloqueado para venda',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `categoria_id` (`categoria_id`),
  KEY `idx_loja_produtos_fornecedor` (`fornecedor_id`),
  KEY `idx_loja_produtos_codigo_barras` (`codigo_barras`),
  CONSTRAINT `fk_loja_produtos_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `loja_categorias` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_produtos_fornecedor` FOREIGN KEY (`fornecedor_id`) REFERENCES `loja_fornecedores` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabela: loja_pessoas
CREATE TABLE IF NOT EXISTS `loja_pessoas` (
  `id_pessoa` int(10) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `cpf` varchar(14) NOT NULL,
  `telefone` varchar(15) DEFAULT NULL,
  `data_cadastro` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_pessoa`),
  UNIQUE KEY `uk_loja_pessoas_cpf` (`cpf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_encomendas (pedidos de cliente / recados)
CREATE TABLE IF NOT EXISTS `loja_encomendas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('encomenda','recado') NOT NULL DEFAULT 'encomenda',
  `status` enum('pendente','concluido') NOT NULL DEFAULT 'pendente',
  `prioridade` enum('normal','urgente') NOT NULL DEFAULT 'normal',
  `titulo` varchar(255) NOT NULL,
  `observacao` text DEFAULT NULL,
  `quantidade` int(11) DEFAULT NULL,
  `id_contato_whatsapp` int(11) DEFAULT NULL,
  `id_pessoa` int(10) DEFAULT NULL,
  `nome_cliente_manual` varchar(255) DEFAULT NULL,
  `id_usuario_criador` int(10) NOT NULL,
  `nome_usuario_criador` varchar(150) DEFAULT NULL,
  `id_usuario_atribuido` int(10) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `done_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_loja_enc_status` (`status`),
  KEY `idx_loja_enc_tipo` (`tipo`),
  KEY `fk_loja_enc_pessoa` (`id_pessoa`),
  KEY `fk_loja_enc_contato_wa` (`id_contato_whatsapp`),
  KEY `fk_loja_enc_user_criador` (`id_usuario_criador`),
  KEY `fk_loja_enc_user_atrib` (`id_usuario_atribuido`),
  CONSTRAINT `fk_loja_enc_pessoa` FOREIGN KEY (`id_pessoa`) REFERENCES `loja_pessoas` (`id_pessoa`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_enc_user_criador` FOREIGN KEY (`id_usuario_criador`) REFERENCES `loja_usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_enc_user_atrib` FOREIGN KEY (`id_usuario_atribuido`) REFERENCES `loja_usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `loja_encomenda_atualizacoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_encomenda` int(11) NOT NULL,
  `texto` varchar(2000) NOT NULL,
  `usuario_id` int(10) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_loja_enc_atual_enc` (`id_encomenda`),
  CONSTRAINT `fk_loja_enc_atual_enc` FOREIGN KEY (`id_encomenda`) REFERENCES `loja_encomendas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_enc_atual_user` FOREIGN KEY (`usuario_id`) REFERENCES `loja_usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabela: loja_cartoes
CREATE TABLE IF NOT EXISTS `loja_cartoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(255) NOT NULL,
  `data_geracao` timestamp NULL DEFAULT current_timestamp(),
  `usado` tinyint(1) DEFAULT 0,
  `id_pessoa` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_loja_cartoes_codigo` (`codigo`),
  KEY `fk_loja_cartoes_pessoa` (`id_pessoa`),
  CONSTRAINT `fk_loja_cartoes_pessoa` FOREIGN KEY (`id_pessoa`) REFERENCES `loja_pessoas` (`id_pessoa`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================================================
-- 3. TABELAS DE VENDAS
-- ==================================================

-- Tabela: loja_vendas
CREATE TABLE IF NOT EXISTS `loja_vendas` (
  `id_venda` int(10) NOT NULL AUTO_INCREMENT,
  `caixa_id` int(11) DEFAULT NULL COMMENT 'ID do caixa onde a venda foi realizada',
  `id_pessoa` int(11) NOT NULL,
  `valor_total` decimal(10,2) NOT NULL,
  `Tipo_venda` varchar(50) DEFAULT NULL COMMENT 'dinheiro, credito, debito, pix, cortesia',
  `Atendente` varchar(255) DEFAULT NULL COMMENT 'Nome do usuário que realizou a venda',
  `estornada` tinyint(1) DEFAULT NULL COMMENT '1=estornada, NULL/0=não estornada',
  `data_venda` datetime NOT NULL,
  PRIMARY KEY (`id_venda`),
  KEY `fk_loja_vendas_pessoa` (`id_pessoa`),
  KEY `idx_loja_caixa_id` (`caixa_id`),
  KEY `idx_loja_vendas_data` (`data_venda`),
  CONSTRAINT `fk_loja_vendas_pessoa` FOREIGN KEY (`id_pessoa`) REFERENCES `loja_pessoas` (`id_pessoa`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_itens_venda
CREATE TABLE IF NOT EXISTS `loja_itens_venda` (
  `id_item` int(10) NOT NULL AUTO_INCREMENT,
  `id_venda` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `valor_unitario` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_item`),
  KEY `idx_loja_itens_venda` (`id_venda`),
  KEY `idx_loja_itens_produto` (`id_produto`),
  CONSTRAINT `fk_loja_itens_venda` FOREIGN KEY (`id_venda`) REFERENCES `loja_vendas` (`id_venda`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_itens_produto` FOREIGN KEY (`id_produto`) REFERENCES `loja_produtos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================================================
-- 4. TABELAS FINANCEIRAS
-- ==================================================

-- Tabela: loja_saldos_cartao
CREATE TABLE IF NOT EXISTS `loja_saldos_cartao` (
  `id_saldo` int(11) NOT NULL AUTO_INCREMENT,
  `id_pessoa` int(11) NOT NULL,
  `saldo` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_saldo`),
  KEY `fk_loja_saldo_pessoa` (`id_pessoa`),
  CONSTRAINT `fk_loja_saldo_pessoa` FOREIGN KEY (`id_pessoa`) REFERENCES `loja_pessoas` (`id_pessoa`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabela: loja_caixas
CREATE TABLE IF NOT EXISTS `loja_caixas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `data_abertura` datetime NOT NULL DEFAULT current_timestamp(),
  `data_fechamento` datetime DEFAULT NULL,
  `valor_troco_inicial` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Valor de troco disponível na abertura',
  `total_trocos_dados` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Total de trocos dados durante o período',
  `valor_troco_final` decimal(10,2) DEFAULT NULL COMMENT 'Valor de troco que sobrou no fechamento',
  `usuario_abertura_id` int(11) NOT NULL COMMENT 'ID do usuário que abriu o caixa',
  `usuario_abertura_nome` varchar(255) NOT NULL COMMENT 'Nome do usuário que abriu (auditoria)',
  `usuario_fechamento_id` int(11) DEFAULT NULL COMMENT 'ID do usuário que fechou o caixa',
  `usuario_fechamento_nome` varchar(255) DEFAULT NULL COMMENT 'Nome do usuário que fechou (auditoria)',
  `status` enum('aberto','fechado') NOT NULL DEFAULT 'aberto',
  `observacao_abertura` text DEFAULT NULL,
  `observacao_fechamento` text DEFAULT NULL,
  `fech_resumo_em` datetime DEFAULT NULL COMMENT 'Preenchido ao fechar; totais fech_* congelados',
  `fech_tot_dinheiro` decimal(14,2) DEFAULT NULL,
  `fech_tot_credito` decimal(14,2) DEFAULT NULL,
  `fech_tot_debito` decimal(14,2) DEFAULT NULL,
  `fech_tot_pix` decimal(14,2) DEFAULT NULL,
  `fech_tot_cortesia` decimal(14,2) DEFAULT NULL,
  `fech_tot_cartao` decimal(14,2) DEFAULT NULL,
  `fech_tot_outros` decimal(14,2) DEFAULT NULL,
  `fech_tot_geral` decimal(14,2) DEFAULT NULL,
  `fech_qtd_vendas` int(11) DEFAULT NULL,
  `fech_tot_sangrias` decimal(14,2) DEFAULT NULL,
  `fech_tot_suprimentos` decimal(14,2) DEFAULT NULL,
  `created_at` timestamp DEFAULT current_timestamp(),
  `updated_at` timestamp DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_loja_status` (`status`),
  KEY `idx_loja_data_abertura` (`data_abertura`),
  KEY `idx_loja_usuario_abertura` (`usuario_abertura_id`),
  CONSTRAINT `fk_loja_caixas_usuario_abertura` FOREIGN KEY (`usuario_abertura_id`) REFERENCES `loja_usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_caixas_usuario_fechamento` FOREIGN KEY (`usuario_fechamento_id`) REFERENCES `loja_usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Controle de abertura e fechamento de caixa';

-- Tabela: movimentos de caixa (sangria / suprimento)
CREATE TABLE IF NOT EXISTS `loja_caixa_movimentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `caixa_id` int(11) NOT NULL,
  `tipo` enum('sangria','suprimento') NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `motivo` varchar(500) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `usuario_nome` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_loja_caixa_mov_caixa` (`caixa_id`),
  CONSTRAINT `fk_loja_caixa_mov_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `loja_caixas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================================================
-- 5. TABELAS DE HISTÓRICO
-- ==================================================

-- Tabela: loja_historico_saldo
CREATE TABLE IF NOT EXISTS `loja_historico_saldo` (
  `id_historico` int(11) NOT NULL AUTO_INCREMENT,
  `id_pessoa` int(11) NOT NULL,
  `tipo_operacao` enum('credito','debito','custo cartao','dinheiro','bonus') NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `saldo_anterior` decimal(10,2) NOT NULL,
  `saldo_novo` decimal(10,2) NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `data_operacao` datetime NOT NULL,
  PRIMARY KEY (`id_historico`),
  KEY `idx_loja_historico_pessoa` (`id_pessoa`),
  CONSTRAINT `fk_loja_historico_saldo_pessoa` FOREIGN KEY (`id_pessoa`) REFERENCES `loja_pessoas` (`id_pessoa`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_historico_estoque
CREATE TABLE IF NOT EXISTS `loja_historico_estoque` (
  `id_historico` int(11) NOT NULL AUTO_INCREMENT,
  `id_produto` int(11) NOT NULL,
  `tipo_operacao` enum('entrada','saida') NOT NULL,
  `quantidade` int(11) NOT NULL,
  `quantidade_anterior` int(11) NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `fornecedor_id` int(11) DEFAULT NULL,
  `data_operacao` datetime NOT NULL,
  PRIMARY KEY (`id_historico`),
  KEY `fk_loja_historico_produto` (`id_produto`),
  KEY `idx_loja_hist_est_forn` (`fornecedor_id`),
  CONSTRAINT `fk_loja_historico_produto` FOREIGN KEY (`id_produto`) REFERENCES `loja_produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_hist_est_forn` FOREIGN KEY (`fornecedor_id`) REFERENCES `loja_fornecedores` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_historico_transacoes_sistema
CREATE TABLE IF NOT EXISTS `loja_historico_transacoes_sistema` (
  `id_transacao` int(11) NOT NULL AUTO_INCREMENT,
  `nome_usuario` varchar(255) DEFAULT NULL,
  `grupo_usuario` varchar(255) DEFAULT NULL,
  `tipo` varchar(255) DEFAULT NULL,
  `tipo_transacao` varchar(255) DEFAULT NULL,
  `valor` decimal(10,2) DEFAULT NULL,
  `id_pessoa` int(11) DEFAULT NULL,
  `cartao` varchar(255) DEFAULT NULL,
  `create_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_transacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Auditoria servidor
CREATE TABLE IF NOT EXISTS `loja_auditoria` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `usuario_id` int(11) DEFAULT NULL,
  `usuario_nome` varchar(255) DEFAULT NULL,
  `acao` varchar(120) NOT NULL,
  `entidade` varchar(80) NOT NULL,
  `entidade_id` varchar(64) DEFAULT NULL,
  `detalhe` text DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_loja_aud_data` (`created_at`),
  KEY `idx_loja_aud_ent` (`entidade`,`entidade_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Evolução: multipagamento por venda
CREATE TABLE IF NOT EXISTS `loja_venda_formas_pagamento` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_venda` int(11) NOT NULL,
  `forma` varchar(32) NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `troco` decimal(10,2) DEFAULT NULL,
  `detalhe` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_loja_vfp_venda` (`id_venda`),
  CONSTRAINT `fk_loja_vfp_venda` FOREIGN KEY (`id_venda`) REFERENCES `loja_vendas` (`id_venda`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================================================
-- 6. TABELA DE CONTATOS WHATSAPP (FUNCIONALIDADE NOVA)
-- ==================================================

CREATE TABLE IF NOT EXISTS `loja_contatos_whatsapp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `telefone` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Contatos de clientes para WhatsApp';

-- ==================================================
-- 7. FOREIGN KEYS ADICIONAIS
-- ==================================================

-- FK de loja_vendas para loja_caixas
ALTER TABLE `loja_vendas`
ADD CONSTRAINT `fk_loja_vendas_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `loja_caixas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- FK de loja_encomendas para contatos WhatsApp
ALTER TABLE `loja_encomendas`
ADD CONSTRAINT `fk_loja_enc_contato_wa` FOREIGN KEY (`id_contato_whatsapp`) REFERENCES `loja_contatos_whatsapp` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ==================================================
-- 8. VIEW PRINCIPAL DE CAIXA
-- ==================================================

DROP VIEW IF EXISTS `vw_loja_caixas_resumo`;

CREATE VIEW `vw_loja_caixas_resumo` AS
SELECT
    c.id,
    c.data_abertura,
    c.data_fechamento,
    c.valor_troco_inicial,
    c.total_trocos_dados,
    c.valor_troco_final,
    c.observacao_abertura,
    c.observacao_fechamento,
    c.usuario_abertura_nome,
    c.usuario_fechamento_nome,
    c.usuario_abertura_id,
    c.usuario_fechamento_id,
    c.status,
    CASE
        WHEN c.status = 'aberto' THEN c.valor_troco_inicial - c.total_trocos_dados
        ELSE c.valor_troco_final
    END AS troco_atual,
    TIMESTAMPDIFF(HOUR, c.data_abertura, COALESCE(c.data_fechamento, NOW())) AS horas_abertas,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_tot_dinheiro, 0)
        ELSE COALESCE((SELECT SUM(v.valor_total) FROM loja_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'dinheiro'), 0)
    END AS total_dinheiro,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_tot_credito, 0)
        ELSE COALESCE((SELECT SUM(v.valor_total) FROM loja_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'credito'), 0)
    END AS total_credito,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_tot_debito, 0)
        ELSE COALESCE((SELECT SUM(v.valor_total) FROM loja_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'debito'), 0)
    END AS total_debito,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_tot_pix, 0)
        ELSE COALESCE((SELECT SUM(v.valor_total) FROM loja_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'pix'), 0)
    END AS total_pix,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_tot_cortesia, 0)
        ELSE COALESCE((SELECT SUM(v.valor_total) FROM loja_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'cortesia'), 0)
    END AS total_cortesia,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_tot_cartao, 0)
        ELSE COALESCE((SELECT SUM(v.valor_total) FROM loja_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) IN ('cartao','saldo')), 0)
    END AS total_cartao,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_tot_outros, 0)
        ELSE COALESCE((SELECT SUM(v.valor_total) FROM loja_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) NOT IN ('dinheiro','credito','debito','pix','cortesia','cartao','saldo') AND LOWER(TRIM(v.Tipo_venda)) <> '' AND v.Tipo_venda IS NOT NULL), 0)
    END AS total_outros,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_tot_sangrias, 0)
        ELSE COALESCE((SELECT SUM(m.valor) FROM loja_caixa_movimentos m WHERE m.caixa_id = c.id AND m.tipo = 'sangria'), 0)
    END AS total_sangrias,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_tot_suprimentos, 0)
        ELSE COALESCE((SELECT SUM(m.valor) FROM loja_caixa_movimentos m WHERE m.caixa_id = c.id AND m.tipo = 'suprimento'), 0)
    END AS total_suprimentos,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_qtd_vendas, 0)
        ELSE COALESCE((SELECT COUNT(v.id_venda) FROM loja_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0)), 0)
    END AS total_vendas,
    CASE
        WHEN c.status = 'fechado' AND c.fech_resumo_em IS NOT NULL THEN COALESCE(c.fech_tot_geral, 0)
        ELSE COALESCE((SELECT SUM(v.valor_total) FROM loja_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0)), 0)
    END AS total_geral
FROM
    loja_caixas c;

-- ==================================================
-- 9. PERMISSÕES PADRÃO
-- ==================================================

INSERT IGNORE INTO `loja_permissoes` (`nome`, `descricao`, `pagina`) VALUES
('gerenciar_grupos',           'Gerenciar Grupos de Usuários',      'grupos.php'),
('gerenciar_permissoes',       'Gerenciar Permissões do Sistema',   'permissoes.php'),
('gerenciar_usuarios',         'Gerenciar Usuários do Sistema',     'usuarios.php'),
('gerenciar_pessoas',          'Gerenciar Pessoas/Clientes',        'pessoas.php'),
('gerenciar_transacoes',       'Gerenciar Transações e Saldos',     'transacoes_lista.php'),
('gerenciar_produtos',         'Gerenciar Produtos',                'produtos.php'),
('gerenciar_categorias',       'Gerenciar Categorias',              'categorias.php'),
('gerenciar_vendas',           'Gerenciar Vendas (Relatórios)',     'vendas.php'),
('vendas_mobile',              'Realizar Vendas Mobile',            'vendas_mobile.php'),
('api_finalizar_venda',        'API: Finalizar Venda',              'api/finalizar_venda.php'),
('visualizar_dashboard',       'Visualizar Dashboard',              'index.php'),
('visualizar_relatorios',      'Visualizar Relatórios',             'relatorios.php'),
('gerenciar_cartoes',          'Gerenciar Cartões',                 'cartoes.php'),
('abrir_caixa',                'Abrir Caixa',                       'caixa.php'),
('fechar_caixa',               'Fechar Caixa',                      'caixa.php'),
('visualizar_caixa',           'Visualizar Caixa',                  'caixa.php'),
('gerenciar_caixas',           'Gerenciar Todos os Caixas',         'caixa.php'),
('estornar_vendas',            'Estornar Vendas',                   'vendas.php'),
('gerenciar_contatos_whatsapp','Gerenciar Contatos WhatsApp',       'contatos_whatsapp.php'),
('visualizar_auditoria',       'Visualizar auditoria do módulo',    'auditoria.php'),
('gerenciar_fornecedores',     'Gerenciar fornecedores',            'fornecedores.php'),
('gerenciar_encomendas',       'Gerenciar encomendas e recados',   'encomendas.php'),
('visualizar_encomendas',      'Visualizar encomendas (somente leitura)', 'encomendas.php');

-- ==================================================
-- 10. GRUPOS PADRÃO
-- ==================================================

INSERT IGNORE INTO `loja_grupos` (`id`, `nome`) VALUES
(1, 'Administrador'),
(2, 'Atendente'),
(3, 'Gerente'),
(4, 'Caixa');

-- ==================================================
-- FIM DO SCRIPT
-- ==================================================

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

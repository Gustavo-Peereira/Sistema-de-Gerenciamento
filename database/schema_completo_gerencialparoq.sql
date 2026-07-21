-- =============================================================================
-- GerencialParoq — Schema completo do banco de dados (DDL)
-- =============================================================================
-- Gerado em: 2026-07-21 18:46:02
-- Banco origem: gerencialparoq
-- Tabelas: 122 | Views: 4
--
-- CONTEUDO: apenas estrutura (CREATE TABLE/VIEW). Sem INSERT, sem senhas,
-- sem dados de producao. Seguro para versionar no Git.
--
-- COMO EXECUTAR (manual):
--   1. Faca backup completo do banco antes de qualquer alteracao.
--   2. Abra phpMyAdmin, DBeaver ou cliente MySQL da hospedagem.
--   3. Cole e execute este script em ambiente de homologacao primeiro.
--
-- ATENCAO — Banco existente:
--   Este script usa DROP TABLE IF EXISTS antes de cada CREATE.
--   Isso APAGA tabelas e dados existentes. Nao execute em producao
--   com dados sem backup e janela de manutencao.
--
-- Banco novo (instalacao limpa):
--   Apos criar o banco vazio, execute este arquivo e depois os seeds
--   (php database/seed_unificar_logins_fase*.php) conforme RUNBOOK_DEPLOY.md.
--
-- Regenerar este arquivo a partir do banco atual:
--   php database/gerar_schema_completo.php
-- =============================================================================

-- INDICE POR MODULO
--   00 — Núcleo / Login unificado: 3 tabela(s)
--   01 — Bazar: 11 tabela(s)
--   02 — Café: 14 tabela(s)
--   03 — Loja (São Pedro Store): 22 tabela(s)
--   04 — Catequistas: 11 tabela(s)
--   05 — Membros: 31 tabela(s)
--   06 — Pastoral Social: 8 tabela(s)
--   07 — Obras: 5 tabela(s)
--   08 — Secretaria: 14 tabela(s)
--   09 — Notas fiscais (legado/auxiliar): 3 tabela(s)
--   Views: 4

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `gerencialparoq`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gerencialparoq`;


-- =============================================================================
-- 00 — Núcleo / Login unificado
-- =============================================================================

-- Tabela: users
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `membro_id` varchar(36) DEFAULT NULL COMMENT 'UUID membros_membros',
  `module_access` varchar(50) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_access` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `uk_users_email` (`email`),
  KEY `idx_users_username` (`username`),
  KEY `idx_users_module` (`module_access`),
  KEY `idx_users_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Tabela: user_modulos
DROP TABLE IF EXISTS `user_modulos`;
CREATE TABLE `user_modulos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `module_slug` enum('cafe','loja','bazar','ctq','secretaria','membros','eventos','sistema','pastoral_social','obras') COLLATE utf8mb4_unicode_ci NOT NULL,
  `grupo_id` int(11) DEFAULT NULL COMMENT 'FK lógica cafe_grupos / loja_grupos / bazar_grupos',
  `native_user_id` int(11) DEFAULT NULL COMMENT 'ID legado em {mod}_usuarios',
  `extra_json` json DEFAULT NULL COMMENT 'Config por modulo',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_modulo` (`user_id`,`module_slug`),
  KEY `idx_user_modulos_modulo_ativo` (`module_slug`,`is_active`),
  KEY `idx_user_modulos_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Vínculos de módulo por conta unificada (users)';

-- Tabela: access_logs
DROP TABLE IF EXISTS `access_logs`;
CREATE TABLE `access_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `module` varchar(50) NOT NULL,
  `action` varchar(100) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_access_logs_user` (`user_id`),
  KEY `idx_access_logs_module` (`module`),
  KEY `idx_access_logs_created` (`created_at`),
  CONSTRAINT `access_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;


-- =============================================================================
-- 01 — Bazar
-- =============================================================================

-- Tabela: bazar_caixas
DROP TABLE IF EXISTS `bazar_caixas`;
CREATE TABLE `bazar_caixas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `data_abertura` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_fechamento` datetime DEFAULT NULL,
  `valor_troco_inicial` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_trocos_dados` decimal(10,2) NOT NULL DEFAULT '0.00',
  `valor_troco_final` decimal(10,2) DEFAULT NULL,
  `usuario_abertura_id` int(11) NOT NULL,
  `usuario_abertura_nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `usuario_fechamento_id` int(11) DEFAULT NULL,
  `usuario_fechamento_nome` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('aberto','fechado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aberto',
  `observacao_abertura` text COLLATE utf8mb4_unicode_ci,
  `observacao_fechamento` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bazar_status` (`status`),
  KEY `idx_bazar_usuario_abertura` (`usuario_abertura_id`),
  KEY `fk_bazar_caixa_fecha` (`usuario_fechamento_id`),
  CONSTRAINT `fk_bazar_caixa_abre` FOREIGN KEY (`usuario_abertura_id`) REFERENCES `bazar_usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bazar_caixa_fecha` FOREIGN KEY (`usuario_fechamento_id`) REFERENCES `bazar_usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: bazar_categorias
DROP TABLE IF EXISTS `bazar_categorias`;
CREATE TABLE `bazar_categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `icone` varchar(50) NOT NULL DEFAULT 'bi-box',
  `ordem` int(11) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: bazar_grupos
DROP TABLE IF EXISTS `bazar_grupos`;
CREATE TABLE `bazar_grupos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: bazar_grupos_permissoes
DROP TABLE IF EXISTS `bazar_grupos_permissoes`;
CREATE TABLE `bazar_grupos_permissoes` (
  `grupo_id` int(11) NOT NULL,
  `permissao_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`grupo_id`,`permissao_id`),
  KEY `permissao_id` (`permissao_id`),
  CONSTRAINT `fk_bazar_gp_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `bazar_grupos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bazar_gp_perm` FOREIGN KEY (`permissao_id`) REFERENCES `bazar_permissoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: bazar_historico_estoque
DROP TABLE IF EXISTS `bazar_historico_estoque`;
CREATE TABLE `bazar_historico_estoque` (
  `id_historico` int(11) NOT NULL AUTO_INCREMENT,
  `id_produto` int(11) NOT NULL,
  `tipo_operacao` enum('entrada','saida') COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` int(11) NOT NULL,
  `quantidade_anterior` int(11) NOT NULL,
  `motivo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_operacao` datetime NOT NULL,
  PRIMARY KEY (`id_historico`),
  KEY `fk_bazar_historico_produto` (`id_produto`),
  CONSTRAINT `fk_bazar_historico_produto` FOREIGN KEY (`id_produto`) REFERENCES `bazar_produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: bazar_historico_transacoes_sistema
DROP TABLE IF EXISTS `bazar_historico_transacoes_sistema`;
CREATE TABLE `bazar_historico_transacoes_sistema` (
  `id_transacao` int(11) NOT NULL AUTO_INCREMENT,
  `nome_usuario` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `grupo_usuario` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_transacao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valor` decimal(10,2) DEFAULT NULL,
  `id_pessoa` int(11) DEFAULT NULL,
  `cartao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `create_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: bazar_itens_venda
DROP TABLE IF EXISTS `bazar_itens_venda`;
CREATE TABLE `bazar_itens_venda` (
  `id_item` int(10) NOT NULL AUTO_INCREMENT,
  `id_venda` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `valor_unitario` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_item`),
  KEY `idx_bazar_itens_venda` (`id_venda`),
  KEY `idx_bazar_itens_produto` (`id_produto`),
  CONSTRAINT `fk_bazar_itens_produto` FOREIGN KEY (`id_produto`) REFERENCES `bazar_produtos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bazar_itens_venda` FOREIGN KEY (`id_venda`) REFERENCES `bazar_vendas` (`id_venda`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: bazar_permissoes
DROP TABLE IF EXISTS `bazar_permissoes`;
CREATE TABLE `bazar_permissoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `pagina` varchar(100) NOT NULL DEFAULT '',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bazar_perm_nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: bazar_produtos
DROP TABLE IF EXISTS `bazar_produtos`;
CREATE TABLE `bazar_produtos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_produto` varchar(100) NOT NULL,
  `descricao` text,
  `preco` decimal(10,2) NOT NULL,
  `estoque` int(11) NOT NULL DEFAULT '0',
  `categoria_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `bloqueado` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `categoria_id` (`categoria_id`),
  CONSTRAINT `fk_bazar_produtos_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `bazar_categorias` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: bazar_usuarios
DROP TABLE IF EXISTS `bazar_usuarios`;
CREATE TABLE `bazar_usuarios` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `membro_id` varchar(36) DEFAULT NULL,
  `nome` varchar(100) NOT NULL,
  `nome_funcao` varchar(100) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uk_bazar_usuarios_membro_id` (`membro_id`),
  KEY `grupo_id` (`grupo_id`),
  CONSTRAINT `fk_bazar_usuarios_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `bazar_grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: bazar_vendas
DROP TABLE IF EXISTS `bazar_vendas`;
CREATE TABLE `bazar_vendas` (
  `id_venda` int(10) NOT NULL AUTO_INCREMENT,
  `caixa_id` int(11) DEFAULT NULL,
  `valor_total` decimal(10,2) NOT NULL,
  `troco_dado` decimal(10,2) NOT NULL DEFAULT '0.00',
  `Tipo_venda` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'dinheiro, credito, debito, pix, cortesia',
  `Atendente` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estornada` tinyint(1) DEFAULT NULL,
  `data_venda` datetime NOT NULL,
  `comprador_opcional` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacao` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_venda`),
  KEY `fk_bazar_vendas_caixa` (`caixa_id`),
  KEY `idx_bazar_vendas_data` (`data_venda`),
  CONSTRAINT `fk_bazar_vendas_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `bazar_caixas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================================================
-- 02 — Café
-- =============================================================================

-- Tabela: cafe_caixas
DROP TABLE IF EXISTS `cafe_caixas`;
CREATE TABLE `cafe_caixas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `data_abertura` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_fechamento` datetime DEFAULT NULL,
  `valor_troco_inicial` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT 'Valor de troco disponível na abertura',
  `total_trocos_dados` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT 'Total de trocos dados durante o período do caixa',
  `valor_troco_final` decimal(10,2) DEFAULT NULL COMMENT 'Valor de troco que sobrou no fechamento',
  `usuario_abertura_id` int(11) NOT NULL COMMENT 'ID do usuário que abriu o caixa',
  `usuario_abertura_nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Nome do usuário que abriu',
  `usuario_fechamento_id` int(11) DEFAULT NULL COMMENT 'ID do usuário que fechou o caixa',
  `usuario_fechamento_nome` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Nome do usuário que fechou',
  `status` enum('aberto','fechado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aberto',
  `observacao_abertura` text COLLATE utf8mb4_unicode_ci,
  `observacao_fechamento` text COLLATE utf8mb4_unicode_ci,
  `sobras_registradas` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Indica se já foram registradas sobras para este caixa',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_data_abertura` (`data_abertura`),
  KEY `idx_usuario_abertura` (`usuario_abertura_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Controle de abertura e fechamento de caixa';

-- Tabela: cafe_caixas_sobras
DROP TABLE IF EXISTS `cafe_caixas_sobras`;
CREATE TABLE `cafe_caixas_sobras` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `caixa_id` int(11) NOT NULL,
  `produto_id` int(11) NOT NULL,
  `quantidade` decimal(10,2) NOT NULL,
  `data_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_registro_id` int(11) NOT NULL,
  `observacao` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_sobras_usuario` (`usuario_registro_id`),
  KEY `idx_sobras_caixa` (`caixa_id`),
  KEY `idx_sobras_produto` (`produto_id`),
  KEY `idx_sobras_data` (`data_registro`),
  CONSTRAINT `fk_sobras_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `cafe_caixas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sobras_produto` FOREIGN KEY (`produto_id`) REFERENCES `cafe_produtos` (`id`),
  CONSTRAINT `fk_sobras_usuario` FOREIGN KEY (`usuario_registro_id`) REFERENCES `cafe_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: cafe_categorias
DROP TABLE IF EXISTS `cafe_categorias`;
CREATE TABLE `cafe_categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) CHARACTER SET latin1 NOT NULL,
  `icone` varchar(50) NOT NULL,
  `ordem` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: cafe_grupos
DROP TABLE IF EXISTS `cafe_grupos`;
CREATE TABLE `cafe_grupos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) CHARACTER SET latin1 NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: cafe_grupos_permissoes
DROP TABLE IF EXISTS `cafe_grupos_permissoes`;
CREATE TABLE `cafe_grupos_permissoes` (
  `grupo_id` int(11) NOT NULL,
  `permissao_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`grupo_id`,`permissao_id`),
  KEY `permissao_id` (`permissao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: cafe_historico_estoque
DROP TABLE IF EXISTS `cafe_historico_estoque`;
CREATE TABLE `cafe_historico_estoque` (
  `id_historico` int(11) NOT NULL AUTO_INCREMENT,
  `id_produto` int(11) NOT NULL,
  `tipo_operacao` enum('entrada','saida') CHARACTER SET latin1 NOT NULL,
  `quantidade` int(11) NOT NULL,
  `quantidade_anterior` int(11) NOT NULL,
  `motivo` varchar(100) CHARACTER SET latin1 NOT NULL,
  `data_operacao` datetime NOT NULL,
  PRIMARY KEY (`id_historico`),
  KEY `fk_historico_produto` (`id_produto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: cafe_historico_saldo
DROP TABLE IF EXISTS `cafe_historico_saldo`;
CREATE TABLE `cafe_historico_saldo` (
  `id_historico` int(11) NOT NULL AUTO_INCREMENT,
  `id_pessoa` int(11) NOT NULL,
  `tipo_operacao` enum('credito','debito','custo cartao','dinheiro','bonus') CHARACTER SET latin1 NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `saldo_anterior` decimal(10,2) NOT NULL,
  `saldo_novo` decimal(10,2) NOT NULL,
  `motivo` varchar(50) CHARACTER SET latin1 NOT NULL,
  `data_operacao` datetime NOT NULL,
  PRIMARY KEY (`id_historico`),
  KEY `idx_historico_pessoa` (`id_pessoa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: cafe_historico_transacoes_sistema
DROP TABLE IF EXISTS `cafe_historico_transacoes_sistema`;
CREATE TABLE `cafe_historico_transacoes_sistema` (
  `id_transacao` int(11) NOT NULL AUTO_INCREMENT,
  `nome_usuario` varchar(255) DEFAULT NULL,
  `grupo_usuario` varchar(255) DEFAULT NULL,
  `tipo` varchar(255) DEFAULT NULL,
  `tipo_transacao` varchar(255) DEFAULT NULL,
  `valor` decimal(10,2) DEFAULT NULL,
  `id_pessoa` int(11) DEFAULT NULL,
  `cartao` varchar(255) DEFAULT NULL,
  `create_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transacao`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Tabela: cafe_itens_venda
DROP TABLE IF EXISTS `cafe_itens_venda`;
CREATE TABLE `cafe_itens_venda` (
  `id_item` int(10) NOT NULL AUTO_INCREMENT,
  `id_venda` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `valor_unitario` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_item`),
  KEY `idx_itens_venda` (`id_venda`),
  KEY `idx_itens_produto` (`id_produto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: cafe_permissoes
DROP TABLE IF EXISTS `cafe_permissoes`;
CREATE TABLE `cafe_permissoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `pagina` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: cafe_pessoas
DROP TABLE IF EXISTS `cafe_pessoas`;
CREATE TABLE `cafe_pessoas` (
  `id_pessoa` int(10) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) CHARACTER SET latin1 NOT NULL,
  `cpf` varchar(14) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefone` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_cadastro` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pessoa`),
  UNIQUE KEY `uk_pessoas_cpf` (`cpf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: cafe_produtos
DROP TABLE IF EXISTS `cafe_produtos`;
CREATE TABLE `cafe_produtos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_produto` varchar(100) CHARACTER SET latin1 NOT NULL,
  `descricao` text CHARACTER SET latin1,
  `preco` decimal(10,2) NOT NULL,
  `estoque` int(11) NOT NULL DEFAULT '0',
  `categoria_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `bloqueado` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `categoria_id` (`categoria_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: cafe_usuarios
DROP TABLE IF EXISTS `cafe_usuarios`;
CREATE TABLE `cafe_usuarios` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `membro_id` varchar(36) DEFAULT NULL COMMENT 'FK lógica membros_membros.id',
  `nome` varchar(100) CHARACTER SET latin1 NOT NULL,
  `nome_funcao` varchar(100) DEFAULT NULL COMMENT 'Função / papel no café',
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uk_cafe_usuarios_membro_id` (`membro_id`),
  KEY `grupo_id` (`grupo_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: cafe_vendas
DROP TABLE IF EXISTS `cafe_vendas`;
CREATE TABLE `cafe_vendas` (
  `id_venda` int(10) NOT NULL AUTO_INCREMENT,
  `caixa_id` int(11) DEFAULT NULL COMMENT 'ID do caixa onde a venda foi realizada',
  `id_pessoa` int(11) NOT NULL,
  `valor_total` decimal(10,2) NOT NULL,
  `estornada` tinyint(1) DEFAULT NULL,
  `data_venda` datetime NOT NULL,
  `Tipo_venda` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Atendente` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_venda`),
  KEY `fk_vendas_pessoa` (`id_pessoa`),
  KEY `idx_vendas_data` (`data_venda`),
  KEY `idx_caixa_id` (`caixa_id`),
  CONSTRAINT `fk_vendas_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `cafe_caixas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================================================
-- 03 — Loja (São Pedro Store)
-- =============================================================================

-- Tabela: loja_auditoria
DROP TABLE IF EXISTS `loja_auditoria`;
CREATE TABLE `loja_auditoria` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_id` int(11) DEFAULT NULL,
  `usuario_nome` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acao` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entidade` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entidade_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `detalhe` text COLLATE utf8mb4_unicode_ci,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_loja_aud_data` (`created_at`),
  KEY `idx_loja_aud_ent` (`entidade`,`entidade_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_caixa_movimentos
DROP TABLE IF EXISTS `loja_caixa_movimentos`;
CREATE TABLE `loja_caixa_movimentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `caixa_id` int(11) NOT NULL,
  `tipo` enum('sangria','suprimento') COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `motivo` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `usuario_nome` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_loja_caixa_mov_caixa` (`caixa_id`),
  CONSTRAINT `fk_loja_caixa_mov_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `loja_caixas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_caixas
DROP TABLE IF EXISTS `loja_caixas`;
CREATE TABLE `loja_caixas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `data_abertura` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_fechamento` datetime DEFAULT NULL,
  `valor_troco_inicial` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT 'Valor de troco disponível na abertura',
  `total_trocos_dados` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT 'Total de trocos dados durante o período',
  `valor_troco_final` decimal(10,2) DEFAULT NULL COMMENT 'Valor de troco que sobrou no fechamento',
  `usuario_abertura_id` int(11) NOT NULL COMMENT 'ID do usuário que abriu o caixa',
  `usuario_abertura_nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Nome do usuário que abriu (auditoria)',
  `usuario_fechamento_id` int(11) DEFAULT NULL COMMENT 'ID do usuário que fechou o caixa',
  `usuario_fechamento_nome` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Nome do usuário que fechou (auditoria)',
  `status` enum('aberto','fechado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aberto',
  `observacao_abertura` text COLLATE utf8mb4_unicode_ci,
  `observacao_fechamento` text COLLATE utf8mb4_unicode_ci,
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
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_loja_status` (`status`),
  KEY `idx_loja_data_abertura` (`data_abertura`),
  KEY `idx_loja_usuario_abertura` (`usuario_abertura_id`),
  KEY `fk_loja_caixas_usuario_fechamento` (`usuario_fechamento_id`),
  CONSTRAINT `fk_loja_caixas_usuario_abertura` FOREIGN KEY (`usuario_abertura_id`) REFERENCES `loja_usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_caixas_usuario_fechamento` FOREIGN KEY (`usuario_fechamento_id`) REFERENCES `loja_usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Controle de abertura e fechamento de caixa';

-- Tabela: loja_cartoes
DROP TABLE IF EXISTS `loja_cartoes`;
CREATE TABLE `loja_cartoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_geracao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `usado` tinyint(1) DEFAULT '0',
  `id_pessoa` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_loja_cartoes_codigo` (`codigo`),
  KEY `fk_loja_cartoes_pessoa` (`id_pessoa`),
  CONSTRAINT `fk_loja_cartoes_pessoa` FOREIGN KEY (`id_pessoa`) REFERENCES `loja_pessoas` (`id_pessoa`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_categorias
DROP TABLE IF EXISTS `loja_categorias`;
CREATE TABLE `loja_categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `icone` varchar(50) NOT NULL,
  `ordem` int(11) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: loja_contatos_whatsapp
DROP TABLE IF EXISTS `loja_contatos_whatsapp`;
CREATE TABLE `loja_contatos_whatsapp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Contatos de clientes para WhatsApp';

-- Tabela: loja_encomenda_atualizacoes
DROP TABLE IF EXISTS `loja_encomenda_atualizacoes`;
CREATE TABLE `loja_encomenda_atualizacoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_encomenda` int(11) NOT NULL,
  `texto` varchar(2000) NOT NULL,
  `usuario_id` int(10) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_loja_enc_atual_enc` (`id_encomenda`),
  KEY `fk_loja_enc_atual_user` (`usuario_id`),
  CONSTRAINT `fk_loja_enc_atual_enc` FOREIGN KEY (`id_encomenda`) REFERENCES `loja_encomendas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_enc_atual_user` FOREIGN KEY (`usuario_id`) REFERENCES `loja_usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: loja_encomendas
DROP TABLE IF EXISTS `loja_encomendas`;
CREATE TABLE `loja_encomendas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('encomenda','recado') NOT NULL DEFAULT 'encomenda',
  `status` enum('pendente','concluido') NOT NULL DEFAULT 'pendente',
  `prioridade` enum('normal','urgente') NOT NULL DEFAULT 'normal',
  `titulo` varchar(255) NOT NULL,
  `observacao` text,
  `quantidade` int(11) DEFAULT NULL,
  `id_contato_whatsapp` int(11) DEFAULT NULL,
  `id_pessoa` int(10) DEFAULT NULL,
  `nome_cliente_manual` varchar(255) DEFAULT NULL,
  `id_usuario_criador` int(10) NOT NULL,
  `nome_usuario_criador` varchar(150) DEFAULT NULL,
  `id_usuario_atribuido` int(10) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `done_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_loja_enc_status` (`status`),
  KEY `idx_loja_enc_tipo` (`tipo`),
  KEY `fk_loja_enc_pessoa` (`id_pessoa`),
  KEY `fk_loja_enc_user_criador` (`id_usuario_criador`),
  KEY `fk_loja_enc_user_atrib` (`id_usuario_atribuido`),
  KEY `fk_loja_enc_contato_wa` (`id_contato_whatsapp`),
  CONSTRAINT `fk_loja_enc_contato_wa` FOREIGN KEY (`id_contato_whatsapp`) REFERENCES `loja_contatos_whatsapp` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_enc_pessoa` FOREIGN KEY (`id_pessoa`) REFERENCES `loja_pessoas` (`id_pessoa`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_enc_user_atrib` FOREIGN KEY (`id_usuario_atribuido`) REFERENCES `loja_usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_enc_user_criador` FOREIGN KEY (`id_usuario_criador`) REFERENCES `loja_usuarios` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: loja_fornecedores
DROP TABLE IF EXISTS `loja_fornecedores`;
CREATE TABLE `loja_fornecedores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(200) NOT NULL COMMENT 'Razão social ou nome principal',
  `nome_fantasia` varchar(200) DEFAULT NULL,
  `cnpj` varchar(18) DEFAULT NULL,
  `contato` varchar(120) DEFAULT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `endereco` varchar(500) DEFAULT NULL,
  `observacoes` text,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_loja_fornecedores_cnpj` (`cnpj`),
  KEY `idx_loja_fornecedores_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: loja_grupos
DROP TABLE IF EXISTS `loja_grupos`;
CREATE TABLE `loja_grupos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: loja_grupos_permissoes
DROP TABLE IF EXISTS `loja_grupos_permissoes`;
CREATE TABLE `loja_grupos_permissoes` (
  `grupo_id` int(11) NOT NULL,
  `permissao_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`grupo_id`,`permissao_id`),
  KEY `permissao_id` (`permissao_id`),
  CONSTRAINT `fk_loja_grupos_permissoes_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `loja_grupos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_grupos_permissoes_permissao` FOREIGN KEY (`permissao_id`) REFERENCES `loja_permissoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: loja_historico_estoque
DROP TABLE IF EXISTS `loja_historico_estoque`;
CREATE TABLE `loja_historico_estoque` (
  `id_historico` int(11) NOT NULL AUTO_INCREMENT,
  `id_produto` int(11) NOT NULL,
  `tipo_operacao` enum('entrada','saida') COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` int(11) NOT NULL,
  `quantidade_anterior` int(11) NOT NULL,
  `motivo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fornecedor_id` int(11) DEFAULT NULL,
  `data_operacao` datetime NOT NULL,
  PRIMARY KEY (`id_historico`),
  KEY `fk_loja_historico_produto` (`id_produto`),
  KEY `idx_loja_hist_est_forn` (`fornecedor_id`),
  CONSTRAINT `fk_loja_hist_est_forn` FOREIGN KEY (`fornecedor_id`) REFERENCES `loja_fornecedores` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_historico_produto` FOREIGN KEY (`id_produto`) REFERENCES `loja_produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_historico_saldo
DROP TABLE IF EXISTS `loja_historico_saldo`;
CREATE TABLE `loja_historico_saldo` (
  `id_historico` int(11) NOT NULL AUTO_INCREMENT,
  `id_pessoa` int(11) NOT NULL,
  `tipo_operacao` enum('credito','debito','custo cartao','dinheiro','bonus') COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `saldo_anterior` decimal(10,2) NOT NULL,
  `saldo_novo` decimal(10,2) NOT NULL,
  `motivo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_operacao` datetime NOT NULL,
  PRIMARY KEY (`id_historico`),
  KEY `idx_loja_historico_pessoa` (`id_pessoa`),
  CONSTRAINT `fk_loja_historico_saldo_pessoa` FOREIGN KEY (`id_pessoa`) REFERENCES `loja_pessoas` (`id_pessoa`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_historico_transacoes_sistema
DROP TABLE IF EXISTS `loja_historico_transacoes_sistema`;
CREATE TABLE `loja_historico_transacoes_sistema` (
  `id_transacao` int(11) NOT NULL AUTO_INCREMENT,
  `nome_usuario` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `grupo_usuario` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_transacao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valor` decimal(10,2) DEFAULT NULL,
  `id_pessoa` int(11) DEFAULT NULL,
  `cartao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `create_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_itens_venda
DROP TABLE IF EXISTS `loja_itens_venda`;
CREATE TABLE `loja_itens_venda` (
  `id_item` int(10) NOT NULL AUTO_INCREMENT,
  `id_venda` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `valor_unitario` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_item`),
  KEY `idx_loja_itens_venda` (`id_venda`),
  KEY `idx_loja_itens_produto` (`id_produto`),
  CONSTRAINT `fk_loja_itens_produto` FOREIGN KEY (`id_produto`) REFERENCES `loja_produtos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_itens_venda` FOREIGN KEY (`id_venda`) REFERENCES `loja_vendas` (`id_venda`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_permissoes
DROP TABLE IF EXISTS `loja_permissoes`;
CREATE TABLE `loja_permissoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `pagina` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: loja_pessoas
DROP TABLE IF EXISTS `loja_pessoas`;
CREATE TABLE `loja_pessoas` (
  `id_pessoa` int(10) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cpf` varchar(14) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefone` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_cadastro` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pessoa`),
  UNIQUE KEY `uk_loja_pessoas_cpf` (`cpf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_produtos
DROP TABLE IF EXISTS `loja_produtos`;
CREATE TABLE `loja_produtos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_produto` varchar(100) NOT NULL,
  `codigo_barras` varchar(32) DEFAULT NULL COMMENT 'EAN / código principal',
  `descricao` text,
  `imagem_path` varchar(500) DEFAULT NULL COMMENT 'Caminho relativo ao módulo',
  `preco` decimal(10,2) NOT NULL,
  `preco_custo` decimal(10,2) DEFAULT NULL,
  `estoque` int(11) NOT NULL DEFAULT '0',
  `estoque_minimo` int(11) NOT NULL DEFAULT '0',
  `estoque_maximo` int(11) DEFAULT NULL COMMENT 'Opcional',
  `categoria_id` int(11) DEFAULT NULL,
  `fornecedor_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `bloqueado` tinyint(1) DEFAULT '0' COMMENT '1=bloqueado para venda',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `categoria_id` (`categoria_id`),
  KEY `idx_loja_produtos_codigo_barras` (`codigo_barras`),
  KEY `idx_loja_produtos_fornecedor` (`fornecedor_id`),
  CONSTRAINT `fk_loja_produtos_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `loja_categorias` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_produtos_fornecedor` FOREIGN KEY (`fornecedor_id`) REFERENCES `loja_fornecedores` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: loja_saldos_cartao
DROP TABLE IF EXISTS `loja_saldos_cartao`;
CREATE TABLE `loja_saldos_cartao` (
  `id_saldo` int(11) NOT NULL AUTO_INCREMENT,
  `id_pessoa` int(11) NOT NULL,
  `saldo` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id_saldo`),
  KEY `fk_loja_saldo_pessoa` (`id_pessoa`),
  CONSTRAINT `fk_loja_saldo_pessoa` FOREIGN KEY (`id_pessoa`) REFERENCES `loja_pessoas` (`id_pessoa`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: loja_usuarios
DROP TABLE IF EXISTS `loja_usuarios`;
CREATE TABLE `loja_usuarios` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `membro_id` varchar(36) DEFAULT NULL COMMENT 'FK lógica membros_membros.id',
  `nome` varchar(100) NOT NULL,
  `nome_funcao` varchar(100) DEFAULT NULL COMMENT 'Função / papel na loja',
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uk_loja_usuarios_membro_id` (`membro_id`),
  KEY `grupo_id` (`grupo_id`),
  CONSTRAINT `fk_loja_usuarios_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `loja_grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: loja_venda_formas_pagamento
DROP TABLE IF EXISTS `loja_venda_formas_pagamento`;
CREATE TABLE `loja_venda_formas_pagamento` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_venda` int(11) NOT NULL,
  `forma` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'dinheiro, pix, debito, credito, cartao, ...',
  `valor` decimal(10,2) NOT NULL,
  `troco` decimal(10,2) DEFAULT NULL COMMENT 'Somente dinheiro: troco ao cliente',
  `detalhe` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'NSU, parcelas, etc.',
  PRIMARY KEY (`id`),
  KEY `idx_loja_vfp_venda` (`id_venda`),
  CONSTRAINT `fk_loja_vfp_venda` FOREIGN KEY (`id_venda`) REFERENCES `loja_vendas` (`id_venda`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: loja_vendas
DROP TABLE IF EXISTS `loja_vendas`;
CREATE TABLE `loja_vendas` (
  `id_venda` int(10) NOT NULL AUTO_INCREMENT,
  `caixa_id` int(11) DEFAULT NULL COMMENT 'ID do caixa onde a venda foi realizada',
  `id_pessoa` int(11) NOT NULL,
  `valor_total` decimal(10,2) NOT NULL,
  `Tipo_venda` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'dinheiro, credito, debito, pix, cortesia',
  `Atendente` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Nome do usuário que realizou a venda',
  `estornada` tinyint(1) DEFAULT NULL COMMENT '1=estornada, NULL/0=não estornada',
  `data_venda` datetime NOT NULL,
  PRIMARY KEY (`id_venda`),
  KEY `fk_loja_vendas_pessoa` (`id_pessoa`),
  KEY `idx_loja_caixa_id` (`caixa_id`),
  KEY `idx_loja_vendas_data` (`data_venda`),
  CONSTRAINT `fk_loja_vendas_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `loja_caixas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_loja_vendas_pessoa` FOREIGN KEY (`id_pessoa`) REFERENCES `loja_pessoas` (`id_pessoa`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================================================
-- 04 — Catequistas
-- =============================================================================

-- Tabela: ctq_catequisandos
DROP TABLE IF EXISTS `ctq_catequisandos`;
CREATE TABLE `ctq_catequisandos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_completo` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `endereco` text COLLATE utf8mb4_unicode_ci,
  `nome_pai` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nome_mae` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `padrinho` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `madrinha` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone_crismando` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone_responsavel` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idade` int(11) DEFAULT NULL,
  `tem_foto` tinyint(1) DEFAULT '0',
  `whatsapp_crismando` tinyint(1) DEFAULT '0',
  `whatsapp_responsavel` tinyint(1) DEFAULT '0',
  `turma` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `add_grupo_wpp_crismando` tinyint(1) DEFAULT '0',
  `add_grupo_wpp_responsavel` tinyint(1) DEFAULT '0',
  `rg_crismando` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rg_pais` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comp_endereco` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cert_batismo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cert_primeira_comunhao` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taxa` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valor_taxa` decimal(10,2) DEFAULT NULL,
  `taxa_paga` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `padrinho_madrinha` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rg_padrinho_madrinha` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comp_residencia_padrinho_madrinha` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cert_crisma_padrinho_madrinha` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `certidao_crisma` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nome` (`nome_completo`),
  KEY `idx_turma` (`turma`),
  KEY `idx_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ctq_catequistas
DROP TABLE IF EXISTS `ctq_catequistas`;
CREATE TABLE `ctq_catequistas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `especialidade` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cor` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#f7e6b4',
  `quantidade_encontros` int(11) NOT NULL DEFAULT '0',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nome` (`nome`),
  KEY `idx_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ctq_catequizandos
DROP TABLE IF EXISTS `ctq_catequizandos`;
CREATE TABLE `ctq_catequizandos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `turma_id` int(11) NOT NULL,
  `nome_completo` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `endereco` text COLLATE utf8mb4_unicode_ci,
  `nome_pai` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nome_mae` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `padrinho` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `madrinha` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone_crismando` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone_responsavel` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idade` int(11) DEFAULT NULL,
  `tem_foto` tinyint(1) DEFAULT '0',
  `whatsapp_crismando` tinyint(1) DEFAULT '0',
  `whatsapp_responsavel` tinyint(1) DEFAULT '0',
  `turma` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `add_grupo_wpp_crismando` tinyint(1) DEFAULT '0',
  `add_grupo_wpp_responsavel` tinyint(1) DEFAULT '0',
  `rg_crismando` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rg_pais` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comp_endereco` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cert_batismo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cert_primeira_comunhao` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taxa` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valor_taxa` decimal(10,2) DEFAULT NULL,
  `taxa_paga` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `padrinho_madrinha` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rg_padrinho_madrinha` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comp_residencia_padrinho_madrinha` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cert_crisma_padrinho_madrinha` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `certidao_crisma` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cq_turma` (`turma_id`),
  KEY `idx_nome` (`nome_completo`),
  KEY `idx_turma_legacy` (`turma`),
  KEY `idx_ativo` (`ativo`),
  KEY `idx_cq_turma_ativo` (`turma_id`,`ativo`),
  KEY `idx_cq_turma_nome_ativo` (`turma_id`,`nome_completo`,`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ctq_configuracoes
DROP TABLE IF EXISTS `ctq_configuracoes`;
CREATE TABLE `ctq_configuracoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `chave` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` text COLLATE utf8mb4_unicode_ci,
  `descricao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo` enum('boolean','string','number','json') COLLATE utf8mb4_unicode_ci DEFAULT 'string',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave` (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ctq_crismandos
DROP TABLE IF EXISTS `ctq_crismandos`;
CREATE TABLE `ctq_crismandos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_completo` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `endereco` text COLLATE utf8mb4_unicode_ci,
  `nome_pai` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nome_mae` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `padrinho` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `madrinha` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone_crismando` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone_responsavel` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idade` int(11) DEFAULT NULL,
  `tem_foto` tinyint(1) DEFAULT '0',
  `whatsapp_crismando` tinyint(1) DEFAULT '0',
  `whatsapp_responsavel` tinyint(1) DEFAULT '0',
  `turma` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `add_grupo_wpp_crismando` tinyint(1) DEFAULT '0',
  `add_grupo_wpp_responsavel` tinyint(1) DEFAULT '0',
  `rg_crismando` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rg_pais` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comp_endereco` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cert_batismo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cert_primeira_comunhao` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taxa` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valor_taxa` decimal(10,2) DEFAULT NULL,
  `taxa_paga` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `padrinho_madrinha` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rg_padrinho_madrinha` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comp_residencia_padrinho_madrinha` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cert_crisma_padrinho_madrinha` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `certidao_crisma` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nome` (`nome_completo`),
  KEY `idx_turma` (`turma`),
  KEY `idx_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ctq_encontros
DROP TABLE IF EXISTS `ctq_encontros`;
CREATE TABLE `ctq_encontros` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `turma_id` int(11) NOT NULL,
  `data_encontro` date NOT NULL,
  `tema_completo` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catequistas` text COLLATE utf8mb4_unicode_ci,
  `cores_catequistas` text COLLATE utf8mb4_unicode_ci,
  `tem_encontro` tinyint(1) DEFAULT '1',
  `observacoes_encontro` text COLLATE utf8mb4_unicode_ci,
  `concluido` tinyint(1) DEFAULT '0',
  `ativo` tinyint(1) DEFAULT '1',
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `catequistas_domingo_a` text COLLATE utf8mb4_unicode_ci,
  `cores_domingo_a` text COLLATE utf8mb4_unicode_ci,
  `catequistas_domingo_b` text COLLATE utf8mb4_unicode_ci,
  `cores_domingo_b` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_turm_data` (`turma_id`,`data_encontro`),
  KEY `idx_concluido` (`concluido`),
  KEY `idx_ativo` (`ativo`),
  KEY `idx_enc_turma_concl_temativo` (`turma_id`,`concluido`,`tem_encontro`,`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ctq_permissoes_usuarios
DROP TABLE IF EXISTS `ctq_permissoes_usuarios`;
CREATE TABLE `ctq_permissoes_usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `acesso_dashboard` tinyint(1) DEFAULT '1',
  `acesso_lista_presenca` tinyint(1) DEFAULT '1',
  `acesso_encontros` tinyint(1) DEFAULT '1',
  `acesso_documentacao` tinyint(1) DEFAULT '1',
  `acesso_configuracoes` tinyint(1) DEFAULT '0',
  `ocultar_importar_documentacao` tinyint(1) DEFAULT '0',
  `ocultar_importar_presenca` tinyint(1) DEFAULT '0',
  `mostrar_importar_csv_documentacao` tinyint(1) DEFAULT '0',
  `mostrar_importar_csv_presenca` tinyint(1) DEFAULT '0',
  `criar_crismando` tinyint(1) DEFAULT '1',
  `editar_crismando` tinyint(1) DEFAULT '1',
  `excluir_crismando` tinyint(1) DEFAULT '0',
  `criar_encontro` tinyint(1) DEFAULT '1',
  `editar_encontro` tinyint(1) DEFAULT '1',
  `excluir_encontro` tinyint(1) DEFAULT '0',
  `marcar_presenca` tinyint(1) DEFAULT '1',
  `concluir_encontro` tinyint(1) DEFAULT '1',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_usuario` (`usuario_id`),
  CONSTRAINT `fk_ctq_permissoes_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `ctq_usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ctq_presencas
DROP TABLE IF EXISTS `ctq_presencas`;
CREATE TABLE `ctq_presencas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `catequizando_id` int(11) NOT NULL,
  `encontro_id` int(11) NOT NULL,
  `presente` tinyint(1) DEFAULT '0',
  `justificativa` text COLLATE utf8mb4_unicode_ci,
  `observacao` text COLLATE utf8mb4_unicode_ci,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_registro_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_presenca` (`catequizando_id`,`encontro_id`),
  KEY `idx_cq` (`catequizando_id`),
  KEY `idx_enc` (`encontro_id`),
  KEY `idx_presente` (`presente`),
  KEY `idx_pre_enc_presente` (`encontro_id`,`presente`,`catequizando_id`),
  KEY `idx_pre_cq_presente_enc` (`catequizando_id`,`presente`,`encontro_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ctq_schema_migrations
DROP TABLE IF EXISTS `ctq_schema_migrations`;
CREATE TABLE `ctq_schema_migrations` (
  `migration_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`migration_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ctq_turmas_encontros
DROP TABLE IF EXISTS `ctq_turmas_encontros`;
CREATE TABLE `ctq_turmas_encontros` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contexto` enum('crisma','catequese') COLLATE utf8mb4_unicode_ci NOT NULL,
  `dia_slug` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dia_label` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `turma_letra` char(1) COLLATE utf8mb4_unicode_ci NOT NULL,
  `turma_label` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tabela_encontros` varchar(92) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tabela_presencas` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_turma_contexto` (`contexto`,`dia_slug`,`turma_letra`),
  KEY `idx_contexto` (`contexto`),
  KEY `idx_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ctq_usuarios
DROP TABLE IF EXISTS `ctq_usuarios`;
CREATE TABLE `ctq_usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `senha` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_completo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_usuario` enum('admin','gerente','coordenador','catequista') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gerente',
  `area_acesso` enum('geral','crisma','catequese') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'crisma',
  `ativo` tinyint(1) DEFAULT '1',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `membro_id` varchar(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'FK lógica membros_membros.id',
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`),
  UNIQUE KEY `uk_ctq_usuarios_membro_id` (`membro_id`),
  KEY `idx_usuario` (`usuario`),
  KEY `idx_tipo_usuario` (`tipo_usuario`),
  KEY `idx_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================================================
-- 05 — Membros
-- =============================================================================

-- Tabela: membros_alocacoes
DROP TABLE IF EXISTS `membros_alocacoes`;
CREATE TABLE `membros_alocacoes` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `item_escala_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `membro_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `status` enum('convite','confirmado','faltou','substituido') COLLATE latin1_general_ci DEFAULT 'convite',
  `data_convite` timestamp NULL DEFAULT NULL,
  `data_confirmacao` timestamp NULL DEFAULT NULL,
  `observacoes` text COLLATE latin1_general_ci,
  `substituto_id` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `substituto_id` (`substituto_id`),
  KEY `idx_alocacoes_evento` (`item_escala_id`),
  KEY `idx_alocacoes_membro` (`membro_id`),
  CONSTRAINT `membros_alocacoes_ibfk_1` FOREIGN KEY (`item_escala_id`) REFERENCES `membros_itens_escala` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_alocacoes_ibfk_2` FOREIGN KEY (`membro_id`) REFERENCES `membros_membros` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_alocacoes_ibfk_3` FOREIGN KEY (`substituto_id`) REFERENCES `membros_membros` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_anexos
DROP TABLE IF EXISTS `membros_anexos`;
CREATE TABLE `membros_anexos` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `entidade_tipo` varchar(50) COLLATE latin1_general_ci NOT NULL,
  `entidade_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `nome_arquivo` varchar(255) COLLATE latin1_general_ci NOT NULL,
  `tipo_arquivo` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `tamanho_bytes` bigint(20) DEFAULT NULL,
  `url_arquivo` text COLLATE latin1_general_ci NOT NULL,
  `descricao` text COLLATE latin1_general_ci,
  `created_by` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `membros_anexos_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `membros_membros` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_auditoria_logs
DROP TABLE IF EXISTS `membros_auditoria_logs`;
CREATE TABLE `membros_auditoria_logs` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `entidade_tipo` varchar(50) COLLATE latin1_general_ci NOT NULL,
  `entidade_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `acao` enum('create','update','delete','view') COLLATE latin1_general_ci NOT NULL,
  `campo_alterado` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `valor_anterior` text COLLATE latin1_general_ci,
  `valor_novo` text COLLATE latin1_general_ci,
  `usuario_id` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE latin1_general_ci DEFAULT NULL,
  `user_agent` text COLLATE latin1_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_auditoria_entidade` (`entidade_tipo`,`entidade_id`),
  KEY `idx_auditoria_usuario` (`usuario_id`),
  KEY `idx_auditoria_data` (`created_at`),
  CONSTRAINT `membros_auditoria_logs_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `membros_membros` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_candidaturas
DROP TABLE IF EXISTS `membros_candidaturas`;
CREATE TABLE `membros_candidaturas` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `vaga_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `membro_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `status` enum('pendente','aprovada','rejeitada','cancelada') COLLATE latin1_general_ci DEFAULT 'pendente',
  `data_candidatura` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_aprovacao` timestamp NULL DEFAULT NULL,
  `aprovado_por` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `observacoes` text COLLATE latin1_general_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_vaga_membro` (`vaga_id`,`membro_id`),
  KEY `aprovado_por` (`aprovado_por`),
  KEY `idx_candidaturas_vaga` (`vaga_id`),
  KEY `idx_candidaturas_membro` (`membro_id`),
  CONSTRAINT `membros_candidaturas_ibfk_1` FOREIGN KEY (`vaga_id`) REFERENCES `membros_vagas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_candidaturas_ibfk_2` FOREIGN KEY (`membro_id`) REFERENCES `membros_membros` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_candidaturas_ibfk_3` FOREIGN KEY (`aprovado_por`) REFERENCES `membros_membros` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_checkins
DROP TABLE IF EXISTS `membros_checkins`;
CREATE TABLE `membros_checkins` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `evento_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `membro_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `alocacao_id` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `status` enum('presente','ausente_justificado','ausente','substituido') COLLATE latin1_general_ci NOT NULL,
  `data_checkin` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `justificativa` text COLLATE latin1_general_ci,
  `creditos_servico` decimal(5,2) DEFAULT '0.00',
  `observacoes` text COLLATE latin1_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `alocacao_id` (`alocacao_id`),
  KEY `idx_checkins_evento` (`evento_id`),
  KEY `idx_checkins_membro` (`membro_id`),
  CONSTRAINT `membros_checkins_ibfk_1` FOREIGN KEY (`evento_id`) REFERENCES `membros_eventos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_checkins_ibfk_2` FOREIGN KEY (`membro_id`) REFERENCES `membros_membros` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_checkins_ibfk_3` FOREIGN KEY (`alocacao_id`) REFERENCES `membros_alocacoes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_comunicados
DROP TABLE IF EXISTS `membros_comunicados`;
CREATE TABLE `membros_comunicados` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `titulo` varchar(255) COLLATE latin1_general_ci NOT NULL,
  `conteudo` text COLLATE latin1_general_ci NOT NULL,
  `tipo` enum('escala','formacao','evento_especial','mudanca_horario','geral') COLLATE latin1_general_ci NOT NULL,
  `destinatarios` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `enviado_por` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `data_envio` timestamp NULL DEFAULT NULL,
  `status` enum('rascunho','enviado','cancelado') COLLATE latin1_general_ci DEFAULT 'rascunho',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `enviado_por` (`enviado_por`),
  CONSTRAINT `membros_comunicados_ibfk_1` FOREIGN KEY (`enviado_por`) REFERENCES `membros_membros` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_consentimentos_lgpd
DROP TABLE IF EXISTS `membros_consentimentos_lgpd`;
CREATE TABLE `membros_consentimentos_lgpd` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `membro_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `finalidade` varchar(100) COLLATE latin1_general_ci NOT NULL,
  `consentimento` tinyint(1) NOT NULL,
  `data_consentimento` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_consentimento` varchar(45) COLLATE latin1_general_ci DEFAULT NULL,
  `user_agent` text COLLATE latin1_general_ci,
  `versao_termo` varchar(20) COLLATE latin1_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `membro_id` (`membro_id`),
  KEY `idx_lgpd_membro` (`membro_id`),
  KEY `idx_lgpd_finalidade` (`finalidade`),
  KEY `idx_lgpd_consentimento` (`consentimento`),
  CONSTRAINT `membros_consentimentos_lgpd_ibfk_1` FOREIGN KEY (`membro_id`) REFERENCES `membros_membros` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_contatos_membro
DROP TABLE IF EXISTS `membros_contatos_membro`;
CREATE TABLE `membros_contatos_membro` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `membro_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `tipo` enum('celular','whatsapp','email','telefone_fixo') COLLATE latin1_general_ci NOT NULL,
  `valor` varchar(255) COLLATE latin1_general_ci NOT NULL,
  `principal` tinyint(1) DEFAULT '0',
  `data_inicio` date DEFAULT NULL,
  `data_fim` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `membro_id` (`membro_id`),
  KEY `idx_contatos_membro` (`membro_id`),
  KEY `idx_contatos_principal` (`membro_id`,`principal`),
  KEY `idx_contatos_tipo` (`tipo`),
  CONSTRAINT `membros_contatos_membro_ibfk_1` FOREIGN KEY (`membro_id`) REFERENCES `membros_membros` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_documentos_membro
DROP TABLE IF EXISTS `membros_documentos_membro`;
CREATE TABLE `membros_documentos_membro` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `membro_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `tipo_documento` varchar(50) COLLATE latin1_general_ci NOT NULL,
  `numero` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `orgao_emissor` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `data_emissao` date DEFAULT NULL,
  `data_vencimento` date DEFAULT NULL,
  `arquivo_url` text COLLATE latin1_general_ci,
  `observacoes` text COLLATE latin1_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `membro_id` (`membro_id`),
  KEY `idx_documentos_membro` (`membro_id`),
  CONSTRAINT `membros_documentos_membro_ibfk_1` FOREIGN KEY (`membro_id`) REFERENCES `membros_membros` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_enderecos_membro
DROP TABLE IF EXISTS `membros_enderecos_membro`;
CREATE TABLE `membros_enderecos_membro` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `membro_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `rua` varchar(255) COLLATE latin1_general_ci DEFAULT NULL,
  `numero` varchar(20) COLLATE latin1_general_ci DEFAULT NULL,
  `bairro` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `cidade` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `uf` varchar(2) COLLATE latin1_general_ci DEFAULT NULL,
  `cep` varchar(10) COLLATE latin1_general_ci DEFAULT NULL,
  `principal` tinyint(1) DEFAULT '0',
  `data_inicio` date DEFAULT NULL,
  `data_fim` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `membro_id` (`membro_id`),
  KEY `idx_enderecos_membro` (`membro_id`),
  KEY `idx_enderecos_principal` (`membro_id`,`principal`),
  KEY `idx_enderecos_cidade` (`cidade`),
  CONSTRAINT `membros_enderecos_membro_ibfk_1` FOREIGN KEY (`membro_id`) REFERENCES `membros_membros` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_escalas
DROP TABLE IF EXISTS `membros_escalas`;
CREATE TABLE `membros_escalas` (
  `id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pastoral_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `periodo_inicio` date NOT NULL,
  `periodo_fim` date NOT NULL,
  `periodicidade` enum('semanal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'semanal',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_escalas_pastoral` (`pastoral_id`),
  KEY `idx_escalas_periodo` (`periodo_inicio`,`periodo_fim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: membros_escalas_eventos
DROP TABLE IF EXISTS `membros_escalas_eventos`;
CREATE TABLE `membros_escalas_eventos` (
  `id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pastoral_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `titulo` varchar(140) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `data` date NOT NULL,
  `hora` time NOT NULL,
  `created_by` varchar(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pastoral_data` (`pastoral_id`,`data`),
  KEY `idx_escalas_eventos_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: membros_escalas_funcao_membros
DROP TABLE IF EXISTS `membros_escalas_funcao_membros`;
CREATE TABLE `membros_escalas_funcao_membros` (
  `id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `funcao_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `membro_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_funcao_membro` (`funcao_id`,`membro_id`),
  KEY `idx_escalas_funcao_membros_funcao` (`funcao_id`),
  KEY `idx_escalas_funcao_membros_membro` (`membro_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: membros_escalas_funcoes
DROP TABLE IF EXISTS `membros_escalas_funcoes`;
CREATE TABLE `membros_escalas_funcoes` (
  `id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `evento_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_funcao` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Nome da função',
  `ordem` int(11) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_evento` (`evento_id`),
  KEY `idx_escalas_funcoes_ordem` (`evento_id`,`ordem`),
  KEY `idx_escalas_funcoes_nome` (`nome_funcao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: membros_escalas_logs
DROP TABLE IF EXISTS `membros_escalas_logs`;
CREATE TABLE `membros_escalas_logs` (
  `id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `evento_id` varchar(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_id` varchar(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acao` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `detalhes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: membros_escalas_posicoes
DROP TABLE IF EXISTS `membros_escalas_posicoes`;
CREATE TABLE `membros_escalas_posicoes` (
  `id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `turno_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_posicao` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacidade` int(11) NOT NULL DEFAULT '1',
  `ordem` int(11) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_posicoes_turno` (`turno_id`),
  CONSTRAINT `fk_posicoes_turno` FOREIGN KEY (`turno_id`) REFERENCES `membros_escalas_turnos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: membros_escalas_posicoes_membros
DROP TABLE IF EXISTS `membros_escalas_posicoes_membros`;
CREATE TABLE `membros_escalas_posicoes_membros` (
  `id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `posicao_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `membro_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pos_membros_posicao` (`posicao_id`),
  KEY `idx_pos_membros_membro` (`membro_id`),
  CONSTRAINT `fk_pos_membros_posicao` FOREIGN KEY (`posicao_id`) REFERENCES `membros_escalas_posicoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: membros_escalas_turnos
DROP TABLE IF EXISTS `membros_escalas_turnos`;
CREATE TABLE `membros_escalas_turnos` (
  `id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `escala_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` date NOT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fim` time DEFAULT NULL,
  `local` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_turnos_escala` (`escala_id`),
  KEY `idx_turnos_data` (`data`),
  CONSTRAINT `fk_turnos_escala` FOREIGN KEY (`escala_id`) REFERENCES `membros_escalas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: membros_eventos
DROP TABLE IF EXISTS `membros_eventos`;
CREATE TABLE `membros_eventos` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `nome` varchar(255) COLLATE latin1_general_ci NOT NULL,
  `tipo` enum('missa','reuniao','formacao','acao_social','feira','festa_patronal','outro') COLLATE latin1_general_ci NOT NULL,
  `data_evento` date NOT NULL,
  `horario` time DEFAULT NULL,
  `local` varchar(255) COLLATE latin1_general_ci DEFAULT NULL,
  `responsavel_id` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `descricao` text COLLATE latin1_general_ci,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `Eventos_url` varchar(100) COLLATE latin1_general_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `responsavel_id` (`responsavel_id`),
  KEY `idx_eventos_data` (`data_evento`),
  KEY `idx_eventos_tipo` (`tipo`),
  KEY `idx_eventos_ativo` (`ativo`),
  KEY `idx_eventos_responsavel` (`responsavel_id`),
  KEY `idx_eventos_data_ativo` (`data_evento`,`ativo`),
  CONSTRAINT `membros_eventos_ibfk_1` FOREIGN KEY (`responsavel_id`) REFERENCES `membros_membros` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_eventos_pastorais
DROP TABLE IF EXISTS `membros_eventos_pastorais`;
CREATE TABLE `membros_eventos_pastorais` (
  `id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `evento_id` varchar(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'ID do evento (FK membros_eventos)',
  `pastoral_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Tipo do evento em texto livre',
  `data_evento` date NOT NULL,
  `horario` time DEFAULT NULL,
  `local` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responsavel_id` varchar(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_evento_pastoral` (`evento_id`,`pastoral_id`),
  KEY `idx_evento_pastoral` (`pastoral_id`),
  KEY `idx_evento_data` (`data_evento`),
  KEY `idx_evento_ativo` (`ativo`),
  KEY `idx_evento_responsavel` (`responsavel_id`),
  KEY `idx_eventos_pastorais_pastoral` (`pastoral_id`),
  KEY `idx_eventos_pastorais_evento` (`evento_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: membros_formacoes
DROP TABLE IF EXISTS `membros_formacoes`;
CREATE TABLE `membros_formacoes` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `nome` varchar(255) COLLATE latin1_general_ci NOT NULL,
  `tipo` varchar(50) COLLATE latin1_general_ci NOT NULL,
  `descricao` text COLLATE latin1_general_ci,
  `duracao_meses` int(11) DEFAULT NULL,
  `validade_meses` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_funcoes
DROP TABLE IF EXISTS `membros_funcoes`;
CREATE TABLE `membros_funcoes` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `nome` varchar(100) COLLATE latin1_general_ci NOT NULL,
  `descricao` text COLLATE latin1_general_ci,
  `categoria` varchar(50) COLLATE latin1_general_ci DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_habilidades_tags
DROP TABLE IF EXISTS `membros_habilidades_tags`;
CREATE TABLE `membros_habilidades_tags` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `nome` varchar(100) COLLATE latin1_general_ci NOT NULL,
  `categoria` varchar(50) COLLATE latin1_general_ci DEFAULT NULL,
  `descricao` text COLLATE latin1_general_ci,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_itens_escala
DROP TABLE IF EXISTS `membros_itens_escala`;
CREATE TABLE `membros_itens_escala` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `evento_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `funcao_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `quantidade_necessaria` int(11) NOT NULL DEFAULT '1',
  `observacoes` text COLLATE latin1_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `evento_id` (`evento_id`),
  KEY `funcao_id` (`funcao_id`),
  CONSTRAINT `membros_itens_escala_ibfk_1` FOREIGN KEY (`evento_id`) REFERENCES `membros_eventos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_itens_escala_ibfk_2` FOREIGN KEY (`funcao_id`) REFERENCES `membros_funcoes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_membros
DROP TABLE IF EXISTS `membros_membros`;
CREATE TABLE `membros_membros` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `nome_completo` varchar(255) COLLATE latin1_general_ci NOT NULL,
  `apelido` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `sexo` enum('M','F','Outro') COLLATE latin1_general_ci DEFAULT NULL,
  `celular_whatsapp` varchar(20) COLLATE latin1_general_ci DEFAULT NULL,
  `email` varchar(255) COLLATE latin1_general_ci DEFAULT NULL,
  `telefone_fixo` varchar(20) COLLATE latin1_general_ci DEFAULT NULL,
  `rua` varchar(255) COLLATE latin1_general_ci DEFAULT NULL,
  `numero` varchar(20) COLLATE latin1_general_ci DEFAULT NULL,
  `bairro` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `cidade` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `uf` varchar(2) COLLATE latin1_general_ci DEFAULT NULL,
  `cep` varchar(10) COLLATE latin1_general_ci DEFAULT NULL,
  `cpf` varchar(14) COLLATE latin1_general_ci DEFAULT NULL,
  `rg` varchar(20) COLLATE latin1_general_ci DEFAULT NULL,
  `lgpd_consentimento_data` timestamp NULL DEFAULT NULL,
  `lgpd_consentimento_finalidade` text COLLATE latin1_general_ci,
  `paroquiano` tinyint(1) DEFAULT '0',
  `comunidade_ou_capelania` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `data_entrada` date DEFAULT NULL,
  `foto_url` text COLLATE latin1_general_ci,
  `observacoes_pastorais` text COLLATE latin1_general_ci,
  `preferencias_contato` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `dias_turnos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `frequencia` enum('semanal','mensal','eventual') COLLATE latin1_general_ci DEFAULT NULL,
  `periodo` enum('manha','tarde','noite') COLLATE latin1_general_ci DEFAULT NULL,
  `habilidades` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `status` enum('ativo','afastado','em_discernimento','bloqueado') COLLATE latin1_general_ci DEFAULT 'ativo',
  `motivo_bloqueio` longtext COLLATE latin1_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `updated_by` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cpf` (`cpf`),
  KEY `idx_membros_nome` (`nome_completo`),
  KEY `idx_membros_cpf` (`cpf`),
  KEY `idx_membros_email` (`email`),
  KEY `idx_membros_status` (`status`),
  KEY `idx_membros_data_entrada` (`data_entrada`),
  KEY `idx_membros_paroquiano` (`paroquiano`),
  KEY `idx_membros_celular` (`celular_whatsapp`),
  KEY `idx_membros_created_at` (`created_at`),
  KEY `idx_membros_status_nome` (`status`,`nome_completo`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_membros_formacoes
DROP TABLE IF EXISTS `membros_membros_formacoes`;
CREATE TABLE `membros_membros_formacoes` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `membro_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `formacao_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `data_conclusao` date NOT NULL,
  `data_validade` date DEFAULT NULL,
  `instituicao` varchar(255) COLLATE latin1_general_ci DEFAULT NULL,
  `certificado_url` text COLLATE latin1_general_ci,
  `observacoes` text COLLATE latin1_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_membro_formacao` (`membro_id`,`formacao_id`,`data_conclusao`),
  KEY `formacao_id` (`formacao_id`),
  CONSTRAINT `membros_membros_formacoes_ibfk_1` FOREIGN KEY (`membro_id`) REFERENCES `membros_membros` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_membros_formacoes_ibfk_2` FOREIGN KEY (`formacao_id`) REFERENCES `membros_formacoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_membros_pastorais
DROP TABLE IF EXISTS `membros_membros_pastorais`;
CREATE TABLE `membros_membros_pastorais` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `membro_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `pastoral_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `funcao_id` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `data_inicio` date NOT NULL,
  `data_fim` date DEFAULT NULL,
  `status` enum('ativo','pausado','finalizado') COLLATE latin1_general_ci DEFAULT 'ativo',
  `prioridade` enum('principal','secundaria') COLLATE latin1_general_ci DEFAULT 'secundaria',
  `carga_horaria_semana` int(11) DEFAULT NULL,
  `preferencias` text COLLATE latin1_general_ci,
  `observacoes` text COLLATE latin1_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_membro_pastoral_funcao` (`membro_id`,`pastoral_id`,`funcao_id`),
  KEY `idx_membros_pastorais_membro` (`membro_id`),
  KEY `idx_membros_pastorais_pastoral` (`pastoral_id`),
  KEY `idx_membros_pastorais_funcao` (`funcao_id`),
  KEY `idx_membros_pastorais_status` (`status`),
  KEY `idx_membros_pastorais_pastoral_membro` (`pastoral_id`,`membro_id`),
  CONSTRAINT `membros_membros_pastorais_ibfk_1` FOREIGN KEY (`membro_id`) REFERENCES `membros_membros` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_membros_pastorais_ibfk_2` FOREIGN KEY (`pastoral_id`) REFERENCES `membros_pastorais` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_membros_pastorais_ibfk_3` FOREIGN KEY (`funcao_id`) REFERENCES `membros_funcoes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_modulo_usuarios
DROP TABLE IF EXISTS `membros_modulo_usuarios`;
CREATE TABLE `membros_modulo_usuarios` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `membro_id` varchar(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'FK lógica para membros_membros.id',
  `papel` enum('admin','coordenador','membro') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'coordenador' COMMENT 'admin=gestão total; coordenador=operacional; membro=visualização limitada',
  `nome_exibicao` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_access` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_membros_modulo_username` (`username`),
  UNIQUE KEY `uk_membros_modulo_membro_id` (`membro_id`),
  KEY `idx_membros_modulo_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Logins do módulo Cadastro de Membros';

-- Tabela: membros_pastorais
DROP TABLE IF EXISTS `membros_pastorais`;
CREATE TABLE `membros_pastorais` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `nome` varchar(255) COLLATE latin1_general_ci NOT NULL,
  `tipo` enum('pastoral','movimento','ministerio_liturgico','servico') COLLATE latin1_general_ci NOT NULL,
  `coordenador_id` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `vice_coordenador_id` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `comunidade_capelania` varchar(100) COLLATE latin1_general_ci DEFAULT NULL,
  `dia_semana` varchar(20) COLLATE latin1_general_ci DEFAULT NULL,
  `horario` time DEFAULT NULL,
  `local_reuniao` varchar(255) COLLATE latin1_general_ci DEFAULT NULL,
  `finalidade_descricao` text COLLATE latin1_general_ci,
  `whatsapp_grupo_link` text COLLATE latin1_general_ci,
  `email_grupo` varchar(255) COLLATE latin1_general_ci DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `coordenador_id` (`coordenador_id`),
  KEY `vice_coordenador_id` (`vice_coordenador_id`),
  KEY `idx_pastorais_ativo` (`ativo`),
  KEY `idx_pastorais_nome` (`nome`),
  KEY `idx_pastorais_tipo` (`tipo`),
  KEY `idx_pastorais_coordenador` (`coordenador_id`),
  KEY `idx_pastorais_vice_coordenador` (`vice_coordenador_id`),
  CONSTRAINT `membros_pastorais_ibfk_1` FOREIGN KEY (`coordenador_id`) REFERENCES `membros_membros` (`id`),
  CONSTRAINT `membros_pastorais_ibfk_2` FOREIGN KEY (`vice_coordenador_id`) REFERENCES `membros_membros` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_requisitos_funcao
DROP TABLE IF EXISTS `membros_requisitos_funcao`;
CREATE TABLE `membros_requisitos_funcao` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `funcao_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `requisito` varchar(255) COLLATE latin1_general_ci NOT NULL,
  `obrigatorio` tinyint(1) DEFAULT '1',
  `descricao` text COLLATE latin1_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `funcao_id` (`funcao_id`),
  CONSTRAINT `membros_requisitos_funcao_ibfk_1` FOREIGN KEY (`funcao_id`) REFERENCES `membros_funcoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- Tabela: membros_vagas
DROP TABLE IF EXISTS `membros_vagas`;
CREATE TABLE `membros_vagas` (
  `id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `pastoral_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `funcao_id` varchar(36) COLLATE latin1_general_ci NOT NULL,
  `evento_id` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `titulo` varchar(255) COLLATE latin1_general_ci NOT NULL,
  `descricao` text COLLATE latin1_general_ci,
  `quantidade_vagas` int(11) NOT NULL DEFAULT '1',
  `data_limite_candidatura` timestamp NULL DEFAULT NULL,
  `status` enum('aberta','fechada','preenchida') COLLATE latin1_general_ci DEFAULT 'aberta',
  `created_by` varchar(36) COLLATE latin1_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `funcao_id` (`funcao_id`),
  KEY `evento_id` (`evento_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_vagas_pastoral` (`pastoral_id`),
  KEY `idx_vagas_status` (`status`),
  CONSTRAINT `membros_vagas_ibfk_1` FOREIGN KEY (`pastoral_id`) REFERENCES `membros_pastorais` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membros_vagas_ibfk_2` FOREIGN KEY (`funcao_id`) REFERENCES `membros_funcoes` (`id`),
  CONSTRAINT `membros_vagas_ibfk_3` FOREIGN KEY (`evento_id`) REFERENCES `membros_eventos` (`id`),
  CONSTRAINT `membros_vagas_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `membros_membros` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;


-- =============================================================================
-- 06 — Pastoral Social
-- =============================================================================

-- Tabela: ps_equipe_pastoral
DROP TABLE IF EXISTS `ps_equipe_pastoral`;
CREATE TABLE `ps_equipe_pastoral` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cpf` varchar(14) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `endereco` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bairro` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cidade` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cep` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cargo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_ingresso` date DEFAULT NULL,
  `funcao` text COLLATE utf8mb4_unicode_ci,
  `habilidades` text COLLATE utf8mb4_unicode_ci,
  `disponibilidade` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `situacao` enum('Ativo','Inativo','Afastado') COLLATE utf8mb4_unicode_ci DEFAULT 'Ativo',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ps_estoque
DROP TABLE IF EXISTS `ps_estoque`;
CREATE TABLE `ps_estoque` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_alimento` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` decimal(10,2) NOT NULL,
  `unidade_medida` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_validade` date DEFAULT NULL,
  `categoria` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `local_armazenamento` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ps_eventos
DROP TABLE IF EXISTS `ps_eventos`;
CREATE TABLE `ps_eventos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `data_evento` date NOT NULL,
  `hora` time NOT NULL,
  `descricao` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pendente','realizado','cancelado') DEFAULT 'pendente',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela: ps_historico_estoque
DROP TABLE IF EXISTS `ps_historico_estoque`;
CREATE TABLE `ps_historico_estoque` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `alimento_id` int(11) NOT NULL,
  `tipo_movimentacao` enum('entrada','saida') COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` decimal(10,2) NOT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `alimento_id` (`alimento_id`),
  CONSTRAINT `ps_historico_estoque_ibfk_1` FOREIGN KEY (`alimento_id`) REFERENCES `ps_estoque` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ps_movimentacao_estoque
DROP TABLE IF EXISTS `ps_movimentacao_estoque`;
CREATE TABLE `ps_movimentacao_estoque` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `produto_id` int(11) NOT NULL,
  `tipo_movimento` enum('entrada','saida') COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` int(11) NOT NULL,
  `data_movimento` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responsavel` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `ps_movimentacao_estoque_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `ps_produtos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ps_produtos
DROP TABLE IF EXISTS `ps_produtos`;
CREATE TABLE `ps_produtos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` int(11) NOT NULL DEFAULT '0',
  `unidade` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `categoria` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_atualizacao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ps_system_users
DROP TABLE IF EXISTS `ps_system_users`;
CREATE TABLE `ps_system_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_completo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_acesso` enum('Administrador','Operador') COLLATE utf8mb4_unicode_ci NOT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: ps_users
DROP TABLE IF EXISTS `ps_users`;
CREATE TABLE `ps_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cpf` varchar(14) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `data_cadastro` date NOT NULL,
  `endereco` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bairro` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cidade` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cep` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visitado_por` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qtd_moram_casa` int(11) DEFAULT NULL,
  `paga_aluguel` enum('Sim','Não') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paroquia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `situacao` enum('Ativo','Inativo','Aguardando Documentação','Outros') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Ativo',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cpf` (`cpf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================================================
-- 07 — Obras
-- =============================================================================

-- Tabela: obras_obras
DROP TABLE IF EXISTS `obras_obras`;
CREATE TABLE `obras_obras` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `descricao` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `responsavel_tecnico` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Em Andamento','Concluida','Pendente','Cancelada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pendente',
  `total` decimal(10,2) DEFAULT NULL,
  `valor_adiantado` decimal(10,2) NOT NULL DEFAULT '0.00',
  `data_ordem_servico` date DEFAULT NULL,
  `data_conclusao` date DEFAULT NULL,
  `previsao_entrega` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: obras_servicos
DROP TABLE IF EXISTS `obras_servicos`;
CREATE TABLE `obras_servicos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `descricao` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `responsavel` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `responsavel_autorizacao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adiantamento_1` decimal(10,2) DEFAULT NULL,
  `data_adiant_1` date DEFAULT NULL,
  `adiantamento_2` decimal(10,2) DEFAULT NULL,
  `data_adiant_2` date DEFAULT NULL,
  `adiantamento_3` decimal(10,2) DEFAULT NULL,
  `data_adiant_3` date DEFAULT NULL,
  `valor_antecipado` decimal(10,2) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `falta_pagar` decimal(10,2) DEFAULT NULL,
  `status` enum('Em Andamento','Concluido','Pendente','Cancelado') COLLATE utf8mb4_unicode_ci NOT NULL,
  `previsao_entrega` date DEFAULT NULL,
  `data_ordem_servico` date DEFAULT NULL,
  `data_previsao_entrega` date DEFAULT NULL,
  `data_entrega_final` date DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: obras_servicos_arquivos
DROP TABLE IF EXISTS `obras_servicos_arquivos`;
CREATE TABLE `obras_servicos_arquivos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `servico_id` int(11) DEFAULT NULL,
  `tipo` enum('comprovante_pagamento','nota_fiscal','ordem_servico') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nome_arquivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `caminho_arquivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_upload` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_obras_servicos_arquivos_servico` (`servico_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: obras_system_users
DROP TABLE IF EXISTS `obras_system_users`;
CREATE TABLE `obras_system_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_completo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_acesso` enum('Administrador','Operador') COLLATE utf8mb4_unicode_ci NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_obras_system_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: obras_users
DROP TABLE IF EXISTS `obras_users`;
CREATE TABLE `obras_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cpf` varchar(14) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `data_cadastro` date NOT NULL,
  `endereco` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bairro` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cidade` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cep` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visitado_por` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qtd_moram_casa` int(11) DEFAULT NULL,
  `paga_aluguel` enum('Sim','Nao') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paroquia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `situacao` enum('Ativo','Inativo','Aguardando Documentacao','Outros') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Ativo',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_obras_users_cpf` (`cpf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================================================
-- 08 — Secretaria
-- =============================================================================

-- Tabela: secretaria_arquivamento_anexos
DROP TABLE IF EXISTS `secretaria_arquivamento_anexos`;
CREATE TABLE `secretaria_arquivamento_anexos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `arquivamento_checklist_id` int(11) NOT NULL,
  `nome_original` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `caminho_arquivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_arquivo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tamanho` int(11) NOT NULL DEFAULT '0',
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `enviado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_secretaria_anexo_check` (`arquivamento_checklist_id`),
  CONSTRAINT `fk_secretaria_anexo_check` FOREIGN KEY (`arquivamento_checklist_id`) REFERENCES `secretaria_arquivamento_checklist` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_arquivamento_checklist
DROP TABLE IF EXISTS `secretaria_arquivamento_checklist`;
CREATE TABLE `secretaria_arquivamento_checklist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `arquivamento_id` int(11) NOT NULL,
  `documento_obrigatorio_id` int(11) DEFAULT NULL,
  `nome_documento` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grupo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `obrigatorio` tinyint(1) NOT NULL DEFAULT '1',
  `tipo_esperado` enum('Cópia','Original','Foto','Qualquer') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Qualquer',
  `condicional` tinyint(1) NOT NULL DEFAULT '0',
  `condicao_campo` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `condicao_valor` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recebido` tinyint(1) NOT NULL DEFAULT '0',
  `data_recebimento` date DEFAULT NULL,
  `observacao` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_secretaria_check_arq` (`arquivamento_id`),
  KEY `fk_secretaria_check_doc` (`documento_obrigatorio_id`),
  KEY `idx_secretaria_check_pend` (`arquivamento_id`,`ativo`,`obrigatorio`,`recebido`),
  CONSTRAINT `fk_secretaria_check_arq` FOREIGN KEY (`arquivamento_id`) REFERENCES `secretaria_arquivamentos` (`id`),
  CONSTRAINT `fk_secretaria_check_doc` FOREIGN KEY (`documento_obrigatorio_id`) REFERENCES `secretaria_documentos_obrigatorios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_arquivamento_pessoas
DROP TABLE IF EXISTS `secretaria_arquivamento_pessoas`;
CREATE TABLE `secretaria_arquivamento_pessoas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `arquivamento_id` int(11) NOT NULL,
  `tipo_pessoa` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cpf` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacao` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_secretaria_pessoa_tipo` (`arquivamento_id`,`tipo_pessoa`),
  CONSTRAINT `fk_secretaria_pessoa_arq` FOREIGN KEY (`arquivamento_id`) REFERENCES `secretaria_arquivamentos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_arquivamentos
DROP TABLE IF EXISTS `secretaria_arquivamentos`;
CREATE TABLE `secretaria_arquivamentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `categoria_id` int(11) DEFAULT NULL,
  `tipo_id` int(11) DEFAULT NULL,
  `armario_id` int(11) DEFAULT NULL,
  `livro_id` int(11) DEFAULT NULL,
  `nome_principal` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `responsavel` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cpf` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_cadastro` date NOT NULL,
  `data_celebracao` date DEFAULT NULL,
  `ano_referencia` int(11) DEFAULT NULL,
  `status` enum('Inscrito','Documentação pendente','Confirmado','Arquivado','Cancelado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Inscrito',
  `livro` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pagina` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `celebrante` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bispo` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_civil` enum('Casados','Solteiros','Sem documentos') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_casamento_civil` date DEFAULT NULL,
  `isencao_taxa` tinyint(4) NOT NULL,
  `batismo_coletivo` tinyint(1) NOT NULL DEFAULT '0',
  `possui_taxa` tinyint(1) NOT NULL DEFAULT '0',
  `valor_taxa` decimal(10,2) DEFAULT NULL,
  `taxa_paga` tinyint(1) NOT NULL DEFAULT '0',
  `data_pagamento` date DEFAULT NULL,
  `observacao_pagamento` text COLLATE utf8mb4_unicode_ci,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `criado_por` int(11) DEFAULT NULL,
  `atualizado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_secretaria_arq_nome` (`nome_principal`),
  KEY `idx_secretaria_arq_data` (`data_celebracao`),
  KEY `idx_secretaria_arq_status` (`status`),
  KEY `idx_secretaria_arq_ano` (`ano_referencia`),
  KEY `idx_secretaria_arq_local` (`armario_id`,`livro`,`pagina`),
  KEY `fk_secretaria_arq_categoria` (`categoria_id`),
  KEY `fk_secretaria_arq_livro` (`livro_id`),
  KEY `idx_secretaria_arq_ativo_status` (`ativo`,`status`),
  KEY `idx_secretaria_arq_tipo_ativo` (`tipo_id`,`ativo`),
  KEY `idx_secretaria_arq_ativo_celeb` (`ativo`,`data_celebracao`),
  KEY `idx_secretaria_arq_ativo_ano` (`ativo`,`ano_referencia`),
  CONSTRAINT `fk_secretaria_arq_armario` FOREIGN KEY (`armario_id`) REFERENCES `secretaria_arquivo_armarios` (`id`),
  CONSTRAINT `fk_secretaria_arq_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `secretaria_arquivo_categorias` (`id`),
  CONSTRAINT `fk_secretaria_arq_livro` FOREIGN KEY (`livro_id`) REFERENCES `secretaria_arquivo_livros` (`id`),
  CONSTRAINT `fk_secretaria_arq_tipo` FOREIGN KEY (`tipo_id`) REFERENCES `secretaria_arquivo_tipos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_arquivo_armarios
DROP TABLE IF EXISTS `secretaria_arquivo_armarios`;
CREATE TABLE `secretaria_arquivo_armarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`),
  KEY `idx_secretaria_arm_ativo_nome` (`ativo`,`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_arquivo_categorias
DROP TABLE IF EXISTS `secretaria_arquivo_categorias`;
CREATE TABLE `secretaria_arquivo_categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`),
  KEY `idx_secretaria_cat_ativo_nome` (`ativo`,`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_arquivo_livros
DROP TABLE IF EXISTS `secretaria_arquivo_livros`;
CREATE TABLE `secretaria_arquivo_livros` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`),
  KEY `idx_secretaria_liv_ativo_nome` (`ativo`,`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_arquivo_taxas
DROP TABLE IF EXISTS `secretaria_arquivo_taxas`;
CREATE TABLE `secretaria_arquivo_taxas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo_id` int(11) NOT NULL,
  `valor` decimal(10,2) NOT NULL DEFAULT '0.00',
  `valor_coletivo` decimal(10,2) DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tipo_id` (`tipo_id`),
  CONSTRAINT `fk_secretaria_taxa_tipo` FOREIGN KEY (`tipo_id`) REFERENCES `secretaria_arquivo_tipos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_arquivo_tipos
DROP TABLE IF EXISTS `secretaria_arquivo_tipos`;
CREATE TABLE `secretaria_arquivo_tipos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_contas_pagar
DROP TABLE IF EXISTS `secretaria_contas_pagar`;
CREATE TABLE `secretaria_contas_pagar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` decimal(10,2) NOT NULL DEFAULT '0.00',
  `fixa` tinyint(1) NOT NULL DEFAULT '0',
  `parcelas_total` int(11) NOT NULL DEFAULT '1',
  `data_vencimento` date NOT NULL,
  `mes_referente` date NOT NULL,
  `alerta` tinyint(1) NOT NULL DEFAULT '1',
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_nome_original` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_tipo` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_tamanho` int(11) DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `criado_por` int(11) DEFAULT NULL,
  `atualizado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_secretaria_conta_mes` (`mes_referente`),
  KEY `idx_secretaria_conta_venc` (`data_vencimento`),
  KEY `idx_secretaria_conta_ativo_fixa` (`ativo`,`fixa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_contas_pagar_pagamentos
DROP TABLE IF EXISTS `secretaria_contas_pagar_pagamentos`;
CREATE TABLE `secretaria_contas_pagar_pagamentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `conta_id` int(11) NOT NULL,
  `mes_referente` date NOT NULL,
  `valor_pago` decimal(10,2) NOT NULL DEFAULT '0.00',
  `data_pagamento` date NOT NULL,
  `observacao_pagamento` text COLLATE utf8mb4_unicode_ci,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_nome_original` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_tipo` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_tamanho` int(11) DEFAULT NULL,
  `criado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_secretaria_conta_pag_conta_mes` (`conta_id`,`mes_referente`),
  KEY `idx_secretaria_conta_pag_data` (`data_pagamento`),
  KEY `idx_secretaria_conta_pag_conta_data` (`conta_id`,`data_pagamento`),
  KEY `idx_secretaria_conta_pag_mes_data` (`mes_referente`,`data_pagamento`),
  CONSTRAINT `fk_secretaria_conta_pag_conta` FOREIGN KEY (`conta_id`) REFERENCES `secretaria_contas_pagar` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_documentos_obrigatorios
DROP TABLE IF EXISTS `secretaria_documentos_obrigatorios`;
CREATE TABLE `secretaria_documentos_obrigatorios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo_id` int(11) NOT NULL,
  `categoria_id` int(11) DEFAULT NULL,
  `nome` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grupo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `obrigatorio` tinyint(1) NOT NULL DEFAULT '1',
  `tipo_esperado` enum('Cópia','Original','Foto','Qualquer') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Qualquer',
  `condicional` tinyint(1) NOT NULL DEFAULT '0',
  `condicao_campo` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `condicao_valor` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ordem` int(11) NOT NULL DEFAULT '0',
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_secretaria_doc_tipo` (`tipo_id`),
  KEY `idx_secretaria_doc_obr_ativo_tipo` (`ativo`,`tipo_id`),
  CONSTRAINT `fk_secretaria_doc_tipo` FOREIGN KEY (`tipo_id`) REFERENCES `secretaria_arquivo_tipos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_historicos
DROP TABLE IF EXISTS `secretaria_historicos`;
CREATE TABLE `secretaria_historicos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `entidade_tipo` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entidade_id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `acao` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `dados_anteriores` json DEFAULT NULL,
  `dados_novos` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_secretaria_hist_entidade` (`entidade_tipo`,`entidade_id`),
  KEY `idx_secretaria_hist_data` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: secretaria_notas_fiscais
DROP TABLE IF EXISTS `secretaria_notas_fiscais`;
CREATE TABLE `secretaria_notas_fiscais` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `data` date NOT NULL,
  `hora` time NOT NULL,
  `entregue` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('Entregue','Não entregue') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Não entregue',
  `quem_fez_compra` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quem_entregou` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fornecedor` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_nome_original` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_tipo` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_tamanho` int(11) DEFAULT NULL,
  `observacao` text COLLATE utf8mb4_unicode_ci,
  `criado_por` int(11) DEFAULT NULL,
  `atualizado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_secretaria_nf_data` (`data`),
  KEY `idx_secretaria_nf_status` (`status`),
  KEY `idx_secretaria_nf_data_status` (`data`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================================================
-- 09 — Notas fiscais (legado/auxiliar)
-- =============================================================================

-- Tabela: nf_audit
DROP TABLE IF EXISTS `nf_audit`;
CREATE TABLE `nf_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `entidade` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entidade_id` int(11) NOT NULL,
  `acao` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nf_audit_ent` (`entidade`,`entidade_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: nf_notas_fiscais
DROP TABLE IF EXISTS `nf_notas_fiscais`;
CREATE TABLE `nf_notas_fiscais` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `data` date NOT NULL,
  `hora` time NOT NULL,
  `entregue` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('Entregue','Não entregue') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Não entregue',
  `quem_fez_compra` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quem_entregou` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fornecedor` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_nome_original` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_tipo` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_tamanho` int(11) DEFAULT NULL,
  `observacao` text COLLATE utf8mb4_unicode_ci,
  `criado_por` int(11) DEFAULT NULL,
  `atualizado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nf_data` (`data`),
  KEY `idx_nf_status` (`status`),
  KEY `idx_nf_usuario` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela: nf_usuarios
DROP TABLE IF EXISTS `nf_usuarios`;
CREATE TABLE `nf_usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nf_user_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================================================
-- Views
-- =============================================================================

-- View: vw_bazar_caixas_resumo
DROP VIEW IF EXISTS `vw_bazar_caixas_resumo`;
CREATE ALGORITHM=UNDEFINED DEFINER=`gerencialparoq`@`%` SQL SECURITY DEFINER VIEW `vw_bazar_caixas_resumo` AS select `c`.`id` AS `id`,`c`.`data_abertura` AS `data_abertura`,`c`.`data_fechamento` AS `data_fechamento`,`c`.`valor_troco_inicial` AS `valor_troco_inicial`,`c`.`total_trocos_dados` AS `total_trocos_dados`,`c`.`valor_troco_final` AS `valor_troco_final`,`c`.`observacao_abertura` AS `observacao_abertura`,`c`.`observacao_fechamento` AS `observacao_fechamento`,`c`.`usuario_abertura_nome` AS `usuario_abertura_nome`,`c`.`usuario_fechamento_nome` AS `usuario_fechamento_nome`,`c`.`usuario_abertura_id` AS `usuario_abertura_id`,`c`.`usuario_fechamento_id` AS `usuario_fechamento_id`,`c`.`status` AS `status`,(case when (`c`.`status` = 'aberto') then (`c`.`valor_troco_inicial` - `c`.`total_trocos_dados`) else `c`.`valor_troco_final` end) AS `troco_atual`,timestampdiff(HOUR,`c`.`data_abertura`,coalesce(`c`.`data_fechamento`,now())) AS `horas_abertas`,coalesce((select sum(`v`.`valor_total`) from `bazar_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (`v`.`Tipo_venda` = 'dinheiro'))),0) AS `total_dinheiro`,coalesce((select sum(`v`.`valor_total`) from `bazar_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (`v`.`Tipo_venda` = 'credito'))),0) AS `total_credito`,coalesce((select sum(`v`.`valor_total`) from `bazar_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (`v`.`Tipo_venda` = 'debito'))),0) AS `total_debito`,coalesce((select sum(`v`.`valor_total`) from `bazar_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (`v`.`Tipo_venda` = 'pix'))),0) AS `total_pix`,coalesce((select sum(`v`.`valor_total`) from `bazar_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (lower(trim(`v`.`Tipo_venda`)) = 'cortesia'))),0) AS `total_cortesia`,coalesce((select count(`v`.`id_venda`) from `bazar_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)))),0) AS `total_vendas`,coalesce((select sum(`v`.`valor_total`) from `bazar_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)))),0) AS `total_geral` from `bazar_caixas` `c`;

-- View: vw_cafe_caixas_resumo
DROP VIEW IF EXISTS `vw_cafe_caixas_resumo`;
CREATE ALGORITHM=UNDEFINED DEFINER=`gerencialparoq`@`%` SQL SECURITY DEFINER VIEW `vw_cafe_caixas_resumo` AS select `c`.`id` AS `id`,`c`.`data_abertura` AS `data_abertura`,`c`.`data_fechamento` AS `data_fechamento`,`c`.`valor_troco_inicial` AS `valor_troco_inicial`,`c`.`total_trocos_dados` AS `total_trocos_dados`,`c`.`valor_troco_final` AS `valor_troco_final`,`c`.`observacao_abertura` AS `observacao_abertura`,`c`.`observacao_fechamento` AS `observacao_fechamento`,`c`.`usuario_abertura_nome` AS `usuario_abertura_nome`,`c`.`usuario_fechamento_nome` AS `usuario_fechamento_nome`,`c`.`usuario_abertura_id` AS `usuario_abertura_id`,`c`.`usuario_fechamento_id` AS `usuario_fechamento_id`,`c`.`status` AS `status`,(case when (`c`.`status` = 'aberto') then (`c`.`valor_troco_inicial` - `c`.`total_trocos_dados`) else `c`.`valor_troco_final` end) AS `troco_atual`,timestampdiff(HOUR,`c`.`data_abertura`,coalesce(`c`.`data_fechamento`,now())) AS `horas_abertas`,coalesce((select sum(`cv`.`valor_total`) from `cafe_vendas` `cv` where ((`cv`.`caixa_id` = `c`.`id`) and (isnull(`cv`.`estornada`) or (`cv`.`estornada` = 0)) and (`cv`.`Tipo_venda` = 'dinheiro'))),0) AS `total_dinheiro`,coalesce((select sum(`cv`.`valor_total`) from `cafe_vendas` `cv` where ((`cv`.`caixa_id` = `c`.`id`) and (isnull(`cv`.`estornada`) or (`cv`.`estornada` = 0)) and (`cv`.`Tipo_venda` = 'credito'))),0) AS `total_credito`,coalesce((select sum(`cv`.`valor_total`) from `cafe_vendas` `cv` where ((`cv`.`caixa_id` = `c`.`id`) and (isnull(`cv`.`estornada`) or (`cv`.`estornada` = 0)) and (`cv`.`Tipo_venda` = 'debito'))),0) AS `total_debito`,coalesce((select count(`cv`.`id_venda`) from `cafe_vendas` `cv` where ((`cv`.`caixa_id` = `c`.`id`) and (isnull(`cv`.`estornada`) or (`cv`.`estornada` = 0)))),0) AS `total_vendas`,coalesce((select sum(`cv`.`valor_total`) from `cafe_vendas` `cv` where ((`cv`.`caixa_id` = `c`.`id`) and (isnull(`cv`.`estornada`) or (`cv`.`estornada` = 0)))),0) AS `total_geral` from `cafe_caixas` `c`;

-- View: vw_cafe_caixas_sobras
DROP VIEW IF EXISTS `vw_cafe_caixas_sobras`;
CREATE ALGORITHM=UNDEFINED DEFINER=`gerencialparoq`@`%` SQL SECURITY DEFINER VIEW `vw_cafe_caixas_sobras` AS select `s`.`id` AS `id`,`s`.`caixa_id` AS `caixa_id`,`s`.`produto_id` AS `produto_id`,`p`.`nome_produto` AS `produto_nome`,`p`.`preco` AS `produto_valor_unitario`,`s`.`quantidade` AS `quantidade`,(`s`.`quantidade` * `p`.`preco`) AS `valor_total_perdido`,`s`.`data_registro` AS `data_registro`,`s`.`usuario_registro_id` AS `usuario_registro_id`,`u`.`nome` AS `usuario_nome`,`s`.`observacao` AS `observacao` from ((`cafe_caixas_sobras` `s` join `cafe_produtos` `p` on((`s`.`produto_id` = `p`.`id`))) join `cafe_usuarios` `u` on((`s`.`usuario_registro_id` = `u`.`id`)));

-- View: vw_loja_caixas_resumo
DROP VIEW IF EXISTS `vw_loja_caixas_resumo`;
CREATE ALGORITHM=UNDEFINED DEFINER=`gerencialparoq`@`%` SQL SECURITY DEFINER VIEW `vw_loja_caixas_resumo` AS select `c`.`id` AS `id`,`c`.`data_abertura` AS `data_abertura`,`c`.`data_fechamento` AS `data_fechamento`,`c`.`valor_troco_inicial` AS `valor_troco_inicial`,`c`.`total_trocos_dados` AS `total_trocos_dados`,`c`.`valor_troco_final` AS `valor_troco_final`,`c`.`observacao_abertura` AS `observacao_abertura`,`c`.`observacao_fechamento` AS `observacao_fechamento`,`c`.`usuario_abertura_nome` AS `usuario_abertura_nome`,`c`.`usuario_fechamento_nome` AS `usuario_fechamento_nome`,`c`.`usuario_abertura_id` AS `usuario_abertura_id`,`c`.`usuario_fechamento_id` AS `usuario_fechamento_id`,`c`.`status` AS `status`,(case when (`c`.`status` = 'aberto') then (`c`.`valor_troco_inicial` - `c`.`total_trocos_dados`) else `c`.`valor_troco_final` end) AS `troco_atual`,timestampdiff(HOUR,`c`.`data_abertura`,coalesce(`c`.`data_fechamento`,now())) AS `horas_abertas`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_tot_dinheiro`,0) else coalesce((select sum(`v`.`valor_total`) from `loja_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (lower(trim(`v`.`Tipo_venda`)) = 'dinheiro'))),0) end) AS `total_dinheiro`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_tot_credito`,0) else coalesce((select sum(`v`.`valor_total`) from `loja_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (lower(trim(`v`.`Tipo_venda`)) = 'credito'))),0) end) AS `total_credito`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_tot_debito`,0) else coalesce((select sum(`v`.`valor_total`) from `loja_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (lower(trim(`v`.`Tipo_venda`)) = 'debito'))),0) end) AS `total_debito`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_tot_pix`,0) else coalesce((select sum(`v`.`valor_total`) from `loja_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (lower(trim(`v`.`Tipo_venda`)) = 'pix'))),0) end) AS `total_pix`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_tot_cortesia`,0) else coalesce((select sum(`v`.`valor_total`) from `loja_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (lower(trim(`v`.`Tipo_venda`)) = 'cortesia'))),0) end) AS `total_cortesia`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_tot_cartao`,0) else coalesce((select sum(`v`.`valor_total`) from `loja_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (lower(trim(`v`.`Tipo_venda`)) in ('cartao','saldo')))),0) end) AS `total_cartao`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_tot_outros`,0) else coalesce((select sum(`v`.`valor_total`) from `loja_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)) and (lower(trim(`v`.`Tipo_venda`)) not in ('dinheiro','credito','debito','pix','cortesia','cartao','saldo')) and (lower(trim(`v`.`Tipo_venda`)) <> '') and (`v`.`Tipo_venda` is not null))),0) end) AS `total_outros`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_tot_sangrias`,0) else coalesce((select sum(`m`.`valor`) from `loja_caixa_movimentos` `m` where ((`m`.`caixa_id` = `c`.`id`) and (`m`.`tipo` = 'sangria'))),0) end) AS `total_sangrias`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_tot_suprimentos`,0) else coalesce((select sum(`m`.`valor`) from `loja_caixa_movimentos` `m` where ((`m`.`caixa_id` = `c`.`id`) and (`m`.`tipo` = 'suprimento'))),0) end) AS `total_suprimentos`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_qtd_vendas`,0) else coalesce((select count(`v`.`id_venda`) from `loja_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)))),0) end) AS `total_vendas`,(case when ((`c`.`status` = 'fechado') and (`c`.`fech_resumo_em` is not null)) then coalesce(`c`.`fech_tot_geral`,0) else coalesce((select sum(`v`.`valor_total`) from `loja_vendas` `v` where ((`v`.`caixa_id` = `c`.`id`) and (isnull(`v`.`estornada`) or (`v`.`estornada` = 0)))),0) end) AS `total_geral` from `loja_caixas` `c`;


-- =============================================================================
-- Seed: Administrador geral (login unificado — todos os modulos)
-- =============================================================================
-- E-mail: admin_geral@gerencial.com
-- Senha:  AdminGeral@2026
-- Login username (CTQ/Membros/Pastoral/Obras): admin_geral
--
-- ALTERE a senha apos o primeiro acesso em producao.
-- Espelhos nativos (cafe_usuarios, ctq_usuarios, etc.): execute apos este script:
--   php database/revisar_e_seed_admin_geral_unificado.php --admin-only

INSERT INTO `users` (`username`, `password`, `full_name`, `email`, `membro_id`, `module_access`, `role`, `is_active`)
VALUES ('admin_geral@gerencial.com', '$2y$10$WYofWo.yyCIogqEvV2BQBuUgE1lIyF/0D.auVRYsiBPLPfnbgwB2m', 'Administrador Geral', 'admin_geral@gerencial.com', NULL, 'cafe', 'admin', 1)
ON DUPLICATE KEY UPDATE
  `password` = VALUES(`password`),
  `full_name` = VALUES(`full_name`),
  `role` = 'admin',
  `is_active` = 1;

SET @admin_geral_id = (SELECT `id` FROM `users` WHERE `email` = 'admin_geral@gerencial.com' LIMIT 1);

INSERT INTO `user_modulos` (`user_id`, `module_slug`, `grupo_id`, `native_user_id`, `extra_json`, `is_active`) VALUES
  (@admin_geral_id, 'cafe', (SELECT `id` FROM `cafe_grupos` ORDER BY `id` ASC LIMIT 1), NULL, NULL, 1),
  (@admin_geral_id, 'loja', (SELECT `id` FROM `loja_grupos` ORDER BY `id` ASC LIMIT 1), NULL, NULL, 1),
  (@admin_geral_id, 'bazar', (SELECT `id` FROM `bazar_grupos` ORDER BY `id` ASC LIMIT 1), NULL, NULL, 1),
  (@admin_geral_id, 'ctq', NULL, NULL, '{"tipo_usuario":"admin","area_acesso":"geral","login_usuario":"admin_geral"}', 1),
  (@admin_geral_id, 'secretaria', NULL, NULL, NULL, 1),
  (@admin_geral_id, 'membros', NULL, NULL, '{"papel":"admin","login_username":"admin_geral"}', 1),
  (@admin_geral_id, 'eventos', NULL, NULL, NULL, 1),
  (@admin_geral_id, 'sistema', NULL, NULL, NULL, 1),
  (@admin_geral_id, 'pastoral_social', NULL, NULL, '{"tipo_acesso":"Administrador","login_username":"admin_geral"}', 1),
  (@admin_geral_id, 'obras', NULL, NULL, '{"tipo_acesso":"Administrador","login_username":"admin_geral"}', 1)
ON DUPLICATE KEY UPDATE
  `grupo_id` = VALUES(`grupo_id`),
  `extra_json` = VALUES(`extra_json`),
  `is_active` = 1;

SET FOREIGN_KEY_CHECKS = 1;

-- Fim do schema GerencialParoq

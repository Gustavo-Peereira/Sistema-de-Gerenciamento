-- Módulo Bazar — schema essencial (sem pessoas/cartões/saldo pré-pago)
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
/*!40101 SET NAMES utf8mb4 */;

CREATE TABLE IF NOT EXISTS `bazar_grupos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `bazar_permissoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `pagina` varchar(100) NOT NULL DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bazar_perm_nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `bazar_grupos_permissoes` (
  `grupo_id` int(11) NOT NULL,
  `permissao_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`grupo_id`,`permissao_id`),
  KEY `permissao_id` (`permissao_id`),
  CONSTRAINT `fk_bazar_gp_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `bazar_grupos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bazar_gp_perm` FOREIGN KEY (`permissao_id`) REFERENCES `bazar_permissoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `bazar_usuarios` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `membro_id` varchar(36) DEFAULT NULL,
  `nome` varchar(100) NOT NULL,
  `nome_funcao` varchar(100) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uk_bazar_usuarios_membro_id` (`membro_id`),
  KEY `grupo_id` (`grupo_id`),
  CONSTRAINT `fk_bazar_usuarios_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `bazar_grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `bazar_categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `icone` varchar(50) NOT NULL DEFAULT 'bi-box',
  `ordem` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `bazar_produtos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_produto` varchar(100) NOT NULL,
  `descricao` text DEFAULT NULL,
  `preco` decimal(10,2) NOT NULL,
  `estoque` int(11) NOT NULL DEFAULT 0,
  `categoria_id` int(11) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `bloqueado` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `categoria_id` (`categoria_id`),
  CONSTRAINT `fk_bazar_produtos_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `bazar_categorias` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `bazar_caixas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `data_abertura` datetime NOT NULL DEFAULT current_timestamp(),
  `data_fechamento` datetime DEFAULT NULL,
  `valor_troco_inicial` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_trocos_dados` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valor_troco_final` decimal(10,2) DEFAULT NULL,
  `usuario_abertura_id` int(11) NOT NULL,
  `usuario_abertura_nome` varchar(255) NOT NULL,
  `usuario_fechamento_id` int(11) DEFAULT NULL,
  `usuario_fechamento_nome` varchar(255) DEFAULT NULL,
  `status` enum('aberto','fechado') NOT NULL DEFAULT 'aberto',
  `observacao_abertura` text DEFAULT NULL,
  `observacao_fechamento` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_bazar_status` (`status`),
  KEY `idx_bazar_usuario_abertura` (`usuario_abertura_id`),
  CONSTRAINT `fk_bazar_caixa_abre` FOREIGN KEY (`usuario_abertura_id`) REFERENCES `bazar_usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bazar_caixa_fecha` FOREIGN KEY (`usuario_fechamento_id`) REFERENCES `bazar_usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bazar_vendas` (
  `id_venda` int(10) NOT NULL AUTO_INCREMENT,
  `caixa_id` int(11) DEFAULT NULL,
  `valor_total` decimal(10,2) NOT NULL,
  `troco_dado` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Troco saído do caixa (só opera em dinheiro)',
  `Tipo_venda` varchar(50) DEFAULT NULL COMMENT 'dinheiro, credito, debito, pix, cortesia',
  `Atendente` varchar(255) DEFAULT NULL,
  `estornada` tinyint(1) DEFAULT NULL,
  `data_venda` datetime NOT NULL,
  `comprador_opcional` varchar(255) DEFAULT NULL,
  `observacao` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id_venda`),
  KEY `fk_bazar_vendas_caixa` (`caixa_id`),
  KEY `idx_bazar_vendas_data` (`data_venda`),
  CONSTRAINT `fk_bazar_vendas_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `bazar_caixas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bazar_itens_venda` (
  `id_item` int(10) NOT NULL AUTO_INCREMENT,
  `id_venda` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `valor_unitario` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_item`),
  KEY `idx_bazar_itens_venda` (`id_venda`),
  KEY `idx_bazar_itens_produto` (`id_produto`),
  CONSTRAINT `fk_bazar_itens_venda` FOREIGN KEY (`id_venda`) REFERENCES `bazar_vendas` (`id_venda`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bazar_itens_produto` FOREIGN KEY (`id_produto`) REFERENCES `bazar_produtos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bazar_historico_estoque` (
  `id_historico` int(11) NOT NULL AUTO_INCREMENT,
  `id_produto` int(11) NOT NULL,
  `tipo_operacao` enum('entrada','saida') NOT NULL,
  `quantidade` int(11) NOT NULL,
  `quantidade_anterior` int(11) NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `data_operacao` datetime NOT NULL,
  PRIMARY KEY (`id_historico`),
  KEY `fk_bazar_historico_produto` (`id_produto`),
  CONSTRAINT `fk_bazar_historico_produto` FOREIGN KEY (`id_produto`) REFERENCES `bazar_produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bazar_historico_transacoes_sistema` (
  `id_transacao` int(11) NOT NULL AUTO_INCREMENT,
  `nome_usuario` varchar(255) DEFAULT NULL,
  `grupo_usuario` varchar(255) DEFAULT NULL,
  `tipo` varchar(255) DEFAULT NULL,
  `tipo_transacao` varchar(255) DEFAULT NULL,
  `valor` decimal(10,2) DEFAULT NULL,
  `id_pessoa` int(11) DEFAULT NULL,
  `cartao` varchar(255) DEFAULT NULL,
  `create_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_transacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP VIEW IF EXISTS `vw_bazar_caixas_resumo`;

CREATE VIEW `vw_bazar_caixas_resumo` AS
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
    COALESCE((SELECT SUM(v.valor_total) FROM bazar_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND v.Tipo_venda = 'dinheiro'), 0) AS total_dinheiro,
    COALESCE((SELECT SUM(v.valor_total) FROM bazar_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND v.Tipo_venda = 'credito'), 0) AS total_credito,
    COALESCE((SELECT SUM(v.valor_total) FROM bazar_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND v.Tipo_venda = 'debito'), 0) AS total_debito,
    COALESCE((SELECT SUM(v.valor_total) FROM bazar_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND v.Tipo_venda = 'pix'), 0) AS total_pix,
    COALESCE((SELECT SUM(v.valor_total) FROM bazar_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0) AND LOWER(TRIM(v.Tipo_venda)) = 'cortesia'), 0) AS total_cortesia,
    COALESCE((SELECT COUNT(v.id_venda) FROM bazar_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0)), 0) AS total_vendas,
    COALESCE((SELECT SUM(v.valor_total) FROM bazar_vendas v WHERE v.caixa_id = c.id AND (v.estornada IS NULL OR v.estornada = 0)), 0) AS total_geral
FROM bazar_caixas c;

INSERT IGNORE INTO `bazar_grupos` (`id`, `nome`) VALUES
(1, 'Administrador'),
(2, 'Atendente'),
(3, 'Gerente'),
(4, 'Caixa');

INSERT IGNORE INTO `bazar_permissoes` (`nome`, `descricao`, `pagina`) VALUES
('gerenciar_grupos', 'Gerenciar Grupos de Usuários', 'gerenciar_grupos.php'),
('gerenciar_permissoes', 'Gerenciar Permissões do Sistema', 'gerenciar_permissoes.php'),
('gerenciar_usuarios', 'Gerenciar Usuários do Sistema', 'usuarios_lista.php'),
('gerenciar_produtos', 'Gerenciar Produtos', 'produtos.php'),
('gerenciar_categorias', 'Gerenciar Categorias', 'categorias.php'),
('ajustar_estoque', 'Realizar Ajustes de Estoque', 'produtos_ajuste_estoque.php'),
('gerenciar_vendas', 'Realizar e visualizar vendas', 'vendas.php'),
('vendas_mobile', 'PDV no navegador (vendas)', 'vendas_mobile.php'),
('api_finalizar_venda', 'API: Finalizar Venda PDV', 'api/finalizar_venda.php'),
('api_processar_venda', 'API: Processar venda (compat)', 'api/processar_venda.php'),
('visualizar_dashboard', 'Visualizar Dashboard', 'dashboard_vendas.php'),
('visualizar_relatorios', 'Visualizar Relatórios', 'relatorios.php'),
('abrir_caixa', 'Abrir Caixa', 'caixa.php'),
('fechar_caixa', 'Fechar Caixa', 'caixa.php'),
('visualizar_caixa', 'Visualizar Caixa', 'caixa.php'),
('gerenciar_caixas', 'Gerenciar histórico de caixas', 'caixa.php'),
('estornar_vendas', 'Estornar Vendas', 'vendas.php'),
('visualizar_calendario', 'Visualizar calendário de eventos', 'calendario.php'),
('gerenciar_eventos_agenda', 'Gerenciar eventos no calendário (via Membros)', 'calendario.php');

INSERT IGNORE INTO `bazar_grupos_permissoes` (`grupo_id`,`permissao_id`) SELECT 1, `id` FROM `bazar_permissoes`;

-- Perfis pré-definidos (INSERT IGNORE permite reexecutar em restore parcial).
-- Atendente: PDV no navegador + API de finalizar + ver página Caixa (link do PDV quando fechado).
INSERT IGNORE INTO `bazar_grupos_permissoes` (`grupo_id`,`permissao_id`)
SELECT 2, `id` FROM `bazar_permissoes` WHERE `nome` IN (
    'vendas_mobile',
    'api_finalizar_venda',
    'api_processar_venda',
    'visualizar_caixa'
);

-- Caixa: turno aberto/fechado + PDV + painel inicial (sem cadastro nem administração de usuários).
INSERT IGNORE INTO `bazar_grupos_permissoes` (`grupo_id`,`permissao_id`)
SELECT 4, `id` FROM `bazar_permissoes` WHERE `nome` IN (
    'vendas_mobile',
    'api_finalizar_venda',
    'api_processar_venda',
    'visualizar_caixa',
    'abrir_caixa',
    'fechar_caixa',
    'gerenciar_caixas',
    'visualizar_dashboard'
);

-- Gerente: todas as permissões operacionais, exceto criar/edir grupos, permissões e usuários do módulo.
INSERT IGNORE INTO `bazar_grupos_permissoes` (`grupo_id`,`permissao_id`)
SELECT 3, `id` FROM `bazar_permissoes` WHERE `nome` NOT IN (
    'gerenciar_grupos',
    'gerenciar_permissoes',
    'gerenciar_usuarios'
);

COMMIT;

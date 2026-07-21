-- phpMyAdmin SQL Dump
-- version 4.7.7
-- https://www.phpmyadmin.net/
--
-- Host: 191.252.115.149
-- Generation Time: 13-Maio-2026 às 11:42
-- Versão do servidor: 5.7.32-35-log
-- PHP Version: 5.6.40-0+deb8u12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pastoralsocial`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `equipe_pastoral`
--

CREATE TABLE `equipe_pastoral` (
  `id` int(11) NOT NULL,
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
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `equipe_pastoral`
--

INSERT INTO `equipe_pastoral` (`id`, `nome`, `cpf`, `data_nascimento`, `endereco`, `bairro`, `cidade`, `estado`, `cep`, `telefone`, `email`, `cargo`, `data_ingresso`, `funcao`, `habilidades`, `disponibilidade`, `situacao`, `observacoes`, `created_at`, `updated_at`) VALUES
(3, 'Julio', '789.887.442-54', '2005-06-11', 'rua das flores', 'cambuci', 'São Paulo', 'SP', '00889-666', '(11) 8799-6554', 'teste@teste', '', '2025-04-15', 'Linha de Frente', NULL, NULL, 'Ativo', 'a', '2025-04-30 16:47:23', '2025-04-30 16:47:23'),
(4, 'Jeferson ', '243.893.400-44', '2008-06-04', 'Rua rosa', 'JACITRUNGA', 'São Paulo', 'SP', '33335-454', '(89) 09345-8304', 'gustavorsantos2009@gmail.com', '', '2022-02-21', 'fifi', NULL, NULL, 'Ativo', 'truco', '2025-10-13 19:20:35', '2025-10-13 19:24:01');

-- --------------------------------------------------------

--
-- Estrutura da tabela `estoque`
--

CREATE TABLE `estoque` (
  `id` int(11) NOT NULL,
  `nome_alimento` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` decimal(10,2) NOT NULL,
  `unidade_medida` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_validade` date DEFAULT NULL,
  `categoria` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `local_armazenamento` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `estoque`
--

INSERT INTO `estoque` (`id`, `nome_alimento`, `quantidade`, `unidade_medida`, `data_validade`, `categoria`, `local_armazenamento`, `observacoes`, `created_at`, `updated_at`) VALUES
(11, 'Macarrao', 80.00, 'kg', '2025-05-15', 'Processados', 'Armazém Pastoral', 'Terste', '2025-04-30 15:09:59', '2025-04-30 15:09:59'),
(12, 'Fuba', 160.00, 'kg', '2025-08-25', 'Farinacteos', 'Armazem', 'Teste', '2025-04-30 15:10:55', '2025-04-30 15:11:07'),
(13, 'Carne', 100.00, 'kg', '2025-11-21', 'kane', 'Açougue', 'churrasvpcp', '2025-10-13 19:27:38', '2025-10-13 19:28:55');

-- --------------------------------------------------------

--
-- Estrutura da tabela `eventos`
--

CREATE TABLE `eventos` (
  `id` int(11) NOT NULL,
  `data_evento` date NOT NULL,
  `hora` time NOT NULL,
  `descricao` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pendente','realizado','cancelado') DEFAULT 'pendente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Extraindo dados da tabela `eventos`
--

INSERT INTO `eventos` (`id`, `data_evento`, `hora`, `descricao`, `created_at`, `status`) VALUES
(4, '2025-01-03', '15:00:00', 'Entrega Cestas', '2025-04-29 19:39:28', 'pendente');

-- --------------------------------------------------------

--
-- Estrutura da tabela `historico_estoque`
--

CREATE TABLE `historico_estoque` (
  `id` int(11) NOT NULL,
  `alimento_id` int(11) NOT NULL,
  `tipo_movimentacao` enum('entrada','saida') COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` decimal(10,2) NOT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `historico_estoque`
--

INSERT INTO `historico_estoque` (`id`, `alimento_id`, `tipo_movimentacao`, `quantidade`, `motivo`, `usuario_nome`, `created_at`) VALUES
(14, 12, 'entrada', 80.00, 'Compra', 'Administrador', '2025-04-30 15:11:07');

-- --------------------------------------------------------

--
-- Estrutura da tabela `movimentacao_estoque`
--

CREATE TABLE `movimentacao_estoque` (
  `id` int(11) NOT NULL,
  `produto_id` int(11) NOT NULL,
  `tipo_movimento` enum('entrada','saida') COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` int(11) NOT NULL,
  `data_movimento` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responsavel` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `produtos`
--

CREATE TABLE `produtos` (
  `id` int(11) NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantidade` int(11) NOT NULL DEFAULT '0',
  `unidade` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `categoria` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_atualizacao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `observacoes` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `system_users`
--

CREATE TABLE `system_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_completo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_acesso` enum('Administrador','Operador') COLLATE utf8mb4_unicode_ci NOT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `system_users`
--

INSERT INTO `system_users` (`id`, `username`, `password`, `nome_completo`, `tipo_acesso`, `ativo`, `created_at`) VALUES
(1, 'admin', '$2y$10$k2Aj5.D3wymcqPaJJqWG7eBjzH9tjna3xWQag/6V.XD1zmm1bCoX.', 'Administrador', 'Administrador', 1, '2025-03-28 21:01:44');

-- --------------------------------------------------------

--
-- Estrutura da tabela `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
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
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `users`
--

INSERT INTO `users` (`id`, `nome`, `cpf`, `data_nascimento`, `data_cadastro`, `endereco`, `bairro`, `cidade`, `estado`, `cep`, `telefone`, `email`, `visitado_por`, `qtd_moram_casa`, `paga_aluguel`, `paroquia`, `situacao`, `observacoes`, `created_at`, `updated_at`) VALUES
(1, 'Denys de Sousa Gonçavles Mickey', '697.487.051-53', '1978-09-28', '2025-03-30', 'SP', 'Jardim da Campina', 'SÃO PAULO', 'SP', '04677-030', '(11) 99007-0000', 'denysdesousa@gmail.com', 'Graça', 6, 'Sim', 'São Pedro', 'Ativo', '1800 aluguela', '2025-03-30 19:51:31', '2025-04-30 15:49:05'),
(11, 'Julio', '125.445.878-99', '2004-05-10', '2025-04-30', 'Av Interlagos', 'Cambuci', 'São Paulo', 'SP', '04661-100', '(11) 8578-8895', 'test@teste', 'Julio', 7, 'Sim', '11', 'Ativo', 'a', '2025-04-30 15:48:58', '2025-04-30 15:48:58'),
(12, 'a', '', NULL, '2025-04-30', '', '', '', '', '', '', '', '', 0, '', '', 'Ativo', '', '2025-04-30 15:49:11', '2025-04-30 16:21:47'),
(13, 'Gustavo Rodrigues', '145.264.165-46', '2008-06-05', '2025-10-13', 'RUA PEREIRA', 'JACITRUNGA', 'São Paulo', 'SP', '04661-000', '(11) 9523-6522', 'gustavorsantos2009@gmail.com', '', 1, 'Sim', 'São Pedro', 'Ativo', 'teste', '2025-10-13 19:08:07', '2025-10-13 19:09:43');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `equipe_pastoral`
--
ALTER TABLE `equipe_pastoral`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `estoque`
--
ALTER TABLE `estoque`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `eventos`
--
ALTER TABLE `eventos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `historico_estoque`
--
ALTER TABLE `historico_estoque`
  ADD PRIMARY KEY (`id`),
  ADD KEY `alimento_id` (`alimento_id`);

--
-- Indexes for table `movimentacao_estoque`
--
ALTER TABLE `movimentacao_estoque`
  ADD PRIMARY KEY (`id`),
  ADD KEY `produto_id` (`produto_id`);

--
-- Indexes for table `produtos`
--
ALTER TABLE `produtos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_users`
--
ALTER TABLE `system_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_cpf` (`cpf`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `equipe_pastoral`
--
ALTER TABLE `equipe_pastoral`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `estoque`
--
ALTER TABLE `estoque`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `eventos`
--
ALTER TABLE `eventos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `historico_estoque`
--
ALTER TABLE `historico_estoque`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `movimentacao_estoque`
--
ALTER TABLE `movimentacao_estoque`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `produtos`
--
ALTER TABLE `produtos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_users`
--
ALTER TABLE `system_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Limitadores para a tabela `historico_estoque`
--
ALTER TABLE `historico_estoque`
  ADD CONSTRAINT `historico_estoque_ibfk_1` FOREIGN KEY (`alimento_id`) REFERENCES `estoque` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `movimentacao_estoque`
--
ALTER TABLE `movimentacao_estoque`
  ADD CONSTRAINT `movimentacao_estoque_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

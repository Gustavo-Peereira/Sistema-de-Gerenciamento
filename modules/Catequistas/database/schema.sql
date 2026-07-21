-- Active: 1760110745587@@127.0.0.1@3306@sistema_catequistas
-- ========================================
-- SCHEMA DO BANCO DE DADOS
-- Sistema de Catequistas
-- ========================================

-- Cria o banco de dados
CREATE DATABASE IF NOT EXISTS sistema_catequistas
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE sistema_catequistas;

-- ========================================
-- Tabela de Usuários
-- ========================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    nome_completo VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    tipo_usuario ENUM('admin', 'gerente', 'coordenador', 'catequista') NOT NULL DEFAULT 'gerente',
    area_acesso ENUM('geral', 'crisma', 'catequese') NOT NULL DEFAULT 'crisma',
    ativo TINYINT(1) DEFAULT 1,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_usuario (usuario),
    INDEX idx_tipo_usuario (tipo_usuario),
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Insere usuários padrão
-- ========================================
-- Senha: admin123
INSERT INTO usuarios (usuario, senha, nome_completo, email, tipo_usuario, area_acesso) VALUES
('admin', '$2y$10$aHjLTzM5GZjpIOeLwRJb/.X9x1NthE39BS9agQv7qXCbatVRkykB.', 'Administrador do Sistema', 'admin@catequistas.com', 'admin', 'geral');

-- Senha: gerente123
INSERT INTO usuarios (usuario, senha, nome_completo, email, tipo_usuario, area_acesso) VALUES
('gerente', '$2y$10$BncnAsvWs6.aRPBHo2LiTOHclMU3vK2tnM6HphYnexS6FSbgb8GhC', 'Gerente da Pastoral', 'gerente@catequistas.com', 'gerente', 'crisma');

-- ========================================
-- Tabela de Log de Acesso (opcional)
-- ========================================
CREATE TABLE IF NOT EXISTS log_acesso (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    data_acesso TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario_id (usuario_id),
    INDEX idx_data_acesso (data_acesso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Tabela de Tokens de Lembrar-me (opcional)
-- ========================================
CREATE TABLE IF NOT EXISTS tokens_lembrar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    data_expiracao TIMESTAMP NOT NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_usuario_id (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Tabela de Crismandos
-- ========================================
CREATE TABLE IF NOT EXISTS crismandos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome_completo VARCHAR(150) NOT NULL,
    telefone VARCHAR(20),
    email VARCHAR(100),
    data_nascimento DATE,
    endereco TEXT,
    nome_pai VARCHAR(100),
    nome_mae VARCHAR(100),
    padrinho VARCHAR(100),
    madrinha VARCHAR(100),
    observacoes TEXT,
    foto VARCHAR(255),
    ativo TINYINT(1) DEFAULT 1,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_nome (nome_completo),
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Tabela de Encontros
-- ========================================
CREATE TABLE IF NOT EXISTS encontros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_encontro DATE NOT NULL,
    tema VARCHAR(200),
    descricao TEXT,
    horario_inicio TIME,
    horario_fim TIME,
    local VARCHAR(150),
    responsavel VARCHAR(100),
    observacoes TEXT,
    ativo TINYINT(1) DEFAULT 1,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_data_encontro (data_encontro),
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Tabela de Presenças
-- ========================================
CREATE TABLE IF NOT EXISTS presencas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    crismando_id INT NOT NULL,
    encontro_id INT NOT NULL,
    presente TINYINT(1) DEFAULT 0,
    justificativa TEXT,
    observacao TEXT,
    data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    usuario_registro_id INT,
    FOREIGN KEY (crismando_id) REFERENCES crismandos(id) ON DELETE CASCADE,
    FOREIGN KEY (encontro_id) REFERENCES encontros(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_registro_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    UNIQUE KEY unique_presenca (crismando_id, encontro_id),
    INDEX idx_crismando (crismando_id),
    INDEX idx_encontro (encontro_id),
    INDEX idx_presente (presente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Insere Crismandos
-- ========================================
INSERT INTO crismandos (nome_completo) VALUES
('Alice Leone de Moraes'),
('Amanda Silva Oliveira'),
('Ana Elisa Juliani'),
('Augusto Henrique Silva Bezerra'),
('Catharina D\'Itri Rosa'),
('Emerson de Moraes'),
('Giulia Porcan Pereira da Silva'),
('Guilherme Artur Leal Monteiro'),
('Isabela Nogueira Okayama'),
('João Pedro Souza Sales'),
('Julia Leal Monteiro'),
('Julia Zanetti Monteiro'),
('Julio César Oliveira da Silva'),
('Kethelyn Silva Machado'),
('Kevin Sousa dos Santos'),
('Lais Bastos Pestana'),
('Leandro Rosa'),
('Leticia Alves Maia'),
('Leticia de Azevedo Alves'),
('Luan Gonçalves Lemos'),
('Lucas Cirilo Taques'),
('Lucca Bastos Aguiar'),
('Luisa Rodrigues Nascimento Costa Santos'),
('Luiz Fernando Silva Costa'),
('Manuela Nogueira Demarco Oliveira'),
('Maria Eduarda dos Santos Ramalho'),
('Maria Luisa Catrim Pires Rêgo'),
('Matheus Ferraz Moraes Machado'),
('Miguel José Querino Rocha'),
('Miguel Lassalvia Santini'),
('Otavio Torres de Almeida'),
('Rafael Silva Alves'),
('Serena Scavone Zaquela'),
('Victoria Carvalho Campos'),
('Vinicius Ferreira Britto Rêgo'),
('Vitória Bastos Aguiar');

-- ========================================
-- Insere Encontros
-- ========================================
INSERT INTO encontros (data_encontro, tema) VALUES
('2025-10-12', 'Encontro 1'),
('2025-10-19', 'Encontro 2'),
('2025-10-26', 'Encontro 3'),
('2025-11-02', 'Encontro 4'),
('2025-11-09', 'Encontro 5'),
('2025-11-15', 'Encontro 6'),
('2025-11-16', 'Encontro 7'),
('2025-11-23', 'Encontro 8'),
('2025-11-30', 'Encontro 9'),
('2025-12-07', 'Encontro 10'),
('2025-12-14', 'Encontro 11'),
('2025-12-21', 'Encontro 12'),
('2025-12-28', 'Encontro 13'),
('2026-01-04', 'Encontro 14'),
('2026-01-11', 'Encontro 15'),
('2026-01-18', 'Encontro 16'),
('2026-01-25', 'Encontro 17'),
('2026-02-01', 'Encontro 18'),
('2026-02-08', 'Encontro 19'),
('2026-02-15', 'Encontro 20'),
('2026-02-22', 'Encontro 21'),
('2026-03-01', 'Encontro 22'),
('2026-03-08', 'Encontro 23'),
('2026-03-15', 'Encontro 24'),
('2026-03-22', 'Encontro 25'),
('2026-03-29', 'Encontro 26'),
('2026-04-05', 'Encontro 27'),
('2026-04-12', 'Encontro 28'),
('2026-04-19', 'Encontro 29'),
('2026-04-26', 'Encontro 30'),
('2026-05-03', 'Encontro 31'),
('2026-05-10', 'Encontro 32'),
('2026-05-17', 'Encontro 33'),
('2026-05-24', 'Encontro 34'),
('2026-05-31', 'Encontro 35'),
('2026-06-07', 'Encontro 36'),
('2026-06-14', 'Encontro 37'),
('2026-06-21', 'Encontro 38'),
('2026-06-28', 'Encontro 39'),
('2026-07-05', 'Encontro 40'),
('2026-07-12', 'Encontro 41'),
('2026-07-19', 'Encontro 42'),
('2026-07-26', 'Encontro 43'),
('2026-08-02', 'Encontro 44'),
('2026-08-09', 'Encontro 45'),
('2026-08-15', 'Encontro 46'),
('2026-08-16', 'Encontro 47'),
('2026-08-22', 'Encontro 48'),
('2026-08-23', 'Encontro 49');

-- ========================================
-- Tabela de Catequisandos
-- ========================================
CREATE TABLE IF NOT EXISTS catequisandos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome_completo VARCHAR(150) NOT NULL,
    telefone VARCHAR(20),
    email VARCHAR(100),
    data_nascimento DATE,
    endereco TEXT,
    nome_pai VARCHAR(100),
    nome_mae VARCHAR(100),
    padrinho VARCHAR(100),
    madrinha VARCHAR(100),
    observacoes TEXT,
    foto VARCHAR(255),
    telefone_crismando VARCHAR(20),
    telefone_responsavel VARCHAR(20),
    idade INT,
    tem_foto TINYINT(1) DEFAULT 0,
    whatsapp_crismando TINYINT(1) DEFAULT 0,
    whatsapp_responsavel TINYINT(1) DEFAULT 0,
    turma VARCHAR(20),
    add_grupo_wpp_crismando TINYINT(1) DEFAULT 0,
    add_grupo_wpp_responsavel TINYINT(1) DEFAULT 0,
    rg_crismando VARCHAR(20),
    rg_pais VARCHAR(20),
    comp_endereco VARCHAR(20),
    cert_batismo VARCHAR(20),
    cert_primeira_comunhao VARCHAR(20),
    taxa VARCHAR(20),
    taxa_paga VARCHAR(50),
    valor_taxa DECIMAL(10,2),
    padrinho_madrinha VARCHAR(150),
    rg_padrinho_madrinha VARCHAR(50),
    comp_residencia_padrinho_madrinha VARCHAR(50),
    cert_crisma_padrinho_madrinha VARCHAR(50),
    certidao_crisma VARCHAR(20),
    ativo TINYINT(1) DEFAULT 1,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_nome (nome_completo),
    INDEX idx_turma (turma),
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Índice das turmas dinâmicas
-- ========================================
CREATE TABLE IF NOT EXISTS turmas_encontros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contexto ENUM('crisma','catequese') NOT NULL,
    dia_slug VARCHAR(40) NOT NULL,
    dia_label VARCHAR(80) NOT NULL,
    turma_letra CHAR(1) NOT NULL,
    turma_label VARCHAR(80) NOT NULL,
    tabela_encontros VARCHAR(80) NOT NULL,
    tabela_presencas VARCHAR(90) NOT NULL,
    ativo TINYINT(1) DEFAULT 1,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_turma_contexto (contexto, dia_slug, turma_letra),
    UNIQUE KEY unique_tabela_encontros (tabela_encontros),
    UNIQUE KEY unique_tabela_presencas (tabela_presencas),
    INDEX idx_contexto (contexto),
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
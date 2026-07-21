-- =====================================================
-- Módulo Secretaria - Arquivos e Documentos
-- Compatível com MySQL/MariaDB
-- =====================================================

CREATE TABLE IF NOT EXISTS secretaria_arquivo_categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL UNIQUE,
    descricao TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_secretaria_cat_ativo_nome (ativo, nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_arquivo_tipos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL UNIQUE,
    descricao TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_arquivo_armarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL UNIQUE,
    descricao TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_secretaria_arm_ativo_nome (ativo, nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_arquivo_livros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL UNIQUE,
    descricao TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_secretaria_liv_ativo_nome (ativo, nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_arquivo_taxas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_id INT NOT NULL UNIQUE,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    valor_coletivo DECIMAL(10,2) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_secretaria_taxa_tipo FOREIGN KEY (tipo_id) REFERENCES secretaria_arquivo_tipos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_documentos_obrigatorios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_id INT NOT NULL,
    categoria_id INT NULL,
    nome VARCHAR(180) NOT NULL,
    grupo VARCHAR(120) NOT NULL,
    obrigatorio TINYINT(1) NOT NULL DEFAULT 1,
    tipo_esperado ENUM('Cópia','Original','Foto','Qualquer') NOT NULL DEFAULT 'Qualquer',
    condicional TINYINT(1) NOT NULL DEFAULT 0,
    condicao_campo VARCHAR(80) NULL,
    condicao_valor VARCHAR(120) NULL,
    ordem INT NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_secretaria_doc_tipo FOREIGN KEY (tipo_id) REFERENCES secretaria_arquivo_tipos(id),
    INDEX idx_secretaria_doc_obr_ativo_tipo (ativo, tipo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_arquivamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT NULL,
    tipo_id INT NULL,
    armario_id INT NULL,
    livro_id INT NULL,
    nome_principal VARCHAR(180) NOT NULL,
    responsavel VARCHAR(180) NULL,
    telefone VARCHAR(40) NULL,
    email VARCHAR(160) NULL,
    cpf VARCHAR(30) NULL,
    data_cadastro DATE NOT NULL,
    data_celebracao DATE NULL,
    ano_referencia INT NULL,
    status ENUM('Inscrito','Documentação pendente','Confirmado','Arquivado','Cancelado') NOT NULL DEFAULT 'Inscrito',
    livro VARCHAR(180) NULL,
    pagina VARCHAR(40) NULL,
    celebrante VARCHAR(180) NULL,
    bispo VARCHAR(180) NULL,
    estado_civil ENUM('Casados','Solteiros','Sem documentos') NULL,
    data_casamento_civil DATE NULL,
    isencao_taxa TINYINT(1) NOT NULL DEFAULT 0,
    batismo_coletivo TINYINT(1) NOT NULL DEFAULT 0,
    possui_taxa TINYINT(1) NOT NULL DEFAULT 0,
    valor_taxa DECIMAL(10,2) NULL,
    taxa_paga TINYINT(1) NOT NULL DEFAULT 0,
    data_pagamento DATE NULL,
    observacao_pagamento TEXT NULL,
    observacoes TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_por INT NULL,
    atualizado_por INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_secretaria_arq_nome (nome_principal),
    INDEX idx_secretaria_arq_local (armario_id, livro_id, livro, pagina),
    INDEX idx_secretaria_arq_ativo_status (ativo, status),
    INDEX idx_secretaria_arq_tipo_ativo (tipo_id, ativo),
    INDEX idx_secretaria_arq_ativo_celeb (ativo, data_celebracao),
    INDEX idx_secretaria_arq_ativo_ano (ativo, ano_referencia),
    CONSTRAINT fk_secretaria_arq_categoria FOREIGN KEY (categoria_id) REFERENCES secretaria_arquivo_categorias(id),
    CONSTRAINT fk_secretaria_arq_tipo FOREIGN KEY (tipo_id) REFERENCES secretaria_arquivo_tipos(id),
    CONSTRAINT fk_secretaria_arq_armario FOREIGN KEY (armario_id) REFERENCES secretaria_arquivo_armarios(id),
    CONSTRAINT fk_secretaria_arq_livro FOREIGN KEY (livro_id) REFERENCES secretaria_arquivo_livros(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_arquivamento_pessoas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    arquivamento_id INT NOT NULL,
    tipo_pessoa VARCHAR(60) NOT NULL,
    nome VARCHAR(180) NOT NULL,
    cpf VARCHAR(30) NULL,
    telefone VARCHAR(40) NULL,
    email VARCHAR(160) NULL,
    observacao TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_secretaria_pessoa_tipo (arquivamento_id, tipo_pessoa),
    CONSTRAINT fk_secretaria_pessoa_arq FOREIGN KEY (arquivamento_id) REFERENCES secretaria_arquivamentos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_arquivamento_checklist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    arquivamento_id INT NOT NULL,
    documento_obrigatorio_id INT NULL,
    nome_documento VARCHAR(180) NOT NULL,
    grupo VARCHAR(120) NOT NULL,
    obrigatorio TINYINT(1) NOT NULL DEFAULT 1,
    tipo_esperado ENUM('Cópia','Original','Foto','Qualquer') NOT NULL DEFAULT 'Qualquer',
    condicional TINYINT(1) NOT NULL DEFAULT 0,
    condicao_campo VARCHAR(80) NULL,
    condicao_valor VARCHAR(120) NULL,
    recebido TINYINT(1) NOT NULL DEFAULT 0,
    data_recebimento DATE NULL,
    observacao TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_secretaria_check_arq (arquivamento_id),
    INDEX idx_secretaria_check_pend (arquivamento_id, ativo, obrigatorio, recebido),
    CONSTRAINT fk_secretaria_check_arq FOREIGN KEY (arquivamento_id) REFERENCES secretaria_arquivamentos(id),
    CONSTRAINT fk_secretaria_check_doc FOREIGN KEY (documento_obrigatorio_id) REFERENCES secretaria_documentos_obrigatorios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_arquivamento_anexos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    arquivamento_checklist_id INT NOT NULL,
    nome_original VARCHAR(255) NOT NULL,
    caminho_arquivo VARCHAR(255) NOT NULL,
    tipo_arquivo VARCHAR(120) NOT NULL,
    tamanho INT NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    enviado_por INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_secretaria_anexo_check (arquivamento_checklist_id),
    CONSTRAINT fk_secretaria_anexo_check FOREIGN KEY (arquivamento_checklist_id) REFERENCES secretaria_arquivamento_checklist(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_notas_fiscais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data DATE NOT NULL,
    hora TIME NOT NULL,
    entregue TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('Entregue','Não entregue') NOT NULL DEFAULT 'Não entregue',
    quem_fez_compra VARCHAR(180) NOT NULL,
    quem_entregou VARCHAR(180) NULL,
    fornecedor VARCHAR(180) NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    descricao TEXT NULL,
    foto VARCHAR(255) NULL,
    foto_nome_original VARCHAR(255) NULL,
    foto_tipo VARCHAR(120) NULL,
    foto_tamanho INT NULL,
    observacao TEXT NULL,
    criado_por INT NULL,
    atualizado_por INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_secretaria_nf_data (data),
    INDEX idx_secretaria_nf_status (status),
    INDEX idx_secretaria_nf_data_status (data, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_contas_pagar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(180) NOT NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    fixa TINYINT(1) NOT NULL DEFAULT 0,
    parcelas_total INT NOT NULL DEFAULT 1,
    data_vencimento DATE NOT NULL,
    mes_referente DATE NOT NULL,
    alerta TINYINT(1) NOT NULL DEFAULT 1,
    foto VARCHAR(255) NULL,
    foto_nome_original VARCHAR(255) NULL,
    foto_tipo VARCHAR(120) NULL,
    foto_tamanho INT NULL,
    observacoes TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_por INT NULL,
    atualizado_por INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_secretaria_conta_mes (mes_referente),
    INDEX idx_secretaria_conta_venc (data_vencimento),
    INDEX idx_secretaria_conta_ativo_fixa (ativo, fixa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_contas_pagar_pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conta_id INT NOT NULL,
    mes_referente DATE NOT NULL,
    valor_pago DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    data_pagamento DATE NOT NULL,
    observacao_pagamento TEXT NULL,
    foto VARCHAR(255) NULL,
    foto_nome_original VARCHAR(255) NULL,
    foto_tipo VARCHAR(120) NULL,
    foto_tamanho INT NULL,
    criado_por INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_secretaria_conta_pag_conta_mes (conta_id, mes_referente),
    INDEX idx_secretaria_conta_pag_data (data_pagamento),
    INDEX idx_secretaria_conta_pag_conta_data (conta_id, data_pagamento),
    INDEX idx_secretaria_conta_pag_mes_data (mes_referente, data_pagamento),
    CONSTRAINT fk_secretaria_conta_pag_conta FOREIGN KEY (conta_id) REFERENCES secretaria_contas_pagar(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS secretaria_historicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entidade_tipo VARCHAR(80) NOT NULL,
    entidade_id INT NOT NULL,
    usuario_id INT NULL,
    acao VARCHAR(120) NOT NULL,
    descricao TEXT NULL,
    dados_anteriores JSON NULL,
    dados_novos JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_secretaria_hist_entidade (entidade_tipo, entidade_id),
    INDEX idx_secretaria_hist_data (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO secretaria_arquivo_categorias (nome, descricao) VALUES
('Documentos mortos', 'Documentos antigos ou de anos anteriores.'),
('Documentos da paróquia', 'Documentos institucionais e administrativos da paróquia.'),
('Documentos do dia a dia / sacramentos', 'Documentos de sacramentos em andamento ou do ano atual.');

INSERT IGNORE INTO secretaria_arquivo_tipos (nome, descricao) VALUES
('Casamento', 'Processo sacramental de casamento.'),
('Batismo Criança', 'Processo sacramental de batismo de criança.'),
('Batismo Adulto', 'Processo sacramental de batismo de adulto.'),
('Primeira Comunhão', 'Processo sacramental de primeira comunhão.'),
('Crisma', 'Processo sacramental de crisma.');

INSERT IGNORE INTO secretaria_arquivo_armarios (nome, descricao) VALUES
('Armário 1', 'Armário físico 1 da secretaria'),
('Armário 2', 'Armário físico 2 da secretaria'),
('Armário 3', 'Armário físico 3 da secretaria'),
('Armário 4', 'Armário físico 4 da secretaria');

INSERT IGNORE INTO secretaria_arquivo_livros (nome, descricao) VALUES
('Livro 1', 'Tomo físico 1 da secretaria'),
('Livro 2', 'Tomo físico 2 da secretaria'),
('Livro 3', 'Tomo físico 3 da secretaria'),
('Livro 4', 'Tomo físico 4 da secretaria');

INSERT IGNORE INTO secretaria_arquivo_taxas (tipo_id, valor)
SELECT id, 0 FROM secretaria_arquivo_tipos WHERE ativo = 1;

-- Seeds de checklist obrigatório. Os INSERTs são idempotentes pela condição NOT EXISTS.
INSERT INTO secretaria_documentos_obrigatorios (tipo_id, nome, grupo, obrigatorio, tipo_esperado, ordem)
SELECT t.id, d.nome, d.grupo, 1, d.tipo_esperado, d.ordem
FROM secretaria_arquivo_tipos t
JOIN (
    SELECT 'Casamento' tipo, 'Noivo' grupo, 'Certidão de Batismo original do noivo' nome, 'Original' tipo_esperado, 1 ordem UNION ALL
    SELECT 'Casamento', 'Noivo', 'RG do noivo', 'Cópia', 2 UNION ALL
    SELECT 'Casamento', 'Noivo', 'Comprovante de residência do noivo', 'Cópia', 3 UNION ALL
    SELECT 'Casamento', 'Noiva', 'Certidão de Batismo original da noiva', 'Original', 4 UNION ALL
    SELECT 'Casamento', 'Noiva', 'RG da noiva', 'Cópia', 5 UNION ALL
    SELECT 'Casamento', 'Noiva', 'Comprovante de residência da noiva', 'Cópia', 6 UNION ALL
    SELECT 'Casamento', 'Civil', 'Certidão de casamento civil ou comprovante de agendamento do casamento civil', 'Qualquer', 7 UNION ALL
    SELECT 'Casamento', 'Padrinhos/Testemunhas', 'RG dos padrinhos/testemunhas', 'Cópia', 8 UNION ALL
    SELECT 'Casamento', 'Padrinhos/Testemunhas', 'Comprovante de endereço dos padrinhos/testemunhas', 'Cópia', 9 UNION ALL
    SELECT 'Batismo Criança', 'Criança', 'Certidão de nascimento', 'Cópia', 1 UNION ALL
    SELECT 'Batismo Criança', 'Pais', 'RG dos pais', 'Cópia', 2 UNION ALL
    SELECT 'Batismo Criança', 'Pais', 'Certificado do curso de batismo dos pais', 'Cópia', 3 UNION ALL
    SELECT 'Batismo Criança', 'Padrinhos', 'RG dos padrinhos', 'Cópia', 4 UNION ALL
    SELECT 'Batismo Criança', 'Padrinhos', 'Certificado do curso de batismo dos padrinhos', 'Cópia', 5 UNION ALL
    SELECT 'Batismo Criança', 'Padrinhos', 'Certidão de batismo dos padrinhos', 'Cópia', 6 UNION ALL
    SELECT 'Batismo Adulto', 'Batizando', 'RG do batizando', 'Cópia', 1 UNION ALL
    SELECT 'Primeira Comunhão', 'Catequizando', 'Certidão de Batismo', 'Cópia', 1 UNION ALL
    SELECT 'Primeira Comunhão', 'Catequizando', 'Identidade do catequizando', 'Cópia', 2 UNION ALL
    SELECT 'Primeira Comunhão', 'Catequizando', 'Comprovante de residência', 'Cópia', 3 UNION ALL
    SELECT 'Primeira Comunhão', 'Responsável', 'RG do responsável', 'Cópia', 4 UNION ALL
    SELECT 'Crisma', 'Crismando', 'Certidão de Batismo', 'Cópia', 1 UNION ALL
    SELECT 'Crisma', 'Crismando', 'RG e CPF', 'Cópia', 2 UNION ALL
    SELECT 'Crisma', 'Crismando', 'Certidão de Primeira Comunhão', 'Cópia', 3 UNION ALL
    SELECT 'Crisma', 'Crismando', 'Foto recente 3x4', 'Foto', 4 UNION ALL
    SELECT 'Crisma', 'Crismando', 'Comprovante de participação ou conclusão da catequese/encontros de preparação', 'Cópia', 5 UNION ALL
    SELECT 'Crisma', 'Padrinho/Madrinha', 'RG do padrinho/madrinha', 'Cópia', 7 UNION ALL
    SELECT 'Crisma', 'Padrinho/Madrinha', 'Certidão de Crisma do padrinho/madrinha', 'Cópia', 8
) d ON d.tipo = t.nome
WHERE NOT EXISTS (
    SELECT 1 FROM secretaria_documentos_obrigatorios x
    WHERE x.tipo_id = t.id AND x.nome = d.nome AND x.grupo = d.grupo
);

INSERT INTO secretaria_documentos_obrigatorios
    (tipo_id, nome, grupo, obrigatorio, tipo_esperado, condicional, condicao_campo, condicao_valor, ordem)
SELECT t.id, 'Certidão de casamento religioso', 'Condicional', 1, 'Cópia', 1, 'estado_civil', 'Casados', 6
FROM secretaria_arquivo_tipos t
WHERE t.nome = 'Crisma'
AND NOT EXISTS (
    SELECT 1 FROM secretaria_documentos_obrigatorios x
    WHERE x.tipo_id = t.id AND x.nome = 'Certidão de casamento religioso' AND x.grupo = 'Condicional'
);

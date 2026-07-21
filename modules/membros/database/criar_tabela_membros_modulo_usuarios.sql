-- Usuários específicos do módulo Membros (login próprio, vínculo opcional com membros_membros)
-- Execute no banco gerencialparoq (mesmo das tabelas membros_* e users).
-- Segurança: credenciais isoladas da tabela global users, permitindo vários coordenadores com logins distintos.

CREATE TABLE IF NOT EXISTS membros_modulo_usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    membro_id VARCHAR(36) DEFAULT NULL COMMENT 'FK lógica para membros_membros.id',
    papel ENUM('admin', 'coordenador', 'membro') NOT NULL DEFAULT 'coordenador' COMMENT 'admin=gestão total; coordenador=operacional; membro=visualização limitada',
    nome_exibicao VARCHAR(150) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_access TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_membros_modulo_username (username),
    UNIQUE KEY uk_membros_modulo_membro_id (membro_id),
    KEY idx_membros_modulo_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Logins do módulo Cadastro de Membros';

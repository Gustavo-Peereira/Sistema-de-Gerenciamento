-- Adiciona o papel "membro" (acesso somente leitura em pastorais/eventos + edição do perfil).
-- Execute manualmente no phpMyAdmin ou cliente MySQL no banco gerencialparoq.

ALTER TABLE membros_modulo_usuarios
    MODIFY COLUMN papel ENUM('admin', 'coordenador', 'membro') NOT NULL DEFAULT 'coordenador'
    COMMENT 'admin=gestão total; coordenador=operacional; membro=somente visualização limitada';

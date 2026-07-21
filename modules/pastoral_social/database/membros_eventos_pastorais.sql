-- =============================================================================
-- membros_eventos_pastorais — estrutura canônica (modelo N:N)
-- =============================================================================
-- Esta tabela pertence ao banco do módulo Membros (mesma base da paróquia).
-- Copiada aqui como referência para integração Pastoral Social ↔ calendário/eventos.
--
-- Papel: vínculo entre um evento (membros_eventos.id) e uma pastoral
--        (membros_pastorais.id). Um mesmo evento pode aparecer em várias pastorais
--        (uma linha por par evento+pastoral).
--
-- Não confundir com o modelo legado em que nome/data ficavam nesta tabela sem
-- membros_eventos — migração: modules/membros/database/migracao_eventos_modelo_unificado.sql
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS membros_eventos_pastorais (
    id VARCHAR(36) NOT NULL PRIMARY KEY COMMENT 'UUID do relacionamento (linha de vínculo)',
    evento_id VARCHAR(36) NOT NULL COMMENT 'ID do evento (FK membros_eventos)',
    pastoral_id VARCHAR(36) NOT NULL COMMENT 'ID da pastoral (FK membros_pastorais)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Data de criação',
    INDEX idx_eventos_pastorais_evento (evento_id),
    INDEX idx_eventos_pastorais_pastoral (pastoral_id),
    UNIQUE KEY uk_evento_pastoral (evento_id, pastoral_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Relacionamento N:N entre eventos (membros_eventos) e pastorais';

-- -----------------------------------------------------------------------------
-- Foreign keys (opcional — executar após membros_eventos e membros_pastorais existirem)
-- Se já existirem constraints com o mesmo nome, remova-as antes ou ignore o erro.
-- -----------------------------------------------------------------------------
-- ALTER TABLE membros_eventos_pastorais
--     ADD CONSTRAINT fk_eventos_pastorais_evento FOREIGN KEY (evento_id)
--         REFERENCES membros_eventos(id) ON DELETE CASCADE;
--
-- ALTER TABLE membros_eventos_pastorais
--     ADD CONSTRAINT fk_eventos_pastorais_pastoral FOREIGN KEY (pastoral_id)
--         REFERENCES membros_pastorais(id) ON DELETE CASCADE;

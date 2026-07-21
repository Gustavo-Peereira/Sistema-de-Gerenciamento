-- Migração: modelo unificado de eventos (membros_eventos + membros_eventos_pastorais como N:N)
-- Execute no banco já existente após backup.
--
-- 1) Coluna horario em membros_eventos (API usa este nome)
SET @db := DATABASE();

SET @has_horario := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'membros_eventos' AND COLUMN_NAME = 'horario'
);
SET @sql := IF(@has_horario = 0,
  'ALTER TABLE membros_eventos ADD COLUMN horario TIME NULL DEFAULT NULL COMMENT ''Horário (API)'' AFTER data_evento',
  'SELECT 1'
);
PREPARE s1 FROM @sql; EXECUTE s1; DEALLOCATE PREPARE s1;

-- Copiar hora_inicio -> horario se existir hora_inicio e horario vazio
SET @has_hi := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'membros_eventos' AND COLUMN_NAME = 'hora_inicio'
);
SET @sql2 := IF(@has_hi > 0,
  'UPDATE membros_eventos SET horario = hora_inicio WHERE horario IS NULL AND hora_inicio IS NOT NULL',
  'SELECT 1'
);
PREPARE s2 FROM @sql2; EXECUTE s2; DEALLOCATE PREPARE s2;

-- 2) Se a tabela membros_eventos_pastorais ainda for o modelo antigo (coluna "nome"),
--    migre para N:N: cria linhas em membros_eventos e atualiza a ligação.
--    Execute manualmente se necessário (exemplo abaixo comentado):
--
-- INSERT INTO membros_eventos (id, nome, tipo, data_evento, horario, local, descricao, responsavel_id, ativo, created_at, updated_at)
-- SELECT id, nome, tipo, data_evento, horario, local, descricao, responsavel_id, ativo, created_at, updated_at
-- FROM membros_eventos_pastorais_backup_fat;
--
-- UPDATE membros_eventos_pastorais SET evento_id = id WHERE ... ;


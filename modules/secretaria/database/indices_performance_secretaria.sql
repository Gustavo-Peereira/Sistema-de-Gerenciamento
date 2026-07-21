-- =============================================================================
-- Secretaria — índices e alinhamento com consultas frequentes
-- Execute UMA VEZ em bases já criidas (antes só tinham os índices do script inicial).
-- Se aparecer erro "Duplicate key name", o índice já existe — pode ignorar.
--
-- Ganho típico:
-- - Lista de arquivamentos: subconsulta de pendências em checklist por linha.
-- - Meta/config: filtros WHERE ativo = 1 ORDER BY nome.
-- - Dashboard / inscrições: filtros por ativo + status / tipo / data_celebracao / ano.
-- =============================================================================

ALTER TABLE secretaria_arquivo_categorias
    ADD INDEX idx_secretaria_cat_ativo_nome (ativo, nome);

ALTER TABLE secretaria_arquivo_armarios
    ADD INDEX idx_secretaria_arm_ativo_nome (ativo, nome);

ALTER TABLE secretaria_arquivo_livros
    ADD INDEX idx_secretaria_liv_ativo_nome (ativo, nome);

ALTER TABLE secretaria_documentos_obrigatorios
    ADD INDEX idx_secretaria_doc_obr_ativo_tipo (ativo, tipo_id);

ALTER TABLE secretaria_arquivamento_checklist
    ADD INDEX idx_secretaria_check_pend (arquivamento_id, ativo, obrigatorio, recebido);

ALTER TABLE secretaria_arquivamentos
    ADD INDEX idx_secretaria_arq_ativo_status (ativo, status);

ALTER TABLE secretaria_arquivamentos
    ADD INDEX idx_secretaria_arq_tipo_ativo (tipo_id, ativo);

ALTER TABLE secretaria_arquivamentos
    ADD INDEX idx_secretaria_arq_ativo_celeb (ativo, data_celebracao);

ALTER TABLE secretaria_arquivamentos
    ADD INDEX idx_secretaria_arq_ativo_ano (ativo, ano_referencia);

-- -----------------------------------------------------------------------------
-- Opcional (depois de confirmar EXPLAIN / desempenho): remover índices antigos
-- que ficaram parcialmente redundantes com os compostos acima.
-- ALTER TABLE secretaria_arquivamentos DROP INDEX idx_secretaria_arq_data;
-- ALTER TABLE secretaria_arquivamentos DROP INDEX idx_secretaria_arq_status;
-- ALTER TABLE secretaria_arquivamentos DROP INDEX idx_secretaria_arq_ano;
-- -----------------------------------------------------------------------------

ALTER TABLE secretaria_notas_fiscais
    ADD INDEX idx_secretaria_nf_data_status (data, status);

-- Fase 2: Catequistas no login unificado
-- Depois: php database/run_migracao_unificar_logins_fase2_ctq.php
--         php database/seed_unificar_logins_fase2_ctq.php

ALTER TABLE `user_modulos`
  MODIFY COLUMN `module_slug` ENUM('cafe','loja','bazar','ctq') NOT NULL;

ALTER TABLE `user_modulos`
  ADD COLUMN `extra_json` JSON NULL COMMENT 'Config por modulo (ex.: CTQ tipo/area)' AFTER `native_user_id`;

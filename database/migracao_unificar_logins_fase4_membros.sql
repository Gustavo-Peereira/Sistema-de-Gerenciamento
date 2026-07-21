-- Fase 4: Membros no login unificado
-- Depois: php database/run_migracao_unificar_logins_fase4_membros.php
--         php database/seed_unificar_logins_fase4_membros.php

ALTER TABLE `user_modulos`
  MODIFY COLUMN `module_slug` ENUM('cafe','loja','bazar','ctq','secretaria','membros') NOT NULL;

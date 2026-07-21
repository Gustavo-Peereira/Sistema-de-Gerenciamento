-- Fase 6a: Pastoral Social no login unificado
-- Depois: php database/run_migracao_unificar_logins_fase6a_pastoral.php
--         php database/seed_unificar_logins_fase6a_pastoral.php

ALTER TABLE `user_modulos`
  MODIFY COLUMN `module_slug` ENUM('cafe','loja','bazar','ctq','secretaria','membros','eventos','sistema','pastoral_social') NOT NULL;

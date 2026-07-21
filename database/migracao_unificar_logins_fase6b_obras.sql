-- Fase 6b: Obras no login unificado
-- Depois: php database/run_migracao_unificar_logins_fase6b_obras.php
--         php database/seed_unificar_logins_fase6b_obras.php

ALTER TABLE `user_modulos`
  MODIFY COLUMN `module_slug` ENUM('cafe','loja','bazar','ctq','secretaria','membros','eventos','sistema','pastoral_social','obras') NOT NULL;

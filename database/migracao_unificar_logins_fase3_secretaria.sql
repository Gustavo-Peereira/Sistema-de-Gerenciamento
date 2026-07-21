-- Fase 3: Secretaria no login unificado
-- Depois: php database/run_migracao_unificar_logins_fase3_secretaria.php
--         php database/seed_unificar_logins_fase3_secretaria.php

ALTER TABLE `user_modulos`
  MODIFY COLUMN `module_slug` ENUM('cafe','loja','bazar','ctq','secretaria') NOT NULL;

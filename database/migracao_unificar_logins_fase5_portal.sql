-- Fase 5: Eventos + Sistema (sem tabela nativa)
-- Depois: php database/run_migracao_unificar_logins_fase5_portal.php
--         php database/seed_unificar_logins_fase5_portal.php

ALTER TABLE `user_modulos`
  MODIFY COLUMN `module_slug` ENUM('cafe','loja','bazar','ctq','secretaria','membros','eventos','sistema') NOT NULL;

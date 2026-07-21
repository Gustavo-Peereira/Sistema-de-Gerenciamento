-- Fase 1: login unificado (Café, Loja, Bazar)
-- Execute uma vez no banco gerencialparoq.
-- Depois rode: php database/seed_unificar_logins_fase1.php

-- Coluna membro_id na identidade global (opcional)
SET @has_membro := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'membro_id'
);
SET @sql_membro := IF(
    @has_membro = 0,
    'ALTER TABLE `users` ADD COLUMN `membro_id` VARCHAR(36) DEFAULT NULL COMMENT ''UUID membros_membros'' AFTER `email`',
    'SELECT 1'
);
PREPARE stmt_membro FROM @sql_membro;
EXECUTE stmt_membro;
DEALLOCATE PREPARE stmt_membro;

-- Índice único em e-mail (nullable permitido; contas legadas sem e-mail continuam válidas)
SET @has_uk_email := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'uk_users_email'
);
SET @sql_uk := IF(
    @has_uk_email = 0,
    'ALTER TABLE `users` ADD UNIQUE KEY `uk_users_email` (`email`)',
    'SELECT 1'
);
PREPARE stmt_uk FROM @sql_uk;
EXECUTE stmt_uk;
DEALLOCATE PREPARE stmt_uk;

CREATE TABLE IF NOT EXISTS `user_modulos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `module_slug` ENUM('cafe','loja','bazar') NOT NULL,
  `grupo_id` INT NULL COMMENT 'FK lógica cafe_grupos / loja_grupos / bazar_grupos',
  `native_user_id` INT NULL COMMENT 'ID legado em {mod}_usuarios',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_modulo` (`user_id`, `module_slug`),
  KEY `idx_user_modulos_modulo_ativo` (`module_slug`, `is_active`),
  KEY `idx_user_modulos_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Vínculos de módulo por conta unificada (users)';

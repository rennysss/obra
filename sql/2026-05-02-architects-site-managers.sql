-- =============================================================================
-- Obra: catálogos arquitectos / responsables + FK en projects
-- Equivalente a: 2026-05-02-160000_CreateArchitectsAndSiteManagers.php
-- Ejecutar tras tener la tabla `projects` (y columnas de detalle si aplica).
-- =============================================================================

CREATE TABLE IF NOT EXISTS `architects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `site_managers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Si las columnas ya existen, omitir este bloque (error 1060).
ALTER TABLE `projects`
  ADD COLUMN `architect_id` INT UNSIGNED NULL DEFAULT NULL AFTER `architect_name`,
  ADD COLUMN `site_manager_id` INT UNSIGNED NULL DEFAULT NULL AFTER `site_manager_name`;

ALTER TABLE `projects`
  ADD CONSTRAINT `fk_projects_architect` FOREIGN KEY (`architect_id`) REFERENCES `architects` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  ADD CONSTRAINT `fk_projects_site_manager` FOREIGN KEY (`site_manager_id`) REFERENCES `site_managers` (`id`) ON UPDATE CASCADE ON DELETE SET NULL;

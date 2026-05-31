-- =============================================================================
-- Obra: esquema completo (MySQL / MariaDB, utf8mb4)
-- Equivalente a las migraciones hasta 2026-05-08 (incluye marcas y projects.marca_id).
-- USO: solo en base de datos vacía o tras respaldo; elimina tablas existentes.
-- Alternativa recomendada: php spark migrate
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `rack_site_prefs`;
DROP TABLE IF EXISTS `rack_items`;
DROP TABLE IF EXISTS `trace_runs`;
DROP TABLE IF EXISTS `plan_placements`;
DROP TABLE IF EXISTS `project_users`;
DROP TABLE IF EXISTS `projects`;
DROP TABLE IF EXISTS `rack_types`;
DROP TABLE IF EXISTS `marcas`;
DROP TABLE IF EXISTS `mx_estados`;
DROP TABLE IF EXISTS `duct_types`;
DROP TABLE IF EXISTS `internet_contract_types`;
DROP TABLE IF EXISTS `project_types`;
DROP TABLE IF EXISTS `equipos`;
DROP TABLE IF EXISTS `barras`;
DROP TABLE IF EXISTS `ambientes`;
DROP TABLE IF EXISTS `site_managers`;
DROP TABLE IF EXISTS `architects`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------- users
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(64) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `role` VARCHAR(32) NOT NULL DEFAULT 'colaborador',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `users_username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------- catálogos (sin FK entre sí)
CREATE TABLE `architects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `site_managers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ambientes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `barras` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `icon_bootstrap` VARCHAR(191) DEFAULT NULL,
  `icon_svg` MEDIUMTEXT DEFAULT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `equipos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `icon_bootstrap` VARCHAR(191) DEFAULT NULL,
  `icon_svg` MEDIUMTEXT DEFAULT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_repetidor` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  `is_instalacion` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  `is_cctv` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rack_types` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `icon_bootstrap` VARCHAR(191) DEFAULT NULL,
  `icon_svg` MEDIUMTEXT DEFAULT NULL,
  `unit_count` SMALLINT UNSIGNED NOT NULL DEFAULT 42 COMMENT 'Altura del rack en unidades U',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rack_site_prefs` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `electric_phases` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1, 2 o 3',
  `selected_rack_type_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `rack_site_prefs_phases_chk` CHECK (`electric_phases` IN (1, 2, 3)),
  CONSTRAINT `rack_site_prefs_rack_type_fk` FOREIGN KEY (`selected_rack_type_id`) REFERENCES `rack_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rack_site_prefs` (`id`, `electric_phases`, `selected_rack_type_id`, `created_at`, `updated_at`)
VALUES (1, 1, NULL, NOW(), NOW());

CREATE TABLE `marcas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `project_types` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `internet_contract_types` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `duct_types` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `icon_svg` VARCHAR(512) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------- mx_estados (entidades federativas, México)
CREATE TABLE `mx_estados` (
  `id` SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mx_estados_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mx_estados` (`name`, `sort_order`) VALUES
('Aguascalientes', 1),
('Baja California', 2),
('Baja California Sur', 3),
('Campeche', 4),
('Chiapas', 5),
('Chihuahua', 6),
('Ciudad de México', 7),
('Coahuila de Zaragoza', 8),
('Colima', 9),
('Durango', 10),
('Guanajuato', 11),
('Guerrero', 12),
('Hidalgo', 13),
('Jalisco', 14),
('México', 15),
('Michoacán de Ocampo', 16),
('Morelos', 17),
('Nayarit', 18),
('Nuevo León', 19),
('Oaxaca', 20),
('Puebla', 21),
('Querétaro', 22),
('Quintana Roo', 23),
('San Luis Potosí', 24),
('Sinaloa', 25),
('Sonora', 26),
('Tabasco', 27),
('Tamaulipas', 28),
('Tlaxcala', 29),
('Veracruz de Ignacio de la Llave', 30),
('Yucatán', 31),
('Zacatecas', 32);

-- ----------------------------------------------------------------------------- projects
CREATE TABLE `projects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `marca_id` INT UNSIGNED DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'ejecucion',
  `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `rack_type_id` INT UNSIGNED DEFAULT NULL,
  `energia_regulada` TINYINT UNSIGNED DEFAULT NULL COMMENT '1, 2 o 3 fases',
  `city` VARCHAR(120) DEFAULT NULL,
  `state` VARCHAR(120) DEFAULT NULL,
  `architect_name` VARCHAR(191) DEFAULT NULL,
  `architect_id` INT UNSIGNED DEFAULT NULL,
  `site_manager_name` VARCHAR(191) DEFAULT NULL,
  `site_manager_id` INT UNSIGNED DEFAULT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `description` TEXT,
  `floorplan_file` VARCHAR(255) DEFAULT NULL,
  `scale_meters_per_pixel` DECIMAL(14,8) DEFAULT NULL,
  `floorplan_height_m` DECIMAL(12,4) DEFAULT NULL,
  `floorplan_width_m` DECIMAL(12,4) DEFAULT NULL,
  `cableado_done_pos` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  `cableado_done_wifi` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  `cableado_done_cctv` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_projects_architect` (`architect_id`),
  KEY `fk_projects_site_manager` (`site_manager_id`),
  KEY `fk_projects_marca` (`marca_id`),
  KEY `fk_projects_rack_type` (`rack_type_id`),
  CONSTRAINT `fk_projects_architect` FOREIGN KEY (`architect_id`) REFERENCES `architects` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_projects_site_manager` FOREIGN KEY (`site_manager_id`) REFERENCES `site_managers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_projects_marca` FOREIGN KEY (`marca_id`) REFERENCES `marcas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_projects_rack_type` FOREIGN KEY (`rack_type_id`) REFERENCES `rack_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_projects_energia_regulada` CHECK (`energia_regulada` IS NULL OR `energia_regulada` IN (1, 2, 3))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `project_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_project_user` (`project_id`,`user_id`),
  KEY `project_users_project_id_foreign` (`project_id`),
  KEY `project_users_user_id_foreign` (`user_id`),
  CONSTRAINT `project_users_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `project_users_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `plan_placements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `item_type` VARCHAR(64) NOT NULL,
  `label` VARCHAR(191) NOT NULL DEFAULT '',
  `pos_x` DOUBLE NOT NULL,
  `pos_y` DOUBLE NOT NULL,
  `rotation` DOUBLE NOT NULL DEFAULT 0,
  `meta` JSON DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `plan_placements_project_id_foreign` (`project_id`),
  CONSTRAINT `plan_placements_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `trace_runs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `kind` VARCHAR(32) NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `color_hex` CHAR(7) NOT NULL DEFAULT '#3B82F6',
  `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `points_json` JSON DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `trace_runs_project_id_foreign` (`project_id`),
  CONSTRAINT `trace_runs_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rack_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `equipo_id` INT UNSIGNED DEFAULT NULL,
  `device_type` VARCHAR(32) NOT NULL,
  `u_position` SMALLINT UNSIGNED DEFAULT NULL,
  `u_height` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `label` VARCHAR(191) NOT NULL DEFAULT '',
  `notes` TEXT,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rack_items_project_id_foreign` (`project_id`),
  KEY `rack_items_equipo_id_foreign` (`equipo_id`),
  CONSTRAINT `rack_items_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `rack_items_equipo_id_foreign` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

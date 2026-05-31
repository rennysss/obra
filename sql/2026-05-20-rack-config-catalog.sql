-- Catálogo de tipos de rack + preferencias globales (fases eléctricas y rack seleccionado).
-- Ejecutar en bases existentes tras respaldo.

CREATE TABLE IF NOT EXISTS `rack_types` (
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

CREATE TABLE IF NOT EXISTS `rack_site_prefs` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `electric_phases` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1, 2 o 3',
  `selected_rack_type_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `rack_site_prefs_phases_chk` CHECK (`electric_phases` IN (1, 2, 3)),
  CONSTRAINT `rack_site_prefs_rack_type_fk` FOREIGN KEY (`selected_rack_type_id`) REFERENCES `rack_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `rack_site_prefs` (`id`, `electric_phases`, `selected_rack_type_id`, `created_at`, `updated_at`)
VALUES (1, 1, NULL, NOW(), NOW());

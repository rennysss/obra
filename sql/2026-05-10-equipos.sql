-- Catálogo equipos (Configuración → Equipos). Equivalente: 2026-05-10-120000_CreateEquiposTable.php

CREATE TABLE IF NOT EXISTS `equipos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `icon_bootstrap` VARCHAR(191) NULL DEFAULT NULL,
  `icon_svg` TEXT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_repetidor` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

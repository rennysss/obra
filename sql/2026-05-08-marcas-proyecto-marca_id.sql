-- Catálogo marcas (Configuración) y columna projects.marca_id.
-- Ejecutar en bases ya existentes.

CREATE TABLE IF NOT EXISTS `marcas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Añade columna si no existe (MySQL 8+ / MariaDB: comprobar manualmente si ya la tienes)
ALTER TABLE `projects`
  ADD COLUMN `marca_id` INT UNSIGNED NULL DEFAULT NULL AFTER `name`;

ALTER TABLE `projects`
  ADD KEY `fk_projects_marca` (`marca_id`);

ALTER TABLE `projects`
  ADD CONSTRAINT `fk_projects_marca`
  FOREIGN KEY (`marca_id`) REFERENCES `marcas` (`id`)
  ON DELETE SET NULL ON UPDATE CASCADE;

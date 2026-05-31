-- Resumen de proyecto: tipo de rack (catálogo) y energía regulada (fases).
-- Requiere tablas `projects` y `rack_types` existentes.

ALTER TABLE `projects`
  ADD COLUMN `rack_type_id` INT UNSIGNED DEFAULT NULL AFTER `progress_percent`,
  ADD COLUMN `energia_regulada` TINYINT UNSIGNED DEFAULT NULL COMMENT '1, 2 o 3 fases' AFTER `rack_type_id`,
  ADD KEY `fk_projects_rack_type` (`rack_type_id`),
  ADD CONSTRAINT `fk_projects_rack_type` FOREIGN KEY (`rack_type_id`) REFERENCES `rack_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `chk_projects_energia_regulada` CHECK (`energia_regulada` IS NULL OR `energia_regulada` IN (1, 2, 3));

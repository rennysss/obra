-- =============================================================================
-- Obra: columnas de detalle del proyecto (alta / ficha)
-- Equivalente a la migración: 2026-05-02-120000_AddProjectDetails.php
--
-- Uso: ejecutar UNA VEZ contra la base donde ya existe la tabla `projects`.
-- Si tu tabla usa prefijo (p. ej. ci_projects), renombra `projects` abajo.
-- Si alguna columna ya existe, MySQL devolverá error 1060; omite esa línea.
-- =============================================================================

ALTER TABLE `projects`
  ADD COLUMN `city` VARCHAR(120) NULL DEFAULT NULL AFTER `name`,
  ADD COLUMN `state` VARCHAR(120) NULL DEFAULT NULL AFTER `city`,
  ADD COLUMN `architect_name` VARCHAR(191) NULL DEFAULT NULL AFTER `state`,
  ADD COLUMN `site_manager_name` VARCHAR(191) NULL DEFAULT NULL AFTER `architect_name`,
  ADD COLUMN `start_date` DATE NULL DEFAULT NULL AFTER `site_manager_name`,
  ADD COLUMN `end_date` DATE NULL DEFAULT NULL AFTER `start_date`;

-- -----------------------------------------------------------------------------
-- REVERTIR (solo si necesitas quitar estos campos; borra datos en esas columnas)
-- -----------------------------------------------------------------------------
-- ALTER TABLE `projects`
--   DROP COLUMN `end_date`,
--   DROP COLUMN `start_date`,
--   DROP COLUMN `site_manager_name`,
--   DROP COLUMN `architect_name`,
--   DROP COLUMN `state`,
--   DROP COLUMN `city`;

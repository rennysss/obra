-- Estado de obra y avance (0–100 %) para dashboard y reportes
ALTER TABLE `projects`
  ADD COLUMN `status` VARCHAR(32) NOT NULL DEFAULT 'ejecucion' AFTER `name`,
  ADD COLUMN `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `status`;

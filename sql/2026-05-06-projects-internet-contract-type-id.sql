-- Reemplaza columna de texto por FK al catálogo `internet_contract_types`.
-- Ejecutar después de `2026-05-05-projects-internet.sql` si ya aplicaste esa versión.

ALTER TABLE `projects`
  ADD COLUMN `internet_contract_type_id` INT UNSIGNED DEFAULT NULL AFTER `internet_contrato`;

ALTER TABLE `projects`
  DROP COLUMN `internet_tipo_contrato`;

ALTER TABLE `projects`
  ADD CONSTRAINT `fk_projects_internet_contract_type`
    FOREIGN KEY (`internet_contract_type_id`) REFERENCES `internet_contract_types` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE;

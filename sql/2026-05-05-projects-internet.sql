-- Resumen de proyecto: datos de Internet (contrato, red Wi‑Fi, IP estática).
-- Ejecutar después de columnas rack/energía si aplica.

ALTER TABLE `projects`
  ADD COLUMN `internet_contrato` VARCHAR(255) DEFAULT NULL AFTER `energia_regulada`,
  ADD COLUMN `internet_contract_type_id` INT UNSIGNED DEFAULT NULL AFTER `internet_contrato`,
  ADD COLUMN `internet_fecha_corte` DATE DEFAULT NULL AFTER `internet_contract_type_id`,
  ADD COLUMN `internet_ssid` VARCHAR(128) DEFAULT NULL AFTER `internet_fecha_corte`,
  ADD COLUMN `internet_clave` VARCHAR(255) DEFAULT NULL AFTER `internet_ssid`,
  ADD COLUMN `internet_ip` VARCHAR(45) DEFAULT NULL AFTER `internet_clave`,
  ADD COLUMN `internet_submascara` VARCHAR(45) DEFAULT NULL AFTER `internet_ip`,
  ADD COLUMN `internet_gateway` VARCHAR(45) DEFAULT NULL AFTER `internet_submascara`;

-- Tipos de rack: icono SVG (como Equipos POS) y cantidad de unidades (U).
ALTER TABLE `rack_types`
  ADD COLUMN `icon_bootstrap` VARCHAR(191) DEFAULT NULL AFTER `name`,
  ADD COLUMN `icon_svg` MEDIUMTEXT DEFAULT NULL AFTER `icon_bootstrap`,
  ADD COLUMN `unit_count` SMALLINT UNSIGNED NOT NULL DEFAULT 42 COMMENT 'Altura del rack en unidades U' AFTER `icon_svg`;

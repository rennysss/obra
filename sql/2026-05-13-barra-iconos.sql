-- Iconos de barra (SVG subido / referencia), alineado con equipos.
ALTER TABLE `barras`
  ADD COLUMN `icon_bootstrap` VARCHAR(191) NULL DEFAULT NULL AFTER `name`,
  ADD COLUMN `icon_svg` MEDIUMTEXT NULL DEFAULT NULL AFTER `icon_bootstrap`;

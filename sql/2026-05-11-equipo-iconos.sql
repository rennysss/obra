-- Iconos opcionales en equipos (Bootstrap Icons clase o URL / SVG embebido).
-- Equivalente: 2026-05-11-100000_AddEquipoIconFields.php

ALTER TABLE `equipos`
  ADD COLUMN `icon_bootstrap` VARCHAR(191) NULL DEFAULT NULL AFTER `name`,
  ADD COLUMN `icon_svg` MEDIUMTEXT NULL DEFAULT NULL AFTER `icon_bootstrap`;

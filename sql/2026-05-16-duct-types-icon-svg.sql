-- Icono SVG opcional para material de ductería (catálogo duct_types).
ALTER TABLE `duct_types`
  ADD COLUMN `icon_svg` VARCHAR(512) NULL DEFAULT NULL AFTER `active`;

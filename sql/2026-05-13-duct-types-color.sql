-- Catálogo de tipos de ductería: color identificador (sin SVG en la ficha).
ALTER TABLE `duct_types`
  ADD COLUMN `color` VARCHAR(7) NOT NULL DEFAULT '#F97316' COMMENT 'Hex #RRGGBB' AFTER `name`;

UPDATE `duct_types` SET `color` = '#F97316' WHERE `color` = '' OR `color` IS NULL;

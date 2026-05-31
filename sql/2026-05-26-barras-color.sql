-- Catálogo de barras: color identificador (forma en el plano con herramientas geométricas, sin SVG obligatorio).
ALTER TABLE `barras`
  ADD COLUMN `color` VARCHAR(7) NOT NULL DEFAULT '#475569' COMMENT 'Hex #RRGGBB' AFTER `name`;

UPDATE `barras` SET `color` = '#475569' WHERE `color` = '' OR `color` IS NULL;

-- Altura del equipo en U (1 = una unidad). u_position = U superior ocupada (numeración EIA, mayor = más arriba).
ALTER TABLE `rack_items`
  ADD COLUMN `u_height` SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER `u_position`;

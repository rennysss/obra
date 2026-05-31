-- =============================================================================
-- Obra: barras como catálogo independiente (sin ambiente_id)
-- Ejecutar si ya aplicaste 2026-05-03-config-catalogs.sql con FK a ambientes.
-- =============================================================================

ALTER TABLE `barras` DROP FOREIGN KEY `fk_barras_ambiente`;
ALTER TABLE `barras` DROP COLUMN `ambiente_id`;

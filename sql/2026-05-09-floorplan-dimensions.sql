-- Dimensiones del plano en metros (panel Gestionar plano)
ALTER TABLE `projects`
  ADD COLUMN `floorplan_height_m` DECIMAL(12,4) DEFAULT NULL AFTER `scale_meters_per_pixel`,
  ADD COLUMN `floorplan_width_m` DECIMAL(12,4) DEFAULT NULL AFTER `floorplan_height_m`;

-- Avance de cableado por proyecto (tablet / obra): POS, Wi‑Fi, CCTV marcados al completar tramo.
ALTER TABLE `projects`
  ADD COLUMN `cableado_done_pos` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `floorplan_width_m`,
  ADD COLUMN `cableado_done_wifi` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `cableado_done_pos`,
  ADD COLUMN `cableado_done_cctv` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `cableado_done_wifi`;

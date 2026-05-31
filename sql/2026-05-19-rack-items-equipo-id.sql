-- Vincular ítems del rack al catálogo de equipos de red (instalación, no CCTV).
ALTER TABLE `rack_items`
  ADD COLUMN `equipo_id` INT UNSIGNED NULL DEFAULT NULL AFTER `project_id`,
  ADD KEY `rack_items_equipo_id_foreign` (`equipo_id`),
  ADD CONSTRAINT `rack_items_equipo_id_foreign` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

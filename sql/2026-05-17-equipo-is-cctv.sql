-- Catálogo Equipos CCTV (cámaras / vídeo). Ver migración 2026-05-17-100000_AddEquipoIsCctv.php
ALTER TABLE `equipos`
    ADD COLUMN `is_cctv` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `is_instalacion`;

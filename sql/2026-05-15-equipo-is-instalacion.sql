-- Equipos solo de catálogo «Equipos de Instalación» (no aparecen en el plano).
-- Equivalente: 2026-05-15-100000_AddEquipoIsInstalacion.php

ALTER TABLE `equipos`
    ADD COLUMN `is_instalacion` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `is_repetidor`;

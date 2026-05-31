-- Marca equipos que van al catálogo Wi‑Fi (repetidores) en el plano. Equivalente: 2026-05-12-100000_AddEquipoIsRepetidor.php

ALTER TABLE `equipos`
  ADD COLUMN `is_repetidor` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `active`;

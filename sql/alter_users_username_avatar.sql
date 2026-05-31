-- =============================================================================
-- Solo tabla `users`: columnas que exige la app (perfil / login).
-- Ejecuta si ves error tipo "Unknown column 'username'" o "avatar".
-- Si la columna ya existe, MySQL devuelve 1060 — omite esa línea.
-- Después del UPDATE, si falla el UNIQUE por duplicados, renombra a mano.
-- =============================================================================

ALTER TABLE `users` ADD COLUMN `username` VARCHAR(64) NULL AFTER `id`;
ALTER TABLE `users` ADD COLUMN `avatar` VARCHAR(255) NULL AFTER `name`;

-- Valores únicos a partir del correo (parte local). Ajusta filas conflictivas si aplica.
UPDATE `users`
SET `username` = SUBSTRING_INDEX(`email`, '@', 1)
WHERE (`username` IS NULL OR `username` = '')
  AND SUBSTRING_INDEX(`email`, '@', 1) <> '';

UPDATE `users`
SET `username` = CONCAT('user', `id`)
WHERE `username` IS NULL OR `username` = '';

ALTER TABLE `users` MODIFY `username` VARCHAR(64) NOT NULL;

ALTER TABLE `users` ADD UNIQUE KEY `users_username_unique` (`username`);

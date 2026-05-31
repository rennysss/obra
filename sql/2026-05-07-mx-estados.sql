-- Catálogo de entidades federativas (México) para select en alta de proyectos.
-- Ejecutar en bases ya existentes; en instalación nueva usar también schema_obra_completo.sql.

CREATE TABLE IF NOT EXISTS `mx_estados` (
  `id` SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mx_estados_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `mx_estados` (`name`, `sort_order`) VALUES
('Aguascalientes', 1),
('Baja California', 2),
('Baja California Sur', 3),
('Campeche', 4),
('Chiapas', 5),
('Chihuahua', 6),
('Ciudad de México', 7),
('Coahuila de Zaragoza', 8),
('Colima', 9),
('Durango', 10),
('Guanajuato', 11),
('Guerrero', 12),
('Hidalgo', 13),
('Jalisco', 14),
('México', 15),
('Michoacán de Ocampo', 16),
('Morelos', 17),
('Nayarit', 18),
('Nuevo León', 19),
('Oaxaca', 20),
('Puebla', 21),
('Querétaro', 22),
('Quintana Roo', 23),
('San Luis Potosí', 24),
('Sinaloa', 25),
('Sonora', 26),
('Tabasco', 27),
('Tamaulipas', 28),
('Tlaxcala', 29),
('Veracruz de Ignacio de la Llave', 30),
('Yucatán', 31),
('Zacatecas', 32);

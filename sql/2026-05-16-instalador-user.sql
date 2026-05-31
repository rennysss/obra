-- Usuario instalador (ejecutar en phpMyAdmin o cliente MySQL de MAMP).
-- Correo: instalador@obra.local
-- Contraseña: Instalador2026!

INSERT INTO `users` (`username`, `email`, `password`, `name`, `role`, `active`, `created_at`, `updated_at`)
SELECT
    'instalador',
    'instalador@obra.local',
    '$2y$12$1yNNGl.7Lac3hS2UtR/9auNmn6UkyjwfUcQuVP7NmS39cDqaYuoci',
    'Instalador',
    'instalador',
    1,
    NOW(),
    NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `users` WHERE `email` = 'instalador@obra.local'
);

-- Asignar el instalador a todos los proyectos existentes (opcional).
INSERT INTO `project_users` (`project_id`, `user_id`)
SELECT p.id, u.id
FROM `projects` p
CROSS JOIN `users` u
WHERE u.email = 'instalador@obra.local'
  AND NOT EXISTS (
      SELECT 1 FROM `project_users` pu
      WHERE pu.project_id = p.id AND pu.user_id = u.id
  );

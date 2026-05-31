-- =============================================================================
-- Usuarios de ejemplo (tabla `users` ya creada con username + avatar).
-- Contraseñas: admin → admin123 | colaborador → colab123
-- No ejecutes dos veces el mismo bloque si el correo ya existe (índice único en email).
-- =============================================================================

INSERT INTO `users` (`username`, `email`, `password`, `name`, `avatar`, `role`, `active`, `created_at`, `updated_at`)
VALUES (
  'admin',
  'admin@obra.local',
  '$2y$12$f8zyKJVHz8oJlmqKKhVVv.AtbTX4Jz.WFtiyGSKVaVMCezcEa9lmu',
  'Administrador',
  NULL,
  'admin',
  1,
  NOW(),
  NOW()
);

INSERT INTO `users` (`username`, `email`, `password`, `name`, `avatar`, `role`, `active`, `created_at`, `updated_at`)
VALUES (
  'colaborador',
  'colaborador@obra.local',
  '$2y$12$PCLMKbIyV6BAcwpTs46XD.MDA9K.VhbRg1WxoqymoOPXD/cBIs08G',
  'Colaborador demo',
  NULL,
  'colaborador',
  1,
  NOW(),
  NOW()
);

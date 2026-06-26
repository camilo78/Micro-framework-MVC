-- =============================================================================
-- Datos de ejemplo — 5 usuarios para probar el listado.
-- =============================================================================
-- Las contraseñas están hasheadas con password_hash($pw, PASSWORD_DEFAULT).
-- Todas corresponden al texto plano: Secreta123
-- (sirve para cuando exista el login; nunca se guarda texto plano).
--
-- Uso:
--   mysql -u root -p atlantida < schema.sql   # crea la tabla (una vez)
--   mysql -u root -p atlantida < seed.sql     # carga los 5 usuarios
-- =============================================================================

SET NAMES utf8mb4;

INSERT INTO `usuarios` (`nombre`, `email`, `password`, `activo`) VALUES
    ('Ana Gómez', 'ana.gomez@atlantida.test', '$2y$12$cwaK4HTC6g/LXbO9EJzmzOg6tWfb2zc6YZ9RTzEvPH4ufwbGfNQmy', 1),
    ('Bruno Díaz', 'bruno.diaz@atlantida.test', '$2y$12$v3cZuhYXx8GZN0Wvr/yCVOM0jxdpxZF4UTvyzKpXqtMz5aEb93KqO', 1),
    ('Carla Núñez', 'carla.nunez@atlantida.test', '$2y$12$dEvyuSHUAkvUP4cL3vglMe7ZpjmXFtt2LDi2LCamZGdAwAuEOQ5Oi', 1),
    ('Diego Ferreyra', 'diego.ferreyra@atlantida.test', '$2y$12$aGERhLhgbcTbOFnGVhwzaekQgv9jq0K4X0sMtVjcMeA9ts6DXPrSi', 0),
    ('Elena Ruiz', 'elena.ruiz@atlantida.test', '$2y$12$WNeC.zBsKuawvyYmMpSnAeTKzLRDeQj1uWJ9icdV0UFuij4A/NWJW', 1);

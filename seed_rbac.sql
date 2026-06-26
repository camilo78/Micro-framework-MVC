-- =============================================================================
-- Seed RBAC — permisos y roles iniciales.
-- =============================================================================
-- Los permisos se siembran a medida que existen módulos (no hay CRUD de permisos).
-- Roles iniciales:
--   · Superadmin    (es_superadmin = 1) — salta toda verificación, sin filas en permiso_rol.
--   · Administrador (es_superadmin = 0) — con todos los permisos asignados explícitamente.
--
-- Uso:
--   mysql -u root -p atlantida < schema.sql
--   mysql -u root -p atlantida < seed_rbac.sql
-- =============================================================================

SET NAMES utf8mb4;

-- Permisos de los módulos que existen hoy (recurso.accion).
INSERT IGNORE INTO `permisos` (`clave`, `descripcion`) VALUES
    ('dashboard.ver',      'Ver el dashboard de inicio'),
    ('usuarios.ver',       'Ver el listado y las fichas de usuarios'),
    ('usuarios.crear',     'Crear usuarios'),
    ('usuarios.editar',    'Editar usuarios y resetear contraseñas'),
    ('usuarios.eliminar',  'Eliminar usuarios'),
    ('usuarios.gestionar', 'Asignar y quitar roles a usuarios'),
    ('roles.ver',          'Ver el listado de roles'),
    ('roles.gestionar',    'Crear, editar y eliminar roles y sus permisos');

-- Roles iniciales.
INSERT IGNORE INTO `roles` (`nombre`, `descripcion`, `es_superadmin`) VALUES
    ('Superadmin',    'Acceso total al sistema; salta toda verificación de permisos.', 1),
    ('Administrador', 'Gestión completa de usuarios y roles.', 0);

-- Administrador: todos los permisos usuarios.*, roles.* y dashboard.ver,
-- asignados explícitamente (muestra el patrón sin depender del bypass de superadmin).
INSERT IGNORE INTO `permiso_rol` (`rol_id`, `permiso_id`)
SELECT r.`id`, p.`id`
FROM `roles` r
CROSS JOIN `permisos` p
WHERE r.`nombre` = 'Administrador'
  AND p.`clave` IN (
      'dashboard.ver',
      'usuarios.ver', 'usuarios.crear', 'usuarios.editar', 'usuarios.eliminar', 'usuarios.gestionar',
      'roles.ver', 'roles.gestionar'
  );

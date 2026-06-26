-- =============================================================================
-- Hospital General Atlántida — esquema base (v1)
-- MariaDB / MySQL · utf8mb4
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- -----------------------------------------------------------------------------
-- usuarios — entidad fundacional del sistema de autenticación
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuarios` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre`        VARCHAR(255)    NOT NULL,
    `email`         VARCHAR(255)    NOT NULL,
    `password`      VARCHAR(255)    NOT NULL COMMENT 'Hash de password_hash(); nunca texto plano',
    `activo`        TINYINT(1)      NOT NULL DEFAULT 1,
    `ultimo_acceso` TIMESTAMP       NULL DEFAULT NULL COMMENT 'Lo llenará la auth futura en cada login',
    `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_usuarios_email` (`email`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- =============================================================================
-- RBAC — roles y permisos (muchos-a-muchos en ambos lados).
-- El admin se modela como un rol con es_superadmin = 1 (no hay columna es_admin).
-- Naming de permisos: recurso.accion (ej.: 'usuarios.crear').
-- =============================================================================

CREATE TABLE IF NOT EXISTS `roles` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre`        VARCHAR(80)     NOT NULL,
    `descripcion`   VARCHAR(255)    NULL,
    `es_superadmin` TINYINT(1)      NOT NULL DEFAULT 0,
    `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_nombre` (`nombre`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permisos` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `clave`       VARCHAR(100)    NOT NULL COMMENT 'recurso.accion, ej: usuarios.crear',
    `descripcion` VARCHAR(255)    NULL,
    `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_permisos_clave` (`clave`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rol_usuario` (
    `usuario_id` BIGINT UNSIGNED NOT NULL,
    `rol_id`     BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`usuario_id`, `rol_id`),
    CONSTRAINT `fk_ru_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ru_rol`     FOREIGN KEY (`rol_id`)     REFERENCES `roles` (`id`)    ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permiso_rol` (
    `rol_id`     BIGINT UNSIGNED NOT NULL,
    `permiso_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`rol_id`, `permiso_id`),
    CONSTRAINT `fk_pr_rol`     FOREIGN KEY (`rol_id`)     REFERENCES `roles` (`id`)    ON DELETE CASCADE,
    CONSTRAINT `fk_pr_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- intentos_login — throttle de login por (email, ip)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `intentos_login` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email`           VARCHAR(255)    NOT NULL,
    `ip`              VARCHAR(45)     NOT NULL,
    `intentos`        INT UNSIGNED    NOT NULL DEFAULT 0,
    `bloqueado_hasta` TIMESTAMP       NULL DEFAULT NULL,
    `updated_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_email_ip` (`email`, `ip`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

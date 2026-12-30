-- =====================================================================
--  Pet Friend - esquema de la base de datos (MySQL 8 / MariaDB 10.x)
--
--  Reconstruido a partir de las consultas de app/models/*.php.
--  Se puede ejecutar varias veces sin dañar datos (CREATE IF NOT EXISTS
--  e INSERT IGNORE).
--
--  Uso:
--    mysql --default-character-set=utf8mb4 -h HOST -u USUARIO -p pet_friend < db/schema.sql
--
--  Importante: los nombres de TABLA van en minúscula porque en Linux
--  (Amazon RDS / EC2) MySQL distingue mayúsculas en nombres de tabla.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Usuarios (registro, inicio de sesión, perfil)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    ID_USUARIO      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    NOMBRES         VARCHAR(100) NOT NULL,
    APELLIDOS       VARCHAR(100) NOT NULL,
    CORREO          VARCHAR(150) NOT NULL,
    IDENTIFICACION  VARCHAR(30)  NOT NULL,
    EDAD            INT          NOT NULL,
    CIUDAD          VARCHAR(100) NOT NULL,
    CELULAR         VARCHAR(20)  NOT NULL,
    `CONTRASEÑA`    VARCHAR(255) NOT NULL,
    ROL             VARCHAR(20)  NOT NULL DEFAULT 'usuario',
    FOTO            VARCHAR(255) NULL,
    biografia       TEXT         NULL,
    FECHA_REGISTRO  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ID_USUARIO),
    UNIQUE KEY uq_usuarios_correo (CORREO)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Catálogo de mascotas (se elige una al crear la publicación)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mascotas (
    ID_MASCOTAS    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ESPECIE        VARCHAR(50)  NOT NULL,
    ID_USUARIO_FK  INT UNSIGNED NULL,
    PRIMARY KEY (ID_MASCOTAS),
    CONSTRAINT fk_mascotas_usuario FOREIGN KEY (ID_USUARIO_FK)
        REFERENCES usuarios (ID_USUARIO) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Estados de una solicitud de adopción
-- (los números coinciden con $estadoMap de AdminController)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS estado (
    ID      INT UNSIGNED NOT NULL,
    ESTADO  VARCHAR(30)  NOT NULL,
    PRIMARY KEY (ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Publicaciones de adopción
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS publicaciones (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED NOT NULL,
    titulo      VARCHAR(200) NOT NULL,
    contenido   TEXT         NOT NULL,
    imagen      VARCHAR(255) NULL,
    mascota_id  INT UNSIGNED NULL,
    estado      VARCHAR(30)  NOT NULL DEFAULT 'EN CURSO',
    fecha       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_publicaciones_usuario_estado (usuario_id, estado),
    CONSTRAINT fk_publicaciones_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (ID_USUARIO) ON DELETE CASCADE,
    CONSTRAINT fk_publicaciones_mascota FOREIGN KEY (mascota_id)
        REFERENCES mascotas (ID_MASCOTAS) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Comentarios y reacciones ("me gusta") de las publicaciones
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS comentarios (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id      INT UNSIGNED NOT NULL,
    publicacion_id  INT UNSIGNED NOT NULL,
    contenido       TEXT         NOT NULL,
    fecha           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_comentarios_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (ID_USUARIO) ON DELETE CASCADE,
    CONSTRAINT fk_comentarios_publicacion FOREIGN KEY (publicacion_id)
        REFERENCES publicaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reacciones (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id      INT UNSIGNED NOT NULL,
    publicacion_id  INT UNSIGNED NOT NULL,
    fecha           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reacciones_usuario_publicacion (usuario_id, publicacion_id),
    CONSTRAINT fk_reacciones_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (ID_USUARIO) ON DELETE CASCADE,
    CONSTRAINT fk_reacciones_publicacion FOREIGN KEY (publicacion_id)
        REFERENCES publicaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Mensajes entre usuarios
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mensajes (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    emisor_id    INT UNSIGNED NOT NULL,
    receptor_id  INT UNSIGNED NOT NULL,
    mensaje      TEXT         NOT NULL,
    fecha_envio  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_mensajes_emisor FOREIGN KEY (emisor_id)
        REFERENCES usuarios (ID_USUARIO) ON DELETE CASCADE,
    CONSTRAINT fk_mensajes_receptor FOREIGN KEY (receptor_id)
        REFERENCES usuarios (ID_USUARIO) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Solicitudes de adopción (se crea una al publicar)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS adopciones (
    `ID-SOLICITUD`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ID_USUARIO_FK   INT UNSIGNED NOT NULL,
    ID_MASCOTA_FK   INT UNSIGNED NOT NULL,
    CIUDAD          VARCHAR(100) NOT NULL DEFAULT '',
    FECHA           DATE         NOT NULL,
    ID_ESTADO_FK    INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`ID-SOLICITUD`),
    CONSTRAINT fk_adopciones_usuario FOREIGN KEY (ID_USUARIO_FK)
        REFERENCES usuarios (ID_USUARIO) ON DELETE CASCADE,
    CONSTRAINT fk_adopciones_mascota FOREIGN KEY (ID_MASCOTA_FK)
        REFERENCES mascotas (ID_MASCOTAS) ON DELETE CASCADE,
    CONSTRAINT fk_adopciones_estado FOREIGN KEY (ID_ESTADO_FK)
        REFERENCES estado (ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Datos iniciales (catálogos)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO estado (ID, ESTADO) VALUES
    (1, 'EN CURSO'),
    (2, 'APROBADA'),
    (3, 'RECHAZADA');

INSERT IGNORE INTO mascotas (ID_MASCOTAS, ESPECIE) VALUES
    (1, 'Perro'),
    (2, 'Gato'),
    (3, 'Ave'),
    (4, 'Conejo'),
    (5, 'Hámster'),
    (6, 'Otro');

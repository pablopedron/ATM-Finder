CREATE TABLE importaciones (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('pendiente', 'correcta', 'error') NOT NULL DEFAULT 'pendiente',
    nombre_fichero VARCHAR(255) NULL,
    procesados INT UNSIGNED NOT NULL DEFAULT 0,
    guardados INT UNSIGNED NOT NULL DEFAULT 0,
    omitidos INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cajeros (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo_osm ENUM('node', 'way', 'relation') NOT NULL,
    id_osm BIGINT UNSIGNED NOT NULL,
    operador VARCHAR(255) NULL,
    direccion VARCHAR(500) NULL,
    latitud DECIMAL(9,7) NOT NULL,
    longitud DECIMAL(10,7) NOT NULL,
    accesibilidad VARCHAR(100) NULL,
    comision VARCHAR(100) NULL,
    horario VARCHAR(500) NULL,
    id_importacion BIGINT UNSIGNED NOT NULL,
    CONSTRAINT uq_cajero_osm UNIQUE (tipo_osm, id_osm),
    CONSTRAINT chk_id_osm CHECK (id_osm > 0),
    CONSTRAINT chk_latitud CHECK (latitud BETWEEN -90 AND 90),
    CONSTRAINT chk_longitud CHECK (longitud BETWEEN -180 AND 180),
    CONSTRAINT fk_cajero_importacion FOREIGN KEY (id_importacion) REFERENCES importaciones(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

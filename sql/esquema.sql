-- esquema del caso 07. borra y vuelve a crear la base, asi puedo restaurar el estado inicial
DROP DATABASE IF EXISTS caso07;
CREATE DATABASE caso07 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE caso07;

CREATE TABLE sucursales (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE cuentas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(40) NOT NULL UNIQUE,
    nombre VARCHAR(80) NOT NULL,
    clave_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- el rol no es global, vale solo dentro de una sucursal
CREATE TABLE cuenta_ambitos (
    cuenta_id INT UNSIGNED NOT NULL,
    sucursal_id INT UNSIGNED NOT NULL,
    rol ENUM('recepcion','tecnico','auditoria') NOT NULL,
    PRIMARY KEY (cuenta_id, sucursal_id, rol),
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id),
    FOREIGN KEY (sucursal_id) REFERENCES sucursales(id)
) ENGINE=InnoDB;

CREATE TABLE equipos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    serie VARCHAR(60) NOT NULL UNIQUE,
    modelo VARCHAR(80) NOT NULL,
    cliente VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE ordenes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    equipo_id INT UNSIGNED NOT NULL,
    sucursal_id INT UNSIGNED NOT NULL,
    tecnico_id INT UNSIGNED NOT NULL,
    diagnostico VARCHAR(255) NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    estado ENUM('Cotizada','Autorizada','Lista para entrega','Entregada') NOT NULL DEFAULT 'Cotizada',
    retiro_hash VARCHAR(255) NOT NULL,
    INDEX idx_resumen (sucursal_id, tecnico_id, estado),
    FOREIGN KEY (equipo_id) REFERENCES equipos(id),
    FOREIGN KEY (sucursal_id) REFERENCES sucursales(id),
    FOREIGN KEY (tecnico_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

CREATE TABLE piezas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE,
    precio_cent INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE inventario (
    sucursal_id INT UNSIGNED NOT NULL,
    pieza_id INT UNSIGNED NOT NULL,
    stock INT UNSIGNED NOT NULL,
    PRIMARY KEY (sucursal_id, pieza_id),
    FOREIGN KEY (sucursal_id) REFERENCES sucursales(id),
    FOREIGN KEY (pieza_id) REFERENCES piezas(id)
) ENGINE=InnoDB;

CREATE TABLE presupuestos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    orden_id INT UNSIGNED NOT NULL,
    version INT UNSIGNED NOT NULL,
    mano_obra_cent INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_orden_version (orden_id, version),
    FOREIGN KEY (orden_id) REFERENCES ordenes(id)
) ENGINE=InnoDB;

CREATE TABLE lineas_presupuesto (
    presupuesto_id INT UNSIGNED NOT NULL,
    pieza_id INT UNSIGNED NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    precio_cent INT UNSIGNED NOT NULL,
    PRIMARY KEY (presupuesto_id, pieza_id),
    CHECK (cantidad > 0),
    FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id),
    FOREIGN KEY (pieza_id) REFERENCES piezas(id)
) ENGINE=InnoDB;

-- unique: una version se aprueba una sola vez
CREATE TABLE aprobaciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    presupuesto_id INT UNSIGNED NOT NULL UNIQUE,
    referencia VARCHAR(120) NOT NULL,
    fecha DATETIME NOT NULL,
    importe_cent INT UNSIGNED NOT NULL,
    cuenta_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id),
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

-- unique en orden_id: una orden no puede tener dos partes aunque se reenvie el post
CREATE TABLE partes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    orden_id INT UNSIGNED NOT NULL UNIQUE,
    presupuesto_id INT UNSIGNED NOT NULL UNIQUE,
    tecnico_id INT UNSIGNED NOT NULL,
    mano_obra_cent INT UNSIGNED NOT NULL,
    total_cent INT UNSIGNED NOT NULL,
    finalizado_en DATETIME NOT NULL,
    FOREIGN KEY (orden_id) REFERENCES ordenes(id),
    FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id),
    FOREIGN KEY (tecnico_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

-- copia del precio pactado, asi no cambia si despues cambia el catalogo
CREATE TABLE lineas_parte (
    parte_id INT UNSIGNED NOT NULL,
    pieza_id INT UNSIGNED NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    precio_cent INT UNSIGNED NOT NULL,
    PRIMARY KEY (parte_id, pieza_id),
    CHECK (cantidad > 0),
    FOREIGN KEY (parte_id) REFERENCES partes(id),
    FOREIGN KEY (pieza_id) REFERENCES piezas(id)
) ENGINE=InnoDB;

CREATE TABLE entregas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    orden_id INT UNSIGNED NOT NULL UNIQUE,
    cuenta_id INT UNSIGNED NOT NULL,
    constancia VARCHAR(40) NOT NULL UNIQUE,
    entregado_en DATETIME NOT NULL,
    FOREIGN KEY (orden_id) REFERENCES ordenes(id),
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

CREATE TABLE movimientos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    orden_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    accion VARCHAR(40) NOT NULL,
    detalle VARCHAR(255) NOT NULL,
    registrado_en DATETIME NOT NULL,
    INDEX idx_orden (orden_id),
    FOREIGN KEY (orden_id) REFERENCES ordenes(id),
    FOREIGN KEY (actor_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

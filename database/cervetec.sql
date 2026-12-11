CREATE DATABASE IF NOT EXISTS cervetec
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cervetec;

-- 1. Usuarios del sistema
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    usuario VARCHAR(60) NOT NULL UNIQUE,
    contrasena_hash VARCHAR(255) NOT NULL,
    rol ENUM('administrador','empleado') NOT NULL DEFAULT 'empleado',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Proveedores y surtidores
CREATE TABLE IF NOT EXISTS proveedores (
    id_proveedor INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) NULL,
    direccion VARCHAR(255) NULL,
    contacto VARCHAR(120) NULL,
    dia_visita VARCHAR(20) NULL,
    dia_entrega VARCHAR(20) NULL,
    monto_estimado DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estado VARCHAR(40) NOT NULL DEFAULT 'Pendiente',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Catálogo de marcas
CREATE TABLE IF NOT EXISTS marcas (
    id_marca INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_marca VARCHAR(120) NOT NULL UNIQUE,
    costo_unitario DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    margen_aplicado DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- 4. Inventario de envases retornables
CREATE TABLE IF NOT EXISTS inventario_envases (
    id_envase BIGINT UNSIGNED PRIMARY KEY,
    tipo_casco VARCHAR(150) NOT NULL,
    cantidad_tienda INT UNSIGNED NOT NULL DEFAULT 0,
    cantidad_deuda INT UNSIGNED NOT NULL DEFAULT 0,
    cantidad_llenos INT UNSIGNED NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
      ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. Recepciones de proveedores
CREATE TABLE IF NOT EXISTS recepciones (
    id_folio BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_proveedor INT UNSIGNED NOT NULL,
    monto_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    validado TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_recepciones_proveedor
      FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. Ventas importadas desde POS
CREATE TABLE IF NOT EXISTS ventas_importadas (
    id_venta BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fecha_corte DATE NOT NULL,
    id_marca INT UNSIGNED NOT NULL,
    total_vendido DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    margen_aplicado DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT fk_ventas_marca
      FOREIGN KEY (id_marca) REFERENCES marcas(id_marca)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_ventas_fecha (fecha_corte)
) ENGINE=InnoDB;

-- Tablas operativas que necesita la interfaz HTML/JavaScript actual
CREATE TABLE IF NOT EXISTS resurtido_semanal (
    id_resurtido BIGINT UNSIGNED PRIMARY KEY,
    marca VARCHAR(120) NOT NULL,
    venta DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    ganancia DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    monto_surtir DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    notas TEXT NULL,
    surtido TINYINT(1) NOT NULL DEFAULT 0,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS surtidores_agenda (
    id_surtidor BIGINT UNSIGNED PRIMARY KEY,
    empresa VARCHAR(150) NOT NULL,
    contacto VARCHAR(120) NULL,
    dia_visita VARCHAR(20) NOT NULL,
    dia_entrega VARCHAR(20) NOT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estado VARCHAR(40) NOT NULL DEFAULT 'Pendiente',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Usuario de ejemplo NO se crea: registra usuarios con password_hash() desde PHP.

SET SESSION tidb_enable_check_constraint = ON;

CREATE TABLE IF NOT EXISTS rol (
    id_rol INT UNSIGNED AUTO_INCREMENT,
    nombre_rol VARCHAR(50) NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    CONSTRAINT pk_rol PRIMARY KEY (id_rol),
    CONSTRAINT uk_rol_nombre UNIQUE (nombre_rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS usuario (
    id_usuario INT UNSIGNED AUTO_INCREMENT,
    id_rol INT UNSIGNED NOT NULL,
    nombre_completo VARCHAR(120) NOT NULL,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT pk_usuario PRIMARY KEY (id_usuario),
    CONSTRAINT uk_usuario_username UNIQUE (username),
    CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) 
        REFERENCES rol (id_rol) 
        ON UPDATE CASCADE 
        ON DELETE RESTRICT,
    INDEX idx_usuario_rol (id_rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS producto (
    id_producto INT UNSIGNED AUTO_INCREMENT,
    codigo_unico VARCHAR(30) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    costo_antes_iva DECIMAL(10,2) NOT NULL,
    porcentaje_iva DECIMAL(5,2) NOT NULL,
    costo_despues_iva DECIMAL(10,2) NOT NULL,
    tiempo_preparacion INT UNSIGNED NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT pk_producto PRIMARY KEY (id_producto),
    CONSTRAINT uk_producto_codigo UNIQUE (codigo_unico),
    CONSTRAINT chk_producto_costo_antes_iva CHECK (costo_antes_iva > 0),
    CONSTRAINT chk_producto_porcentaje_iva CHECK (porcentaje_iva >= 0),
    CONSTRAINT chk_producto_costo_despues_iva CHECK (costo_despues_iva >= costo_antes_iva),
    CONSTRAINT chk_producto_tiempo_preparacion CHECK (tiempo_preparacion > 0),
    INDEX idx_producto_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS menu (
    id_menu INT UNSIGNED AUTO_INCREMENT,
    descripcion VARCHAR(150) NOT NULL,
    dia_semana ENUM('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo') NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT pk_menu PRIMARY KEY (id_menu),
    INDEX idx_menu_dia_activo (dia_semana, activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS menu_producto (
    id_menu INT UNSIGNED NOT NULL,
    id_producto INT UNSIGNED NOT NULL,
    CONSTRAINT pk_menu_producto PRIMARY KEY (id_menu, id_producto),
    CONSTRAINT fk_menu_producto_menu FOREIGN KEY (id_menu) 
        REFERENCES menu (id_menu) 
        ON UPDATE CASCADE 
        ON DELETE CASCADE,
    CONSTRAINT fk_menu_producto_producto FOREIGN KEY (id_producto) 
        REFERENCES producto (id_producto) 
        ON UPDATE CASCADE 
        ON DELETE RESTRICT,
    INDEX idx_menu_producto_producto (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS cliente (
    id_cliente INT UNSIGNED AUTO_INCREMENT,
    nombre VARCHAR(120) NOT NULL,
    tipo_identificacion ENUM('CC','CE','NIT','TI','PP') NOT NULL,
    numero_identificacion VARCHAR(30) NOT NULL,
    telefono_celular VARCHAR(20) NOT NULL,
    CONSTRAINT pk_cliente PRIMARY KEY (id_cliente),
    CONSTRAINT uk_cliente_documento UNIQUE (tipo_identificacion, numero_identificacion),
    INDEX idx_cliente_numero_identificacion (numero_identificacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS factura (
    id_factura INT UNSIGNED AUTO_INCREMENT,
    uuid_factura CHAR(36) NOT NULL ,
    id_cliente INT UNSIGNED NOT NULL,
    id_usuario INT UNSIGNED NOT NULL,
    fecha_emision DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal DECIMAL(12,2) NOT NULL,
    porcentaje_impoconsumo DECIMAL(5,2) NOT NULL DEFAULT 8.00,
    valor_impoconsumo DECIMAL(12,2) NOT NULL,
    total_pagar DECIMAL(12,2) NOT NULL,
    CONSTRAINT pk_factura PRIMARY KEY (id_factura),
    CONSTRAINT uk_factura_uuid UNIQUE (uuid_factura),
    CONSTRAINT chk_factura_subtotal CHECK (subtotal > 0),
    CONSTRAINT chk_factura_porcentaje_impoconsumo CHECK (porcentaje_impoconsumo = 8.00),
    CONSTRAINT chk_factura_valor_impoconsumo CHECK (valor_impoconsumo >= 0),
    CONSTRAINT chk_factura_total_pagar CHECK (total_pagar >= subtotal),
    CONSTRAINT fk_factura_cliente FOREIGN KEY (id_cliente) 
        REFERENCES cliente (id_cliente) 
        ON UPDATE CASCADE 
        ON DELETE RESTRICT,
    CONSTRAINT fk_factura_usuario FOREIGN KEY (id_usuario) 
        REFERENCES usuario (id_usuario) 
        ON UPDATE CASCADE 
        ON DELETE RESTRICT,
    INDEX idx_factura_cliente (id_cliente),
    INDEX idx_factura_usuario (id_usuario),
    INDEX idx_factura_fecha_emision (fecha_emision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS detalle_factura (
    id_detalle INT UNSIGNED AUTO_INCREMENT,
    id_factura INT UNSIGNED NOT NULL,
    id_producto INT UNSIGNED NOT NULL,
    valor_unitario DECIMAL(10,2) NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    valor_total DECIMAL(12,2) NOT NULL,
    CONSTRAINT pk_detalle_factura PRIMARY KEY (id_detalle),
    CONSTRAINT chk_detalle_valor_unitario CHECK (valor_unitario > 0),
    CONSTRAINT chk_detalle_cantidad CHECK (cantidad >= 1),
    CONSTRAINT chk_detalle_valor_total CHECK (valor_total > 0),
    CONSTRAINT fk_detalle_factura FOREIGN KEY (id_factura) 
        REFERENCES factura (id_factura) 
        ON UPDATE CASCADE 
        ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto) 
        REFERENCES producto (id_producto) 
        ON UPDATE CASCADE 
        ON DELETE RESTRICT,
    INDEX idx_detalle_factura_factura (id_factura),
    INDEX idx_detalle_factura_producto (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO rol (id_rol, nombre_rol, descripcion) VALUES
(1, 'Administrador de Menús y Productos', 'Personal encargado de gestionar el catálogo de productos (costos, IVA, tiempos) y configurar los menús diarios en la interfaz web.'),
(2, 'Operario de Facturación', 'Usuario final que operará la interfaz de facturación (desde computador de escritorio o dispositivos móviles) para registrar clientes y cobrar.')
ON DUPLICATE KEY UPDATE id_rol = id_rol;

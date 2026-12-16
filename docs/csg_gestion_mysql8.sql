-- =====================================================================
-- Plataforma Digital CSG · Base de datos "CSG Gestión"
-- Seminario de Proyecto II (ISW-411) · Semana 4
-- Equipo: Plataforma Digital CSG
-- Motor: MySQL 8 (InnoDB, utf8mb4). En el proyecto se versiona con
-- migraciones de Laravel; este script es el equivalente en SQL.
-- La base del portal WordPress es otra y no accede a estos datos.
-- =====================================================================

DROP DATABASE IF EXISTS csg_gestion;
CREATE DATABASE csg_gestion CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE csg_gestion;

-- ---------------------------------------------------------------------
-- Usuarios y roles
-- ---------------------------------------------------------------------
CREATE TABLE usuario (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(100) NOT NULL,
    email          VARCHAR(120) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,              -- bcrypt (Hash::make de Laravel)
    rol            ENUM('CAJERO','ALMACEN','TECNICO','VENDEDOR','GERENCIA') NOT NULL,
    activo         TINYINT(1) NOT NULL DEFAULT 1,
    creado_en      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Clientes, vehículos y plan de flota
-- ---------------------------------------------------------------------
CREATE TABLE cliente (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo           ENUM('PERSONA','EMPRESA') NOT NULL DEFAULT 'PERSONA',
    nombre         VARCHAR(120) NOT NULL,
    rnc_cedula     VARCHAR(15) NULL UNIQUE,              -- obligatorio solo para crédito fiscal
    telefono       VARCHAR(20) NOT NULL,
    email          VARCHAR(120) NULL,
    creado_en      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE plan_flota (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id       INT UNSIGNED NOT NULL UNIQUE,       -- un plan por cliente (1:1)
    descuento_pct    DECIMAL(5,2) NOT NULL DEFAULT 0 CHECK (descuento_pct BETWEEN 0 AND 30),
    limite_credito   DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (limite_credito >= 0),
    dias_credito     SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    fecha_inicio     DATE NOT NULL,
    activo           TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_plan_cliente FOREIGN KEY (cliente_id) REFERENCES cliente(id)
) ENGINE=InnoDB;

CREATE TABLE tipo_vehiculo (
    id      TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre  VARCHAR(30) NOT NULL UNIQUE                  -- Motor, Carro, Jeepeta, Camión
) ENGINE=InnoDB;

CREATE TABLE vehiculo (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id        INT UNSIGNED NOT NULL,
    tipo_vehiculo_id  TINYINT UNSIGNED NOT NULL,
    placa             VARCHAR(10) NOT NULL UNIQUE,
    marca             VARCHAR(40) NULL,
    modelo            VARCHAR(40) NULL,
    CONSTRAINT fk_veh_cliente FOREIGN KEY (cliente_id) REFERENCES cliente(id),
    CONSTRAINT fk_veh_tipo    FOREIGN KEY (tipo_vehiculo_id) REFERENCES tipo_vehiculo(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Inventario por medida
-- ---------------------------------------------------------------------
CREATE TABLE medida (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ancho   SMALLINT UNSIGNED NOT NULL CHECK (ancho > 0),   -- 205
    perfil  TINYINT UNSIGNED NULL CHECK (perfil > 0),        -- 55 (NULL en medidas de moto)
    rin     TINYINT UNSIGNED NOT NULL CHECK (rin > 0),       -- 16
    UNIQUE KEY uq_medida (ancho, perfil, rin)
) ENGINE=InnoDB;

-- Gomas nuevas y repuestos: se controlan por cantidad
CREATE TABLE producto (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo               ENUM('GOMA_NUEVA','REPUESTO') NOT NULL,
    descripcion        VARCHAR(120) NOT NULL,
    marca              VARCHAR(40) NULL,
    medida_id          INT UNSIGNED NULL,                  -- obligatoria si es goma
    costo              DECIMAL(10,2) NOT NULL CHECK (costo >= 0),
    precio             DECIMAL(10,2) NOT NULL CHECK (precio >= 0),
    existencia         INT NOT NULL DEFAULT 0 CHECK (existencia >= 0),
    existencia_minima  INT NOT NULL DEFAULT 0 CHECK (existencia_minima >= 0),
    publicado_portal   TINYINT(1) NOT NULL DEFAULT 1,      -- visible en «Encuentra tu Medida»
    activo             TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_prod_medida FOREIGN KEY (medida_id) REFERENCES medida(id),
    CONSTRAINT ck_prod_goma CHECK (tipo = 'REPUESTO' OR medida_id IS NOT NULL)
) ENGINE=InnoDB;

-- Gomas usadas: inventario serializado, una fila por goma física con su QR
CREATE TABLE goma_usada (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo_qr          CHAR(10) NOT NULL UNIQUE,           -- etiqueta pegada a la goma
    medida_id          INT UNSIGNED NOT NULL,
    marca              VARCHAR(40) NULL,
    vida_restante_pct  TINYINT UNSIGNED NOT NULL CHECK (vida_restante_pct BETWEEN 10 AND 100),
    precio             DECIMAL(10,2) NOT NULL CHECK (precio >= 0),
    ubicacion          VARCHAR(20) NULL,                   -- fila o estante del patio
    estado             ENUM('DISPONIBLE','RESERVADA','VENDIDA','DESCARTADA') NOT NULL DEFAULT 'DISPONIBLE',
    fecha_ingreso      DATE NOT NULL,
    CONSTRAINT fk_usada_medida FOREIGN KEY (medida_id) REFERENCES medida(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Servicios del taller
-- ---------------------------------------------------------------------
CREATE TABLE servicio (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre  VARCHAR(60) NOT NULL UNIQUE,                   -- Parcho, Balanceo, Montaje...
    activo  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE precio_servicio (
    servicio_id       INT UNSIGNED NOT NULL,
    tipo_vehiculo_id  TINYINT UNSIGNED NOT NULL,
    precio            DECIMAL(10,2) NOT NULL CHECK (precio >= 0),
    PRIMARY KEY (servicio_id, tipo_vehiculo_id),
    CONSTRAINT fk_ps_servicio FOREIGN KEY (servicio_id) REFERENCES servicio(id),
    CONSTRAINT fk_ps_tipo     FOREIGN KEY (tipo_vehiculo_id) REFERENCES tipo_vehiculo(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Cotizaciones y ventas
-- ---------------------------------------------------------------------
CREATE TABLE cotizacion (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id   INT UNSIGNED NULL,                        -- puede ser un cliente sin registrar
    vendedor_id  INT UNSIGNED NOT NULL,
    fecha        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    vence        DATE NOT NULL,
    estado       ENUM('ABIERTA','CONVERTIDA','VENCIDA') NOT NULL DEFAULT 'ABIERTA',
    CONSTRAINT fk_cot_cliente  FOREIGN KEY (cliente_id) REFERENCES cliente(id),
    CONSTRAINT fk_cot_vendedor FOREIGN KEY (vendedor_id) REFERENCES usuario(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_cotizacion (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cotizacion_id    INT UNSIGNED NOT NULL,
    producto_id      INT UNSIGNED NULL,
    goma_usada_id    INT UNSIGNED NULL,
    servicio_id      INT UNSIGNED NULL,
    cantidad         INT UNSIGNED NOT NULL CHECK (cantidad > 0),
    precio_unitario  DECIMAL(10,2) NOT NULL CHECK (precio_unitario >= 0),
    CONSTRAINT fk_dc_cot      FOREIGN KEY (cotizacion_id) REFERENCES cotizacion(id) ON DELETE CASCADE,
    CONSTRAINT fk_dc_producto FOREIGN KEY (producto_id) REFERENCES producto(id),
    CONSTRAINT fk_dc_usada    FOREIGN KEY (goma_usada_id) REFERENCES goma_usada(id),
    CONSTRAINT fk_dc_servicio FOREIGN KEY (servicio_id) REFERENCES servicio(id),
    -- cada línea es exactamente un producto, una goma usada o un servicio
    CONSTRAINT ck_dc_linea CHECK ((producto_id IS NOT NULL) + (goma_usada_id IS NOT NULL) + (servicio_id IS NOT NULL) = 1)
) ENGINE=InnoDB;

CREATE TABLE venta (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id     INT UNSIGNED NULL,                      -- NULL = consumidor final
    vehiculo_id    INT UNSIGNED NULL,
    cotizacion_id  INT UNSIGNED NULL UNIQUE,               -- una cotización se convierte una sola vez
    cajero_id      INT UNSIGNED NOT NULL,
    tecnico_id     INT UNSIGNED NULL,                      -- quien hace el montaje o servicio
    fecha          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    condicion      ENUM('CONTADO','CREDITO') NOT NULL DEFAULT 'CONTADO',
    estado         ENUM('ABIERTA','PAGADA','ANULADA') NOT NULL DEFAULT 'ABIERTA',
    CONSTRAINT fk_venta_cliente  FOREIGN KEY (cliente_id) REFERENCES cliente(id),
    CONSTRAINT fk_venta_vehiculo FOREIGN KEY (vehiculo_id) REFERENCES vehiculo(id),
    CONSTRAINT fk_venta_cot      FOREIGN KEY (cotizacion_id) REFERENCES cotizacion(id),
    CONSTRAINT fk_venta_cajero   FOREIGN KEY (cajero_id) REFERENCES usuario(id),
    CONSTRAINT fk_venta_tecnico  FOREIGN KEY (tecnico_id) REFERENCES usuario(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_venta (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    venta_id         INT UNSIGNED NOT NULL,
    producto_id      INT UNSIGNED NULL,
    goma_usada_id    INT UNSIGNED NULL UNIQUE,             -- una goma usada no se vende dos veces
    servicio_id      INT UNSIGNED NULL,
    cantidad         INT UNSIGNED NOT NULL CHECK (cantidad > 0),
    precio_unitario  DECIMAL(10,2) NOT NULL CHECK (precio_unitario >= 0),
    descuento        DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (descuento >= 0),
    CONSTRAINT fk_dv_venta    FOREIGN KEY (venta_id) REFERENCES venta(id) ON DELETE CASCADE,
    CONSTRAINT fk_dv_producto FOREIGN KEY (producto_id) REFERENCES producto(id),
    CONSTRAINT fk_dv_usada    FOREIGN KEY (goma_usada_id) REFERENCES goma_usada(id),
    CONSTRAINT fk_dv_servicio FOREIGN KEY (servicio_id) REFERENCES servicio(id),
    CONSTRAINT ck_dv_linea CHECK ((producto_id IS NOT NULL) + (goma_usada_id IS NOT NULL) + (servicio_id IS NOT NULL) = 1),
    CONSTRAINT ck_dv_usada_uno CHECK (goma_usada_id IS NULL OR cantidad = 1)
) ENGINE=InnoDB;

CREATE TABLE pago (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    venta_id  INT UNSIGNED NOT NULL,
    metodo    ENUM('EFECTIVO','TARJETA','TRANSFERENCIA') NOT NULL,
    monto     DECIMAL(12,2) NOT NULL CHECK (monto > 0),
    fecha     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pago_venta FOREIGN KEY (venta_id) REFERENCES venta(id)
) ENGINE=InnoDB;

-- Comprobante fiscal electrónico, enviado por cola con reintentos
CREATE TABLE comprobante_ecf (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    venta_id      INT UNSIGNED NOT NULL UNIQUE,            -- un e-CF por venta (1:1)
    tipo_ecf      ENUM('E31','E32') NOT NULL,              -- crédito fiscal / consumo
    encf          CHAR(13) NULL UNIQUE,                    -- número asignado, ej. E320000000001
    estado        ENUM('PENDIENTE','ENVIADO','ACEPTADO','RECHAZADO') NOT NULL DEFAULT 'PENDIENTE',
    intentos      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    track_id      VARCHAR(64) NULL,                        -- identificador del proveedor
    fecha_envio   DATETIME NULL,
    CONSTRAINT fk_ecf_venta FOREIGN KEY (venta_id) REFERENCES venta(id)
) ENGINE=InnoDB;

-- Crédito de clientes de flota
CREATE TABLE cuenta_por_cobrar (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    venta_id  INT UNSIGNED NOT NULL UNIQUE,
    cliente_id INT UNSIGNED NOT NULL,
    monto     DECIMAL(12,2) NOT NULL CHECK (monto > 0),
    vence     DATE NOT NULL,
    estado    ENUM('PENDIENTE','SALDADA') NOT NULL DEFAULT 'PENDIENTE',
    CONSTRAINT fk_cxc_venta   FOREIGN KEY (venta_id) REFERENCES venta(id),
    CONSTRAINT fk_cxc_cliente FOREIGN KEY (cliente_id) REFERENCES cliente(id)
) ENGINE=InnoDB;

-- Historial de entradas, salidas y ajustes de inventario
CREATE TABLE movimiento_inventario (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id    INT UNSIGNED NULL,
    goma_usada_id  INT UNSIGNED NULL,
    usuario_id     INT UNSIGNED NOT NULL,
    venta_id       INT UNSIGNED NULL,
    tipo           ENUM('ENTRADA','SALIDA','AJUSTE') NOT NULL,
    cantidad       INT NOT NULL CHECK (cantidad <> 0),     -- positiva entra, negativa sale
    fecha          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nota           VARCHAR(150) NULL,
    CONSTRAINT fk_mov_producto FOREIGN KEY (producto_id) REFERENCES producto(id),
    CONSTRAINT fk_mov_usada    FOREIGN KEY (goma_usada_id) REFERENCES goma_usada(id),
    CONSTRAINT fk_mov_usuario  FOREIGN KEY (usuario_id) REFERENCES usuario(id),
    CONSTRAINT fk_mov_venta    FOREIGN KEY (venta_id) REFERENCES venta(id),
    CONSTRAINT ck_mov_item CHECK ((producto_id IS NULL) <> (goma_usada_id IS NULL))
) ENGINE=InnoDB;

-- Total de cada venta: se calcula, no se guarda (3FN)
CREATE VIEW v_venta_total AS
SELECT v.id AS venta_id,
       SUM(d.cantidad * d.precio_unitario - d.descuento) AS total
FROM venta v
JOIN detalle_venta d ON d.venta_id = v.id
GROUP BY v.id;

-- Lo que consulta el portal en «Encuentra tu Medida» (solo existencias y precios)
CREATE VIEW v_disponible_por_medida AS
SELECT m.ancho, m.perfil, m.rin, 'NUEVA' AS condicion, p.marca, p.precio, p.existencia AS cantidad
FROM producto p JOIN medida m ON m.id = p.medida_id
WHERE p.tipo = 'GOMA_NUEVA' AND p.activo = 1 AND p.publicado_portal = 1 AND p.existencia > 0
UNION ALL
SELECT m.ancho, m.perfil, m.rin, 'USADA', g.marca, MIN(g.precio), COUNT(*)
FROM goma_usada g JOIN medida m ON m.id = g.medida_id
WHERE g.estado = 'DISPONIBLE'
GROUP BY m.ancho, m.perfil, m.rin, g.marca;

-- =====================================================================
-- DATOS DE PRUEBA (al menos 3 registros por tabla)
-- password_hash: hash bcrypt de ejemplo de la clave "password" (solo pruebas)
-- =====================================================================
INSERT INTO usuario (nombre, email, password_hash, rol) VALUES
 ('Ana Gerente',     'gerencia@csg.test', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'GERENCIA'),
 ('Pedro Caja',      'caja@csg.test',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CAJERO'),
 ('Luis Almacén',    'almacen@csg.test',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ALMACEN'),
 ('Ramón Técnico',   'tecnico@csg.test',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'TECNICO'),
 ('Yanet Ventas',    'ventas@csg.test',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'VENDEDOR');

INSERT INTO cliente (tipo, nombre, rnc_cedula, telefono, email) VALUES
 ('PERSONA', 'Carlos Jiménez',        NULL,        '809-555-0201', NULL),
 ('EMPRESA', 'Transporte Rivas SRL',  '131000045', '809-555-0202', 'compras@rivas.test'),
 ('EMPRESA', 'Distribuidora Norte SA', '131000046', '809-555-0203', 'flota@norte.test');

INSERT INTO plan_flota (cliente_id, descuento_pct, limite_credito, dias_credito, fecha_inicio) VALUES
 (2, 10.00, 150000.00, 30, '2026-11-01'),
 (3,  8.00, 100000.00, 15, '2026-11-15'),
 (1,  0.00,      0.00,  0, '2026-12-01');

INSERT INTO tipo_vehiculo (nombre) VALUES ('Motor'), ('Carro'), ('Jeepeta'), ('Camión');

INSERT INTO vehiculo (cliente_id, tipo_vehiculo_id, placa, marca, modelo) VALUES
 (1, 2, 'A123456', 'Toyota',  'Corolla'),
 (2, 4, 'L456789', 'Isuzu',   'NPR'),
 (2, 3, 'G234567', 'Hyundai', 'Tucson'),
 (3, 4, 'L998877', 'Hino',    '300');

INSERT INTO medida (ancho, perfil, rin) VALUES
 (205, 55, 16), (265, 70, 16), (235, 75, 15), (185, 65, 14);

INSERT INTO producto (tipo, descripcion, marca, medida_id, costo, precio, existencia, existencia_minima) VALUES
 ('GOMA_NUEVA', 'Goma 205/55R16',        'Firestone', 1, 4200, 5500, 8, 4),
 ('GOMA_NUEVA', 'Goma 265/70R16',        'Goodyear',  2, 6800, 8900, 4, 2),
 ('GOMA_NUEVA', 'Goma 235/75R15',        'Bridgestone', 3, 9800, 12500, 6, 4),
 ('REPUESTO',   'Válvula de aire TR-413', NULL,       NULL, 15, 50, 100, 30);

INSERT INTO goma_usada (codigo_qr, medida_id, marca, vida_restante_pct, precio, ubicacion, estado, fecha_ingreso) VALUES
 ('CSG-000101', 1, 'Michelin',  70, 2200, 'Fila A-2', 'DISPONIBLE', '2026-12-01'),
 ('CSG-000102', 1, 'Firestone', 55, 1800, 'Fila A-2', 'VENDIDA',    '2026-12-01'),
 ('CSG-000103', 4, 'Hankook',   60, 1500, 'Fila B-1', 'RESERVADA', '2026-12-03'),
 ('CSG-000104', 2, 'Goodyear',  40, 2500, 'Fila C-4', 'DISPONIBLE',  '2026-12-05');

INSERT INTO servicio (nombre) VALUES ('Parcho'), ('Montaje'), ('Balanceo'), ('Alineación');

INSERT INTO precio_servicio (servicio_id, tipo_vehiculo_id, precio) VALUES
 (1, 1, 100), (1, 2, 200), (1, 4, 500),
 (2, 2, 150), (2, 3, 200), (2, 4, 600),
 (3, 2, 250), (3, 3, 300), (4, 2, 1200);

INSERT INTO cotizacion (cliente_id, vendedor_id, fecha, vence, estado) VALUES
 (1,    5, '2026-12-10 09:15:00', '2026-12-17', 'CONVERTIDA'),
 (2,    5, '2026-12-11 10:00:00', '2026-12-18', 'ABIERTA'),
 (NULL, 5, '2026-12-12 16:30:00', '2026-12-19', 'ABIERTA');

INSERT INTO detalle_cotizacion (cotizacion_id, producto_id, goma_usada_id, servicio_id, cantidad, precio_unitario) VALUES
 (1, 1,    NULL, NULL, 2, 5500),
 (1, NULL, NULL, 2,    2, 150),
 (2, 3,    NULL, NULL, 6, 12500),
 (3, NULL, 3,    NULL, 1, 1500);

INSERT INTO venta (cliente_id, vehiculo_id, cotizacion_id, cajero_id, tecnico_id, fecha, condicion, estado) VALUES
 (1,    1,    1,    2, 4,    '2026-12-10 11:00:00', 'CONTADO', 'PAGADA'),
 (NULL, NULL, NULL, 2, 4,    '2026-12-12 08:40:00', 'CONTADO', 'PAGADA'),
 (2,    2,    NULL, 2, 4,    '2026-12-14 14:20:00', 'CREDITO', 'ABIERTA'),
 (3,    4,    NULL, 2, NULL, '2026-12-15 09:05:00', 'CREDITO', 'ABIERTA'),
 (2,    3,    NULL, 2, 4,    '2026-11-20 10:10:00', 'CREDITO', 'PAGADA');

INSERT INTO detalle_venta (venta_id, producto_id, goma_usada_id, servicio_id, cantidad, precio_unitario, descuento) VALUES
 (1, 1,    NULL, NULL, 2, 5500, 0),
 (1, NULL, NULL, 2,    2, 150,  0),
 (2, NULL, 2,    NULL, 1, 1800, 0),
 (2, NULL, NULL, 1,    1, 200,  0),
 (3, 2,    NULL, NULL, 2, 8900, 1780),
 (3, NULL, NULL, 2,    2, 600,  0),
 (4, 4,    NULL, NULL, 10, 50,  40),
 (5, NULL, NULL, 3,    4, 300,  0);

INSERT INTO pago (venta_id, metodo, monto, fecha) VALUES
 (1, 'TARJETA',       11300, '2026-12-10 11:05:00'),
 (2, 'EFECTIVO',       2000, '2026-12-12 08:45:00'),
 (3, 'TRANSFERENCIA',  5000, '2026-12-14 14:30:00'),
 (5, 'TRANSFERENCIA',  1200, '2026-12-05 15:00:00');

INSERT INTO comprobante_ecf (venta_id, tipo_ecf, encf, estado, intentos, track_id, fecha_envio) VALUES
 (1, 'E32', 'E320000000001', 'ACEPTADO',  1, 'TRK-0001', '2026-12-10 11:05:30'),
 (2, 'E32', 'E320000000002', 'ACEPTADO',  2, 'TRK-0002', '2026-12-12 08:47:10'),
 (3, 'E31', 'E310000000001', 'PENDIENTE', 0, NULL,       NULL);

INSERT INTO cuenta_por_cobrar (venta_id, cliente_id, monto, vence, estado) VALUES
 (3, 2, 12220, '2027-01-13', 'PENDIENTE'),
 (4, 3,   460, '2026-12-30', 'PENDIENTE'),
 (5, 2,  1200, '2026-12-20', 'SALDADA');

INSERT INTO movimiento_inventario (producto_id, goma_usada_id, usuario_id, venta_id, tipo, cantidad, fecha, nota) VALUES
 (1,    NULL, 3, NULL, 'ENTRADA', 10, '2026-12-01 08:00:00', 'Compra a suplidor'),
 (1,    NULL, 2, 1,    'SALIDA',  -2, '2026-12-10 11:00:00', 'Venta 1'),
 (NULL, 2,    2, 2,    'SALIDA',  -1, '2026-12-12 08:40:00', 'Goma usada CSG-000102 vendida'),
 (2,    NULL, 2, 3,    'SALIDA',  -2, '2026-12-14 14:20:00', 'Venta a crédito, flota Rivas');

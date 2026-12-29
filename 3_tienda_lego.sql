-- Relación 10: Tienda de LEGO
-- Importar después de 1_usuarios.sql y 2_acl.sql, sobre la misma BD

SET NAMES utf8mb4;

CREATE TABLE categorias (
    cod_categoria INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    descripcion   VARCHAR(40) NOT NULL,
    borrado       TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE productos (
    cod_producto  INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    cod_categoria INT NOT NULL,
    nombre        VARCHAR(60) NOT NULL,
    fabricante    VARCHAR(60) NOT NULL,
    fecha_alta    DATE NOT NULL,
    unidades      INT NOT NULL DEFAULT 0,
    precio_base   DECIMAL(10,2) NOT NULL DEFAULT 0,
    iva           DECIMAL(5,2)  NOT NULL DEFAULT 21,
    precio_iva    DECIMAL(10,2) NOT NULL DEFAULT 0,
    precio_venta  DECIMAL(10,2) NOT NULL DEFAULT 0,
    foto          VARCHAR(100) NOT NULL DEFAULT 'sin_foto.png',
    borrado       TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (cod_categoria) REFERENCES categorias (cod_categoria)
);

CREATE TABLE compras (
    cod_compra    INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    cod_usuario   INT NOT NULL,
    fecha         DATETIME NOT NULL,
    importe_base  DECIMAL(10,2) NOT NULL,
    importe_iva   DECIMAL(10,2) NOT NULL,
    importe_total DECIMAL(10,2) NOT NULL,
    modo_pago     VARCHAR(20) NOT NULL,
    datos_pago    VARCHAR(40) NOT NULL,
    FOREIGN KEY (cod_usuario) REFERENCES usuarios (cod_usuario)
);

CREATE TABLE compra_lineas (
    cod_compra_linea INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    cod_compra    INT NOT NULL,
    cod_producto  INT NOT NULL,
    orden         INT NOT NULL,
    unidades      INT NOT NULL,
    precio_unidad DECIMAL(10,2) NOT NULL,
    iva           DECIMAL(5,2)  NOT NULL,
    importe_base  DECIMAL(10,2) NOT NULL,
    importe_iva   DECIMAL(10,2) NOT NULL,
    importe_total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (cod_compra) REFERENCES compras (cod_compra),
    FOREIGN KEY (cod_producto) REFERENCES productos (cod_producto)
);

-- ------------------------------------------------------------
-- Vistas
-- ------------------------------------------------------------

CREATE VIEW cons_productos AS
SELECT p.*, c.descripcion AS nombre_categoria
FROM productos p
JOIN categorias c ON p.cod_categoria = c.cod_categoria;

CREATE VIEW cons_compras AS
SELECT co.*, u.nick, u.nombre AS nombre_usuario
FROM compras co
JOIN usuarios u ON co.cod_usuario = u.cod_usuario;

CREATE VIEW cons_compra_lineas AS
SELECT l.*, p.nombre AS nombre_producto
FROM compra_lineas l
JOIN productos p ON l.cod_producto = p.cod_producto;

-- ------------------------------------------------------------
-- Datos de prueba (precios inventados)
-- ------------------------------------------------------------

INSERT INTO categorias (cod_categoria, descripcion) VALUES
(1, 'City'),
(2, 'Technic'),
(3, 'Classic'),
(4, 'Arquitectura');

INSERT INTO productos (cod_categoria, nombre, fabricante, fecha_alta, unidades,
                       precio_base, iva, precio_iva, precio_venta, foto) VALUES
(1, 'Camión de bomberos',   'LEGO', '2026-01-15', 12, 20.00, 21,  4.20,  24.20, 'camionDeBomberos.jpg'),
(1, 'Comisaría de policía', 'LEGO', '2026-02-10',  6, 50.00, 21, 10.50,  60.50, 'comisaria.jpg'),
(2, 'Coche de carreras',    'LEGO', '2026-03-02',  8, 40.00, 21,  8.40,  48.40, 'cocheDeCarreras.png'),
(2, 'Grúa móvil',           'LEGO', '2026-04-20',  4, 90.00, 21, 18.90, 108.90, 'gruaMovil.jpg'),
(3, 'Caja de ladrillos',    'LEGO', '2026-05-05', 25, 30.00, 21,  6.30,  36.30, 'cajaLadrillos.jpg'),
(4, 'Torre Eiffel',         'LEGO', '2026-06-18',  3,100.00, 21, 21.00, 121.00, 'torreEiffel.png');

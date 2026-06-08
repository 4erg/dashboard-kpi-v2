CREATE DATABASE IF NOT EXISTS dashboard_kpi_v2;
USE dashboard_kpi_v2;

DROP TABLE IF EXISTS ventas;

CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente VARCHAR(100) NOT NULL,
    producto VARCHAR(120) NOT NULL,
    categoria VARCHAR(60) NOT NULL,
    cantidad INT NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    fecha DATE NOT NULL,
    vendedor VARCHAR(80) NOT NULL
);

INSERT INTO ventas (cliente, producto, categoria, cantidad, precio, total, fecha, vendedor) VALUES
('Ana Torres', 'Laptop Pro 14', 'Electrónica', 1, 4200.00, 4200.00, '2025-12-08', 'Carlos'),
('Luis Gómez', 'Monitor 27"', 'Electrónica', 2, 950.00, 1900.00, '2025-12-12', 'María'),
('Carla Rojas', 'Mouse Gamer', 'Accesorios', 4, 55.00, 220.00, '2025-12-18', 'Javier'),
('Jorge Castillo', 'Teclado Mecánico', 'Accesorios', 3, 180.00, 540.00, '2025-12-22', 'Carlos'),
('Marta Peña', 'Silla Ergonómica', 'Muebles', 1, 760.00, 760.00, '2025-12-28', 'Lucía'),
('Paola Díaz', 'Webcam HD', 'Electrónica', 5, 120.00, 600.00, '2026-01-04', 'María'),
('Diego Flores', 'SSD 1TB', 'Componentes', 2, 340.00, 680.00, '2026-01-08', 'Carlos'),
('Sofía Mora', 'Audífonos Bluetooth', 'Audio', 3, 210.00, 630.00, '2026-01-11', 'Javier'),
('Ricardo Silva', 'Router WiFi 6', 'Redes', 2, 290.00, 580.00, '2026-01-16', 'Lucía'),
('Fernanda León', 'Impresora Multifuncional', 'Oficina', 1, 980.00, 980.00, '2026-01-21', 'María'),
('Patricia Vargas', 'Laptop Gamer', 'Electrónica', 1, 5600.00, 5600.00, '2026-01-27', 'Carlos'),
('Kevin Arias', 'Tablet 10"', 'Electrónica', 2, 1250.00, 2500.00, '2026-02-03', 'Javier'),
('Rosa Medina', 'Disco Externo 2TB', 'Componentes', 4, 260.00, 1040.00, '2026-02-06', 'Lucía'),
('Hugo Navarro', 'Teclado Mecánico', 'Accesorios', 2, 180.00, 360.00, '2026-02-09', 'Carlos'),
('Elena Cruz', 'Silla Ergonómica', 'Muebles', 2, 760.00, 1520.00, '2026-02-14', 'María'),
('Andrés Vega', 'Monitor 27"', 'Electrónica', 1, 950.00, 950.00, '2026-02-18', 'Javier'),
('Claudia Paredes', 'Mouse Gamer', 'Accesorios', 6, 55.00, 330.00, '2026-02-24', 'Lucía'),
('Mario Benites', 'Smartphone 5G', 'Electrónica', 1, 3400.00, 3400.00, '2026-03-02', 'Carlos'),
('Natalia Salas', 'Audífonos Bluetooth', 'Audio', 2, 210.00, 420.00, '2026-03-05', 'María'),
('Gabriel Torres', 'Router WiFi 6', 'Redes', 3, 290.00, 870.00, '2026-03-08', 'Javier'),
('Laura Campos', 'Laptop Pro 14', 'Electrónica', 1, 4200.00, 4200.00, '2026-03-12', 'Lucía'),
('Tomás Herrera', 'Impresora Multifuncional', 'Oficina', 1, 980.00, 980.00, '2026-03-18', 'Carlos'),
('Julia Cabrera', 'SSD 1TB', 'Componentes', 5, 340.00, 1700.00, '2026-03-23', 'María'),
('Felipe Ríos', 'Tablet 10"', 'Electrónica', 1, 1250.00, 1250.00, '2026-03-29', 'Javier'),
('Carmen Reyes', 'Silla Ergonómica', 'Muebles', 1, 760.00, 760.00, '2026-04-03', 'Lucía'),
('Óscar Pineda', 'Teclado Mecánico', 'Accesorios', 4, 180.00, 720.00, '2026-04-07', 'Carlos'),
('Valentina Ortiz', 'Monitor 27"', 'Electrónica', 2, 950.00, 1900.00, '2026-04-12', 'María'),
('Samuel Ibarra', 'Mouse Gamer', 'Accesorios', 8, 55.00, 440.00, '2026-04-18', 'Javier'),
('Daniela Ramos', 'Smartphone 5G', 'Electrónica', 1, 3400.00, 3400.00, '2026-04-24', 'Lucía'),
('Joaquín León', 'Disco Externo 2TB', 'Componentes', 3, 260.00, 780.00, '2026-04-30', 'Carlos'),
('Beatriz Molina', 'Audífonos Bluetooth', 'Audio', 4, 210.00, 840.00, '2026-05-04', 'María'),
('Iván Castillo', 'Router WiFi 6', 'Redes', 2, 290.00, 580.00, '2026-05-09', 'Javier'),
('Mónica Herrera', 'Impresora Multifuncional', 'Oficina', 2, 980.00, 1960.00, '2026-05-14', 'Lucía'),
('Raúl Espinoza', 'Laptop Gamer', 'Electrónica', 1, 5600.00, 5600.00, '2026-05-21', 'Carlos'),
('Paula Fernández', 'Silla Ergonómica', 'Muebles', 2, 760.00, 1520.00, '2026-05-28', 'María'),
('Esteban Sánchez', 'Tablet 10"', 'Electrónica', 3, 1250.00, 3750.00, '2026-06-02', 'Javier'),
('Alicia Rojas', 'SSD 1TB', 'Componentes', 2, 340.00, 680.00, '2026-06-04', 'Lucía'),
('Bruno Díaz', 'Smartphone 5G', 'Electrónica', 1, 3400.00, 3400.00, '2026-06-06', 'Carlos');

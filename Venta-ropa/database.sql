-- MySQL confirma implicitamente CREATE DATABASE y CREATE TABLE; la transaccion se aplica a los datos iniciales.
CREATE DATABASE IF NOT EXISTS tienda_ropa CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE tienda_ropa;

CREATE TABLE IF NOT EXISTS productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(20) NOT NULL UNIQUE,      -- este es el texto que lleva el código QR
  nombre VARCHAR(80) NOT NULL,
  precio DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS movimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  tipo ENUM('venta','entrada') NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
);

SET TRANSACTION ISOLATION LEVEL SERIALIZABLE;
START TRANSACTION;

INSERT INTO productos (sku, nombre, precio, stock) VALUES
('BLU-001','Blusa',350.00,10),
('LEG-001','Legging',420.00,10),
('BUF-001','Bufanda',180.00,10),
('VES-001','Vestido Modelo 1',550.00,5),
('VES-002','Vestido Modelo 2',680.00,5),
('VES-003','Vestido Modelo 3',790.00,5),
('VES-004','Vestido Modelo 4',920.00,5),
('VES-005','Vestido Modelo 5',1150.00,5);

SET @productosInsertados = ROW_COUNT();

DELIMITER //
BEGIN NOT ATOMIC
  IF @productosInsertados = 8 THEN
    COMMIT;
  ELSE
    ROLLBACK;
  END IF;
END //
DELIMITER ;

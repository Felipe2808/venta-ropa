-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 22-11-2026 a las 21:42:08
-- Versión del servidor: 10.4.27-MariaDB
-- Versión de PHP: 8.2.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `tienda_ropa`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_admin_cuenta_actual` ()  READS SQL DATA SQL SECURITY INVOKER BEGIN
  SELECT CURRENT_USER() AS cuenta;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_admin_puede_administrar` ()  READS SQL DATA SQL SECURITY INVOKER BEGIN
  SELECT fn_puede_administrar_cuenta(CURRENT_USER()) AS puede;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_admin_usuarios_listar` ()  READS SQL DATA SQL SECURITY INVOKER BEGIN
  SELECT User, Host
  FROM mysql.user
  ORDER BY User, Host;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_admin_usuario_crear` (IN `p_usuario` VARCHAR(80), IN `p_host` VARCHAR(255), IN `p_clave` VARCHAR(255), IN `p_rol` VARCHAR(16), IN `p_opciones` VARCHAR(255))  MODIFIES SQL DATA SQL SECURITY INVOKER BEGIN
  DECLARE v_cuenta VARCHAR(288);
  DECLARE v_privilegios VARCHAR(255) DEFAULT '';
  DECLARE v_puede BOOLEAN DEFAULT FALSE;

  SET v_puede = fn_puede_administrar_cuenta(CURRENT_USER());

  IF NOT v_puede THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La cuenta activa no puede administrar usuarios';
  END IF;

  IF p_usuario = ''
     OR p_clave = '' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El usuario o la contrasena no son validos';
  END IF;

  IF p_host NOT IN ('localhost', '127.0.0.1', '%') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El host indicado no es valido';
  END IF;

  IF p_rol = 'admin' THEN
    SET v_privilegios = 'ALL PRIVILEGES';
  ELSEIF p_rol = 'ventas' THEN
    SET v_privilegios = 'SELECT, INSERT, UPDATE, DELETE';
  ELSEIF p_rol = 'almacen' THEN
    SET v_privilegios = 'SELECT, INSERT, UPDATE';
  ELSEIF p_rol = 'consulta' THEN
    SET v_privilegios = 'SELECT';
  ELSEIF p_rol = 'custom' THEN
    IF p_opciones = '' THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Selecciona al menos un permiso';
    END IF;

    IF p_opciones LIKE '%leer%' THEN
      SET v_privilegios = 'SELECT';
    END IF;
    IF p_opciones LIKE '%agregar%' THEN
      IF v_privilegios = '' THEN
        SET v_privilegios = 'INSERT';
      ELSE
        SET v_privilegios = CONCAT(v_privilegios, ', INSERT');
      END IF;
    END IF;
    IF p_opciones LIKE '%actualizar%' THEN
      IF v_privilegios = '' THEN
        SET v_privilegios = 'UPDATE';
      ELSE
        SET v_privilegios = CONCAT(v_privilegios, ', UPDATE');
      END IF;
    END IF;
    IF p_opciones LIKE '%eliminar%' THEN
      IF v_privilegios = '' THEN
        SET v_privilegios = 'DELETE';
      ELSE
        SET v_privilegios = CONCAT(v_privilegios, ', DELETE');
      END IF;
    END IF;
    IF p_opciones LIKE '%crear%' THEN
      IF v_privilegios = '' THEN
        SET v_privilegios = 'CREATE';
      ELSE
        SET v_privilegios = CONCAT(v_privilegios, ', CREATE');
      END IF;
    END IF;
    IF p_opciones LIKE '%borrar%' THEN
      IF v_privilegios = '' THEN
        SET v_privilegios = 'DROP';
      ELSE
        SET v_privilegios = CONCAT(v_privilegios, ', DROP');
      END IF;
    END IF;
    IF p_opciones LIKE '%alterar%' THEN
      IF v_privilegios = '' THEN
        SET v_privilegios = 'ALTER';
      ELSE
        SET v_privilegios = CONCAT(v_privilegios, ', ALTER');
      END IF;
    END IF;
    IF p_opciones LIKE '%indice%' THEN
      IF v_privilegios = '' THEN
        SET v_privilegios = 'INDEX';
      ELSE
        SET v_privilegios = CONCAT(v_privilegios, ', INDEX');
      END IF;
    END IF;
    IF p_opciones LIKE '%referencias%' THEN
      IF v_privilegios = '' THEN
        SET v_privilegios = 'REFERENCES';
      ELSE
        SET v_privilegios = CONCAT(v_privilegios, ', REFERENCES');
      END IF;
    END IF;

    IF v_privilegios = '' THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Selecciona al menos un permiso';
    END IF;
  ELSE
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El rol indicado no es valido';
  END IF;

  SET v_cuenta = CONCAT(QUOTE(p_usuario), '@', QUOTE(p_host));

  SET @rutina_admin_sql = CONCAT(
    'CREATE USER IF NOT EXISTS ', v_cuenta,
    ' IDENTIFIED BY ', QUOTE(p_clave)
  );
  PREPARE rutina_admin_stmt FROM @rutina_admin_sql;
  EXECUTE rutina_admin_stmt;
  DEALLOCATE PREPARE rutina_admin_stmt;

  SET @rutina_admin_sql = CONCAT('GRANT EXECUTE ON tienda_ropa.* TO ', v_cuenta);
  PREPARE rutina_admin_stmt FROM @rutina_admin_sql;
  EXECUTE rutina_admin_stmt;
  DEALLOCATE PREPARE rutina_admin_stmt;

  SET @rutina_admin_sql = CONCAT('GRANT ', v_privilegios, ' ON *.* TO ', v_cuenta);
  PREPARE rutina_admin_stmt FROM @rutina_admin_sql;
  EXECUTE rutina_admin_stmt;
  DEALLOCATE PREPARE rutina_admin_stmt;

  SELECT 1 AS ok,
         CONCAT('Usuario ', p_usuario, ' creado correctamente.') AS mensaje;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_admin_usuario_eliminar` (IN `p_usuario` VARCHAR(80), IN `p_host` VARCHAR(255))  MODIFIES SQL DATA SQL SECURITY INVOKER BEGIN
  DECLARE v_cuenta VARCHAR(400);
  DECLARE v_puede BOOLEAN DEFAULT FALSE;

  SET v_puede = fn_puede_administrar_cuenta(CURRENT_USER());

  IF NOT v_puede THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La cuenta activa no puede administrar usuarios';
  END IF;

  IF p_usuario = ''
     OR p_host = ''
     OR p_host NOT IN ('localhost', '127.0.0.1', '%') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La cuenta indicada no es valida';
  END IF;

  IF CONCAT(p_usuario, '@', p_host) = CURRENT_USER()
     OR LOWER(p_usuario) IN (
       'root', 'mysql.sys', 'mysql.session', 'mysql.infoschema', 'mariadb.sys'
     ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'No se puede eliminar la cuenta activa o una cuenta protegida';
  END IF;

  SET v_cuenta = CONCAT(QUOTE(p_usuario), '@', QUOTE(p_host));
  SET @rutina_admin_sql = CONCAT('DROP USER ', v_cuenta);
  PREPARE rutina_admin_stmt FROM @rutina_admin_sql;
  EXECUTE rutina_admin_stmt;
  DEALLOCATE PREPARE rutina_admin_stmt;

  SELECT 1 AS ok,
         CONCAT('Se elimino la cuenta ', p_usuario, '@', p_host, '.') AS mensaje;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_inventario_listar` ()  READS SQL DATA SQL SECURITY INVOKER BEGIN
  SELECT p.*,
         fn_calcular_importe(p.stock, p.precio) AS valor,
         fn_estado_stock(p.stock) AS estado_stock
  FROM productos AS p
  ORDER BY p.id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_inventario_reporte` ()  READS SQL DATA SQL SECURITY INVOKER BEGIN
  SELECT sku,
         nombre,
         precio,
         stock,
         fn_calcular_importe(stock, precio) AS valor,
         fn_estado_stock(stock) AS estado_stock
  FROM productos
  ORDER BY nombre;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_inventario_totales` ()  READS SQL DATA SQL SECURITY INVOKER BEGIN
  DECLARE v_piezas INT;

  SELECT SUM(stock) INTO v_piezas
  FROM productos;

  IF v_piezas IS NULL THEN
    SET v_piezas = 0;
  END IF;

  SELECT v_piezas AS piezas, fn_valor_inventario() AS valor;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_movimientos_recientes` ()  READS SQL DATA SQL SECURITY INVOKER BEGIN
  SELECT m.*, p.nombre, p.sku
  FROM movimientos AS m
  LEFT JOIN productos AS p ON p.id = m.producto_id
  ORDER BY m.id DESC
  LIMIT 10;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_movimiento_registrar` (IN `p_sku` VARCHAR(20), IN `p_tipo` VARCHAR(10), IN `p_cantidad` INT)  MODIFIES SQL DATA SQL SECURITY INVOKER BEGIN
  DECLARE v_existe INT DEFAULT 0;
  DECLARE v_id INT;
  DECLARE v_nombre VARCHAR(80);
  DECLARE v_precio DECIMAL(10,2);
  DECLARE v_stock INT;
  DECLARE v_stock_nuevo INT;

  IF p_tipo NOT IN ('venta', 'entrada')
     OR p_cantidad IS NULL
     OR p_cantidad < 1 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El tipo o la cantidad no son validos';
  END IF;

  SELECT COUNT(*) INTO v_existe
  FROM productos
  WHERE sku = p_sku;

  IF v_existe = 0 THEN
    SELECT 0 AS ok, 'Codigo no encontrado' AS error;
  ELSE
    SELECT id, nombre, precio, stock
    INTO v_id, v_nombre, v_precio, v_stock
    FROM productos
    WHERE sku = p_sku
    ORDER BY id
    LIMIT 1
    FOR UPDATE;

    IF p_tipo = 'venta' AND NOT fn_hay_stock(v_stock, p_cantidad) THEN
      SELECT 0 AS ok,
             CONCAT('Solo hay ', v_stock, ' piezas de ', v_nombre) AS error;
    ELSE
      INSERT INTO movimientos
        (producto_id, tipo, cantidad, precio_unitario, total)
      VALUES
        (v_id, p_tipo, p_cantidad, v_precio, 0);

      SET v_stock_nuevo = fn_stock_resultante(v_stock, p_tipo, p_cantidad);

      SELECT 1 AS ok, v_nombre AS nombre, v_stock_nuevo AS stock;
    END IF;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_producto_buscar` (IN `p_sku` VARCHAR(20))  READS SQL DATA SQL SECURITY INVOKER BEGIN
  SELECT *
  FROM productos
  WHERE sku = p_sku
  ORDER BY id
  LIMIT 1;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_producto_crear` (IN `p_prefijo` VARCHAR(3), IN `p_nombre` VARCHAR(80), IN `p_precio` DECIMAL(10,2), IN `p_stock` INT)  MODIFIES SQL DATA SQL SECURITY INVOKER BEGIN
  DECLARE v_sku VARCHAR(20);
  DECLARE v_producto_id INT;

  SET v_sku = fn_siguiente_sku(p_prefijo);

  INSERT INTO productos (sku, nombre, precio, stock)
  VALUES (v_sku, p_nombre, p_precio, 0);

  SET v_producto_id = LAST_INSERT_ID();

  IF p_stock > 0 THEN
    INSERT INTO movimientos
      (producto_id, tipo, cantidad, precio_unitario, total)
    VALUES
      (v_producto_id, 'entrada', p_stock, p_precio, 0);
  END IF;

  SELECT 1 AS ok, v_sku AS sku, p_nombre AS nombre;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_producto_editar` (IN `p_sku_anterior` VARCHAR(20), IN `p_prefijo` VARCHAR(3), IN `p_nombre` VARCHAR(80), IN `p_precio` DECIMAL(10,2), IN `p_stock` INT)  MODIFIES SQL DATA SQL SECURITY INVOKER BEGIN
  DECLARE v_existe INT DEFAULT 0;
  DECLARE v_id INT;
  DECLARE v_sku VARCHAR(20);
  DECLARE v_prefijo_actual VARCHAR(3);
  DECLARE v_sku_nuevo VARCHAR(20);
  DECLARE v_cambio_categoria BOOLEAN DEFAULT FALSE;

  SELECT COUNT(*) INTO v_existe
  FROM productos
  WHERE sku = p_sku_anterior;

  IF v_existe = 0 THEN
    SELECT 0 AS ok, 'El producto ya no existe en el inventario' AS error;
  ELSE
    SELECT id, sku INTO v_id, v_sku
    FROM productos
    WHERE sku = p_sku_anterior
    ORDER BY id
    LIMIT 1
    FOR UPDATE;

    SET v_prefijo_actual = LEFT(v_sku, 3);
    SET v_cambio_categoria = v_prefijo_actual <> p_prefijo;
    SET v_sku_nuevo = v_sku;

    IF v_cambio_categoria THEN
      SET v_sku_nuevo = fn_siguiente_sku(p_prefijo);
    END IF;

    UPDATE productos
    SET sku = v_sku_nuevo,
        nombre = p_nombre,
        precio = p_precio,
        stock = p_stock
    WHERE id = v_id;

    SELECT 1 AS ok,
           v_cambio_categoria AS qr_cambio,
           v_sku_nuevo AS sku,
           p_nombre AS nombre,
           p_precio AS precio,
           p_stock AS stock,
           fn_calcular_importe(p_stock, p_precio) AS valor;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_producto_eliminar` (IN `p_sku` VARCHAR(20))  MODIFIES SQL DATA SQL SECURITY INVOKER BEGIN
  DECLARE v_existe INT DEFAULT 0;
  DECLARE v_id INT;
  DECLARE v_nombre VARCHAR(80);

  SELECT COUNT(*) INTO v_existe
  FROM productos
  WHERE sku = p_sku;

  IF v_existe = 0 THEN
    SELECT 0 AS ok, 'El producto ya no existe en el inventario' AS error;
  ELSE
    SELECT id, nombre INTO v_id, v_nombre
    FROM productos
    WHERE sku = p_sku
    ORDER BY id
    LIMIT 1
    FOR UPDATE;

    -- Se borra primero la prenda para que el trigger no ajuste un stock eliminado.
    DELETE FROM productos WHERE id = v_id;
    DELETE FROM movimientos WHERE producto_id = v_id;

    SELECT 1 AS ok, v_nombre AS nombre;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ventas_hoy` ()  READS SQL DATA SQL SECURITY INVOKER BEGIN
  SELECT fn_ventas_hoy() AS ventas_hoy;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ventas_periodo` (IN `p_inicio` DATETIME, IN `p_fin` DATETIME)  READS SQL DATA SQL SECURITY INVOKER BEGIN
  SELECT m.fecha, p.sku, p.nombre, m.cantidad, m.precio_unitario, m.total
  FROM movimientos AS m
  LEFT JOIN productos AS p ON p.id = m.producto_id
  WHERE m.tipo = 'venta'
    AND m.fecha >= p_inicio
    AND m.fecha < p_fin
  ORDER BY m.fecha DESC, m.id DESC;
END$$

--
-- Funciones
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_calcular_importe` (`p_cantidad` INT, `p_precio` DECIMAL(10,2)) RETURNS DECIMAL(12,2) DETERMINISTIC NO SQL SQL SECURITY INVOKER BEGIN
  RETURN p_cantidad * p_precio;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_estado_stock` (`p_stock` INT) RETURNS VARCHAR(20) CHARSET utf8mb4 COLLATE utf8mb4_general_ci DETERMINISTIC NO SQL SQL SECURITY INVOKER BEGIN
  IF p_stock > 0 THEN
    RETURN 'Disponible';
  ELSE
    RETURN 'Agotado';
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hay_stock` (`p_stock` INT, `p_cantidad` INT) RETURNS TINYINT(1) DETERMINISTIC NO SQL SQL SECURITY INVOKER BEGIN
  IF p_cantidad > 0 AND p_stock >= p_cantidad THEN
    RETURN TRUE;
  ELSE
    RETURN FALSE;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_puede_administrar_cuenta` (`p_cuenta` VARCHAR(400)) RETURNS TINYINT(1) READS SQL DATA BEGIN
  DECLARE v_cantidad INT DEFAULT 0;

  SELECT COUNT(*) INTO v_cantidad
  FROM mysql.user
  WHERE CONCAT(User, '@', Host) = p_cuenta
    AND Create_user_priv = 'Y';

  IF v_cantidad > 0 THEN
    RETURN TRUE;
  ELSE
    RETURN FALSE;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_siguiente_sku` (`p_prefijo` VARCHAR(3)) RETURNS VARCHAR(20) CHARSET utf8mb4 COLLATE utf8mb4_general_ci READS SQL DATA SQL SECURITY INVOKER BEGIN
  DECLARE v_mayor INT;
  DECLARE v_siguiente INT;

  SELECT MAX(CAST(SUBSTRING(sku, 5) AS UNSIGNED))
  INTO v_mayor
  FROM productos
  WHERE sku LIKE CONCAT(p_prefijo, '-%');

  IF v_mayor IS NULL THEN
    SET v_mayor = 0;
  END IF;

  SET v_siguiente = v_mayor + 1;
  RETURN CONCAT(p_prefijo, '-', LPAD(v_siguiente, 3, '0'));
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_stock_resultante` (`p_stock` INT, `p_tipo` VARCHAR(10), `p_cantidad` INT) RETURNS INT(11) DETERMINISTIC NO SQL SQL SECURITY INVOKER BEGIN
  IF p_tipo = 'entrada' THEN
    RETURN p_stock + p_cantidad;
  ELSE
    RETURN p_stock - p_cantidad;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_valor_inventario` () RETURNS DECIMAL(12,2) READS SQL DATA SQL SECURITY INVOKER BEGIN
  DECLARE v_valor DECIMAL(12,2);

  SELECT SUM(fn_calcular_importe(stock, precio))
  INTO v_valor
  FROM productos;

  IF v_valor IS NULL THEN
    SET v_valor = 0;
  END IF;

  RETURN v_valor;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_ventas_hoy` () RETURNS DECIMAL(12,2) READS SQL DATA SQL SECURITY INVOKER BEGIN
  DECLARE v_total DECIMAL(12,2);

  SELECT SUM(total) INTO v_total
  FROM movimientos
  WHERE tipo = 'venta'
    AND fecha >= CURDATE()
    AND fecha < CURDATE() + INTERVAL 1 DAY;

  IF v_total IS NULL THEN
    SET v_total = 0;
  END IF;

  RETURN v_total;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos`
--

CREATE TABLE `movimientos` (
  `id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `tipo` enum('venta','entrada') NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `movimientos`
--

INSERT INTO `movimientos` (`id`, `producto_id`, `tipo`, `cantidad`, `precio_unitario`, `total`, `fecha`) VALUES
(34, 1, 'entrada', 1, '90.00', '90.00', '2026-11-11 02:41:22'),
(35, 1, 'entrada', 1, '90.00', '90.00', '2026-11-11 02:41:23'),
(36, 1, 'venta', 1, '90.00', '90.00', '2026-11-11 02:41:26');

--
-- Disparadores `movimientos`
--
DELIMITER $$
CREATE TRIGGER `tr_movimientos_actualizar` BEFORE UPDATE ON `movimientos` FOR EACH ROW BEGIN
  DECLARE v_existe INT DEFAULT 0;
  DECLARE v_stock INT DEFAULT 0;
  DECLARE v_stock_revertido INT DEFAULT 0;

  IF NEW.cantidad IS NULL OR NEW.cantidad < 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad debe ser mayor que cero';
  END IF;

  IF NEW.tipo NOT IN ('venta', 'entrada') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo debe ser venta o entrada';
  END IF;

  IF NEW.producto_id = OLD.producto_id THEN
    SELECT COUNT(*) INTO v_existe
    FROM productos
    WHERE id = NEW.producto_id;

    IF v_existe = 0 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto indicado no existe';
    END IF;

    SELECT stock INTO v_stock
    FROM productos
    WHERE id = NEW.producto_id
    FOR UPDATE;

    SET v_stock_revertido = fn_stock_resultante(
      v_stock,
      IF(OLD.tipo = 'entrada', 'venta', 'entrada'),
      OLD.cantidad
    );

    IF v_stock_revertido < 0 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La entrada ya se utilizo y no se puede reducir';
    END IF;

    IF NEW.tipo = 'venta' AND NOT fn_hay_stock(v_stock_revertido, NEW.cantidad) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No hay suficientes piezas para la venta';
    END IF;

    UPDATE productos
    SET stock = fn_stock_resultante(v_stock_revertido, NEW.tipo, NEW.cantidad)
    WHERE id = NEW.producto_id;
  ELSE
    -- Regresa el efecto al producto anterior si todavia existe.
    SELECT COUNT(*) INTO v_existe
    FROM productos
    WHERE id = OLD.producto_id;

    IF v_existe > 0 THEN
      SELECT stock INTO v_stock
      FROM productos
      WHERE id = OLD.producto_id
      FOR UPDATE;

      SET v_stock_revertido = fn_stock_resultante(
        v_stock,
        IF(OLD.tipo = 'entrada', 'venta', 'entrada'),
        OLD.cantidad
      );

      IF v_stock_revertido < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La entrada ya se utilizo y no se puede reducir';
      END IF;

      UPDATE productos
      SET stock = v_stock_revertido
      WHERE id = OLD.producto_id;
    END IF;

    -- Revisa y actualiza el producto nuevo.
    SELECT COUNT(*) INTO v_existe
    FROM productos
    WHERE id = NEW.producto_id;

    IF v_existe = 0 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto indicado no existe';
    END IF;

    SELECT stock INTO v_stock
    FROM productos
    WHERE id = NEW.producto_id
    FOR UPDATE;

    IF NEW.tipo = 'venta' AND NOT fn_hay_stock(v_stock, NEW.cantidad) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No hay suficientes piezas para la venta';
    END IF;

    UPDATE productos
    SET stock = fn_stock_resultante(stock, NEW.tipo, NEW.cantidad)
    WHERE id = NEW.producto_id;
  END IF;

  SET NEW.total = fn_calcular_importe(NEW.cantidad, NEW.precio_unitario);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_movimientos_eliminar` BEFORE DELETE ON `movimientos` FOR EACH ROW BEGIN
  DECLARE v_existe INT DEFAULT 0;
  DECLARE v_stock INT DEFAULT 0;

  SELECT COUNT(*) INTO v_existe
  FROM productos
  WHERE id = OLD.producto_id;

  IF v_existe > 0 THEN
    SELECT stock INTO v_stock
    FROM productos
    WHERE id = OLD.producto_id
    FOR UPDATE;

    IF OLD.tipo = 'entrada' AND v_stock < OLD.cantidad THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La entrada ya se utilizo y no se puede borrar';
    END IF;

    UPDATE productos
    SET stock = fn_stock_resultante(
      stock,
      IF(OLD.tipo = 'entrada', 'venta', 'entrada'),
      OLD.cantidad
    )
    WHERE id = OLD.producto_id;
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_movimientos_insertar` BEFORE INSERT ON `movimientos` FOR EACH ROW BEGIN
  DECLARE v_existe INT DEFAULT 0;
  DECLARE v_stock INT DEFAULT 0;

  IF NEW.cantidad IS NULL OR NEW.cantidad < 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad debe ser mayor que cero';
  END IF;

  IF NEW.tipo NOT IN ('venta', 'entrada') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo debe ser venta o entrada';
  END IF;

  SELECT COUNT(*) INTO v_existe
  FROM productos
  WHERE id = NEW.producto_id;

  IF v_existe = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto indicado no existe';
  END IF;

  SELECT stock INTO v_stock
  FROM productos
  WHERE id = NEW.producto_id
  FOR UPDATE;

  IF NEW.tipo = 'venta' AND NOT fn_hay_stock(v_stock, NEW.cantidad) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No hay suficientes piezas para la venta';
  END IF;

  SET NEW.total = fn_calcular_importe(NEW.cantidad, NEW.precio_unitario);

  UPDATE productos
  SET stock = fn_stock_resultante(stock, NEW.tipo, NEW.cantidad)
  WHERE id = NEW.producto_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id` int(11) NOT NULL,
  `sku` varchar(20) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `sku`, `nombre`, `precio`, `stock`) VALUES
(1, 'BLU-001', 'Blusa', '90.00', 2),
(2, 'LEG-001', 'Legging', '90.00', 10),
(3, 'BUF-001', 'Bufanda', '60.00', 1),
(4, 'VES-001', 'Vestido', '90.00', 5),
(10, 'PRO-004', 'Playera Deportiva', '90.00', 1),
(11, 'PRO-001', 'Cardigan', '90.00', 1),
(12, 'PRO-002', 'Sueter', '90.00', 1),
(13, 'PRO-003', 'Pareos', '60.00', 1),
(14, 'PRO-005', 'Top Deportivo', '90.00', 1),
(15, 'PRO-006', 'Sudadera', '90.00', 1),
(16, 'PRO-007', 'Short Deportivo', '90.00', 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `movimientos`
--
ALTER TABLE `movimientos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `producto_id` (`producto_id`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `movimientos`
--
ALTER TABLE `movimientos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

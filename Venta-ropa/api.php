<?php
require 'config.php';
require 'categorias.php';
header('Content-Type: application/json; charset=utf-8');

// Valida los datos del formulario de producto (alta y edición).
function leerProductoEntrada(array $d): array
{
  $prefijos = [];
  foreach (categorias_tienda() as $clave => $categoria) {
    $prefijos[$clave] = $categoria['prefijo'];
  }
  $categoria = strtolower(trim((string) ($d['categoria'] ?? '')));
  $nombre = trim((string) ($d['nombre'] ?? ''));
  $precioEntrada = $d['precio'] ?? null;
  $stockEntrada = filter_var($d['stock'] ?? null, FILTER_VALIDATE_INT);

  if (!isset($prefijos[$categoria])) {
    return ['error' => 'Selecciona una categoría válida'];
  }
  if (!preg_match('/^.{1,80}$/u', $nombre)) {
    return ['error' => 'Escribe un nombre de hasta 80 caracteres'];
  }
  if (!is_numeric($precioEntrada) || (float) $precioEntrada <= 0 || (float) $precioEntrada > 99999999.99) {
    return ['error' => 'Escribe un precio mayor que cero y válido'];
  }
  if ($stockEntrada === false || $stockEntrada < 0 || $stockEntrada > 2147483647) {
    return ['error' => 'Las existencias iniciales deben ser un número entero igual o mayor que cero'];
  }

  return [
    'prefijo' => $prefijos[$categoria],
    'nombre' => $nombre,
    'precio' => round((float) $precioEntrada, 2),
    'stock' => $stockEntrada,
  ];
}
if (empty($_SESSION['ok'])) { http_response_code(401); die(json_encode(['error'=>'Sesión expirada'])); }
$d = json_decode(file_get_contents('php://input'), true) ?: [];
$a = $d['a'] ?? '';

if ($a === 'estado') {
  iniciarTransaccionSerializable($pdo);
  try {
    $p = $pdo->query("SELECT *, stock*precio AS valor FROM productos ORDER BY id")->fetchAll();
    $t = $pdo->query("SELECT COALESCE(SUM(stock),0) piezas, COALESCE(SUM(stock*precio),0) valor FROM productos")->fetch();
    $v = $pdo->query("SELECT COALESCE(SUM(total),0) FROM movimientos WHERE tipo='venta' AND DATE(fecha)=CURDATE()")->fetchColumn();
    $m = $pdo->query("SELECT m.*, p.nombre, p.sku FROM movimientos m JOIN productos p ON p.id=m.producto_id ORDER BY m.id DESC LIMIT 10")->fetchAll();
    $consultasCorrectas = is_array($p) && $t !== false && $v !== false && is_array($m);
    $conteos = [];
    foreach (categorias_tienda() as $claveCategoria => $categoria) {
      $conteos[$claveCategoria] = 0;
    }
    if (is_array($p)) {
      foreach ($p as $indice => $producto) {
        $claveCategoria = categoria_de_sku($producto['sku']);
        $p[$indice]['categoria'] = $claveCategoria;
        $conteos[$claveCategoria]++;
      }
    }
    if ($consultasCorrectas) {
      finalizarTransaccion($pdo, true);
    } else {
      finalizarTransaccion($pdo, false);
      http_response_code(500);
      echo json_encode(['error' => 'No se pudo consultar el inventario']);
      exit;
    }
  } catch (PDOException $e) {
    finalizarTransaccion($pdo, false);
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo consultar el inventario']);
    exit;
  }
  echo json_encode(['productos'=>$p,'categorias'=>$conteos,'piezas'=>$t['piezas'],'valor'=>$t['valor'],'ventas_hoy'=>$v,'movimientos'=>$m]);
  exit;
}

if ($a === 'producto') {
  iniciarTransaccionSerializable($pdo);
  try {
    $s = $pdo->prepare("SELECT * FROM productos WHERE sku=?");
    $consultaCorrecta = $s->execute([trim($d['sku'] ?? '')]);
    $r = $s->fetch();
    if ($consultaCorrecta) {
      finalizarTransaccion($pdo, true);
    } else {
      finalizarTransaccion($pdo, false);
      http_response_code(500);
      echo json_encode(['error' => 'No se pudo consultar el producto']);
      exit;
    }
  } catch (PDOException $e) {
    finalizarTransaccion($pdo, false);
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo consultar el producto']);
    exit;
  }
  echo json_encode($r ? ['producto'=>$r] : ['error'=>'Código no encontrado']);
  exit;
}

if ($a === 'crear_producto') {
  $datos = leerProductoEntrada($d);
  if (isset($datos['error'])) {
    echo json_encode(['error' => $datos['error']]);
    exit;
  }
  $prefijo = $datos['prefijo'];
  $nombre = $datos['nombre'];
  $precio = $datos['precio'];
  $stockEntrada = $datos['stock'];

  try {
    iniciarTransaccionSerializable($pdo);
    $buscarSku = $pdo->prepare('SELECT sku FROM productos WHERE sku LIKE ? FOR UPDATE');
    $buscarSku->execute([$prefijo . '-%']);
    $mayor = 0;
    foreach ($buscarSku->fetchAll(PDO::FETCH_COLUMN) as $skuExistente) {
      if (preg_match('/^' . preg_quote($prefijo, '/') . '-(\d+)$/', $skuExistente, $coincidencia)) {
        $mayor = max($mayor, (int) $coincidencia[1]);
      }
    }
    $sku = $prefijo . '-' . str_pad((string) ($mayor + 1), 3, '0', STR_PAD_LEFT);
    // El stock inicial entra por el movimiento de "entrada" (el trigger lo aplica);
    // crear el producto con stock y además insertar la entrada lo duplicaría.
    $insertarProducto = $pdo->prepare('INSERT INTO productos (sku, nombre, precio, stock) VALUES (?, ?, ?, ?)');
    $productoCreado = $insertarProducto->execute([$sku, $nombre, $precio, 0])
      && $insertarProducto->rowCount() === 1;
    $movimientoInicialCreado = true;
    if ($productoCreado && $stockEntrada > 0) {
      $productoId = (int) $pdo->lastInsertId();
      $insertarMovimiento = $pdo->prepare("INSERT INTO movimientos (producto_id, tipo, cantidad, precio_unitario, total) VALUES (?, 'entrada', ?, ?, ?)");
      $movimientoInicialCreado = $insertarMovimiento->execute([$productoId, $stockEntrada, $precio, $stockEntrada * $precio])
        && $insertarMovimiento->rowCount() === 1;
    } elseif (!$productoCreado) {
      $movimientoInicialCreado = false;
    }
    if ($productoCreado && $movimientoInicialCreado) {
      finalizarTransaccion($pdo, true);
    } else {
      finalizarTransaccion($pdo, false);
      echo json_encode(['error' => 'No se pudo guardar el producto']);
      exit;
    }
    echo json_encode(['ok' => true, 'sku' => $sku, 'nombre' => $nombre]);
  } catch (PDOException $e) {
    finalizarTransaccion($pdo, false);
    if ($e->getCode() === '23000') {
      echo json_encode(['error' => 'No se pudo asignar una clave única. Intenta guardar el producto otra vez.']);
    } else {
      http_response_code(500);
      echo json_encode(['error' => 'No se pudo guardar el producto']);
    }
  }
  exit;
}

if ($a === 'editar_producto') {
  $datos = leerProductoEntrada($d);
  if (isset($datos['error'])) {
    echo json_encode(['error' => $datos['error']]);
    exit;
  }
  $skuOriginal = trim((string) ($d['sku'] ?? ''));
  if ($skuOriginal === '') {
    echo json_encode(['error' => 'Selecciona un producto válido']);
    exit;
  }

  try {
    iniciarTransaccionSerializable($pdo);
    // La rutina actualiza nombre, precio y stock; si cambia la categoría renueva la clave.
    $editar = $pdo->prepare('CALL sp_producto_editar(?, ?, ?, ?, ?)');
    $editar->execute([$skuOriginal, $datos['prefijo'], $datos['nombre'], $datos['precio'], $datos['stock']]);
    $resultado = $editar->fetch();
    $editar->closeCursor();
    if (!$resultado || (int) $resultado['ok'] !== 1) {
      finalizarTransaccion($pdo, false);
      echo json_encode(['error' => $resultado['error'] ?? 'No se pudo actualizar el producto']);
      exit;
    }
    finalizarTransaccion($pdo, true);
    echo json_encode(['ok' => true, 'sku' => $resultado['sku'], 'msg' => 'Producto actualizado']);
  } catch (PDOException $e) {
    finalizarTransaccion($pdo, false);
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo actualizar el producto']);
  }
  exit;
}

if ($a === 'eliminar_producto') {
  $sku = trim((string) ($d['sku'] ?? ''));
  if ($sku === '') {
    echo json_encode(['error' => 'Selecciona un producto válido']);
    exit;
  }

  try {
    iniciarTransaccionSerializable($pdo);
    $buscar = $pdo->prepare('SELECT id, nombre FROM productos WHERE sku = ? FOR UPDATE');
    $buscar->execute([$sku]);
    $producto = $buscar->fetch();
    if (!$producto) {
      finalizarTransaccion($pdo, false);
      echo json_encode(['error' => 'El producto ya no existe en el inventario']);
      exit;
    }

    // Se borra primero el producto para que el trigger de `movimientos` no
    // intente ajustar el stock de una prenda que ya no existe (igual que sp_producto_eliminar).
    $eliminarProducto = $pdo->prepare('DELETE FROM productos WHERE id = ?');
    $productoEliminado = $eliminarProducto->execute([$producto['id']]) && $eliminarProducto->rowCount() === 1;
    $eliminarMovimientos = $pdo->prepare('DELETE FROM movimientos WHERE producto_id = ?');
    $movimientosEliminados = $eliminarMovimientos->execute([$producto['id']]);
    $eliminacionCorrecta = $productoEliminado && $movimientosEliminados;
    if ($eliminacionCorrecta) {
      finalizarTransaccion($pdo, true);
    } else {
      finalizarTransaccion($pdo, false);
      echo json_encode(['error' => 'No se pudo eliminar el producto']);
      exit;
    }
    echo json_encode(['ok' => true, 'msg' => "Se eliminó {$producto['nombre']} y su historial de movimientos"]);
  } catch (PDOException $e) {
    finalizarTransaccion($pdo, false);
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo eliminar el producto']);
  }
  exit;
}

if ($a === 'mover') {
  $tipo = ($d['tipo'] ?? '') === 'entrada' ? 'entrada' : 'venta';
  $cant = max(1, (int)($d['cantidad'] ?? 1));
  try {
    iniciarTransaccionSerializable($pdo);
    $s = $pdo->prepare("SELECT * FROM productos WHERE sku=? FOR UPDATE");
    $s->execute([trim($d['sku'] ?? '')]);
    $p = $s->fetch();
    if (!$p) { finalizarTransaccion($pdo, false); die(json_encode(['error'=>'Código no encontrado'])); }
    if ($tipo === 'venta' && $p['stock'] < $cant) { finalizarTransaccion($pdo, false); die(json_encode(['error'=>"Solo hay {$p['stock']} piezas de {$p['nombre']}"])); }
    // El stock lo ajusta el trigger de `movimientos` (igual que sp_movimiento_registrar);
    // actualizarlo aquí también lo descontaría dos veces.
    $insertarMovimiento = $pdo->prepare("INSERT INTO movimientos (producto_id,tipo,cantidad,precio_unitario,total) VALUES (?,?,?,?,?)");
    $movimientoCorrecto = $insertarMovimiento->execute([$p['id'], $tipo, $cant, $p['precio'], $cant * $p['precio']])
      && $insertarMovimiento->rowCount() === 1;
    if ($movimientoCorrecto) {
      finalizarTransaccion($pdo, true);
    } else {
      finalizarTransaccion($pdo, false);
      http_response_code(500);
      echo json_encode(['error'=>'No se pudo registrar el movimiento']);
      exit;
    }
  } catch (PDOException $e) {
    finalizarTransaccion($pdo, false);
    http_response_code(500);
    echo json_encode(['error'=>'No se pudo registrar el movimiento']);
    exit;
  }
  echo json_encode(['ok'=>true,'msg'=>($tipo==='venta'?'Venta registrada: ':'Ingreso registrado: ')."$cant × {$p['nombre']}"]);
  exit;
}
echo json_encode(['error'=>'Acción inválida']);

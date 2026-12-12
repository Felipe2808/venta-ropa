<?php
session_start();
if (empty($_SESSION['ok'])) { header('Location: login.php'); exit; }
require 'config.php';

$periodos = ['semana' => 'Esta semana', 'mes' => 'Este mes'];
$periodo = $_GET['periodo'] ?? 'semana';
if (!isset($periodos[$periodo])) { $periodo = 'semana'; }

$hoy = new DateTimeImmutable('today');
if ($periodo === 'mes') {
    $inicio = $hoy->modify('first day of this month');
    $fin = $inicio->modify('+1 month');
    $tituloPeriodo = 'Reporte mensual de ventas';
} else {
    $inicio = $hoy->modify('monday this week');
    $fin = $hoy->modify('+1 day');
    $tituloPeriodo = 'Reporte semanal de ventas';
}

$stmt = $pdo->prepare("SELECT m.fecha, p.sku, p.nombre, m.cantidad, m.precio_unitario, m.total
    FROM movimientos m
    LEFT JOIN productos p ON p.id = m.producto_id
    WHERE m.tipo = 'venta' AND m.fecha >= ? AND m.fecha < ?
    ORDER BY m.fecha DESC, m.id DESC");
$stmt->execute([$inicio->format('Y-m-d 00:00:00'), $fin->format('Y-m-d 00:00:00')]);
$ventas = $stmt->fetchAll();

$importeVendido = 0;
$piezasVendidas = 0;
foreach ($ventas as $venta) {
    $importeVendido += (float) $venta['total'];
    $piezasVendidas += (int) $venta['cantidad'];
}

$inventario = $pdo->query('SELECT sku, nombre, precio, stock, stock * precio AS valor FROM productos ORDER BY nombre')->fetchAll();
$piezasInventario = 0;
$valorInventario = 0;
foreach ($inventario as $fila) {
    $piezasInventario += (int) $fila['stock'];
    $valorInventario += (float) $fila['valor'];
}

function dinero(float $cantidad): string
{
    return '$' . number_format($cantidad, 2, '.', ',');
}

function estado_stock(int $stock): array
{
    if ($stock <= 0) { return ['Agotado', 'bajo']; }
    if ($stock <= 2) { return ['Pocas piezas', 'bajo']; }
    return ['Disponible', ''];
}
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reportes de la tienda</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head><body>
<?php $navLinks = ['index.php' => 'Inventario']; include 'header.php'; ?>
<main class="wrap">
  <section class="card">
    <div class="page-head">
      <div>
        <h2>Reportes de la tienda</h2>
        <p class="sub">Ventas del período e inventario actual en un solo reporte.</p>
      </div>
      <a class="btn teal no-print" href="index.php">Volver al inventario</a>
    </div>
    <form class="periodo" method="get">
      <label class="lbl" for="periodo">Período de ventas</label>
      <div class="periodo-row">
        <select id="periodo" name="periodo">
          <?php foreach ($periodos as $clave => $texto): ?>
            <option value="<?= htmlspecialchars($clave, ENT_QUOTES) ?>"<?= $clave === $periodo ? ' selected' : '' ?>><?= htmlspecialchars($texto, ENT_QUOTES) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn no-print" type="submit">Generar reporte</button>
      </div>
    </form>
  </section>

  <h3 class="section-title"><?= $tituloPeriodo ?></h3>
  <p class="section-sub">Del <?= $inicio->format('d/m/Y') ?> al <?= $fin->modify('-1 day')->format('d/m/Y') ?></p>

  <section class="stats">
    <div class="stat"><span>Importe vendido</span><b><?= dinero($importeVendido) ?></b></div>
    <div class="stat"><span>Piezas vendidas</span><b><?= $piezasVendidas ?></b></div>
    <div class="stat"><span>Registros de venta</span><b><?= count($ventas) ?></b></div>
  </section>

  <section class="card">
    <h2>Detalle de ventas</h2>
    <div class="scroll" style="margin-top:8px">
      <table class="tbl">
        <thead><tr><th>Fecha</th><th>Clave</th><th>Producto</th><th>Piezas</th><th>Precio unitario</th><th>Importe</th></tr></thead>
        <tbody>
          <?php if (!$ventas): ?>
            <tr class="empty"><td colspan="6">No hay ventas registradas en este período.</td></tr>
          <?php else: ?>
            <?php foreach ($ventas as $venta): ?>
              <tr>
                <td><?= htmlspecialchars($venta['fecha'], ENT_QUOTES) ?></td>
                <td><?= htmlspecialchars($venta['sku'] ?? '', ENT_QUOTES) ?></td>
                <td><?= htmlspecialchars($venta['nombre'] ?? '', ENT_QUOTES) ?></td>
                <td><?= (int) $venta['cantidad'] ?></td>
                <td><?= dinero((float) $venta['precio_unitario']) ?></td>
                <td><?= dinero((float) $venta['total']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <h3 class="section-title">Reporte de inventario actual</h3>
  <p class="section-sub">Existencias y valor calculados al <?= date('d/m/Y H:i') ?>.</p>

  <section class="stats">
    <div class="stat"><span>Piezas en inventario</span><b><?= $piezasInventario ?></b></div>
    <div class="stat accent"><span>Valor del inventario</span><b><?= dinero($valorInventario) ?></b></div>
    <div class="stat"><span>Productos</span><b><?= count($inventario) ?></b></div>
  </section>

  <section class="card">
    <h2>Detalle de inventario</h2>
    <div class="scroll" style="margin-top:8px">
      <table class="tbl">
        <thead><tr><th>Clave</th><th>Producto</th><th>Precio</th><th>Piezas</th><th>Valor</th><th>Existencias</th></tr></thead>
        <tbody>
          <?php if (!$inventario): ?>
            <tr class="empty"><td colspan="6">No hay productos en el inventario.</td></tr>
          <?php else: ?>
            <?php foreach ($inventario as $fila): [$estado, $clase] = estado_stock((int) $fila['stock']); ?>
              <tr>
                <td><?= htmlspecialchars($fila['sku'], ENT_QUOTES) ?></td>
                <td><?= htmlspecialchars($fila['nombre'], ENT_QUOTES) ?></td>
                <td><?= dinero((float) $fila['precio']) ?></td>
                <td><b class="<?= (int) $fila['stock'] <= 2 ? 'low' : '' ?>"><?= (int) $fila['stock'] ?></b></td>
                <td><?= dinero((float) $fila['valor']) ?></td>
                <td><span class="estado-stock <?= $clase ?>"><?= $estado ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <div class="actions-end no-print">
    <button class="btn" type="button" onclick="window.print()">Imprimir o guardar como PDF</button>
  </div>
</main>
</body></html>

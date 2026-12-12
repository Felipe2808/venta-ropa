<?php session_start(); if (empty($_SESSION['ok'])) { header('Location: login.php'); exit; } ?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Panel de tienda</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head><body class="etiquetas-body">
<?php $navLinks = ['usuarios.php' => 'Usuarios']; include 'header.php'; ?>
<main class="wrap">
  <section class="stats">
    <div class="stat"><span>Piezas en inventario</span><b id="piezas">0</b></div>
    <div class="stat accent"><span>Dinero en inventario</span><b id="valor">$0</b></div>
    <div class="stat"><span>Ventas de hoy</span><b id="hoy">$0</b></div>
  </section>

  <section class="panel">
    <div class="card">
      <div class="tabs">
        <button class="tab active" data-modo="venta">Venta</button>
        <button class="tab" data-modo="entrada">Ingreso</button>
      </div>
      <div id="reader"></div>
      <button class="btn ghost block" id="camBtn">Activar cámara</button>
      <div class="manual">
        <input id="sku" placeholder="o escribe el código (ej. BLU-001)">
        <button class="btn small" id="buscar">Buscar</button>
      </div>

      <div id="found" class="found hidden">
        <h3 id="fNombre"></h3>
        <p><span id="fPrecio"></span> · Stock: <b id="fStock"></b></p>
        <div class="qty"><button id="menos">−</button><input id="cant" type="number" value="1" min="1"><button id="mas">+</button></div>
        <button class="btn block" id="registrar">Registrar venta</button>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <h2>Inventario</h2>
        <a class="btn small" href="agregar_producto.php">+ Agregar producto</a>
      </div>
      <div class="chips" id="chips"></div>
      <p class="hint" id="conteo">Todas: 0 productos</p>
      <div class="scroll">
        <table class="tbl">
          <thead><tr><th>QR</th><th>Producto</th><th>Precio</th><th>Piezas</th><th>Valor</th><th>Acciones</th></tr></thead>
          <tbody id="tabla"></tbody>
        </table>
      </div>
      <button class="btn ghost block" id="qrBtn" style="margin-top:12px">Imprimir códigos QR</button>
    </div>
  </section>

  <section class="card">
    <h2>Últimos movimientos</h2>
    <div class="scroll" style="margin-top:8px">
      <table class="tbl">
        <thead><tr><th>Fecha</th><th>Tipo</th><th>Producto</th><th>Cant.</th><th>Total</th></tr></thead>
        <tbody id="movs"></tbody>
      </table>
    </div>
  </section>

  <section class="card reports">
    <div>
      <h2>Reportes</h2>
      <p class="sub">Consulta las ventas de la semana o del mes y revisa el inventario actual.</p>
    </div>
    <a class="btn" href="reportes.php">Generar reporte</a>
  </section>
</main>

<div class="modal-back hidden" id="qrModal">
  <div class="modal">
    <h3>Imprimir códigos QR</h3>
    <p class="sub">Selecciona un producto. Se imprimirán 6 etiquetas iguales con su QR y SKU.</p>
    <label class="lbl" for="qrSelect">Producto</label>
    <select id="qrSelect"></select>
    <div class="modal-actions">
      <button class="btn ghost" id="qrCancelar">Cancelar</button>
      <button class="btn" id="qrImprimir">Imprimir 6 etiquetas</button>
    </div>
  </div>
</div>

<div id="etiquetas" class="etiquetas"></div>
<div id="toast"></div>
<script src="app.js"></script>
</body></html>

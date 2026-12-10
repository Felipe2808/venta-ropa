<?php session_start(); if (empty($_SESSION['ok'])) { header('Location: login.php'); exit; } ?><!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Panel de tienda</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head><body>
<header class="top"><div class="brand"><span class="logo sm">✦</span> Mi Tienda</div>
  <a href="logout.php" class="link">Salir</a></header>

<main>
  <section class="stats">
    <div class="stat"><span>Piezas en inventario</span><b id="piezas">0</b></div>
    <div class="stat accent"><span>Dinero en inventario</span><b id="valor">$0</b></div>
    <div class="stat"><span>Ventas de hoy</span><b id="hoy">$0</b></div>
  </section>

  <section class="grid">
    <div class="card">
      <div class="tabs">
        <button class="tab active" data-modo="venta">🛍️ Venta</button>
        <button class="tab" data-modo="entrada">📦 Ingreso</button>
      </div>
      <div id="reader"></div>
      <button class="btn ghost" id="camBtn">📷 Activar cámara</button>
      <div class="manual"><input id="sku" placeholder="o escribe el código (ej. BLU-001)"><button class="btn small" id="buscar">Buscar</button></div>

      <div id="found" class="found hidden">
        <h3 id="fNombre"></h3>
        <p><span id="fPrecio"></span> · Stock: <b id="fStock"></b></p>
        <div class="qty"><button id="menos">−</button><input id="cant" type="number" value="1" min="1"><button id="mas">+</button></div>
        <button class="btn" id="registrar">Registrar venta</button>
      </div>
    </div>

    <div class="card">
      <h2>Inventario</h2>
      <div class="scroll"><table>
        <thead><tr><th>QR</th><th>Producto</th><th>Precio</th><th>Piezas</th><th>Valor</th></tr></thead>
        <tbody id="tabla"></tbody>
      </table></div>
      <button class="btn ghost" onclick="window.print()">🖨️ Imprimir códigos QR</button>
    </div>
  </section>

  <section class="card">
    <h2>Últimos movimientos</h2>
    <div class="scroll"><table>
      <thead><tr><th>Fecha</th><th>Tipo</th><th>Producto</th><th>Cant.</th><th>Total</th></tr></thead>
      <tbody id="movs"></tbody>
    </table></div>
  </section>
</main>
<div id="toast"></div>
<script src="app.js"></script>
</body></html>

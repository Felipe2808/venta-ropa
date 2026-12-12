<?php
session_start();
if (empty($_SESSION['ok'])) { header('Location: login.php'); exit; }
require 'config.php';
require 'categorias.php';

$sku = trim((string) ($_GET['sku'] ?? ''));
$producto = null;
if ($sku !== '') {
    $stmt = $pdo->prepare('SELECT * FROM productos WHERE sku = ?');
    $stmt->execute([$sku]);
    $producto = $stmt->fetch();
    if (!$producto) { header('Location: index.php'); exit; }
}
$categoriaActual = $producto ? categoria_de_sku($producto['sku']) : 'vestido';
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $producto ? 'Editar producto' : 'Agregar producto' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head><body>
<?php $navLinks = ['index.php' => 'Inventario']; include 'header.php'; ?>
<main class="wrap">
  <div class="card form-card">
    <h2><?= $producto ? 'Editar producto' : 'Agregar producto al inventario' ?></h2>
    <p class="sub"><?= $producto
        ? 'Actualiza los datos. Si cambias la categoría se genera una nueva clave y QR.'
        : 'Completa los datos. La clave y el código QR se generan automáticamente.' ?></p>

    <div class="alert err hidden" id="formErr"></div>

    <form id="productoForm">
      <?php if ($producto): ?><input type="hidden" name="sku" value="<?= htmlspecialchars($producto['sku'], ENT_QUOTES) ?>"><?php endif; ?>
      <div class="form-grid">
        <div>
          <label class="lbl" for="categoria">Categoría</label>
          <select id="categoria" name="categoria">
            <?php foreach (categorias_tienda() as $clave => $cat): ?>
              <option value="<?= htmlspecialchars($clave, ENT_QUOTES) ?>"<?= $clave === $categoriaActual ? ' selected' : '' ?>><?= htmlspecialchars($cat['singular'], ENT_QUOTES) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="lbl" for="nombre">Nombre o modelo</label>
          <input id="nombre" name="nombre" placeholder="Vestido Modelo 6" maxlength="80" required
                 value="<?= $producto ? htmlspecialchars($producto['nombre'], ENT_QUOTES) : '' ?>">
        </div>
        <div>
          <label class="lbl" for="precio">Precio de venta</label>
          <input id="precio" name="precio" type="number" step="0.01" min="0.01" placeholder="550.00" required
                 value="<?= $producto ? htmlspecialchars($producto['precio'], ENT_QUOTES) : '' ?>">
        </div>
        <div>
          <label class="lbl" for="stock">Existencias iniciales</label>
          <input id="stock" name="stock" type="number" step="1" min="0" placeholder="1" required
                 value="<?= $producto ? htmlspecialchars($producto['stock'], ENT_QUOTES) : '1' ?>">
        </div>
      </div>
      <div class="form-actions">
        <a class="btn teal" href="index.php">← Cancelar y volver al inventario</a>
        <button class="btn" type="submit"><?= $producto ? 'Guardar cambios' : 'Guardar y generar QR' ?></button>
      </div>
    </form>
  </div>
</main>
<script src="producto.js"></script>
</body></html>

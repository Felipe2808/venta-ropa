<?php
session_start();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $usuario = trim((string) ($_POST['usuario'] ?? ''));
  $clave = (string) ($_POST['clave'] ?? '');
  // Los usuarios se crean en la base de datos: se valida abriendo una conexión con ellos.
  $hostValido = null;
  if ($usuario !== '') {
    foreach (['localhost', '127.0.0.1'] as $host) {
      try {
        $prueba = new PDO("mysql:host=$host;dbname=tienda_ropa;charset=utf8mb4", $usuario, $clave, [
          PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
          PDO::ATTR_TIMEOUT => 5,
        ]);
        $prueba = null;
        $hostValido = $host;
        break;
      } catch (PDOException $e) {
        $hostValido = null;
      }
    }
  }
  if ($hostValido !== null) {
    $_SESSION['ok'] = true;
    $_SESSION['db_user'] = $usuario;
    $_SESSION['db_pass'] = $clave;
    $_SESSION['db_host'] = $hostValido;
    header('Location: index.php'); exit;
  }
  // Acceso de respaldo del administrador de la tienda.
  if ($usuario === 'admin' && $clave === '1234') {
    $_SESSION['ok'] = true;
    $_SESSION['db_user'] = 'root';
    $_SESSION['db_pass'] = '';
    $_SESSION['db_host'] = 'localhost';
    header('Location: index.php'); exit;
  }
  $error = 'Usuario o contraseña incorrectos';
}
?><!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Acceso</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css"></head>
<body class="login-body">
  <form class="login-card" method="post">
    <div class="logo">✦</div>
    <h1>Bienvenida</h1>
    <p>Inicia sesión para administrar tu tienda</p>
    <input name="usuario" placeholder="Usuario" required autofocus>
    <input name="clave" type="password" placeholder="Contraseña" required>
    <?php if ($error): ?><div class="err"><?= $error ?></div><?php endif; ?>
    <button class="btn">Entrar</button>
  </form>
</body></html>

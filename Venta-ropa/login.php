<?php
session_start();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (($_POST['usuario'] ?? '') === 'admin' && ($_POST['clave'] ?? '') === '1234') {
    $_SESSION['ok'] = true;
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

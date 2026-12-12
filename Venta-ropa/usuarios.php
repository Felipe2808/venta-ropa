<?php
session_start();
if (empty($_SESSION['ok'])) { header('Location: login.php'); exit; }
require 'config.php';

function mensaje_bd(Throwable $e): string
{
    $texto = $e->getMessage();
    $pos = strrpos($texto, ': ');
    return $pos !== false ? substr($texto, $pos + 2) : $texto;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'crear') {
            $validos = ['leer', 'agregar', 'actualizar', 'eliminar', 'crear', 'borrar', 'alterar', 'indice', 'referencias'];
            $opciones = implode(',', array_intersect($_POST['opciones'] ?? [], $validos));
            $stmt = $pdo->prepare('CALL sp_admin_usuario_crear(?, ?, ?, ?, ?)');
            $stmt->execute([
                trim((string) ($_POST['usuario'] ?? '')),
                $_POST['host'] ?? 'localhost',
                (string) ($_POST['clave'] ?? ''),
                $_POST['rol'] ?? 'ventas',
                $opciones,
            ]);
            $resultado = $stmt->fetch();
            $stmt->closeCursor();
            if (!$resultado || (int) $resultado['ok'] !== 1) {
                throw new RuntimeException($resultado['mensaje'] ?? 'No se pudo crear el usuario');
            }
            $_SESSION['flash'] = ['ok' => true, 'texto' => $resultado['mensaje']];
        } elseif ($accion === 'eliminar') {
            $stmt = $pdo->prepare('CALL sp_admin_usuario_eliminar(?, ?)');
            $stmt->execute([$_POST['usuario'] ?? '', $_POST['host'] ?? '']);
            $resultado = $stmt->fetch();
            $stmt->closeCursor();
            if (!$resultado || (int) $resultado['ok'] !== 1) {
                throw new RuntimeException($resultado['mensaje'] ?? 'No se pudo eliminar el usuario');
            }
            $_SESSION['flash'] = ['ok' => true, 'texto' => $resultado['mensaje']];
        }
    } catch (Throwable $e) {
        $_SESSION['flash'] = ['ok' => false, 'texto' => mensaje_bd($e)];
    }
    header('Location: usuarios.php');
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$cuenta = $pdo->query('SELECT CURRENT_USER()')->fetchColumn();
$usuarios = [];
try {
    $stmt = $pdo->query('CALL sp_admin_usuarios_listar()');
    $usuarios = $stmt->fetchAll();
    $stmt->closeCursor();
} catch (Throwable $e) {
    $usuarios = [];
}
$protegidos = ['root', 'mysql', 'mysql.sys', 'mysql.session', 'mysql.infoschema', 'mariadb.sys', 'public', 'healthcheck'];
$usuarios = array_values(array_filter($usuarios, static function ($usuario) use ($protegidos) {
    return !in_array(strtolower((string) $usuario['User']), $protegidos, true);
}));
$roles = ['admin' => 'Administrador', 'ventas' => 'Ventas', 'almacen' => 'Almacén', 'consulta' => 'Consulta', 'custom' => 'Personalizado'];
$permisos = [
    'leer' => 'Lectura', 'agregar' => 'Agregar datos', 'actualizar' => 'Actualizar datos',
    'eliminar' => 'Eliminar datos', 'crear' => 'Crear objetos', 'borrar' => 'Borrar objetos',
    'alterar' => 'Modificar estructura', 'indice' => 'Administrar índices', 'referencias' => 'Crear referencias',
];
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Usuarios MySQL</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head><body>
<?php $navLinks = []; include 'header.php'; ?>
<main class="wrap">
  <section class="card">
    <h2>Usuarios MySQL</h2>
    <p class="sub">Conectado como <?= htmlspecialchars(explode('@', (string) $cuenta)[0], ENT_QUOTES) ?></p>

    <?php if ($flash): ?>
      <div class="alert <?= $flash['ok'] ? 'ok' : 'err' ?>" style="margin-top:12px"><?= htmlspecialchars($flash['texto'], ENT_QUOTES) ?></div>
    <?php endif; ?>

    <form method="post" style="margin-top:14px">
      <input type="hidden" name="accion" value="crear">
      <div class="form-grid">
        <div>
          <label class="lbl" for="usuario">Usuario</label>
          <input id="usuario" name="usuario" placeholder="ej. vendedor_1" maxlength="80" required>
        </div>
        <div>
          <label class="lbl" for="host">Host</label>
          <select id="host" name="host">
            <option value="localhost" selected>localhost</option>
            <option value="127.0.0.1">127.0.0.1</option>
            <option value="%">%</option>
          </select>
        </div>
        <div class="full">
          <label class="lbl" for="clave">Contraseña</label>
          <input id="clave" name="clave" type="password" required>
        </div>
        <div class="full">
          <label class="lbl" for="rol">Rol</label>
          <select id="rol" name="rol">
            <?php foreach ($roles as $claveRol => $nombreRol): ?>
              <option value="<?= htmlspecialchars($claveRol, ENT_QUOTES) ?>"<?= $claveRol === 'ventas' ? ' selected' : '' ?>><?= htmlspecialchars($nombreRol, ENT_QUOTES) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <fieldset class="perms apagado" id="perms">
        <legend>Permisos personalizados</legend>
        <div class="perms-grid">
          <?php foreach ($permisos as $clavePermiso => $nombrePermiso): ?>
            <label class="perm">
              <input type="checkbox" name="opciones[]" value="<?= htmlspecialchars($clavePermiso, ENT_QUOTES) ?>" disabled>
              <?= htmlspecialchars($nombrePermiso, ENT_QUOTES) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>

      <button class="btn block" type="submit" style="margin-top:14px">Crear usuario MySQL</button>
    </form>
  </section>

  <section class="card">
    <h2>Usuarios existentes</h2>
    <div class="scroll" style="margin-top:8px">
      <table class="tbl">
        <thead><tr><th>Usuario</th><th>Host</th><th>Acción</th></tr></thead>
        <tbody>
          <?php if (!$usuarios): ?>
            <tr class="empty"><td colspan="3">Todavía no hay usuarios creados.</td></tr>
          <?php else: ?>
            <?php foreach ($usuarios as $usuario): ?>
              <tr>
                <td><?= htmlspecialchars($usuario['User'], ENT_QUOTES) ?></td>
                <td><?= htmlspecialchars($usuario['Host'], ENT_QUOTES) ?></td>
                <td>
                  <form method="post" onsubmit="return confirm('¿Eliminar el usuario <?= htmlspecialchars(addslashes($usuario['User']), ENT_QUOTES) ?>?')">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="usuario" value="<?= htmlspecialchars($usuario['User'], ENT_QUOTES) ?>">
                    <input type="hidden" name="host" value="<?= htmlspecialchars($usuario['Host'], ENT_QUOTES) ?>">
                    <button class="btn small" type="submit">Eliminar</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
<script>
  const rol = document.getElementById('rol');
  const perms = document.getElementById('perms');
  const casillas = perms.querySelectorAll('input[type="checkbox"]');
  const sincronizar = () => {
    const personalizado = rol.value === 'custom';
    perms.classList.toggle('apagado', !personalizado);
    casillas.forEach(c => c.disabled = !personalizado);
  };
  rol.addEventListener('change', sincronizar);
  sincronizar();
</script>
</body></html>

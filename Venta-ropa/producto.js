const form = document.getElementById('productoForm');
const cajaError = document.getElementById('formErr');
const boton = form.querySelector('button[type="submit"]');

form.onsubmit = async (e) => {
  e.preventDefault();
  const datos = Object.fromEntries(new FormData(form).entries());
  const accion = datos.sku ? 'editar_producto' : 'crear_producto';
  boton.disabled = true;
  cajaError.classList.add('hidden');
  try {
    const r = await fetch('api.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({a: accion, ...datos})
    });
    if (r.status === 401) { location = 'login.php'; return; }
    const res = await r.json();
    if (res.error) {
      cajaError.textContent = res.error;
      cajaError.classList.remove('hidden');
      boton.disabled = false;
      return;
    }
    location = 'index.php';
  } catch (err) {
    cajaError.textContent = 'No se pudo guardar el producto';
    cajaError.classList.remove('hidden');
    boton.disabled = false;
  }
};

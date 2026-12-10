let modo = 'venta', actual = null, scanner = null, ultimo = '', ultimoT = 0;
const $ = id => document.getElementById(id);
const money = n => '$' + Number(n).toLocaleString('es-MX', {minimumFractionDigits: 2});
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

async function api(a, d = {}) {
  const r = await fetch('api.php', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({a, ...d})});
  if (r.status === 401) location = 'login.php';
  return r.json();
}
function toast(msg, err) {
  const t = $('toast'); t.textContent = msg; t.className = 'show' + (err ? ' err' : '');
  setTimeout(() => t.className = '', 2600);
}

async function cargar() {
  const e = await api('estado');
  $('piezas').textContent = e.piezas;
  $('valor').textContent = money(e.valor);
  $('hoy').textContent = money(e.ventas_hoy);
  $('tabla').innerHTML = e.productos.map(p => `<tr class="${p.stock <= 2 ? 'low' : ''}">
    <td><div class="qr" id="qr-${esc(p.sku)}"></div><small>${esc(p.sku)}</small></td>
    <td>${esc(p.nombre)}</td><td>${money(p.precio)}</td><td><b>${p.stock}</b></td><td>${money(p.valor)}</td></tr>`).join('');
  e.productos.forEach(p => new QRCode($('qr-' + p.sku), {text: p.sku, width: 64, height: 64}));
  $('movs').innerHTML = e.movimientos.map(m => `<tr><td>${m.fecha}</td>
    <td><span class="pill ${m.tipo}">${m.tipo}</span></td><td>${esc(m.nombre)}</td><td>${m.cantidad}</td><td>${money(m.total)}</td></tr>`).join('')
    || '<tr><td colspan="5">Sin movimientos</td></tr>';
}

async function buscar(sku) {
  const r = await api('producto', {sku});
  if (r.error) { toast(r.error, true); $('found').classList.add('hidden'); actual = null; return; }
  actual = r.producto;
  $('fNombre').textContent = actual.nombre;
  $('fPrecio').textContent = money(actual.precio);
  $('fStock').textContent = actual.stock;
  $('cant').value = 1;
  $('found').classList.remove('hidden');
}

function setModo(m) {
  modo = m;
  document.querySelectorAll('.tab').forEach(t => t.classList.toggle('active', t.dataset.modo === m));
  $('registrar').textContent = m === 'venta' ? 'Registrar venta' : 'Ingresar al inventario';
}
document.querySelectorAll('.tab').forEach(t => t.onclick = () => setModo(t.dataset.modo));

$('camBtn').onclick = async () => {
  if (scanner) { await scanner.stop(); scanner = null; $('camBtn').textContent = '📷 Activar cámara'; return; }
  scanner = new Html5Qrcode('reader');
  try {
    await scanner.start({facingMode: 'environment'}, {fps: 10, qrbox: 220}, txt => {
      const now = Date.now();
      if (txt === ultimo && now - ultimoT < 2500) return;
      ultimo = txt; ultimoT = now; buscar(txt);
    });
    $('camBtn').textContent = '⏹ Detener cámara';
  } catch (e) { scanner = null; toast('No se pudo abrir la cámara', true); }
};
$('buscar').onclick = () => buscar($('sku').value);
$('sku').onkeydown = e => { if (e.key === 'Enter') buscar($('sku').value); };
$('mas').onclick = () => $('cant').value = +$('cant').value + 1;
$('menos').onclick = () => $('cant').value = Math.max(1, +$('cant').value - 1);

$('registrar').onclick = async () => {
  if (!actual) return;
  const r = await api('mover', {sku: actual.sku, tipo: modo, cantidad: +$('cant').value});
  if (r.error) return toast(r.error, true);
  toast('✓ ' + r.msg);
  await cargar(); await buscar(actual.sku);
};
cargar();

let modo = 'venta', actual = null, scanner = null, ultimo = '', ultimoT = 0;
let productos = [], categorias = {}, filtro = 'todas';
const $ = id => document.getElementById(id);
const money = n => '$' + Number(n).toLocaleString('es-MX', {minimumFractionDigits: 2});
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const NOMBRES = {vestido:'Vestidos', blusa:'Blusas', legging:'Leggings', bufanda:'Bufandas', otro:'Otros'};

async function api(a, d = {}) {
  const r = await fetch('api.php', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({a, ...d})});
  if (r.status === 401) location = 'login.php';
  return r.json();
}
function toast(msg, err) {
  const t = $('toast'); t.textContent = msg; t.className = 'show' + (err ? ' err' : '');
  setTimeout(() => t.className = '', 2600);
}

function pintarChips() {
  const items = [['todas', 'Todas', productos.length]].concat(
    Object.keys(NOMBRES).map(k => [k, NOMBRES[k], categorias[k] || 0])
  );
  $('chips').innerHTML = items.map(([clave, nombre, total]) =>
    `<button class="chip${filtro === clave ? ' active' : ''}" data-cat="${clave}">${nombre}<span>${total}</span></button>`
  ).join('');
  $('chips').querySelectorAll('.chip').forEach(b => b.onclick = () => { filtro = b.dataset.cat; pintarChips(); pintarTabla(); });
}

function pintarTabla() {
  const lista = filtro === 'todas' ? productos : productos.filter(p => p.categoria === filtro);
  $('conteo').textContent = (filtro === 'todas' ? 'Todas' : NOMBRES[filtro]) + ': ' + lista.length + ' producto' + (lista.length === 1 ? '' : 's');
  $('tabla').innerHTML = lista.map(p => `<tr>
    <td class="qr-cell"><div class="qr" id="qr-${esc(p.sku)}"></div><small>${esc(p.sku)}</small></td>
    <td>${esc(p.nombre)}</td>
    <td>${money(p.precio)}</td>
    <td><b class="${p.stock <= 2 ? 'low' : ''}">${p.stock}</b></td>
    <td>${money(p.valor)}</td>
    <td class="acciones"><button class="mini" data-editar="${esc(p.sku)}">Editar</button><button class="mini" data-eliminar="${esc(p.sku)}">Eliminar</button></td>
  </tr>`).join('') || '<tr class="empty"><td colspan="6">Sin productos en esta categoría</td></tr>';

  lista.forEach(p => { const el = $('qr-' + p.sku); if (el) new QRCode(el, {text: p.sku, width: 48, height: 48}); });
  $('tabla').querySelectorAll('[data-editar]').forEach(b => b.onclick = () => { location = 'agregar_producto.php?sku=' + encodeURIComponent(b.dataset.editar); });
  $('tabla').querySelectorAll('[data-eliminar]').forEach(b => b.onclick = () => eliminar(b.dataset.eliminar));
}

async function eliminar(sku) {
  const p = productos.find(x => x.sku === sku);
  if (!confirm('¿Eliminar ' + (p ? p.nombre + ' (' + sku + ')' : sku) + '? Se borrará también su historial.')) return;
  const r = await api('eliminar_producto', {sku});
  if (r.error) return toast(r.error, true);
  toast('✓ ' + r.msg);
  await cargar();
}

async function cargar() {
  const e = await api('estado');
  if (e.error) return toast(e.error, true);
  productos = e.productos;
  categorias = e.categorias || {};
  $('piezas').textContent = e.piezas;
  $('valor').textContent = money(e.valor);
  $('hoy').textContent = money(e.ventas_hoy);
  pintarChips();
  pintarTabla();
  $('movs').innerHTML = e.movimientos.map(m => `<tr><td>${esc(m.fecha)}</td>
    <td><span class="pill ${esc(m.tipo)}">${esc(m.tipo)}</span></td><td>${esc(m.nombre)}</td><td>${m.cantidad}</td><td>${money(m.total)}</td></tr>`).join('')
    || '<tr class="empty"><td colspan="5">Sin movimientos</td></tr>';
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
  if (scanner) { await scanner.stop(); scanner = null; $('camBtn').textContent = 'Activar cámara'; return; }
  scanner = new Html5Qrcode('reader');
  try {
    await scanner.start({facingMode: 'environment'}, {fps: 10, qrbox: 220}, txt => {
      const now = Date.now();
      if (txt === ultimo && now - ultimoT < 2500) return;
      ultimo = txt; ultimoT = now; buscar(txt);
    });
    $('camBtn').textContent = 'Detener cámara';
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

// ---------- Imprimir códigos QR ----------
$('qrBtn').onclick = () => {
  $('qrSelect').innerHTML = '<option value="">Selecciona un producto...</option>' +
    productos.map(p => `<option value="${esc(p.sku)}">${esc(p.nombre)} · ${esc(p.sku)}</option>`).join('');
  $('qrModal').classList.remove('hidden');
};
$('qrCancelar').onclick = () => $('qrModal').classList.add('hidden');
$('qrModal').onclick = e => { if (e.target === $('qrModal')) $('qrModal').classList.add('hidden'); };
$('qrImprimir').onclick = () => {
  const sku = $('qrSelect').value;
  if (!sku) return toast('Selecciona un producto', true);
  const p = productos.find(x => x.sku === sku);
  if (!p) return;
  $('etiquetas').innerHTML = Array.from({length: 6}, () =>
    `<div class="etiqueta"><h4>${esc(p.nombre)}</h4><div class="etiqueta-qr"></div><small>${esc(p.sku)}</small></div>`
  ).join('');
  $('etiquetas').querySelectorAll('.etiqueta-qr').forEach(el => new QRCode(el, {text: p.sku, width: 110, height: 110}));
  $('qrModal').classList.add('hidden');
  setTimeout(() => window.print(), 250);
};

cargar();

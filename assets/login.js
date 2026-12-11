const $ = s => document.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const cara = s => `<span class="cara" style="background-image:url(assets/personajes/${esc(s)}/idle.png)"></span>`;
const av = (e, m) => `<span class="av ${m ? 'marco-' + esc(m) : ''}">${e ? cara(e) : '<span>🙂</span>'}</span>`;
const ver = n => [1, 2, 3].forEach(i => $('#paso' + i).hidden = i !== n);

async function api(a, body, qs = '') {
  try {
    const r = await fetch(`api.php?a=${a}${qs}`, body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : {});
    return await r.json();
  } catch { return { error: 'No hay conexión. Revisa tu internet.' }; }
}

let elegido = null, pin = '';

async function buscar() {
  const codigo = $('#codigo').value.trim().toUpperCase();
  if (!codigo) return;
  const d = await api('grupo', null, '&codigo=' + encodeURIComponent(codigo));
  if (d.error) {   // un código guardado que ya no existe (p. ej. se reinició el grupo) llenaba el campo y no dejaba escribir el nuevo
    $('#err1').textContent = d.error; localStorage.removeItem('codigo'); ver(1);
    $('#codigo').value = ''; return $('#codigo').focus();
  }
  localStorage.setItem('codigo', codigo);
  $('#lista').innerHTML = d.alumnos.map(a =>
    `<button class="alumno" data-id="${a.id}" data-n="${esc(a.nombre)}" data-av="${esc(a.avatar)}" data-m="${esc(a.marco || '')}">${av(a.avatar, a.marco)}<b>${esc(a.nombre)}</b></button>`
  ).join('') || '<p>Este grupo aún no tiene alumnos.</p>';
  ver(2);
}

function pintarPin() { $('#puntos').textContent = '●'.repeat(pin.length) + '○'.repeat(4 - pin.length); }

async function tecla(k) {
  if (k === '⌫') pin = pin.slice(0, -1);
  else if (pin.length < 4) pin += k;
  $('#err3').textContent = '';
  pintarPin();
  if (pin.length < 4) return;
  const d = await api('entrar', { alumno: elegido.id, pin });
  if (d.ok) return location.href = 'mapa.php';
  $('#err3').textContent = d.error || 'No se pudo entrar';
  $('#puntos').classList.add('sacude');
  setTimeout(() => $('#puntos').classList.remove('sacude'), 400);
  pin = ''; pintarPin();
}

$('#sig').onclick = buscar;
$('#codigo').onkeydown = e => { if (e.key === 'Enter') buscar(); };   // sin devolver false: un onkeydown que devuelve false cancela la tecla (no dejaba escribir ni borrar)
$('#atras').onclick = () => ver(1);
$('#atras3').onclick = () => ver(2);
$('#lista').onclick = e => {
  const b = e.target.closest('.alumno');
  if (!b) return;
  elegido = { id: +b.dataset.id };
  $('#quien').innerHTML = av(b.dataset.av, b.dataset.m) + `<b>${esc(b.dataset.n)}</b>`;
  pin = ''; pintarPin(); $('#err3').textContent = '';
  ver(3);
};
$('#teclado').innerHTML = [1, 2, 3, 4, 5, 6, 7, 8, 9, '', 0, '⌫'].map(k => k === '' ? '<span></span>' : `<button type="button" data-k="${k}">${k}</button>`).join('');
$('#teclado').onclick = e => { const b = e.target.closest('button'); if (b) tecla(b.dataset.k); };

const guardado = localStorage.getItem('codigo');
if (guardado) { $('#codigo').value = guardado; buscar(); } else $('#codigo').focus();

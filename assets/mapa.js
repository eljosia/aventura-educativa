'use strict';
const $ = (s, r = document) => r.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const cara = s => `<span class="cara" style="background-image:url(assets/personajes/${esc(s)}/idle.png)"></span>`;
const av = (e, m, c = '') => `<span class="av ${m ? 'marco-' + esc(m) : ''} ${c}">${e ? cara(e) : '<span>🙂</span>'}</span>`;
addEventListener('contextmenu', e => e.preventDefault());   // sin menú de clic derecho en el juego
const pausa = ms => new Promise(r => setTimeout(r, ms));
const clamp = (v, a, b) => Math.max(a, Math.min(b, v));

let YO = window.YO;
let M = null;   // mundo (casillas, obstáculos, personajes)
let E = null;   // estado del alumno (posición, personajes con ayuda pendiente, tesoros hallados, brújula)

async function api(a, body, qs = '') {
  try {
    const r = await fetch(`api.php?a=${a}${qs}`, body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : {});
    const d = await r.json();
    if (d.salir) location.href = 'index.php';
    if (d.yo) setYo(d.yo);
    return d;
  } catch { return { error: 'No hay conexión. Revisa tu internet.' }; }
}

let infFin = 0, regenFin = 0, avisado = false;
const mmss = s => `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
const ico = (n, c = '') => `<img class="ico ${c}" src="assets/iconos/${n}.png" alt="">`;
function pintarVidas() {
  const el = $('#vidas');
  if (!el) return;
  const s = Math.ceil((infFin - Date.now()) / 1000), r = Math.ceil((regenFin - Date.now()) / 1000);
  el.classList.toggle('inf', s > 0);
  el.innerHTML = [0, 1, 2, 3, 4].map(i => ico(i < YO.vidas || s > 0 ? 'corazon' : 'corazon-vacio', 'corazon')).join('')
    + (s > 0 ? `<small>Ilimitadas ${mmss(s)}</small>` : YO.vidas < 5 && regenFin ? `<small>+1 en ${mmss(Math.max(0, r))}</small>` : '');
  if (regenFin && r <= 0 && YO.vidas < 5 && !avisado) { avisado = true; api('estado'); }   // el servidor ya recuperó una vida
}
setInterval(pintarVidas, 1000);

function setYo(y) {
  const prev = YO, cambio = !YO || YO.avatar !== y.avatar;
  YO = y;
  const pct = Math.round(100 * (y.xp - y.xp_ini) / (y.xp_sig - y.xp_ini));
  $('#hud-yo').innerHTML = `<div class="yo-cara">${av(y.avatar, y.marco)}<span class="nivel">${y.nivel}</span></div>
    <div class="yo-datos">
      <div class="fila"><b class="nombre">${esc(y.nombre)}</b><span class="pts" title="Monedas">🪙${y.puntos}</span>${y.estrellas ? `<span class="pts" title="Estrellas: por subir de nivel y por tesoros">${ico('estrella')}${y.estrellas}</span>` : ''}</div>
      <div class="xp" title="Experiencia"><i style="width:${pct}%"></i><em>Nivel ${y.nivel} · ${y.xp - y.xp_ini}/${y.xp_sig - y.xp_ini} XP</em></div>
      <div class="vidas" id="vidas"></div>
    </div>`;
  infFin = Date.now() + y.inf * 1000;
  regenFin = y.regen ? Date.now() + y.regen * 1000 : 0; avisado = false;
  if (prev && y.nivel > prev.nivel) setTimeout(() => toast(`🎉 ¡Subiste al nivel ${y.nivel}! Vidas recuperadas ❤️`), 400);
  pintarVidas();
  if (cambio && y.avatar) for (const p of ['idle', 'cheer0', 'cheer1', ...Array.from({ length: 8 }, (_, i) => 'walk' + i)]) img(poseSrc(y.avatar, p));
}

// ---------- Hoja inferior, avisos y confeti ----------
let fija = false;
const hojaAbierta = () => $('#hoja').classList.contains('abierta');
function abrir(html, f = false) {
  fija = f;
  $('#hoja').innerHTML = `<button class="cerrar" aria-label="Cerrar">✕</button>${html}`;
  $('#hoja').classList.add('abierta');
  $('#velo').classList.add('abierto');
  $('#hoja').scrollTop = 0;
}
// Voz de los personajes: mp3 por id de NPC en assets/voces; suena al abrir el diálogo, se corta al cerrarlo.
let vozOn = false, vozA = null;   // voces apagadas y botón #b-voz oculto (hidden en mapa.php). Para reactivarlas: quitar hidden y poner vozOn = localStorage.getItem('voz') === '1'
const pararVoz = () => { if (vozA) { vozA.pause(); vozA = null; } };
const decir = n => { pararVoz(); if (vozOn) { vozA = new Audio(`assets/voces/${n.voz}.mp3`); vozA.play().catch(() => {}); } };
let cerradoEn = 0;   // un doble toque en "Seguir explorando" no debe atravesar el diálogo y tocar el mapa (abría otro problema)
function cerrar() { pararVoz(); $('#hoja').classList.remove('abierta'); $('#velo').classList.remove('abierto'); cerradoEn = performance.now(); refrescarEstado(); }
$('#velo').onclick = () => { if (!fija) cerrar(); };
$('#hoja').addEventListener('click', e => { if (e.target.closest('.cerrar') || e.target.closest('[data-cerrar]')) cerrar(); });

function toast(t) {
  const el = document.createElement('div');
  el.className = 'toast'; el.textContent = t;
  document.body.append(el);
  setTimeout(() => el.remove(), 2600);
}
function confeti(x, y) {
  for (let i = 0; i < 14; i++) {
    const s = document.createElement('span');
    s.className = 'confeti'; s.textContent = ['⭐', '✨', '💛', '🌟'][i % 4];
    s.style.cssText = `left:${x}px;top:${y}px;--dx:${Math.random() * 180 - 90}px;--dy:${Math.random() * 160 - 130}px`;
    document.body.append(s);
    setTimeout(() => s.remove(), 1100);
  }
}

// ======================================================================
//  Imágenes y sprites
// ======================================================================
const imgs = new Map();
function img(src) { let i = imgs.get(src); if (!i) { i = new Image(); i.src = src; imgs.set(src, i); } return i; }
const listo = i => i.complete && i.naturalWidth > 0;
const poseSrc = (pj, p) => `assets/personajes/${pj}/${p}.png`;

// Los otros personajes reutilizan los sprites con otro color: se gira el matiz una sola vez y se guarda.
const matices = new Map();
function girarMatiz(px, grados) {
  const a = grados * Math.PI / 180, c = Math.cos(a), s = Math.sin(a);
  const m = [.213 + c * .787 - s * .213, .715 - c * .715 - s * .715, .072 - c * .072 + s * .928,
             .213 - c * .213 + s * .143, .715 + c * .285 + s * .140, .072 - c * .072 - s * .283,
             .213 - c * .213 - s * .787, .715 - c * .715 + s * .715, .072 + c * .928 + s * .072];
  for (let i = 0; i < px.length; i += 4) {
    const r = px[i], g = px[i + 1], b = px[i + 2];
    px[i] = clamp(r * m[0] + g * m[1] + b * m[2], 0, 255);
    px[i + 1] = clamp(r * m[3] + g * m[4] + b * m[5], 0, 255);
    px[i + 2] = clamp(r * m[6] + g * m[7] + b * m[8], 0, 255);
  }
}
function sprite(pj, pose, hue) {
  const im = img(poseSrc(pj, pose));
  if (!listo(im)) return null;
  if (!hue) return im;
  const k = pj + pose + hue;
  let c = matices.get(k);
  if (!c) {
    c = document.createElement('canvas'); c.width = im.naturalWidth; c.height = im.naturalHeight;
    const g = c.getContext('2d'); g.drawImage(im, 0, 0);
    const d = g.getImageData(0, 0, c.width, c.height); girarMatiz(d.data, hue); g.putImageData(d, 0, 0);
    matices.set(k, c);
  }
  return c;
}

const ARTE = 'assets/mapa/';   // dibujos propios del mapa (SVG)
const FUENTE_EMOJI = '"Segoe UI Emoji","Apple Color Emoji","Noto Color Emoji",sans-serif';
const emojis = new Map();
function emoji(e, tam) {   // tam en píxeles del mundo; se dibuja a la resolución real de la pantalla
  const k = e + tam + '|' + z * dpr;
  let c = emojis.get(k);
  if (!c) {
    const im = e.startsWith('assets/') ? img(e) : null;   // isla 2: dibujos SVG propios en vez de emojis
    if (im && !listo(im)) return emoji.vacio ??= document.createElement('canvas');
    const lado = Math.ceil(tam * 1.3 * z * dpr);
    c = document.createElement('canvas'); c.width = c.height = lado;
    const g = c.getContext('2d');
    g.font = `${Math.round(tam * z * dpr)}px ${FUENTE_EMOJI}`; g.textAlign = 'center'; g.textBaseline = 'middle';
    if (im) { const s = tam * z * dpr; g.drawImage(im, (lado - s) / 2, (lado - s) / 2, s, s); }
    else g.fillText(e, lado / 2, lado / 2 + tam * z * dpr * .05);
    emojis.set(k, c);
  }
  return c;
}

// ======================================================================
//  Mundo, pantalla y cámara
// ======================================================================
const T = 48;
const VEL = 3.9 * T;   // píxeles por segundo
let N = 50, fondo = null, dpr = 1, z = 1, VW = 0, VH = 0;
const cv = $('#cv'), cx = cv.getContext('2d');
const cam = { x: 0, y: 0 };
const yo = { px: 0, py: 0, ruta: [], izq: false, anda: false, t: 0, llegar: null, pasos: 0, fiesta: 0, bioma: '', cava: null };
const NOMBRE_BIOMA = { b: '🌲 Bosque Encantado', d: '🏜️ Desierto Dorado', v: '🌋 Volcán Ceniza', c: '🏰 Reino de las Nubes', p: '⛲ Plaza del Pueblo', n: 'Montañas Heladas', s: 'Selva Esmeralda', y: 'Playa Coral', k: 'Cueva de Cristal', h: '🏠 Casa' };

function ajustar() {
  dpr = Math.min(devicePixelRatio || 1, 2.5);
  z = clamp(Math.min(innerWidth, innerHeight) / (8 * T), .6, 2.2);   // siempre se ven unas 8 casillas en el lado corto
  cv.width = Math.round(innerWidth * dpr); cv.height = Math.round(innerHeight * dpr);
  VW = innerWidth / z; VH = innerHeight / z;
  emojis.clear();
}
addEventListener('resize', ajustar);

const hash = (x, y) => (((x * 73856093) ^ (y * 19349663)) >>> 0) % 1000 / 1000;
const tipoEn = (x, y) => parseInt(M.t[y * N + x], 16);   // un dígito hexadecimal por casilla
const libre = (x, y) => x >= 0 && y >= 0 && x < N && y < N && M.b[y * N + x] === '0';

function pintarFondo() {
  fondo = document.createElement('canvas'); fondo.width = fondo.height = N * T;
  const g = fondo.getContext('2d');
  const hsl = (h, s, l, v) => `hsl(${h},${s}%,${l + (v - .5) * 7}%)`;
  for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) {
    const t = tipoEn(x, y), v = hash(x, y), px = x * T, py = y * T;
    g.fillStyle = [hsl(104, 48, 62, v), hsl(40, 72, 75, v), hsl(8, 22, 33, v), hsl(245, 55, 86, v), hsl(36, 28, 80, v), hsl(32, 45, 62, v),
                   hsl(205, 75, 58, v), hsl(14, 92, 52, v), '', hsl(28, 45, 36, v),
                   hsl(200, 38, 95, v), hsl(138, 48, 36, v), hsl(48, 75, 84, v), hsl(266, 32, 30, v), hsl(30, 52, 60, v), hsl(22, 38, 26, v)][t];   // 14 piso y 15 pared del interior de las casas
    g.fillRect(px, py, T, T);
    if (t === 4) { g.strokeStyle = 'rgba(120,90,60,.18)'; g.lineWidth = 2; g.strokeRect(px + 1, py + 1, T - 2, T - 2); }
    else if (t === 5) { g.fillStyle = 'rgba(90,60,30,.18)'; g.fillRect(px + v * 30 + 4, py + hash(y, x) * 30 + 4, 4, 3); }
    else if (t === 14) { g.fillStyle = 'rgba(90,50,20,.22)'; g.fillRect(px, py + T - 3, T, 3); g.fillRect(px + (x % 2 ? 12 : 30), py, 2, T); }
    else if (t >= 10 && t <= 13) { g.fillStyle = ['rgba(120,170,210,.25)', 'rgba(0,60,20,.22)', 'rgba(150,110,50,.18)', 'rgba(210,170,255,.28)'][t - 10]; g.fillRect(px + v * 30 + 4, py + hash(y, x) * 30 + 4, 5, 3); }
    else if (t === 9) { g.fillStyle = 'rgba(0,0,0,.28)'; for (let i = 1; i < 4; i++) g.fillRect(px, py + i * 12 - 1, T, 2); }
    else if (t === 6 || t === 7) {   // orillas claras donde el agua o la lava tocan tierra
      g.fillStyle = t === 6 ? 'rgba(255,255,255,.35)' : 'rgba(255,230,120,.5)';
      for (const [dx, dy] of [[0, -1], [0, 1], [-1, 0], [1, 0]]) {
        const nx = x + dx, ny = y + dy;
        if (nx >= 0 && ny >= 0 && nx < N && ny < N && ![6, 7].includes(tipoEn(nx, ny))) {
          if (dx) g.fillRect(dx < 0 ? px : px + T - 5, py, 5, T); else g.fillRect(px, dy < 0 ? py : py + T - 5, T, 5);
        }
      }
      g.fillStyle = t === 6 ? 'rgba(255,255,255,.22)' : 'rgba(255,200,60,.35)';
      g.fillRect(px + v * 26 + 4, py + hash(y, x) * 30 + 6, 14, 3);
    }
  }
  g.font = `${T * .55}px ${FUENTE_EMOJI}`; g.textAlign = 'center'; g.textBaseline = 'middle';
  for (const [x, y, e] of M.deco) {
    const dx = (x + .5) * T + (hash(x, y) - .5) * 14, dy = (y + .5) * T + (hash(y, x) - .5) * 14;
    if (e.startsWith('assets/')) g.drawImage(img(e), dx - T * .3, dy - T * .3, T * .6, T * .6); else g.fillText(e, dx, dy);
  }
}

// ======================================================================
//  Rutas (A*): el personaje rodea agua, lava, árboles y personajes
// ======================================================================
const DIRS = [[1, 0], [-1, 0], [0, 1], [0, -1], [1, 1], [1, -1], [-1, 1], [-1, -1]];
function monton() {   // cola de prioridad mínima
  const a = [];
  return {
    get n() { return a.length; },
    push(f, k) { a.push([f, k]); let i = a.length - 1; while (i > 0) { const p = (i - 1) >> 1; if (a[p][0] <= a[i][0]) break; [a[p], a[i]] = [a[i], a[p]]; i = p; } },
    pop() {
      const t = a[0], u = a.pop();
      if (a.length) { a[0] = u; let i = 0; for (;;) { let m = i; const l = 2 * i + 1, r = l + 1; if (l < a.length && a[l][0] < a[m][0]) m = l; if (r < a.length && a[r][0] < a[m][0]) m = r; if (m === i) break; [a[m], a[i]] = [a[i], a[m]]; i = m; } }
      return t;
    },
  };
}
function buscarRuta(sx, sy, tx, ty) {
  if (sx === tx && sy === ty) return [];
  if (!libre(tx, ty)) return null;
  const g = new Float32Array(N * N).fill(Infinity), prev = new Int16Array(N * N).fill(-1), cerrado = new Uint8Array(N * N);
  const sk = sy * N + sx, tk = ty * N + tx, h = (x, y) => { const dx = Math.abs(x - tx), dy = Math.abs(y - ty); return dx + dy - .586 * Math.min(dx, dy); };
  const q = monton(); g[sk] = 0; q.push(h(sx, sy), sk);
  while (q.n) {
    const [, k] = q.pop();
    if (cerrado[k]) continue;
    cerrado[k] = 1;
    if (k === tk) break;
    const x = k % N, y = (k / N) | 0;
    for (const [dx, dy] of DIRS) {
      const nx = x + dx, ny = y + dy;
      if (!libre(nx, ny) || (dx && dy && (!libre(x + dx, y) || !libre(x, y + dy)))) continue;
      const nk = ny * N + nx, c = g[k] + (dx && dy ? 1.414 : 1);
      if (c < g[nk]) { g[nk] = c; prev[nk] = k; q.push(c + h(nx, ny), nk); }
    }
  }
  if (prev[tk] < 0) return null;
  const r = [];
  for (let k = tk; k !== sk; k = prev[k]) r.push([k % N, (k / N) | 0]);
  return r.reverse();
}
const casillaDe = () => [clamp(Math.floor(yo.px / T), 0, N - 1), clamp(Math.floor(yo.py / T), 0, N - 1)];
function cercana(tx, ty) {
  let mejor = null, md = 1e9;
  for (let r = 1; r <= 4 && !mejor; r++) for (let dy = -r; dy <= r; dy++) for (let dx = -r; dx <= r; dx++) {
    if (Math.max(Math.abs(dx), Math.abs(dy)) !== r || !libre(tx + dx, ty + dy)) continue;
    const d = Math.hypot(dx, dy);
    if (d < md) { md = d; mejor = [tx + dx, ty + dy]; }
  }
  return mejor;
}
function irA(tx, ty, llegar = null) {
  const [sx, sy] = casillaDe(), r = buscarRuta(sx, sy, tx, ty);
  if (!r) { toast('No puedo llegar hasta allá 🌊'); return false; }
  yo.ruta = r; yo.llegar = llegar;
  if (!r.length && llegar) { yo.llegar = null; llegar(); }
  return true;
}
const ALCANCE_CASA = 3.2;   // casillas desde las que se habla con el dueño de una casa o se entra a ella
function irAPersonaje(n) {
  const [sx, sy] = casillaDe();
  const alcance = n.tipo === 'casa' ? ALCANCE_CASA : 1.6;   // al dueño de una casa se le habla de lejitos, sin entrar a su casa
  if (Math.hypot(n.x - sx, n.y - sy) < alcance) { yo.ruta = []; yo.izq = n.x < sx; return hablar(n); }
  let mejor = null;
  const r0 = Math.ceil(alcance);
  for (let dy = -r0; dy <= r0; dy++) for (let dx = -r0; dx <= r0; dx++) {
    if ((dx || dy) && Math.hypot(dx, dy) < alcance - .01) {   // cualquier casilla alcanzable dentro del alcance; la más cercana a ti
      const r = buscarRuta(sx, sy, n.x + dx, n.y + dy);
      if (r && (!mejor || r.length < mejor.length)) mejor = r;
    }
  }
  if (!mejor) return toast('No puedo llegar hasta allá 🌊');
  yo.ruta = mejor;
  yo.llegar = () => { yo.izq = n.x < casillaDe()[0]; hablar(n); };
}

// ---------- Descubrimientos: el servidor dice qué grietas hay muy cerca; el tesoro se gana escarbando ----------
let explorando = false;
async function explorar(tx, ty) {
  if (explorando) return;
  explorando = true;
  const d = await api('explorar', { x: tx, y: ty });
  explorando = false;
  if (d.error) return;
  const nuevas = (d.grietas || []).filter(g => !E.grietas.some(v => v.x === g.x && v.y === g.y));
  E.grietas = d.grietas || [];
  if (nuevas.length) toast('🕳️ ¡Una grieta en el suelo! Tócala para escarbar');
}
const DURACION_CAVA = 2.4;   // segundos de animación
function irAGrieta(g) {
  yo.ruta = [];
  const llegar = () => { yo.cava = { g, t: 0 }; };
  if (libre(g.x, g.y)) return irA(g.x, g.y, llegar);
  const [sx, sy] = casillaDe();   // alguien construyó encima: se escarba desde una casilla de al lado (el servidor acepta hasta 1.6 casillas)
  let mejor = null;
  for (const [dx, dy] of DIRS) { const r = buscarRuta(sx, sy, g.x + dx, g.y + dy); if (r && (!mejor || r.length < mejor.length)) mejor = r; }
  if (!mejor) return toast('No puedo llegar hasta allá 🌊');
  yo.ruta = mejor; yo.llegar = llegar;
  if (!mejor.length) { yo.llegar = null; llegar(); }
}
async function terminarCava() {
  const g = yo.cava.g;
  const [tx, ty] = casillaDe(), d = await api('escarbar', { x: tx, y: ty });   // se manda dónde está parado, no dónde está la grieta
  yo.cava = null;
  if (d.error) return;
  for (const h of d.hallados || []) {
    E.hallados.push(h);
    E.grietas = E.grietas.filter(v => !(v.x === h.x && v.y === h.y));
    if (E.objetivo && E.objetivo.x === h.x && E.objetivo.y === h.y) E.objetivo = null;
    celebrar();
    const p = aPantalla(yo.px, yo.py - 60);
    confeti(p[0], p[1]);
    toast(h.estrella ? '⭐ ¡Encontraste una estrella!' : `🎁 ¡Tesoro! +${h.puntos} 🪙`);
  }
  if (!(d.hallados || []).length) { E.grietas = E.grietas.filter(v => v !== g); toast('Aquí ya no hay nada'); }
  brujula();
}
const aPantalla = (x, y) => [(x - cam.x) * z, (y - cam.y) * z];
function celebrar() { yo.fiesta = 1.5; }

// ---------- Exploración del mapa (se recuerda en este dispositivo) ----------
let explorado = new Uint8Array(N * N), expSucio = false;
const claveExp = () => 'exp' + YO.id + (M.isla > 1 ? 'i' + M.isla : '');
function cargarExp() {
  const s = localStorage.getItem(claveExp());
  if (s && s.length === N * N) explorado = Uint8Array.from(s, c => +c);
}
function marcarExp(tx, ty) {
  for (let y = Math.max(0, ty - 6); y <= Math.min(N - 1, ty + 6); y++) for (let x = Math.max(0, tx - 6); x <= Math.min(N - 1, tx + 6); x++)
    if (Math.hypot(x - tx, y - ty) <= 6 && !explorado[y * N + x]) { explorado[y * N + x] = 1; expSucio = true; }
}
setInterval(() => { if (expSucio) { localStorage.setItem(claveExp(), explorado.join('')); expSucio = false; } }, 3000);

function alPasarCasilla(tx, ty) {
  marcarExp(tx, ty);
  yo.pasos++;
  if (yo.pasos % 3 === 0 || !yo.ruta.length) explorar(tx, ty);
  const b = M.bio[ty * N + tx];
  if (b !== yo.bioma) {
    yo.bioma = b;
    const c = $('#cartel');
    c.textContent = NOMBRE_BIOMA[b]; c.classList.remove('ver'); void c.offsetWidth; c.classList.add('ver');
  }
  brujula();
}

function brujula() {
  const b = $('#brujula');
  if (!E.objetivo) return b.hidden = true;
  const [tx, ty] = casillaDe(), dx = E.objetivo.x - tx, dy = E.objetivo.y - ty;
  b.hidden = false;
  $('#flecha').style.transform = `rotate(${Math.atan2(dy, dx)}rad)`;
  $('#dist').textContent = Math.round(Math.hypot(dx, dy)) + ' pasos';
}

// ======================================================================
//  Bucle: movimiento y dibujo
// ======================================================================
function actualizar(dt) {
  moverMascota(dt); moverEstela(dt);
  if (yo.fiesta > 0) yo.fiesta -= dt;
  if (yo.cava) { yo.anda = false; if ((yo.cava.t += dt) >= DURACION_CAVA && !yo.cava.fin) { yo.cava.fin = true; terminarCava(); } return; }
  if (!yo.ruta.length) { yo.anda = false; return; }
  const [tx, ty] = yo.ruta[0], ox = (tx + .5) * T, oy = (ty + .5) * T;
  const dx = ox - yo.px, dy = oy - yo.py, d = Math.hypot(dx, dy), paso = VEL * dt;
  if (Math.abs(dx) > 1) yo.izq = dx < 0;
  yo.anda = true; yo.t += dt; yo.fiesta = 0;
  if (d <= paso) {
    yo.px = ox; yo.py = oy; yo.ruta.shift();
    alPasarCasilla(tx, ty);
    if (!yo.ruta.length) { yo.anda = false; const f = yo.llegar; yo.llegar = null; if (f) f(); }
  } else { yo.px += dx / d * paso; yo.py += dy / d * paso; }
}

const AURA = { plata: '#dfe6ee', oro: '#ffd34e', fuego: '#ff6a00', hielo: '#7fd3ff', neon: '#ff00e6', arcoiris: '#ffffff' };

function dibujar(ms) {
  cam.x = N * T <= VW ? (N * T - VW) / 2 : clamp(yo.px - VW / 2, 0, N * T - VW);
  cam.y = N * T <= VH ? (N * T - VH) / 2 : clamp(yo.py - VH / 2, 0, N * T - VH);
  cx.setTransform(1, 0, 0, 1, 0, 0);
  cx.fillStyle = '#234d3a'; cx.fillRect(0, 0, cv.width, cv.height);
  cx.setTransform(dpr * z, 0, 0, dpr * z, -cam.x * dpr * z, -cam.y * dpr * z);
  cx.imageSmoothingEnabled = false;
  const x0 = Math.max(0, Math.floor(cam.x)), y0 = Math.max(0, Math.floor(cam.y));
  const x1 = Math.min(N * T, Math.ceil(cam.x + VW)), y1 = Math.min(N * T, Math.ceil(cam.y + VH));
  cx.drawImage(fondo, x0, y0, x1 - x0, y1 - y0, x0, y0, x1 - x0, y1 - y0);
  cx.imageSmoothingEnabled = true;

  const mx = T * 3, vis = (x, y) => x > cam.x - mx && x < cam.x + VW + mx && y > cam.y - mx && y < cam.y + VH + mx;
  for (const c of CASA?.cel.values() || []) if (vis((c.x + .5) * T, (c.y + .5) * T)) cx.drawImage(bloqueImg(c.b), c.x * T, c.y * T, T, T);
  const mira = obra && (obra.modo === 'lugar' ? obra.lugar || cursor : cursor);
  if (mira) {   // casilla señalada y cómo quedaría lo que vas a poner
    cx.strokeStyle = '#fff'; cx.lineWidth = 3;
    if (obra.modo === 'lugar') cx.strokeRect(mira[0] * T + 2, mira[1] * T + 2, 2 * T - 4, 2 * T - 4);
    else {
      if (obra.modo === 'decor' && obra.sel > 0) { cx.globalAlpha = .55; cx.drawImage(bloqueImg(obra.sel), mira[0] * T, mira[1] * T, T, T); cx.globalAlpha = 1; }
      cx.strokeRect(mira[0] * T + 2, mira[1] * T + 2, T - 4, T - 4);
    }
  }
  const lista = [];
  for (const a of M.altos) {
    const x = (a[0] + (a[3] >= 2 ? 1 : .5)) * T, y = (a[1] + .95) * T;
    if (vis(x, y)) lista.push({ y, t: 0, a, x });
  }
  for (const n of M.npcs) { const x = (n.x + .5) * T, y = (n.y + .5) * T; if (vis(x, y)) lista.push({ y, t: 1, n, x }); }
  lista.push({ y: yo.py, t: 2 });
  if (YO.equipo?.mascota) lista.push({ y: mas.y, t: 3 });
  lista.sort((a, b) => a.y - b.y);

  // Marcas en el suelo: tesoros ya hallados, destello cercano y destino de la brújula
  for (const h of E.hallados) { const x = (h.x + .5) * T, y = (h.y + .5) * T; if (vis(x, y)) cx.drawImage(emoji(ARTE + 'estrella.svg', T * .55), x - T * .36, y - T * .36, T * .72, T * .72); }
  const pulso = .5 + .5 * Math.sin(ms / 260);
  const brillo = (p, grande) => {
    const x = (p.x + .5) * T, y = (p.y + .5) * T;
    if (!vis(x, y)) return;
    const r = T * (grande ? 1.3 : .9) * (.85 + .25 * pulso), gr = cx.createRadialGradient(x, y, 2, x, y, r);
    gr.addColorStop(0, 'rgba(255,245,160,.85)'); gr.addColorStop(1, 'rgba(255,245,160,0)');
    cx.fillStyle = gr; cx.beginPath(); cx.arc(x, y, r, 0, 7); cx.fill();
    cx.drawImage(emoji(ARTE + 'brillo.svg', T * .8), x - T * .5, y - T * .55, T, T);
  };
  for (const g of E.grietas) dibujarGrieta(g, ms);
  dibujarEstela();
  if (E.objetivo) brillo(E.objetivo, true);

  for (const o of lista) {
    if (o.t === 0) {
      const tam = o.a[3] * T, c = emoji(o.a[2], tam), l = tam * 1.3;
      cx.drawImage(c, o.x - l / 2, o.y - tam * .5 - l / 2, l, l);
    } else if (o.t === 1) dibujarNpc(o.n, ms);
    else if (o.t === 3) dibujarMascota();
    else dibujarJugador(ms);
  }
  if (obra?.modo === 'lugar' && (obra.lugar || cursor)) {   // la casa que vas a colocar, encima de todo
    const [hx, hy] = obra.lugar || cursor, tam = 2.4 * T, l = tam * 1.3;
    cx.globalAlpha = .7; cx.drawImage(emoji('assets/casa/casa.svg', tam), (hx + 1) * T - l / 2, (hy + 1.95) * T - tam * .5 - l / 2, l, l); cx.globalAlpha = 1;
  }
  if (CASA && !CASA.dentro) for (const h of CASA.casas) {   // cartel con el nombre al acercarte
    const x = (h.x + 1) * T, y = (h.y - .7) * T;   // sobre el techo, lejos del nombre del personaje que se para frente a la puerta
    if (Math.hypot(yo.px - x, yo.py - (h.y + 2) * T) > T * 4.5) continue;
    etiquetas.push([h.mia ? '🏠 Mi casa' : '🏠 ' + h.nombre, x, y, h.mia ? '#ffe27a' : '#fff']);
  }
  for (const [t, x, y, c] of etiquetas.splice(0)) pildora(t, x, y, c);
  if (yo.cava) dibujarPala(ms);
}

// Grieta: líneas oscuras en el suelo con un resplandor dorado que sale de dentro. Al escarbar se abre y levanta polvo.
function dibujarGrieta(g, ms) {
  const x = (g.x + .5) * T, y = (g.y + .5) * T + T * .1;
  if (x < cam.x - T * 2 || x > cam.x + VW + T * 2 || y < cam.y - T * 2 || y > cam.y + VH + T * 2) return;
  const k = yo.cava && yo.cava.g === g ? 1 + yo.cava.t / DURACION_CAVA * .7 : 1, pul = .5 + .5 * Math.sin(ms / 400);
  const gr = cx.createRadialGradient(x, y, 1, x, y, T * .7 * k);
  gr.addColorStop(0, `rgba(255,214,90,${.25 + .35 * pul})`); gr.addColorStop(1, 'rgba(255,214,90,0)');
  cx.fillStyle = gr; cx.beginPath(); cx.arc(x, y, T * .7 * k, 0, 7); cx.fill();
  const ramas = [[-1, -.2, -.5, .4], [1, .1, .6, -.3], [-.3, 1, .1, .6], [.4, -1, .5, -.55]];
  cx.lineCap = 'round'; cx.lineJoin = 'round';
  for (const [w, c] of [[5, '#2b1a0e'], [2, '#7a5530']]) {
    cx.strokeStyle = c; cx.lineWidth = w * k; cx.beginPath();
    for (const [ax, ay, bx, by] of ramas) {
      const l = T * .42 * k;
      cx.moveTo(x, y); cx.lineTo(x + ax * l * .5, y + ay * l * .5); cx.lineTo(x + ax * l * .6 + bx * l * .35, y + ay * l * .6 + by * l * .35); cx.lineTo(x + ax * l, y + ay * l);
    }
    cx.stroke();
  }
}

function dibujarPala(ms) {
  const { g, t } = yo.cava, x = (g.x + .5) * T, y = (g.y + .5) * T, golpe = Math.abs(Math.sin(t * Math.PI * 1.7));
  for (let i = 0; i < 7; i++) {   // polvo que sube
    const f = (t * 1.4 + i / 7) % 1, dx = Math.sin(i * 2.3) * T * .5 * f;
    cx.fillStyle = `rgba(150,110,70,${.6 * (1 - f)})`; cx.beginPath(); cx.arc(x + dx, y - f * T * .9, 3 + 5 * f, 0, 7); cx.fill();
  }
  cx.save(); cx.translate(x + T * .35, y - T * .25); cx.rotate(-.9 + golpe * 1.1);
  cx.drawImage(emoji(ARTE + 'pala.svg', T * .9), -T * .45, -T * .85, T * .9, T * .9);
  cx.restore();
}

function sombra(x, y, w) {
  cx.fillStyle = 'rgba(0,0,0,.25)'; cx.beginPath(); cx.ellipse(x, y, w, w * .35, 0, 0, 7); cx.fill();
}

function dibujarNpc(n, ms) {
  const x = (n.x + .5) * T, y = (n.y + .5) * T + T * .3;
  const hay = E.npcs[n.id];
  const im = sprite(n.sprite, hay ? 'think' : 'idle', n.hue);
  if (!im) return;
  const casa = n.tipo === 'casa', w = casa ? 64 : 54, h = casa ? 85 : 72, bob = hay ? Math.sin(ms / 300 + n.id) * 1.5 : 0;   // el dueño de una casa se dibuja del tamaño del jugador, con lo que lleva puesto
  sombra(x, y, casa ? 22 : 20);
  // la mascota del dueño se queda del lado contrario a quien se acerca
  const mi = casa && n.equipo?.mascota && accImg('mascota', n.equipo.mascota.clave);
  if (mi && listo(mi)) { cx.save(); cx.translate(x + (yo.px < x ? 36 : -36), y - 2 + Math.sin(ms / 400 + n.id) * 1.5); cx.drawImage(mi, -17, -27, 34, 34); cx.restore(); }
  cx.save(); cx.translate(x, y + bob);
  if (yo.px < x - T * .3) cx.scale(-1, 1);   // mira hacia el jugador
  if (casa) ponerAcc(cx, n.equipo, DETRAS, n.sprite);
  if (casa && n.marco) { cx.shadowColor = AURA[n.marco] || '#fff'; cx.shadowBlur = 14; }
  cx.drawImage(im, -w / 2, -h, w, h);
  cx.shadowBlur = 0;
  if (casa) ponerAcc(cx, n.equipo, DELANTE, n.sprite);
  cx.restore();
  if (hay) {   // globo "!" cuando necesita ayuda
    const by = y - h - 12 + Math.sin(ms / 220 + n.id) * 3;
    cx.fillStyle = '#ffc93c'; cx.strokeStyle = '#fff'; cx.lineWidth = 3;
    cx.beginPath(); cx.arc(x, by, 12, 0, 7); cx.fill(); cx.stroke();
    cx.fillStyle = '#7a4a00'; cx.font = 'bold 17px sans-serif'; cx.textAlign = 'center'; cx.textBaseline = 'middle'; cx.fillText('!', x, by + 1);
  }
  if (Math.hypot(yo.px - x, yo.py - y) < T * 3.2) etiquetas.push([n.nombre, x, y + (n.tipo === 'casa' ? 22 : 12), '#fff']);   // nombre cuando el jugador está cerca (el del dueño de una casa más abajo, para no tapar su mascota)
}
// Carteles con nombre: se pintan al final de cada cuadro para que ningún personaje ni casa los tape.
const etiquetas = [];
function pildora(t, x, y, color) {
  cx.font = 'bold 12px sans-serif'; cx.textAlign = 'center'; cx.textBaseline = 'middle';
  const tw = cx.measureText(t).width + 14;
  cx.fillStyle = 'rgba(0,0,0,.55)'; cx.beginPath(); cx.roundRect(x - tw / 2, y - 9, tw, 18, 9); cx.fill();
  cx.fillStyle = color; cx.fillText(t, x, y + 1);
}

function dibujarJugador(ms) {
  if (!YO.avatar) return;
  const pose = yo.fiesta > 0 ? (Math.floor(ms / 220) % 2 ? 'cheer1' : 'cheer0') : yo.anda ? 'walk' + (Math.floor(yo.t * 10) % 8) : 'idle';
  const im = sprite(YO.avatar, pose, 0) || sprite(YO.avatar, 'idle', 0);
  if (!im) return;
  const w = 64, h = 85, x = yo.px, y = yo.py + T * .3 + (yo.cava ? Math.abs(Math.sin(yo.cava.t * Math.PI * 1.7)) * 4 : 0);
  sombra(x, y, 22);
  cx.save(); cx.translate(x, y);
  if (yo.izq) cx.scale(-1, 1);
  ponerAcc(cx, YO.equipo, DETRAS, YO.avatar);
  if (YO.marco) { cx.shadowColor = AURA[YO.marco] || '#fff'; cx.shadowBlur = 14; }
  cx.drawImage(im, -w / 2, -h, w, h);
  cx.shadowBlur = 0;
  ponerAcc(cx, YO.equipo, DELANTE, YO.avatar);
  cx.restore();
}

// ======================================================================
//  Accesorios de la tienda (SVG en assets/accesorios/<ranura>/<clave>.svg dibujados sobre el personaje)
// ======================================================================
// Cada accesorio se "clava" por un punto de su dibujo (el SVG mide 100×100) en un punto del personaje:
//   ANC[ranura][clave] = [tamaño, ax, ay, desplazamiento x, y]  → tamaño = ancho en el juego del cuadro de 100 u. (el personaje mide 64 de ancho);
//   (ax, ay) = punto del dibujo que va sobre el punto de la ranura (la base del sombrero, el centro de los lentes, el cuello, el agarre de la mano).
const ANC = {
  cabeza: { corona: [40, 50, 76], chistera: [48, 50, 68], gorra: [50, 51, 68], paja: [50, 50, 68], hongo: [44, 50, 76], casco: [40, 50, 72], birrete: [46, 50, 70], calabaza: [42, 50, 80], loro: [36, 50, 84], estrella: [36, 50, 88], flor: [26, 50, 60, 8, 3], lazo: [28, 50, 62, 8, 1] },
  cara: { gafas: [28, 50, 50], sol: [27, 50, 53], buceo: [33, 50, 52], mascara: [27, 50, 50], curita: [18, 50, 51, 4, 6] },
  cuello: { liston: [30, 50, 46], bufanda: [30, 50, 46], cascabel: [26, 50, 40], collar: [30, 50, 44], llave: [28, 50, 32], amuleto: [28, 50, 30], medalla: [28, 50, 34], diamante: [28, 50, 28] },
  mano: { helado: [36, 50, 72], balon: [28, 24, 56], globo: [38, 50, 78], libro: [30, 30, 64], linterna: [38, 50, 66], mapa: [32, 26, 62], pocion: [30, 34, 64], cana: [46, 38, 70], telescopio: [36, 38, 66], arco: [42, 57, 50], escudo: [32, 24, 52], varita: [40, 28, 83], espada: [40, 50, 80], tridente: [46, 50, 66] },
  espalda: { mochila: [40, 50, 50], maleta: [38, 50, 50], tambor: [38, 50, 50], violin: [46, 50, 50], guitarra: [54, 50, 50], paracaidas: [56, 50, 56] },
};
// Puntos de cada ranura (respecto a los pies, el sprite se dibuja de 64×85) medidos sobre cada personaje:
// cabeza = donde se apoya el sombrero (línea de la frente), cara = entre los ojos, cuello = base del cuello, mano = puño derecho, espalda = centro de la espalda. k = ancho relativo de la cabeza.
const PUNTOS = {
  aventurero: { cabeza: [0, -52], cara: [.3, -41.3], cuello: [0, -29], mano: [15, -11], espalda: [-17, -34], k: 1 },
  aventurera: { cabeza: [.5, -51], cara: [.7, -41.7], cuello: [.5, -29], mano: [14, -10], espalda: [-17, -34], k: 1 },
  hombre: { cabeza: [.5, -52], cara: [.8, -41.3], cuello: [.5, -29], mano: [13, -10], espalda: [-17, -34], k: 1 },
  mujer: { cabeza: [.5, -52], cara: [.7, -41.7], cuello: [.5, -28], mano: [15, -10], espalda: [-17, -34], k: 1.02 },
  robot: { cabeza: [1, -53], cara: [1.3, -42.7], cuello: [1, -28], mano: [16, -12], espalda: [-17, -34], k: .88 },
  zombi: { cabeza: [1, -50], cara: [1.3, -41], cuello: [1, -29], mano: [15, -10], espalda: [-17, -34], k: 1 },
};
const accImg = (tipo, clave) => img(`assets/accesorios/${tipo}/${clave}.svg`);
const DETRAS = ['espalda'], DELANTE = ['cuello', 'cara', 'cabeza', 'mano'];
function ponerAcc(g, eq, ranuras, pj) {   // g ya está trasladado a los pies del personaje y espejado según hacia dónde mira
  const P = PUNTOS[pj] || PUNTOS.aventurero;
  for (const k of ranuras) {
    const a = eq?.[k];
    if (!a) continue;
    const im = accImg(k, a.clave), anc = ANC[k]?.[a.clave];
    if (!anc || !listo(im)) continue;
    const s = anc[0] * (k === 'cabeza' || k === 'cara' ? P.k : 1), [x, y] = P[k];
    g.drawImage(im, x + (anc[3] || 0) - anc[1] * s / 100, y + (anc[4] || 0) - anc[2] * s / 100, s, s);
  }
}

// Mascota: te sigue con un pequeño retraso y salta mientras caminas.
const mas = { x: 0, y: 0, der: false, mov: false, t: 0, listo: false };
function moverMascota(dt) {
  if (!YO.equipo?.mascota) { mas.listo = false; return; }
  const tx = yo.px + (yo.izq ? 34 : -34), ty = yo.py + 12;
  if (!mas.listo || Math.hypot(tx - mas.x, ty - mas.y) > T * 6) { mas.x = tx; mas.y = ty; mas.listo = true; }
  const ox = mas.x, oy = mas.y, k = 1 - Math.exp(-5 * dt);
  mas.x += (tx - mas.x) * k; mas.y += (ty - mas.y) * k;
  mas.mov = Math.hypot(mas.x - ox, mas.y - oy) > 8 * dt;
  if (Math.abs(mas.x - ox) > .05) mas.der = mas.x > ox;
  mas.t += dt;
}
function dibujarMascota() {
  const a = YO.equipo?.mascota, im = a && accImg('mascota', a.clave);
  if (!im || !listo(im)) return;
  const s = 34, salto = mas.mov ? Math.abs(Math.sin(mas.t * 12)) * 6 : Math.sin(mas.t * 2.5) * 1.2;
  sombra(mas.x, mas.y + 2, 10);
  cx.save(); cx.translate(mas.x, mas.y - 10 - salto);
  if (mas.der) cx.scale(-1, 1);
  cx.drawImage(im, -s / 2, -s / 2, s, s);
  cx.restore();
}

// Estela: partículas que quedan detrás al caminar.
const estela = [];
function moverEstela(dt) {
  const e = YO.equipo?.estela?.clave;
  if (e && yo.anda && (yo.sig = (yo.sig || 0) - dt) <= 0) {
    yo.sig = .1;
    estela.push({ x: yo.px + (Math.random() - .5) * 14, y: yo.py + T * .3, vx: (Math.random() - .5) * 18, vy: -12 - Math.random() * 14, v: 1, e, s: [12, 16, 20][Math.random() * 3 | 0] });
  }
  for (const p of estela) { p.x += p.vx * dt; p.y += p.vy * dt; p.v -= dt * 1.1; }
  while (estela.length && estela[0].v <= 0) estela.shift();
}
function dibujarEstela() {
  for (const p of estela) { const im = accImg('estela', p.e); if (!listo(im)) continue; cx.globalAlpha = clamp(p.v, 0, 1); cx.drawImage(im, p.x - p.s / 2, p.y - p.s / 2, p.s, p.s); }
  cx.globalAlpha = 1;
}

let ultimo = 0;
function bucle(ms) {
  const dt = Math.min(.05, (ms - ultimo) / 1000 || 0);
  ultimo = ms;
  actualizar(dt);
  dibujar(ms);
  requestAnimationFrame(bucle);
}

// ======================================================================
//  Toques y teclado
// ======================================================================
cv.addEventListener('click', e => {
  if (hojaAbierta() || yo.cava || performance.now() - cerradoEn < 500) return;
  const wx = cam.x + e.clientX / z, wy = cam.y + e.clientY / z;
  for (const g of E.grietas) if (Math.hypot(wx - (g.x + .5) * T, wy - (g.y + .5) * T) < T * .8) return irAGrieta(g);
  for (const n of M.npcs) {
    const nx = (n.x + .5) * T, ny = (n.y + .5) * T + T * .3;
    if (Math.abs(wx - nx) < T * .6 && wy > ny - 90 && wy < ny + 14) return irAPersonaje(n);
  }
  if (CASA?.dentro && Math.floor(wx / T) === PUERTA[0] && Math.floor(wy / T) === PUERTA[1]) return salirCasa();
  if (obra) return construir(Math.floor(wx / T), Math.floor(wy / T));
  for (const h of CASA?.casas || []) if (wx > h.x * T && wx < (h.x + 2) * T && wy > (h.y - .6) * T && wy < (h.y + 2) * T) return h.acceso ? irACasa(h) : hablarConDueno(h);
  let tx = clamp(Math.floor(wx / T), 0, N - 1), ty = clamp(Math.floor(wy / T), 0, N - 1);
  if (!libre(tx, ty)) { const c = cercana(tx, ty); if (!c) return; [tx, ty] = c; }
  irA(tx, ty);
});
cv.addEventListener('pointermove', e => { if (obra) cursor = [Math.floor((cam.x + e.clientX / z) / T), Math.floor((cam.y + e.clientY / z) / T)]; });
addEventListener('keydown', e => {
  const d = { ArrowUp: [0, -1], w: [0, -1], ArrowDown: [0, 1], s: [0, 1], ArrowLeft: [-1, 0], a: [-1, 0], ArrowRight: [1, 0], d: [1, 0] }[e.key];
  if (!d || hojaAbierta() || yo.cava) return;
  e.preventDefault();
  const [x, y] = casillaDe();
  if (libre(x + d[0], y + d[1])) irA(x + d[0], y + d[1]);
});

// ======================================================================
//  Personajes: diálogos y preguntas
// ======================================================================
function retrato(n) {
  const c = sprite(n.sprite, 'idle', n.hue);
  return c ? `<img class="retrato" alt="" src="${c.toDataURL ? c.toDataURL() : c.src}">` : '';
}
const cabeza = n => `<div class="npc">${retrato(n)}<div><b>${esc(n.nombre)}</b><span class="rol">${esc(n.rol)}</span></div></div>`;
const dialogo = (n, texto, extra = '') => abrir(`${cabeza(n)}<p class="globo">${esc(texto)}</p>${extra}<button class="btn grande sec" data-cerrar>Seguir explorando</button>`);

async function hablar(n, ayuda = 0) {
  const d = await api('hablar', { npc: n.id, ayuda });
  if (d.recargar) return location.reload();
  if (d.error) return dialogo(n, d.error);
  if (!ayuda && d.tipo !== 'espera' && d.tipo !== 'nada') decir(n);
  if (d.tipo === 'guia' || d.tipo === 'nada') return dialogo(n, d.texto);
  if (d.tipo === 'capitan') return capitan(n, d);
  if (d.tipo === 'espera') return dialogo(n, `¡Gracias por tu ayuda! Dame ${Math.max(1, Math.ceil(d.segundos / 60))} minuto(s) y quizá necesite algo más.`);
  if (d.tipo === 'lectura') {
    abrir(`${cabeza(n)}<p class="globo">${esc(d.texto)}</p><div class="dato">📖 <b>${esc(d.titulo)}</b></div>
      <button class="btn grande" id="leer">📖 Leer en voz alta</button><button class="btn grande sec" data-cerrar>Ahora no</button>`);
    $('#leer').onclick = () => verLectura(d.lectura, n);
    return;
  }
  problema(n, d);
}

// Capitán: viaje a la otra isla pagando monedas o ayudándolo con un reto (viaje gratis).
async function zarpar() {
  const r = await api('viajar');
  if (r.error) return abrir(`<p>${esc(r.error)}</p><button class="btn" data-cerrar>Cerrar</button>`);
  location.reload();
}
function capitan(n, d) {
  const botones = !d.ok ? `<div class="dato aviso">⛵ Necesitas <b>nivel ${d.nivel}</b> para viajar a ${esc(d.destino)}.</div>`
    : `<button class="btn grande" id="pagar">⛵ Viajar a ${esc(d.destino)}${d.costo ? ` · ${d.costo} 🪙` : ' · gratis'}</button>`
      + (d.costo ? '<button class="btn grande sec" id="ayudar">🧭 Ayudar al capitán y viajar gratis</button>' : '');
  abrir(`${cabeza(n)}<p class="globo">${esc(d.texto)}</p>${botones}<button class="btn grande sec" data-cerrar>Ahora no</button>`);
  if ($('#pagar')) $('#pagar').onclick = zarpar;
  if ($('#ayudar')) $('#ayudar').onclick = () => hablar(n, 1);
}

const CAT = { mate: '🧮 Mates', lenguaje: '📚 Lenguaje', logica: '🧩 Lógica', acertijo: '🦉 Acertijo' };
function problema(n, d) {
  if (d.cuenta) return cuaderno(n, d);
  abrir(`${cabeza(n)}<p class="globo">${esc(n.pide)}</p>
    <div class="pregunta"><span class="pill">${CAT[d.categoria]} · hasta ${d.pts} 🪙</span><h3>${esc(d.texto)}</h3></div>
    <div class="opciones">${d.opciones.map((o, i) => `<button class="opcion" data-i="${i}">${esc(o)}</button>`).join('')}</div><p class="error" id="msg"></p>`, true);
  const caja = $('#hoja .opciones');
  caja.onclick = async e => {
    const b = e.target.closest('.opcion');
    if (!b || b.disabled) return;
    const todas = [...caja.children];
    todas.forEach(x => x.disabled = true);
    const r = await api('responder', { opcion: +b.dataset.i });
    if (r.error) return abrir(`<p>${esc(r.error)}</p><button class="btn" data-cerrar>Cerrar</button>`);
    if (!r.final) {
      b.classList.add('mal');
      todas.forEach(x => { if (x !== b) x.disabled = false; });
      $('#msg').textContent = '¡Casi! Piénsalo otra vez (ganarás la mitad de los puntos).';
      return;
    }
    todas[r.correcta].classList.add('bien');
    if (!r.ok) b.classList.add('mal');
    cierre(r);
  };
}

// Pantalla final de un problema (opciones o cuenta): puntos, explicación, vidas y brújula.
function cierre(r) {
  E.npcs[r.npc] = false;
  if (r.ok) celebrar();
  if (r.objetivo) { E.objetivo = r.objetivo; brujula(); }
  const sinV = !r.ok && r.yo.vidas <= 0;
  $('#msg').insertAdjacentHTML('beforebegin', `<div class="dato ${r.ok ? '' : 'aviso'}"><b>${r.ok ? '¡Muy bien! Me ayudaste muchísimo 🎉' : 'Esta era difícil. ¡Gracias por intentarlo!'}</b>
    ${r.puntos ? `<br>+${r.puntos} 🪙` : ''}${r.tope ? '<br><small>Hoy ya ganaste muchos puntos con cuentas. ¡Prueba con otros personajes!</small>' : ''}
    <br><i>${esc(r.explicacion)}</i>${!r.ok && !r.yo.inf ? '<br>💔 Perdiste una vida.' : ''}${sinV ? '<br>😴 <b>¡Te quedaste sin vidas!</b> Lee una historia con atención para recuperarlas: habla con Clara en la plaza o con un lector.' : ''}${r.objetivo ? '<br>🧭 <b>¡Mira la brújula!</b> Te señala dónde hay un tesoro escondido.' : ''}</div>
    ${r.casa ? '<div class="dato">🏠 <b>¡Ya puedes entrar a su casa!</b> Toca la casa para pasar.</div>' : ''}
    ${r.viaje ? '<button class="btn grande" id="zarpar">⛵ ¡Zarpar gratis!</button>' : ''}<button class="btn grande ${r.viaje ? 'sec' : ''}" data-cerrar>Seguir explorando</button>`);
  if (r.viaje) $('#zarpar').onclick = zarpar;
  if (r.casa) cargarCasa();   // ahora esa casa deja entrar
  $('#msg').remove();
}

// Cuenta escrita como en un cuaderno cuadriculado. Suma, resta y multiplicación se escriben de derecha a izquierda (primero las unidades);
// la división, de izquierda a derecha. Se puede tocar una casilla para escribir en ella.
function cuaderno(n, d) {
  const { a, b, op, cols } = d.cuenta, div = op === '÷', A = String(a), B = String(b);
  const W = Math.max(A.length, B.length + 1, cols);
  const cel = (t = '') => `<span class="c">${t}</span>`;
  const fila = txt => [...txt.padStart(W)].map(c => cel(c.trim())).join('');
  const casillas = `<span class="rs">${Array.from({ length: cols }, (_, i) => `<button class="c" data-k="${i}"></button>`).join('')}</span>`;
  const hoja = div
    ? `<div class="cuaderno div"><div class="ln"><span class="pad" style="width:calc(var(--c) * ${B.length} + 4px)"></span><div class="ln" id="cresp">${cel().repeat(Math.max(0, A.length - cols))}${casillas}</div></div>
        <div class="ln"><div class="ln">${[...B].map(c => cel(c)).join('')}</div><div class="ln casa">${[...A].map(c => cel(c)).join('')}</div></div></div>`
    : `<div class="cuaderno"><div class="ln">${fila(A)}</div><div class="ln">${fila(op + B.padStart(W - 1))}</div><div class="raya"></div><div class="ln" id="cresp">${cel().repeat(W - cols)}${casillas}</div></div>`;
  abrir(`${cabeza(n)}<p class="globo">${esc(n.pide)}</p>
    <div class="pregunta"><span class="pill">${CAT.mate} · hasta ${d.pts} 🪙</span><h3>Resuelve la cuenta</h3></div>${hoja}
    <p class="error" id="msg"></p>
    <div class="tecl" id="teclado">${[1, 2, 3, 4, 5, 6, 7, 8, 9].map(k => `<button data-t="${k}">${k}</button>`).join('')}<button data-t="b">⌫</button><button data-t="0">0</button><button data-t="ok" class="ok">✔</button></div>`, true);
  const hs = [...$('#cresp').querySelectorAll('button.c')], val = Array(cols).fill(''), dir = div ? 1 : -1;
  let act = div ? 0 : cols - 1, ocupado = false;
  const valor = () => {
    const f = val.findIndex(x => x), l = val.map(x => !!x).lastIndexOf(true);
    return f < 0 || val.slice(f, l + 1).some(x => !x) ? null : +val.slice(f, l + 1).join('');
  };
  const pintar = () => { hs.forEach((h, i) => { h.textContent = val[i]; h.classList.toggle('act', i === act); }); $('#teclado .ok').disabled = valor() === null; };
  const tecla = async t => {
    if (ocupado) return;
    if (t === 'b') { if (!val[act]) act = clamp(act - dir, 0, cols - 1); val[act] = ''; }
    else if (t === 'ok') {
      const v = valor();
      if (v === null) return;
      ocupado = true;
      const r = await api('responder', { respuesta: v });
      if (r.error) return abrir(`<p>${esc(r.error)}</p><button class="btn" data-cerrar>Cerrar</button>`);
      if (!r.final) {
        ocupado = false; val.fill(''); act = div ? 0 : cols - 1;
        $('#cresp').classList.add('sacude'); setTimeout(() => $('#cresp')?.classList.remove('sacude'), 400);
        $('#msg').textContent = '¡Casi! Revisa tu cuenta otra vez (ganarás la mitad de los puntos).';
      } else {
        $('#teclado').remove();
        $('#cresp').classList.add(r.ok ? 'bien' : 'mal');
        cierre(r);
        return;
      }
    } else { val[act] = t; act = clamp(act + dir, 0, cols - 1); }
    pintar();
  };
  $('#hoja').onclick = e => {
    const k = e.target.closest('[data-k]'), t = e.target.closest('[data-t]');
    if (k) { act = +k.dataset.k; pintar(); } else if (t) tecla(t.dataset.t);
  };
  const teclas = e => {
    if (!$('#teclado')) return removeEventListener('keydown', teclas);
    if (/^\d$/.test(e.key)) tecla(e.key); else if (e.key === 'Backspace') tecla('b'); else if (e.key === 'Enter') tecla('ok');
  };
  addEventListener('keydown', teclas);
  pintar();
}

// ---------- Lectura en voz alta ----------
async function verLectura(id, n) {
  const d = await api('lectura', null, '&id=' + id);
  if (d.error) return abrir(`<p>${esc(d.error)}</p>`);
  abrir(`<h2>📖 ${esc(d.titulo)}</h2>
    <p>Lee el texto <b>en voz alta</b>. Voy a medir cuánto tardas. Al terminar, toca el botón.</p>
    <button class="btn grande" id="empezar">▶️ ¡Empezar a leer!</button>`, true);
  $('#empezar').onclick = () => {
    const t0 = Date.now();
    abrir(`<h2>📖 ${esc(d.titulo)}</h2>
      <div class="texto">${esc(d.texto).split(/\n\n+/).map(p => `<p>${p.replace(/\n/g, '<br>')}</p>`).join('')}</div>
      <button class="btn grande" id="fin">✅ ¡Ya terminé de leer!</button>`, true);
    $('#fin').onclick = () => preguntas(id, d, Math.round((Date.now() - t0) / 1000), n);
  };
}

function preguntas(id, d, segundos, n) {
  const resp = {};
  const ver = i => {
    const p = d.preguntas[i];
    abrir(`<div class="progreso"><i style="width:${(i / d.preguntas.length) * 100}%"></i></div>
      <p class="mini">Pregunta ${i + 1} de ${d.preguntas.length}</p>
      <h3>${esc(p.texto)}</h3>
      <div class="opciones">${p.ops.map(o => `<button class="opcion" data-o="${o.id}">${esc(o.texto)}</button>`).join('')}</div>`, true);
    $('#hoja').querySelector('.opciones').onclick = async e => {
      const b = e.target.closest('.opcion');
      if (!b) return;
      b.classList.add('elegida');
      resp[p.id] = +b.dataset.o;
      await pausa(300);
      if (i + 1 < d.preguntas.length) return ver(i + 1);
      const r = await api('lectura_enviar', { id, segundos, resp, npc: n?.id });
      if (r.error) return abrir(`<p>${esc(r.error)}</p><button class="btn" data-cerrar>Volver al mapa</button>`);
      if (n) E.npcs[n.id] = false;
      if (r.aprobado) celebrar();
      resultado(r);
    };
  };
  ver(0);
}

function resultado(d) {
  const est = d.pct >= 90 ? 3 : d.pct >= 70 ? 2 : d.pct >= 40 ? 1 : 0;
  const fallos = d.detalle.filter(x => !x.ok).map(x => `<li><b>${esc(x.texto)}</b><br>✔ ${esc(x.correcta)}${x.expl ? `<br><i>${esc(x.expl)}</i>` : ''}</li>`).join('');
  abrir(`<h2>${d.aprobado ? '¡Muy bien!' : '¡Casi lo logras!'}</h2>
    <div class="estrellas">${'⭐'.repeat(est)}${'☆'.repeat(3 - est)}</div>
    <p class="grande">${d.bien} de ${d.total} correctas (${d.pct}%)</p>
    ${d.ppm ? `<div class="dato">🗣️ Leíste a <b>${d.ppm}</b> palabras por minuto</div>` : d.muy_rapido ? '<div class="dato aviso">Parece que leíste muy rápido. La próxima vez léelo con calma y en voz alta.</div>' : ''}
    <p>${d.puntos ? `+${d.puntos} 🪙` : 'Esta vez no ganaste puntos nuevos.'}${d.vidas_ganadas ? ` · ❤️ +${d.vidas_ganadas}` : ''}</p>
    ${d.inf ? '<div class="dato">♾️ <b>¡Lectura perfecta! Vidas ilimitadas por 3 minutos.</b></div>' : d.aprobado ? (d.vidas_ganadas ? '' : '<div class="dato">Esta lectura ya la habías superado: releer no da vidas, pero sí práctica.</div>') : '<div class="dato aviso">💔 Perdiste una vida. Lee con calma y vuelve a intentarlo: ¡comprender el texto es la clave!</div>'}
    ${fallos ? `<details open><summary>Para repasar</summary><ul class="repaso">${fallos}</ul></details>` : ''}
    <button class="btn grande" data-cerrar>Seguir explorando</button>`, true);
}

// ======================================================================
//  Diario, minimapa y tienda
// ======================================================================
$('#b-diario').onclick = async () => {
  const d = await api('diario');
  const c = d.categorias || {};
  const fila = (ico, nom, k) => `<p>${ico} <b>${nom}:</b> ${c[k] ? `${c[k].bien} bien de ${c[k].total}` : 'aún nada'}</p>`;
  abrir(`<h2>🎒 Mi diario</h2>
    <p class="grande">🎁 Tesoros: <b>${d.tesoros}</b> de ${d.total_tesoros}</p>
    <p class="grande">🤝 Personajes ayudados: <b>${d.ayudados}</b> de ${d.total_npcs}</p>
    <p class="grande">📖 Lecturas: <b>${d.lecturas}</b></p>
    ${fila('🧮', 'Mates', 'mate')}${fila('📚', 'Lenguaje', 'lenguaje')}${fila('🧩', 'Lógica', 'logica')}${fila('🦉', 'Acertijos', 'acertijo')}
    <p class="mini">Los personajes con ❗ necesitan ayuda. Busca grietas 🕳️ en el suelo y escarba para hallar tesoros.</p>`);
};

$('#b-mapa').onclick = () => {
  abrir(`<h2>🗺️ Mapa de la isla</h2><canvas id="mini" width="300" height="300"></canvas>
    <p class="mini">Lo oscuro aún no lo has explorado. 🟡 = alguien necesita ayuda · ⭐ = tesoro hallado · 🔵 = tú</p>`);
  const c = $('#mini'), g = c.getContext('2d'), s = 300 / N;
  g.drawImage(fondo, 0, 0, c.width, c.height);
  g.fillStyle = 'rgba(15,25,30,.78)';
  for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) if (!explorado[y * N + x]) g.fillRect(x * s, y * s, s + .5, s + .5);
  g.textAlign = 'center'; g.textBaseline = 'middle';
  for (const n of M.npcs) if (explorado[n.y * N + n.x]) {
    g.fillStyle = E.npcs[n.id] ? '#ffc93c' : '#fff'; g.beginPath(); g.arc((n.x + .5) * s, (n.y + .5) * s, 4.5, 0, 7); g.fill();
    g.fillStyle = '#7a4a00'; g.font = 'bold 8px sans-serif'; g.fillText(E.npcs[n.id] ? '!' : '·', (n.x + .5) * s, (n.y + .55) * s);
  }
  g.font = '9px sans-serif';
  for (const h of E.hallados) g.drawImage(img(ARTE + 'estrella.svg'), (h.x + .5) * s - 5, (h.y + .5) * s - 5, 10, 10);
  const [px, py] = casillaDe();
  g.strokeStyle = '#fff'; g.lineWidth = 3; g.fillStyle = '#3a86ff'; g.beginPath(); g.arc((px + .5) * s, (py + .5) * s, 5, 0, 7); g.fill(); g.stroke();
};

// ---------- Tienda ----------
const TABS = [['avatar', 'assets/personajes/aventurero/idle.png', 'Personaje'], ['marco', '', 'Marco'], ['cabeza', 'assets/accesorios/cabeza/gorra.svg', 'Cabeza'], ['cara', 'assets/accesorios/cara/gafas.svg', 'Cara'], ['cuello', 'assets/accesorios/cuello/bufanda.svg', 'Cuello'], ['mano', 'assets/accesorios/mano/varita.svg', 'Mano'], ['espalda', 'assets/accesorios/espalda/mochila.svg', 'Espalda'], ['mascota', 'assets/accesorios/mascota/perro.svg', 'Mascota'], ['estela', 'assets/accesorios/estela/destellos.svg', 'Estela']];
const NINGUNO = '<svg class="emo" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5" fill="none" stroke="#b9b3a0" stroke-width="2.4"/><path d="M6 18L18 6" stroke="#b9b3a0" stroke-width="2.4" stroke-linecap="round"/></svg>';

// Vista previa del personaje con lo puesto y, si hay un artículo elegido, probándoselo.
function vistaPrevia(sel, intento = 0) {
  const c = $('#vista');
  if (!c) return;
  const g = c.getContext('2d'), eq = { ...(YO.equipo || {}) };
  let pj = YO.avatar, marco = YO.marco;
  if (sel?.tipo === 'avatar') pj = sel.clave;
  else if (sel?.tipo === 'marco') marco = sel.clave;
  else if (sel) eq[sel.tipo] = sel.id ? { clave: sel.clave } : undefined;
  g.clearRect(0, 0, c.width, c.height);
  const im = sprite(pj, 'idle', 0);
  const falta = Object.entries(eq).some(([t, a]) => a && !listo(accImg(t, a.clave)));
  if ((!im || falta) && intento < 20) setTimeout(() => $('#vista') === c && vistaPrevia(sel, intento + 1), 100);   // las imágenes aún cargan
  if (!im) return;
  const k = 1.75;
  g.save(); g.translate(c.width / 2, c.height - 14); g.scale(k, k);
  const dib = (t, dx, dy, s) => { const i = eq[t] && accImg(t, eq[t].clave); if (i && listo(i)) g.drawImage(i, dx - s / 2, dy - s / 2, s, s); };
  g.globalAlpha = .7; for (const [dx, dy, s] of [[-26, -4, 16], [-34, -16, 12], [-20, -24, 10]]) dib('estela', dx, dy, s); g.globalAlpha = 1;
  dib('mascota', -31, -13, 30);
  ponerAcc(g, eq, DETRAS, pj);
  if (marco) { g.shadowColor = AURA[marco] || '#fff'; g.shadowBlur = 14; }
  g.drawImage(im, -32, -85, 64, 85);
  g.shadowBlur = 0;
  ponerAcc(g, eq, DELANTE, pj);
  g.restore();
}

$('#b-tienda').onclick = async () => {
  const d = await api('tienda');
  let tab = 'cabeza', sel = null;
  const ninguno = t => ({ id: 0, tipo: t, clave: '', nombre: t === 'marco' ? 'Sin marco' : 'Nada', costo: 0, tengo: 1, emoji: '' });
  const puesto = it => it.tipo === 'avatar' ? YO.avatar === it.clave : it.tipo === 'marco' ? (YO.marco || '') === it.clave : it.id ? YO.equipo?.[it.tipo]?.clave === it.clave : !YO.equipo?.[it.tipo];
  const pintar = () => {
    const lista = [...(tab === 'avatar' ? [] : [ninguno(tab)]), ...d.items.filter(i => i.tipo === tab)];
    if (sel && sel.tipo !== tab) sel = null;
    const celda = it => `<button class="item ${sel === it ? 'sel' : ''} ${puesto(it) ? 'puesto' : ''}" data-i="${lista.indexOf(it)}" title="${esc(it.nombre)}">
      ${it.tipo === 'avatar' ? av(it.clave, null) : it.tipo === 'marco' ? (it.clave ? av(YO.avatar, it.clave) : '<span class="av">' + NINGUNO + '</span>') : (it.id ? `<img class="emo" src="assets/accesorios/${it.tipo}/${esc(it.clave)}.svg" alt="">` : NINGUNO)}
      <small>${it.id ? (it.tengo ? (puesto(it) ? '✔' : 'Tuyo') : '🪙 ' + it.costo) : (puesto(it) ? '✔' : 'Quitar')}</small></button>`;
    let info = '<p class="mini">Toca un artículo para probártelo</p>';
    if (sel) {
      const btn = !sel.tengo
        ? (YO.puntos >= sel.costo ? `<button class="btn" id="accion">Comprar 🪙 ${sel.costo}</button>` : `<p class="error">Te faltan ${sel.costo - YO.puntos} 🪙</p>`)
        : `<button class="btn" id="accion">${puesto(sel) && sel.id && sel.tipo !== 'avatar' ? 'Quitar' : 'Usar'}</button>`;
      info = `<p><b>${esc(sel.nombre)}</b></p>${btn}`;
    }
    abrir(`<h2>🛍️ Tienda <small class="mini">· tienes 🪙 ${YO.puntos}</small></h2>
      <div class="tienda"><div class="chips">${TABS.map(([k, ic, n]) => `<button class="chip ${k === tab ? 'on' : ''}" data-t="${k}">${ic ? `<img src="${ic}" alt="">` : ''}${n}</button>`).join('')}</div>
      <div class="tienda-top"><canvas id="vista" width="150" height="170"></canvas><div class="tienda-info">${info}</div></div>
      <div class="rejilla-items">${lista.map(celda).join('')}</div></div>`);
    vistaPrevia(sel);
    $('#hoja').querySelectorAll('.chip').forEach(b => b.onclick = () => { tab = b.dataset.t; sel = null; pintar(); });
    $('#hoja').querySelectorAll('.item').forEach(b => b.onclick = () => { sel = lista[+b.dataset.i]; pintar(); });
    $('#accion')?.addEventListener('click', async () => {
      const quitar = puesto(sel) && sel.id && sel.tipo !== 'avatar';
      if (!sel.tengo) {
        const r = await api('comprar', { id: sel.id });
        if (r.error) return toast(r.error);
        sel.tengo = 1;
        toast('🛍️ ¡Comprado!');
      }
      await api('equipar', quitar ? { id: 0, tipo: sel.tipo } : { id: sel.id, tipo: sel.tipo });
      pintar();
    });
  };
  pintar();
};

// ---------- Mi casa ----------
// Cada alumno puede construir UNA casa en el mapa (2x2 casillas, 50 🪙) donde quiera. Al tocarla se entra a su cuarto, que decora con bloques y muebles;
// los demás pueden entrar de visita (solo mirar). Entrar y salir recarga la página: el servidor cambia el mundo (isla 1000 + dueño).
let CASA = null;   // { dentro, bloques, cel: Map('x,y' -> {x,y,b}), casas: [{dueno,x,y,nombre,mia}], mio, costo, tengo }
let obra = null;   // { modo: 'decor' | 'tala' | 'lugar', sel (decor: 0 = quitar), lugar: [x,y], espera }; null = caminando
let cursor = null; // casilla bajo el mouse
const PUERTA = [6, 11];   // puerta de salida del cuarto
const bloqueImg = b => img(`assets/casa/${b}.svg`);
const solido = c => c.b !== 9 && c.b !== 12;   // la flor y la alfombra se pisan
const quitarAlto = (x, y) => { if (M.altos.some(a => a[0] === x && a[1] === y)) { M.altos = M.altos.filter(a => !(a[0] === x && a[1] === y)); M.b[y * N + x] = '0'; } };
function pintarBotonCasa() { $('#b-casa span:last-child').textContent = CASA.dentro ? (CASA.mio ? 'Decorar' : 'Irse') : 'Casa'; }
async function cargarCasa() {
  const d = await api('casa');
  if (d.error) return;
  for (const c of CASA?.cel.values() || []) M.b[c.y * N + c.x] = '0';
  for (const n of M.npcs) if (n.tipo === 'casa') M.b[n.y * N + n.x] = '0';
  const cel = new Map((d.celdas || []).map(c => [c.x + ',' + c.y, { x: +c.x, y: +c.y, b: +c.b }]));
  CASA = { ...d, cel, casas: d.casas || [] };
  for (const c of cel.values()) M.b[c.y * N + c.x] = solido(c) ? '1' : '0';
  if (!d.dentro) {
    for (const [x, y] of d.talados) quitarAlto(x, y);   // talado por otro alumno desde que se cargó el mapa
    for (const h of d.casas) if (!M.altos.some(a => a[0] === h.x && a[1] === h.y + 1 && a[2].includes('casa.svg'))) {   // casa nueva de un compañero
      M.altos.push([h.x, h.y + 1, 'assets/casa/casa.svg', 2.4]);
      for (const [i, j] of [[0, 0], [1, 0], [0, 1], [1, 1]]) M.b[(h.y + j) * N + h.x + i] = '1';
      img('assets/casa/casa.svg');
    }
    M.npcs = M.npcs.filter(n => n.tipo !== 'casa').concat(d.npcs);   // el dueño de cada casa, como personaje
    for (const n of d.npcs) { M.b[n.y * N + n.x] = '1'; for (const p of ['idle', 'think']) img(poseSrc(n.sprite, p)); }
  }
  for (const b in d.bloques) bloqueImg(b);
  pintarBotonCasa();
}
function pintarObra() {
  const o = obra, btn = (b, ic, txt, c = '') => `<button class="ob ${c}" data-b="${b}"><span>${ic}</span><small>${txt}</small></button>`;
  $('#obra').innerHTML = o.modo === 'decor'
    ? Object.entries(CASA.bloques).map(([k, [n, c]]) => `<button class="ob ${o.sel == k ? 'on' : ''}" data-b="${k}" title="${esc(n)}"><img src="assets/casa/${k}.svg" alt="${esc(n)}"><small>🪙${c}</small></button>`).join('')
      + btn(0, '⛏️', 'Quitar', o.sel === 0 ? 'on' : '') + btn('puerta', '🚪', 'Salir') + btn('fin', '✔', 'Listo', 'fin')
    : o.modo === 'tala' ? btn('tala', '🪓', 'Talar', 'on') + btn('lugar', '🏠', 'Casa') + btn('fin', '✔', 'Listo', 'fin')
    : btn('tala', '🪓', 'Talar') + `<button class="ob ${o.lugar ? 'fin' : ''}" data-b="ok" ${o.lugar ? '' : 'disabled'}><span>🏠</span><small>${CASA.tengo ? 'Mover' : '🪙' + CASA.costo}</small></button>` + btn('fin', '✕', 'Cancelar');
}
function empezarObra(modo) {
  obra = { modo, sel: 3, lugar: null, espera: false }; $('#obra').hidden = false; pintarObra();
  toast(modo === 'decor' ? '🛋️ Toca el cuarto para poner cosas' : modo === 'tala' ? '🪓 Toca un árbol o roca para talarlo' : '🏠 Toca el mapa donde quieres tu casa (2×2)');
}
function salirObra() { obra = null; $('#obra').hidden = true; }
async function confirmarCasa() {
  if (obra.espera || !obra.lugar) return;
  obra.espera = true;
  const r = await api('casa_construir', { x: obra.lugar[0], y: obra.lugar[1] });
  obra.espera = false;
  if (r.error) return toast(r.error);
  location.reload();
}
$('#obra').onclick = e => {
  const bt = e.target.closest('.ob');
  if (!bt || bt.disabled || !obra) return;
  const b = bt.dataset.b;
  if (b === 'fin') return salirObra();
  if (b === 'puerta') return salirCasa();
  if (b === 'ok') return confirmarCasa();
  if (b === 'tala' || b === 'lugar') { obra.modo = b; obra.lugar = null; toast(b === 'tala' ? '🪓 Toca un árbol o roca para talarlo' : '🏠 Toca el mapa donde quieres tu casa (2×2)'); }
  else obra.sel = +b;
  pintarObra();
};
async function entrarCasa(h) { const r = await api('casa_entrar', { dueno: h.dueno }); if (r.error) return toast(r.error); location.reload(); }
async function salirCasa() { await api('casa_salir', {}); location.reload(); }
// Sin acceso aún: la puerta se abre contestando la pregunta del dueño (su personaje, frente a la casa).
function hablarConDueno(h) {
  const n = M.npcs.find(n => n.tipo === 'casa' && n.dueno === h.dueno);
  if (!n) return toast('🔒 Todavía no hay nadie en la puerta. Vuelve en un rato');
  toast('🔒 Responde la pregunta de ' + h.nombre + ' para entrar');
  irAPersonaje(n);
}
// Caminar hasta estar a menos de ALCANCE_CASA del centro de la casa y entrar.
function irACasa(h) {
  const [sx, sy] = casillaDe(), cerca = (x, y) => Math.hypot(x + .5 - (h.x + 1), y + .5 - (h.y + 1)) < ALCANCE_CASA;
  if (cerca(sx, sy)) { yo.ruta = []; return entrarCasa(h); }
  let mejor = null;
  for (let y = h.y - 3; y <= h.y + 4; y++) for (let x = h.x - 3; x <= h.x + 4; x++) {
    if (!cerca(x, y)) continue;
    const r = buscarRuta(sx, sy, x, y);
    if (r && (!mejor || r.length < mejor.length)) mejor = r;
  }
  if (!mejor) return toast('No puedo llegar hasta allá 🌊');
  yo.ruta = mejor; yo.llegar = () => entrarCasa(h);
}
$('#b-casa').onclick = () => {
  if (!CASA) return toast('Cargando…');
  if (obra) return salirObra();
  if (hojaAbierta()) cerrar();
  if (CASA.dentro) return CASA.mio ? empezarObra('decor') : salirCasa();
  const mi = CASA.casas.find(c => c.mia);
  if (!mi && YO.nivel < CASA.nivel) return toast(`🔒 La casa se desbloquea en el nivel ${CASA.nivel} (vas en el ${YO.nivel})`);
  if (!mi) return empezarObra('lugar');
  abrir(`<h2>🏠 Tu casa</h2><button class="btn grande" id="c-ir">🏠 Entrar</button><button class="btn grande sec" id="c-mover">📦 Mover la casa (gratis)</button><button class="btn grande sec" id="c-tala">🪓 Talar para despejar terreno</button><button class="btn grande sec" data-cerrar>Cerrar</button>`);
  $('#c-ir').onclick = () => { cerrar(); irACasa(mi); };
  $('#c-mover').onclick = () => { cerrar(); empezarObra('lugar'); };
  $('#c-tala').onclick = () => { cerrar(); empezarObra('tala'); };
};
async function construir(x, y) {
  if (x < 0 || y < 0 || x >= N || y >= N || obra.espera) return;
  if (obra.modo === 'lugar') { obra.lugar = [x, y]; return pintarObra(); }
  if (obra.modo === 'tala') {   // árboles y rocas sueltos (no edificios, casas ni la fuente); desaparecen para todos
    const a = M.altos.find(a => a[0] === x && a[1] === y);
    if (!a || a[3] >= 2 || (x === 25 && y === 24)) return toast('Aquí no hay nada que talar');
    obra.espera = true;
    const r = await api('talar', { x, y });
    obra.espera = false;
    if (r.error) return toast(r.error);
    quitarAlto(x, y); confeti(((x + .5) * T - cam.x) * z, ((y + .5) * T - cam.y) * z);
    return;
  }
  if (x < 1 || y < 1 || x > 10 || y > 10) return;   // decorar: solo el piso del cuarto
  const k = x + ',' + y, c = CASA.cel.get(k), sel = obra.sel;
  if ((c?.b || 0) === sel) return;
  if (x >= 5 && x <= 7 && y >= 9) return toast('Deja libre el paso hasta la puerta');
  const [px, py] = casillaDe();
  if (sel && px === x && py === y) return toast('Estás parado ahí 😄');
  obra.espera = true;
  const r = await api('casa_poner', { x, y, b: sel });
  obra.espera = false;
  if (r.error) return toast(r.error);
  if (sel) { const n = { x, y, b: sel }; CASA.cel.set(k, n); M.b[y * N + x] = solido(n) ? '1' : '0'; }
  else { CASA.cel.delete(k); M.b[y * N + x] = '0'; }
  if (obra) pintarObra();
}

const pintarVoz = () => { $('#b-voz').classList.toggle('off', !vozOn); };
$('#b-voz').onclick = () => { vozOn = !vozOn; localStorage.setItem('voz', vozOn ? '1' : '0'); if (!vozOn) pararVoz(); pintarVoz(); };
pintarVoz();
$('#b-salir').onclick = async () => { await api('salir', {}); location.href = 'index.php'; };

// ======================================================================
//  Elegir personaje (primera vez)
// ======================================================================
async function elegirPersonaje() {
  const d = await api('tienda');
  const libres = d.items.filter(i => i.tipo === 'avatar' && i.tengo);
  abrir(`<h2>¡Elige tu personaje!</h2><p>Podrás cambiarlo cuando quieras en la tienda 🛍️ (y desbloquear más con tus 🪙).</p>
    <div class="pjs">${libres.map(i => `<button class="pj" data-id="${i.id}"><img src="assets/personajes/${esc(i.clave)}/idle.png" alt=""><b>${esc(i.nombre)}</b></button>`).join('')}</div>`, true);
  $('#hoja .cerrar').remove();
  $('#hoja .pjs').onclick = async e => {
    const b = e.target.closest('.pj');
    if (!b) return;
    await api('equipar', { id: +b.dataset.id });
    cerrar();
    celebrar();
    toast('¡Listo! Toca el mapa para caminar 👆');
  };
}

// ======================================================================
//  Inicio
// ======================================================================
async function refrescarEstado() {
  if (!E) return;
  const e = await api('estado');
  if (e.error) return;
  E.npcs = e.npcs; E.objetivo = e.objetivo; E.hallados = e.hallados;
  if (!obra) cargarCasa();   // lo que construyen los compañeros
  brujula();
}
setInterval(() => { if (!hojaAbierta() && !yo.ruta.length) refrescarEstado(); }, 60000);   // los personajes vuelven a pedir ayuda

async function iniciar() {
  setYo(YO);
  ajustar();
  const [mu, es] = await Promise.all([api('mundo'), api('estado')]);
  if (mu.error || es.error) return abrir(`<p>${esc(mu.error || es.error)}</p>`);
  M = mu.mundo; N = M.n; E = es; E.grietas = [];
  M.b = M.b.split('');   // casillas editables: los bloques construidos las cierran o abren
  await cargarCasa();
  explorado = new Uint8Array(N * N);
  cargarExp();
  for (const n of M.npcs) for (const p of ['idle', 'think']) img(poseSrc(n.sprite, p));
  for (const f of ['estrella', 'brillo', 'pala']) img(ARTE + f + '.svg');
  for (const a of [...M.altos, ...M.deco]) if (a[2].startsWith('assets/')) img(a[2]);
  await Promise.all([...imgs.values()].map(i => (i.decode ? i.decode().catch(() => {}) : Promise.resolve())));
  pintarFondo();
  yo.px = (E.pos.x + .5) * T; yo.py = (E.pos.y + .5) * T;
  yo.bioma = M.bio[E.pos.y * N + E.pos.x];
  marcarExp(E.pos.x, E.pos.y);
  brujula();
  requestAnimationFrame(bucle);
  if (!YO.avatar) elegirPersonaje();
  else if (!localStorage.getItem('ayuda2')) { toast('👆 Toca el mapa para caminar. ¡Ayuda a los que tienen ❗!'); localStorage.setItem('ayuda2', '1'); }
}
iniciar();

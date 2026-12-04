'use strict';
const $ = (s, r = document) => r.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const cara = s => `<span class="cara" style="background-image:url(assets/personajes/${esc(s)}/idle.png)"></span>`;
const av = (e, m, c = '') => `<span class="av ${m ? 'marco-' + esc(m) : ''} ${c}">${e ? cara(e) : '<span>🙂</span>'}</span>`;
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
    + (s > 0 ? `<small>Ilimitadas ${mmss(s)}</small>` : YO.vidas < 5 && regenFin ? `<small>Todas en ${mmss(Math.max(0, r))}</small>` : '');
  if (regenFin && r <= 0 && YO.vidas < 5 && !avisado) { avisado = true; api('estado'); }   // el servidor ya las regeneró
}
setInterval(pintarVidas, 1000);

function setYo(y) {
  const prev = YO, cambio = !YO || YO.avatar !== y.avatar;
  YO = y;
  const pct = Math.round(100 * (y.xp - y.xp_ini) / (y.xp_sig - y.xp_ini));
  $('#hud-yo').innerHTML = `<div class="yo-cara">${av(y.avatar, y.marco)}<span class="nivel">${y.nivel}</span></div>
    <div class="yo-datos">
      <div class="fila"><b class="nombre">${esc(y.nombre)}</b><span class="pts">${ico('estrella')}${y.puntos}</span></div>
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
function cerrar() { $('#hoja').classList.remove('abierta'); $('#velo').classList.remove('abierto'); refrescarEstado(); }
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

const FUENTE_EMOJI = '"Segoe UI Emoji","Apple Color Emoji","Noto Color Emoji",sans-serif';
const emojis = new Map();
function emoji(e, tam) {   // tam en píxeles del mundo; se dibuja a la resolución real de la pantalla
  const k = e + tam + '|' + z * dpr;
  let c = emojis.get(k);
  if (!c) {
    const lado = Math.ceil(tam * 1.3 * z * dpr);
    c = document.createElement('canvas'); c.width = c.height = lado;
    const g = c.getContext('2d');
    g.font = `${Math.round(tam * z * dpr)}px ${FUENTE_EMOJI}`; g.textAlign = 'center'; g.textBaseline = 'middle';
    g.fillText(e, lado / 2, lado / 2 + tam * z * dpr * .05);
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
const yo = { px: 0, py: 0, ruta: [], izq: false, anda: false, t: 0, llegar: null, pasos: 0, fiesta: 0, bioma: '' };
const NOMBRE_BIOMA = { b: '🌲 Bosque Encantado', d: '🏜️ Desierto Dorado', v: '🌋 Volcán Ceniza', c: '🏰 Reino de las Nubes', p: '⛲ Plaza del Pueblo' };

function ajustar() {
  dpr = Math.min(devicePixelRatio || 1, 2.5);
  z = clamp(Math.min(innerWidth, innerHeight) / (8 * T), .6, 2.2);   // siempre se ven unas 8 casillas en el lado corto
  cv.width = Math.round(innerWidth * dpr); cv.height = Math.round(innerHeight * dpr);
  VW = innerWidth / z; VH = innerHeight / z;
  emojis.clear();
}
addEventListener('resize', ajustar);

const hash = (x, y) => (((x * 73856093) ^ (y * 19349663)) >>> 0) % 1000 / 1000;
const tipoEn = (x, y) => +M.t[y * N + x];
const libre = (x, y) => x >= 0 && y >= 0 && x < N && y < N && M.b[y * N + x] === '0';

function pintarFondo() {
  fondo = document.createElement('canvas'); fondo.width = fondo.height = N * T;
  const g = fondo.getContext('2d');
  const hsl = (h, s, l, v) => `hsl(${h},${s}%,${l + (v - .5) * 7}%)`;
  for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) {
    const t = tipoEn(x, y), v = hash(x, y), px = x * T, py = y * T;
    g.fillStyle = [hsl(104, 48, 62, v), hsl(40, 72, 75, v), hsl(8, 22, 33, v), hsl(245, 55, 86, v), hsl(36, 28, 80, v), hsl(32, 45, 62, v),
                   hsl(205, 75, 58, v), hsl(14, 92, 52, v), '', hsl(28, 45, 36, v)][t];
    g.fillRect(px, py, T, T);
    if (t === 4) { g.strokeStyle = 'rgba(120,90,60,.18)'; g.lineWidth = 2; g.strokeRect(px + 1, py + 1, T - 2, T - 2); }
    else if (t === 5) { g.fillStyle = 'rgba(90,60,30,.18)'; g.fillRect(px + v * 30 + 4, py + hash(y, x) * 30 + 4, 4, 3); }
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
  for (const [x, y, e] of M.deco) g.fillText(e, (x + .5) * T + (hash(x, y) - .5) * 14, (y + .5) * T + (hash(y, x) - .5) * 14);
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
function irAPersonaje(n) {
  const [sx, sy] = casillaDe();
  if (Math.hypot(n.x - sx, n.y - sy) < 1.6) { yo.ruta = []; yo.izq = n.x < sx; return hablar(n); }
  let mejor = null;
  for (const [dx, dy] of DIRS) {
    const r = buscarRuta(sx, sy, n.x + dx, n.y + dy);
    if (r && (!mejor || r.length < mejor.length)) mejor = r;
  }
  if (!mejor) return toast('No puedo llegar hasta allá 🌊');
  yo.ruta = mejor;
  yo.llegar = () => { yo.izq = n.x < casillaDe()[0]; hablar(n); };
}

// ---------- Descubrimientos (el servidor decide si hay un tesoro cerca) ----------
let explorando = false;
async function explorar(tx, ty) {
  if (explorando) return;
  explorando = true;
  const d = await api('explorar', { x: tx, y: ty });
  explorando = false;
  if (d.error) return;
  E.cerca = d.cerca;
  for (const h of d.hallados || []) {
    E.hallados.push(h);
    if (E.objetivo && E.objetivo.x === h.x && E.objetivo.y === h.y) E.objetivo = null;
    celebrar();
    const p = aPantalla(yo.px, yo.py - 60);
    confeti(p[0], p[1]);
    toast(`🎁 ¡Tesoro! +${h.puntos} ⭐`);
  }
  brujula();
}
const aPantalla = (x, y) => [(x - cam.x) * z, (y - cam.y) * z];
function celebrar() { yo.fiesta = 1.5; }

// ---------- Exploración del mapa (se recuerda en este dispositivo) ----------
let explorado = new Uint8Array(N * N), expSucio = false;
const claveExp = () => 'exp' + YO.id;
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
  if (yo.fiesta > 0) yo.fiesta -= dt;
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
  const lista = [];
  for (const a of M.altos) {
    const x = (a[0] + (a[3] >= 2 ? 1 : .5)) * T, y = (a[1] + .95) * T;
    if (vis(x, y)) lista.push({ y, t: 0, a, x });
  }
  for (const n of M.npcs) { const x = (n.x + .5) * T, y = (n.y + .5) * T; if (vis(x, y)) lista.push({ y, t: 1, n, x }); }
  lista.push({ y: yo.py, t: 2 });
  lista.sort((a, b) => a.y - b.y);

  // Marcas en el suelo: tesoros ya hallados, destello cercano y destino de la brújula
  for (const h of E.hallados) { const x = (h.x + .5) * T, y = (h.y + .5) * T; if (vis(x, y)) cx.drawImage(emoji('⭐', T * .55), x - T * .36, y - T * .36, T * .72, T * .72); }
  const pulso = .5 + .5 * Math.sin(ms / 260);
  const brillo = (p, grande) => {
    const x = (p.x + .5) * T, y = (p.y + .5) * T;
    if (!vis(x, y)) return;
    const r = T * (grande ? 1.3 : .9) * (.85 + .25 * pulso), gr = cx.createRadialGradient(x, y, 2, x, y, r);
    gr.addColorStop(0, 'rgba(255,245,160,.85)'); gr.addColorStop(1, 'rgba(255,245,160,0)');
    cx.fillStyle = gr; cx.beginPath(); cx.arc(x, y, r, 0, 7); cx.fill();
    cx.drawImage(emoji('✨', T * .8), x - T * .5, y - T * .55, T, T);
  };
  if (E.cerca) brillo(E.cerca, false);
  if (E.objetivo) brillo(E.objetivo, true);

  for (const o of lista) {
    if (o.t === 0) {
      const tam = o.a[3] * T, c = emoji(o.a[2], tam), l = tam * 1.3;
      cx.drawImage(c, o.x - l / 2, o.y - tam * .5 - l / 2, l, l);
    } else if (o.t === 1) dibujarNpc(o.n, ms);
    else dibujarJugador(ms);
  }
}

function sombra(x, y, w) {
  cx.fillStyle = 'rgba(0,0,0,.25)'; cx.beginPath(); cx.ellipse(x, y, w, w * .35, 0, 0, 7); cx.fill();
}

function dibujarNpc(n, ms) {
  const x = (n.x + .5) * T, y = (n.y + .5) * T + T * .3;
  const hay = E.npcs[n.id];
  const im = sprite(n.sprite, hay ? 'think' : 'idle', n.hue);
  if (!im) return;
  const w = 54, h = 72, bob = hay ? Math.sin(ms / 300 + n.id) * 1.5 : 0;
  sombra(x, y, 20);
  cx.save(); cx.translate(x, y + bob);
  if (yo.px < x - T * .3) cx.scale(-1, 1);   // mira hacia el jugador
  cx.drawImage(im, -w / 2, -h, w, h);
  cx.restore();
  if (hay) {   // globo "!" cuando necesita ayuda
    const by = y - h - 12 + Math.sin(ms / 220 + n.id) * 3;
    cx.fillStyle = '#ffc93c'; cx.strokeStyle = '#fff'; cx.lineWidth = 3;
    cx.beginPath(); cx.arc(x, by, 12, 0, 7); cx.fill(); cx.stroke();
    cx.fillStyle = '#7a4a00'; cx.font = 'bold 17px sans-serif'; cx.textAlign = 'center'; cx.textBaseline = 'middle'; cx.fillText('!', x, by + 1);
  }
  if (Math.hypot(yo.px - x, yo.py - y) < T * 3.2) {   // nombre cuando el jugador está cerca
    cx.font = 'bold 12px sans-serif'; cx.textAlign = 'center'; cx.textBaseline = 'middle';
    const tw = cx.measureText(n.nombre).width + 14, ty = y + 12;
    cx.fillStyle = 'rgba(0,0,0,.55)'; cx.beginPath(); cx.roundRect(x - tw / 2, ty - 9, tw, 18, 9); cx.fill();
    cx.fillStyle = '#fff'; cx.fillText(n.nombre, x, ty + 1);
  }
}

function dibujarJugador(ms) {
  if (!YO.avatar) return;
  const pose = yo.fiesta > 0 ? (Math.floor(ms / 220) % 2 ? 'cheer1' : 'cheer0') : yo.anda ? 'walk' + (Math.floor(yo.t * 10) % 8) : 'idle';
  const im = sprite(YO.avatar, pose, 0) || sprite(YO.avatar, 'idle', 0);
  if (!im) return;
  const w = 64, h = 85, x = yo.px, y = yo.py + T * .3;
  sombra(x, y, 22);
  cx.save(); cx.translate(x, y);
  if (yo.izq) cx.scale(-1, 1);
  if (YO.marco) { cx.shadowColor = AURA[YO.marco] || '#fff'; cx.shadowBlur = 14; }
  cx.drawImage(im, -w / 2, -h, w, h);
  cx.restore();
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
  if (hojaAbierta()) return;
  const wx = cam.x + e.clientX / z, wy = cam.y + e.clientY / z;
  for (const n of M.npcs) {
    const nx = (n.x + .5) * T, ny = (n.y + .5) * T + T * .3;
    if (Math.abs(wx - nx) < T * .6 && wy > ny - 90 && wy < ny + 14) return irAPersonaje(n);
  }
  let tx = clamp(Math.floor(wx / T), 0, N - 1), ty = clamp(Math.floor(wy / T), 0, N - 1);
  if (!libre(tx, ty)) { const c = cercana(tx, ty); if (!c) return; [tx, ty] = c; }
  irA(tx, ty);
});
addEventListener('keydown', e => {
  const d = { ArrowUp: [0, -1], w: [0, -1], ArrowDown: [0, 1], s: [0, 1], ArrowLeft: [-1, 0], a: [-1, 0], ArrowRight: [1, 0], d: [1, 0] }[e.key];
  if (!d || hojaAbierta()) return;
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

async function hablar(n) {
  const d = await api('hablar', { npc: n.id });
  if (d.error) return dialogo(n, d.error);
  if (d.tipo === 'guia' || d.tipo === 'nada') return dialogo(n, d.texto);
  if (d.tipo === 'espera') return dialogo(n, `¡Gracias por tu ayuda! Dame ${Math.max(1, Math.ceil(d.segundos / 60))} minuto(s) y quizá necesite algo más.`);
  if (d.tipo === 'lectura') {
    abrir(`${cabeza(n)}<p class="globo">${esc(d.texto)}</p><div class="dato">📖 <b>${esc(d.titulo)}</b></div>
      <button class="btn grande" id="leer">📖 Leer en voz alta</button><button class="btn grande sec" data-cerrar>Ahora no</button>`);
    $('#leer').onclick = () => verLectura(d.lectura, n);
    return;
  }
  problema(n, d);
}

const CAT = { mate: '🧮 Mates', lenguaje: '📚 Lenguaje', logica: '🧩 Lógica', acertijo: '🦉 Acertijo' };
function problema(n, d) {
  abrir(`${cabeza(n)}<p class="globo">${esc(n.pide)}</p>
    <div class="pregunta"><span class="pill">${CAT[d.categoria]} · hasta ${d.pts} ⭐</span><h3>${esc(d.texto)}</h3></div>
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
    E.npcs[r.npc] = false;
    if (r.ok) celebrar();
    if (r.objetivo) { E.objetivo = r.objetivo; brujula(); }
    const sinV = !r.ok && r.yo.vidas <= 0;
    $('#msg').insertAdjacentHTML('beforebegin', `<div class="dato ${r.ok ? '' : 'aviso'}"><b>${r.ok ? '¡Muy bien! Me ayudaste muchísimo 🎉' : 'Esta era difícil. ¡Gracias por intentarlo!'}</b>
      ${r.puntos ? `<br>+${r.puntos} ⭐` : ''}${r.tope ? '<br><small>Hoy ya ganaste muchos puntos con cuentas. ¡Prueba con otros personajes!</small>' : ''}
      <br><i>${esc(r.explicacion)}</i>${!r.ok && !r.yo.inf ? '<br>💔 Perdiste una vida.' : ''}${sinV ? '<br>😴 <b>¡Te quedaste sin vidas!</b> Lee una historia con atención para recuperarlas: habla con Clara en la plaza o con un lector.' : ''}${r.objetivo ? '<br>🧭 <b>¡Mira la brújula!</b> Te señala dónde hay un tesoro escondido.' : ''}</div>
      <button class="btn grande" data-cerrar>Seguir explorando</button>`);
    $('#msg').remove();
  };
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
    <p>${d.puntos ? `+${d.puntos} ⭐` : 'Esta vez no ganaste puntos nuevos.'}${d.vidas_ganadas ? ` · ❤️ +${d.vidas_ganadas}` : ''}</p>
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
    <p class="mini">Los personajes con ❗ necesitan ayuda. ¡Los tesoros se esconden por todo el mapa!</p>`);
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
  for (const h of E.hallados) g.fillText('⭐', (h.x + .5) * s, (h.y + .5) * s);
  const [px, py] = casillaDe();
  g.strokeStyle = '#fff'; g.lineWidth = 3; g.fillStyle = '#3a86ff'; g.beginPath(); g.arc((px + .5) * s, (py + .5) * s, 5, 0, 7); g.fill(); g.stroke();
};

// ---------- Tienda ----------
$('#b-tienda').onclick = async () => {
  const d = await api('tienda');
  const marcoNinguno = { id: 0, tipo: 'marco', clave: '', nombre: 'Sin marco', costo: 0, tengo: 1 };
  const items = [marcoNinguno, ...d.items];
  let sel = null;
  const pintar = () => {
    const celda = it => {
      const puesto = it.tipo === 'avatar' ? YO.avatar === it.clave : (YO.marco || '') === it.clave;
      return `<button class="item ${sel === it ? 'sel' : ''} ${puesto ? 'puesto' : ''}" data-i="${items.indexOf(it)}">
        ${it.tipo === 'avatar' ? av(it.clave, null) : (it.clave ? av(YO.avatar, it.clave) : '<span class="av"><span>🚫</span></span>')}
        <small>${it.tengo ? (puesto ? '✔ Puesto' : 'Tuyo') : '⭐ ' + it.costo}</small></button>`;
    };
    let acc = '<p class="mini">Toca un artículo</p>';
    if (sel) acc = !sel.tengo
      ? (YO.puntos >= sel.costo ? `<button class="btn grande" id="accion">Comprar por ⭐ ${sel.costo}</button>` : `<p class="error">Te faltan ${sel.costo - YO.puntos} ⭐. ¡Sigue ayudando a los vecinos!</p>`)
      : `<button class="btn grande" id="accion">Usar ${esc(sel.nombre)}</button>`;
    abrir(`<h2>🛍️ Tienda</h2><p>Tienes <b>⭐ ${YO.puntos}</b></p>
      <h3>Personajes</h3><div class="rejilla-items">${items.filter(i => i.tipo === 'avatar').map(celda).join('')}</div>
      <h3>Marcos</h3><div class="rejilla-items">${items.filter(i => i.tipo === 'marco').map(celda).join('')}</div>
      <div class="accion">${acc}</div>`);
    $('#hoja').querySelectorAll('.item').forEach(b => b.onclick = () => { sel = items[+b.dataset.i]; pintar(); });
    $('#accion')?.addEventListener('click', async () => {
      if (!sel.tengo) {
        const r = await api('comprar', { id: sel.id });
        if (r.error) return toast(r.error);
        sel.tengo = 1;
        toast('🛍️ ¡Comprado!');
      }
      await api('equipar', { id: sel.id });
      pintar();
    });
  };
  pintar();
};

$('#b-salir').onclick = async () => { await api('salir', {}); location.href = 'index.php'; };

// ======================================================================
//  Elegir personaje (primera vez)
// ======================================================================
async function elegirPersonaje() {
  const d = await api('tienda');
  const libres = d.items.filter(i => i.tipo === 'avatar' && i.tengo);
  abrir(`<h2>¡Elige tu personaje!</h2><p>Podrás cambiarlo cuando quieras en la tienda 🛍️ (y desbloquear más con tus ⭐).</p>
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
  brujula();
}
setInterval(() => { if (!hojaAbierta() && !yo.ruta.length) refrescarEstado(); }, 60000);   // los personajes vuelven a pedir ayuda

async function iniciar() {
  setYo(YO);
  ajustar();
  const [mu, es] = await Promise.all([api('mundo'), api('estado')]);
  if (mu.error || es.error) return abrir(`<p>${esc(mu.error || es.error)}</p>`);
  M = mu.mundo; N = M.n; E = es; E.cerca = null;
  explorado = new Uint8Array(N * N);
  cargarExp();
  for (const n of M.npcs) for (const p of ['idle', 'think']) img(poseSrc(n.sprite, p));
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

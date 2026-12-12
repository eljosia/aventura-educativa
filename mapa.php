<?php
require __DIR__ . '/lib.php';
$al = alumno() ?? redirect('index.php');
$yo = yo((int)$al['id']);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover,user-scalable=no">
<meta name="theme-color" content="#2b6a4f">
<title>Tierra del Saber</title>
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>">
</head>
<body class="mapa">
<canvas id="cv"></canvas>
<header class="hud">
  <div id="hud-yo"></div>
  <nav class="hud-btns">
    <button id="b-mapa"><img src="assets/iconos/mapa.png" alt=""><span>Mapa</span></button>
    <button id="b-diario"><img src="assets/iconos/mochila.png" alt=""><span>Diario</span></button>
    <button id="b-tienda"><img src="assets/iconos/tienda.png" alt=""><span>Tienda</span></button>
    <button id="b-casa"><span style="font-size:26px;line-height:1">🏠</span><span>Casa</span></button>
    <button id="b-voz" hidden aria-label="Voz de los personajes"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="#4a4552" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9v6h4l5 4V5L8 9z" fill="#4a4552"/><path class="ondas" d="M16 9a4 4 0 0 1 0 6M18.5 6.5a8 8 0 0 1 0 11"/><path class="tacha" d="M16 9l6 6M22 9l-6 6"/></svg><span>Voz</span></button>
    <button id="b-salir"><img src="assets/iconos/salir.png" alt=""><span>Salir</span></button>
  </nav>
</header>
<div id="cartel" aria-live="polite"></div>
<div id="brujula" hidden><small>Tesoro</small><span id="flecha">➤</span><b id="dist"></b></div>

<div id="obra" hidden></div>
<div id="velo"></div>
<div id="hoja" role="dialog" aria-modal="true" aria-live="polite"></div>
<script>window.YO = <?= json_encode($yo, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="assets/mapa.js?v=<?= filemtime(__DIR__ . '/assets/mapa.js') ?>"></script>
</body>
</html>

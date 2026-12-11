<?php
require __DIR__ . '/lib.php';
if (alumno()) redirect('mapa.php');
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#2b6a4f">
<title>Tierra del Saber</title>
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>">
</head>
<body class="login">
<main class="tarjeta">
  <div class="logo">🗺️</div>
  <h1>Tierra del Saber</h1>

  <section id="paso1">
    <p>Escribe el código de tu grupo</p>
    <input id="codigo" maxlength="6" autocapitalize="characters" autocomplete="off" spellcheck="false" placeholder="ABC123" aria-label="Código del grupo">
    <button class="btn grande" id="sig">Entrar</button>
    <p class="error" id="err1" role="alert"></p>
  </section>

  <section id="paso2" hidden>
    <p>¿Quién eres?</p>
    <div id="lista" class="rejilla"></div>
    <button class="link" id="atras">← Cambiar de grupo</button>
  </section>

  <section id="paso3" hidden>
    <div id="quien"></div>
    <p>Escribe tu PIN</p>
    <div id="puntos" aria-live="polite"></div>
    <div class="teclado" id="teclado"></div>
    <p class="error" id="err3" role="alert"></p>
    <button class="link" id="atras3">← No soy yo</button>
  </section>
</main>
<a class="solo-maestro" href="maestro/login.php">Soy maestro</a>
<p class="solo-maestro">Personajes: <a href="https://kenney.nl" style="color:inherit">Kenney.nl</a> (CC0) · Iconos: <a href="https://www.flaticon.com" style="color:inherit">Flaticon</a> (Kason Koo, Magnific, Aldo Cervantes, redempticon, justicon)</p>
<script src="assets/login.js?v=<?= filemtime(__DIR__ . '/assets/login.js') ?>"></script>
</body>
</html>

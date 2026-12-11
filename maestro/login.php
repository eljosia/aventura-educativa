<?php
require __DIR__ . '/../lib.php';
if (!empty($_SESSION['mid'])) redirect('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $m = q('SELECT id,clave FROM maestros WHERE email=?', [trim((string)($_POST['email'] ?? ''))])->fetch();
    if ($m && password_verify((string)($_POST['clave'] ?? ''), $m['clave'])) {
        session_regenerate_id(true);
        $_SESSION['mid'] = (int)$m['id'];
        redirect('index.php');
    }
    // shortcut: solo una pausa de 1 s por intento fallido, sin bloqueo. Añadir límite por IP (p. ej. fail2ban) en el VPS.
    sleep(1);
    $err = 'Correo o contraseña incorrectos.';
}
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Panel del maestro</title><link rel="stylesheet" href="../assets/app.css"><link rel="stylesheet" href="../assets/maestro.css?v=<?= filemtime(__DIR__ . '/../assets/maestro.css') ?>"></head>
<body class="maestro m-login">
<form class="login-m panel" method="post">
  <h1><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7l6-3 6 3 6-3v13l-6 3-6-3-6 3z"/><path d="M9 4v13M15 7v13"/></svg>Panel del maestro</h1>
  <?php if ($err) echo '<p class="error" role="alert">' . h($err) . '</p>'; ?>
  <?= '<input type="hidden" name="csrf" value="' . h(csrf()) . '">' ?>
  <label>Correo</label><input type="email" name="email" required autofocus>
  <label>Contraseña</label><input type="password" name="clave" required>
  <button class="btn grande">Entrar</button>
  <p style="text-align:center;margin-top:18px"><a href="../">← Ir al juego de los alumnos</a></p>
</form>
</body></html>

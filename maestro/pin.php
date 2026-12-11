<?php
require __DIR__ . '/_top.php';
$mid = (int)maestro()['id'];
$a = q('SELECT a.id,a.nombre,a.pin_claro FROM alumnos a JOIN grupos g ON g.id=a.grupo_id WHERE a.id=? AND g.maestro_id=?', [(int)($_GET['alumno'] ?? 0), $mid])->fetch() ?: redirect('index.php');

$err = '';
$acc = accion();
if ($acc === 'guardar' || $acc === 'azar') {
    $pin = $acc === 'azar' ? str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT) : trim((string)$_POST['pin']);
    if (!preg_match('/^\d{4}$/', $pin)) $err = 'El PIN debe tener exactamente 4 números.';
    else {
        poner_pin((int)$a['id'], $pin);
        $_SESSION['flash'] = aviso('PIN de <b>' . h($a['nombre']) . '</b> actualizado: <b>' . $pin . '</b>');
        redirect('index.php');
    }
}
cabecera('PIN de ' . $a['nombre'], 'index');
?>
<h1>PIN de <?= h($a['nombre']) ?></h1>
<p class="mini"><?= $a['pin_claro'] !== null ? 'El alumno entra con estos 4 números.' : 'El PIN actual se creó antes de poder mostrarse: pon uno nuevo.' ?></p>
<?php if ($err) echo aviso(h($err), false); ?>
<form method="post"><?= csrf_campo() ?>
  <label>PIN (4 números)</label>
  <input type="text" name="pin" inputmode="numeric" pattern="\d{4}" maxlength="4" autocomplete="off" required value="<?= h($a['pin_claro'] ?? '') ?>">
  <div class="fila"><button class="btn" name="accion" value="guardar">Guardar PIN</button><button class="btn sec" name="accion" value="azar" formnovalidate>Generar al azar</button></div>
</form>
<?php pie();

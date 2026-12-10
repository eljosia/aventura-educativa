<?php
require __DIR__ . '/_top.php';
$m = maestro();
$mid = (int)$m['id'];

$mio = fn(int $id) => q('SELECT a.id,a.nombre FROM alumnos a JOIN grupos g ON g.id=a.grupo_id WHERE a.id=? AND g.maestro_id=?', [$id, $mid])->fetch();

switch (accion()) {
case 'grupo':
    $n = trim((string)$_POST['nombre']);
    if ($n !== '') q('INSERT INTO grupos (maestro_id,nombre,codigo) VALUES (?,?,?)', [$mid, mb_substr($n, 0, 60), codigo_unico()]);
    redirect('index.php');

case 'alumnos':
    $g = q('SELECT id FROM grupos WHERE id=? AND maestro_id=?', [(int)$_POST['grupo'], $mid])->fetch();
    $lista = '';
    if ($g) foreach (preg_split('/\R/u', (string)$_POST['nombres']) as $n) {
        $n = trim($n);
        if ($n === '') continue;
        $n = mb_substr($n, 0, 60);
        $lista .= '<li>' . h($n) . ' — PIN <b>' . h(crear_alumno((int)$g['id'], $n)) . '</b></li>';
    }
    if ($lista) $_SESSION['flash'] = aviso('<b>Anota los PIN ahora</b>, no se vuelven a mostrar (puedes generar uno nuevo cuando quieras):<ul>' . $lista . '</ul>');
    redirect('index.php');

case 'pin':
    if ($a = $mio((int)$_POST['id'])) {
        $pin = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        q('UPDATE alumnos SET pin=?, fallos=0, bloqueado_hasta=NULL WHERE id=?', [password_hash($pin, PASSWORD_DEFAULT), $a['id']]);
        $_SESSION['flash'] = aviso('Nuevo PIN de <b>' . h($a['nombre']) . '</b>: <b style="font-size:22px">' . $pin . '</b>');
    }
    redirect('index.php');

case 'borrar':
    if ($a = $mio((int)$_POST['id'])) q('DELETE FROM alumnos WHERE id=?', [$a['id']]);
    redirect('index.php');
}

$base = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/') . '/';
$grupos = q('SELECT * FROM grupos WHERE maestro_id=? ORDER BY id', [$mid])->fetchAll();

cabecera('Alumnos', 'index');
echo '<h1>Alumnos</h1><p>Los alumnos entran en <b>' . h($base) . '</b> con el código de su grupo.</p>';

foreach ($grupos as $g):
    $als = q("SELECT a.*,
        (SELECT COUNT(DISTINCT lectura_id) FROM intentos i WHERE i.alumno_id=a.id AND i.tipo='lectura' AND i.aprobado=1) AS aprobadas,
        (SELECT ppm FROM intentos i WHERE i.alumno_id=a.id AND i.ppm IS NOT NULL ORDER BY i.id DESC LIMIT 1) AS ppm
        FROM alumnos a WHERE a.grupo_id=? ORDER BY a.nombre", [$g['id']])->fetchAll(); ?>
<div class="panel">
  <h2><?= h($g['nombre']) ?> · código <span class="codigo"><?= h($g['codigo']) ?></span></h2>
  <?php if ($als): ?>
  <div class="tabla-wrap"><table>
    <tr><th></th><th>Alumno</th><th>Nivel</th><th>Estrellas</th><th>XP</th><th>Monedas</th><th>Lecturas aprobadas</th><th>Último PPM</th><th>Última conexión</th><th></th></tr>
    <?php foreach ($als as $a): ?>
    <tr>
      <td><?= cara($a['avatar'], '../') ?></td>
      <td><a href="progreso.php?alumno=<?= $a['id'] ?>"><b><?= h($a['nombre']) ?></b></a></td>
      <?php $nv = nivel_de((int)$a['puntos_total']); ?>
      <td><?= $nv ?></td><td>⭐ <?= estrellas_de($nv) ?></td><td><?= $a['puntos_total'] ?></td><td><?= $a['puntos'] ?></td>
      <td><?= $a['aprobadas'] ?></td>
      <td><?= $a['ppm'] ?? '—' ?></td>
      <td><?= $a['ultimo_acceso'] ? h($a['ultimo_acceso']) : 'Nunca' ?></td>
      <td style="white-space:nowrap">
        <form method="post" style="display:inline"><?= csrf_campo() ?><input type="hidden" name="accion" value="pin"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn chico sec">Nuevo PIN</button></form>
        <form method="post" style="display:inline" onsubmit="return confirm('¿Borrar a <?= h(addslashes($a['nombre'])) ?> y todo su progreso?')"><?= csrf_campo() ?><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn chico rojo">Borrar</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php else: ?><p>Este grupo aún no tiene alumnos.</p><?php endif; ?>
  <form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="alumnos"><input type="hidden" name="grupo" value="<?= $g['id'] ?>">
    <label>Agregar alumnos (un nombre por línea)</label>
    <textarea name="nombres" placeholder="María López&#10;Pedro Ruiz" required></textarea>
    <button class="btn" style="margin-top:8px">+ Crear alumnos con PIN</button>
  </form>
</div>
<?php endforeach; ?>

<div class="panel">
  <h2>Nuevo grupo</h2>
  <form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="accion" value="grupo">
    <div><label>Nombre (ej. 5.º B)</label><input type="text" name="nombre" required maxlength="60"></div>
    <button class="btn">Crear grupo</button>
  </form>
</div>
<?php pie();

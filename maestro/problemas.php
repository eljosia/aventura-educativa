<?php
require __DIR__ . '/_top.php';
$mid = (int)maestro()['id'];
$CATS = ['mate' => 'Mates', 'lenguaje' => 'Lenguaje', 'logica' => 'Lógica', 'acertijo' => 'Acertijo'];
$id = (int)($_GET['id'] ?? 0);
$f = ['categoria' => 'mate', 'nivel' => 1, 'texto' => '', 'expl' => '', 'ops' => ['', '', '', ''], 'ok' => 0];
if ($id) {
    $p = q('SELECT * FROM problemas WHERE id=? AND maestro_id=?', [$id, $mid])->fetch() ?: redirect('problemas.php');
    $o = json_decode($p['opciones'], true);
    $f = ['categoria' => $p['categoria'], 'nivel' => (int)$p['nivel'], 'texto' => $p['texto'], 'expl' => (string)$p['explicacion'],
          'ops' => array_pad(array_column($o, 'texto'), 4, ''), 'ok' => (int)array_search(true, array_column($o, 'ok'))];
}

$err = [];
$a = accion();
if ($a === 'borrar') {
    q('DELETE FROM problemas WHERE id=? AND maestro_id=?', [(int)$_POST['id'], $mid]);
    $_SESSION['flash'] = aviso('Pregunta borrada.');
    redirect('problemas.php');
}
if ($a === 'guardar') {
    $f = ['categoria' => isset($CATS[$_POST['categoria'] ?? '']) ? $_POST['categoria'] : 'mate', 'nivel' => max(1, min(3, (int)$_POST['nivel'])),
          'texto' => trim((string)$_POST['texto']), 'expl' => trim((string)$_POST['expl']), 'ops' => array_map('trim', array_slice((array)$_POST['op'], 0, 4)), 'ok' => (int)($_POST['ok'] ?? 0)];
    $ops = [];
    foreach ($f['ops'] as $k => $t) if ($t !== '') $ops[] = ['texto' => $t, 'ok' => $k === $f['ok']];
    if ($f['texto'] === '') $err[] = 'Escribe el enunciado.';
    if (count($ops) < 2) $err[] = 'Pon al menos 2 opciones.';
    if (count(array_filter($ops, fn($o) => $o['ok'])) !== 1) $err[] = 'Marca una opción correcta que tenga texto.';
    if (!$err) {
        $j = json_encode($ops, JSON_UNESCAPED_UNICODE);
        if ($id) q('UPDATE problemas SET categoria=?,nivel=?,texto=?,opciones=?,explicacion=? WHERE id=? AND maestro_id=?', [$f['categoria'], $f['nivel'], $f['texto'], $j, $f['expl'], $id, $mid]);
        else q('INSERT INTO problemas (maestro_id,categoria,nivel,texto,opciones,explicacion) VALUES (?,?,?,?,?,?)', [$mid, $f['categoria'], $f['nivel'], $f['texto'], $j, $f['expl']]);
        $_SESSION['flash'] = aviso('Pregunta guardada.');
        redirect('problemas.php');
    }
}

$filtro = isset($CATS[$_GET['cat'] ?? '']) ? $_GET['cat'] : '';
$lista = q('SELECT p.*, (SELECT COUNT(*) FROM problema_alumno WHERE problema_id=p.id) usos, (SELECT SUM(correcta) FROM problema_alumno WHERE problema_id=p.id) bien
            FROM problemas p WHERE maestro_id=?' . ($filtro ? ' AND categoria=?' : '') . ' ORDER BY categoria,nivel,id', $filtro ? [$mid, $filtro] : [$mid])->fetchAll();
cabecera('Banco de preguntas', 'problemas');
?>
<?php if (!en_marco()): ?><h1>Banco de preguntas</h1>
<p class="mini">Los personajes del mapa piden ayuda con estas preguntas. Cada alumno recibe primero las que aún no ha visto; si se acaban, las cuentas se generan solas.</p>
<a class="btn" href="problemas.php?nueva=1" data-modal>+ Nueva pregunta</a>
<?php endif; ?>
<?php if ($err) echo aviso('<ul><li>' . implode('</li><li>', array_map('h', $err)) . '</li></ul>', false); ?>
<?php if ($id || $err || isset($_GET['nueva']) || en_marco()): ?>
<form method="post" class="panel"><?= csrf_campo() ?><input type="hidden" name="accion" value="guardar">
  <h2><?= $id ? 'Editar pregunta' : 'Nueva pregunta' ?></h2>
  <div class="cols">
    <div><label>Categoría</label><select name="categoria"><?php foreach ($CATS as $k => $v) echo "<option value=\"$k\"" . ($k === $f['categoria'] ? ' selected' : '') . ">$v</option>"; ?></select></div>
    <div><label>Nivel</label><select name="nivel"><?php foreach ([1 => '1 · fácil', 2 => '2 · medio', 3 => '3 · difícil'] as $k => $v) echo "<option value=\"$k\"" . ($k === $f['nivel'] ? ' selected' : '') . ">$v</option>"; ?></select></div>
  </div>
  <label>Enunciado</label><textarea name="texto" required><?= h($f['texto']) ?></textarea>
  <label>Opciones <span class="mini">(marca la correcta)</span></label>
  <?php for ($i = 0; $i < 4; $i++): ?><div><input type="radio" name="ok" value="<?= $i ?>" <?= $f['ok'] === $i ? 'checked' : '' ?>> <input type="text" name="op[<?= $i ?>]" maxlength="120" value="<?= h($f['ops'][$i] ?? '') ?>"></div><?php endfor; ?>
  <label>Explicación que verá el alumno al terminar</label><input type="text" name="expl" maxlength="255" value="<?= h($f['expl']) ?>">
  <button class="btn"><?= $id ? 'Guardar cambios' : 'Agregar al banco' ?></button> <a href="problemas.php" data-cerrar-modal>Cancelar</a>
</form>
<?php endif; ?>
<?php if (en_marco()) { pie(); exit; } ?>

<p class="filtros"><a href="problemas.php" <?= !$filtro ? 'aria-current="true"' : '' ?>>Todas</a><?php foreach ($CATS as $k => $v) echo "<a href=\"?cat=$k\" " . ($k === $filtro ? 'aria-current="true"' : '') . ">$v</a>"; ?><span class="mini"><?= count($lista) ?> preguntas</span></p>
<div class="panel tabla-wrap"><table class="tabla"><tr><th>Categoría</th><th>Nv</th><th>Pregunta</th><th>Usos</th><th>% bien</th><th></th></tr>
<?php foreach ($lista as $p): ?>
<tr><td><?= $CATS[$p['categoria']] ?></td><td><?= (int)$p['nivel'] ?></td><td><?= h($p['texto']) ?></td><td><?= (int)$p['usos'] ?></td>
<td><?= $p['usos'] ? round(100 * $p['bien'] / $p['usos']) . '%' : '—' ?></td>
<td><a href="?id=<?= (int)$p['id'] ?>" data-modal>Editar</a>
<form method="post" style="display:inline" onsubmit="return confirm('¿Borrar esta pregunta?')"><?= csrf_campo() ?><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="link">Borrar</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php pie();

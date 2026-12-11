<?php
require __DIR__ . '/_top.php';
$mid = (int)maestro()['id'];

if (accion() === 'borrar') {
    q('DELETE FROM lecturas WHERE id=? AND maestro_id=?', [(int)$_POST['id'], $mid]);
    redirect('lecturas.php');
}

$ls = q('SELECT l.*, (SELECT COUNT(*) FROM preguntas p WHERE p.lectura_id=l.id) AS np,
         (SELECT COUNT(*) FROM intentos i WHERE i.lectura_id=l.id) AS ni FROM lecturas l WHERE l.maestro_id=? ORDER BY l.zona, l.id', [$mid])->fetchAll();

cabecera('Lecturas', 'lecturas');
?>
<h1>Lecturas</h1>
<p>Cada lectura la entregan los lectores del mapa, dando prioridad a la zona que elijas. El alumno la lee en voz alta, y después responde tus preguntas.</p>
<a class="btn" href="lectura.php" data-modal>+ Nueva lectura</a>
<div class="panel tabla-wrap">
<?php if (!$ls): ?><p>Aún no hay lecturas.</p><?php else: ?>
<table>
  <tr><th>Título</th><th>Zona</th><th>Preguntas</th><th>Para aprobar</th><th>Intentos</th><th></th></tr>
  <?php foreach ($ls as $l): ?>
  <tr>
    <td><b><?= h($l['titulo']) ?></b></td>
    <td><?= h(ZONAS[$l['zona']]['nombre'] ?? $l['zona']) ?></td>
    <td><?= $l['np'] ?></td><td><?= $l['aprobar_pct'] ?>%</td><td><?= $l['ni'] ?></td>
    <td style="white-space:nowrap"><a class="btn chico sec" href="lectura.php?id=<?= $l['id'] ?>" data-modal>Editar</a>
      <form method="post" style="display:inline" onsubmit="return confirm('¿Borrar esta lectura y sus resultados?')"><?= csrf_campo() ?><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="<?= $l['id'] ?>"><button class="btn chico rojo">Borrar</button></form></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php pie();

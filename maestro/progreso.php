<?php
require __DIR__ . '/_top.php';
$mid = (int)maestro()['id'];

$grupos = q('SELECT * FROM grupos WHERE maestro_id=? ORDER BY id', [$mid])->fetchAll();
$gid = (int)($_GET['grupo'] ?? ($grupos[0]['id'] ?? 0));
$grupo = null;
foreach ($grupos as $g) if ((int)$g['id'] === $gid) $grupo = $g;

$TIPOS = ['literal' => 'Literal', 'inferencial' => 'Inferencial', 'vocabulario' => 'Vocabulario'];
$pct = fn($v) => $v === null ? '—' : round((float)$v) . '%';

// ---------- Detalle de un alumno ----------
if (!empty($_GET['alumno'])) {
    $a = q('SELECT a.*, g.nombre AS grupo FROM alumnos a JOIN grupos g ON g.id=a.grupo_id WHERE a.id=? AND g.maestro_id=?', [(int)$_GET['alumno'], $mid])->fetch() ?: redirect('progreso.php');
    $its = q("SELECT i.*, l.titulo FROM intentos i LEFT JOIN lecturas l ON l.id=i.lectura_id WHERE i.alumno_id=? ORDER BY i.id DESC LIMIT 40", [$a['id']])->fetchAll();
    $ppms = array_reverse(array_slice(array_values(array_filter($its, fn($i) => $i['ppm'] !== null)), 0, 10));
    $max = max([1, ...array_column($ppms, 'ppm')]);
    $tipos = q('SELECT p.tipo, AVG(r.correcta)*100 AS pct, COUNT(*) AS n FROM respuestas r JOIN intentos i ON i.id=r.intento_id JOIN preguntas p ON p.id=r.pregunta_id
                WHERE i.alumno_id=? GROUP BY p.tipo', [$a['id']])->fetchAll(PDO::FETCH_UNIQUE);
    $tes = (int)q('SELECT COUNT(*) FROM tesoro_alumno WHERE alumno_id=?', [$a['id']])->fetchColumn();
    cabecera($a['nombre'], 'progreso');
    ?>
    <?php if (!en_marco()): ?><p><a href="progreso.php?grupo=<?= $a['grupo_id'] ?>">← Volver al grupo <?= h($a['grupo']) ?></a></p><?php endif; ?>
    <h1><?= cara($a['avatar'], '../') ?> <?= h($a['nombre']) ?></h1>
    <div class="cols">
      <?php $nv = nivel_de((int)$a['puntos_total']); ?>
      <div class="panel dato"><b><?= $nv ?></b> nivel<br><span class="mini"><?= $a['puntos_total'] ?> XP</span></div>
      <div class="panel dato"><b><?= est() . estrellas_de($nv, (int)$a['estrellas_extra']) ?></b> estrellas<br><span class="mini">Monedas disponibles: <?= $a['puntos'] ?></span></div>
      <div class="panel dato"><b><?= $tes ?></b> tesoros hallados</div>
      <div class="panel dato"><b style="font-size:1.15rem"><?= $a['ultimo_acceso'] ? h($a['ultimo_acceso']) : 'Nunca' ?></b> última conexión</div>
    </div>
    <div class="panel">
      <h2>Palabras por minuto (últimas lecturas)</h2>
      <?php if ($ppms): ?>
        <div class="barras"><?php foreach ($ppms as $p): ?><div style="height:<?= max(4, round($p['ppm'] / $max * 100)) ?>%" title="<?= h($p['creado']) ?>"><span><?= $p['ppm'] ?></span></div><?php endforeach; ?></div>
        <p class="mini">Medido con el tiempo que tardó en leer, en casa y sin supervisión: úsalo como tendencia, no como nota.</p>
      <?php else: ?><p>Aún no hay lecturas con tiempo válido.</p><?php endif; ?>
    </div>
    <div class="panel">
      <h2>Aciertos por tipo de pregunta</h2>
      <?php if ($tipos): foreach ($tipos as $t => $v): ?><p><b><?= h($TIPOS[$t] ?? $t) ?>:</b> <?= $pct($v['pct']) ?> <span class="mini">(<?= $v['n'] ?> respuestas)</span></p><?php endforeach; else: ?><p>Sin datos todavía.</p><?php endif; ?>
    </div>
    <div class="panel tabla-wrap"><h2>Historial</h2>
      <table><tr><th>Fecha</th><th>Actividad</th><th>Resultado</th><th>PPM</th><th>Tiempo</th><th>Puntos</th></tr>
      <?php foreach ($its as $i): ?>
        <tr><td><?= h($i['creado']) ?></td><td><?= $i['tipo'] === 'lectura' ? '' . h($i['titulo'] ?? '(borrada)') : 'Mates · ' . h(ZONAS[$i['zona']]['nombre'] ?? '') ?></td>
          <td><span class="pill <?= $i['aprobado'] ? 'ok' : 'mal' ?>"><?= $i['pct'] ?>%</span></td><td><?= $i['ppm'] ?? '—' ?></td>
          <td><?= $i['segundos'] !== null ? $i['segundos'] . ' s' . ($i['modo'] === 'tiempo' ? '' : ' (' . h($i['modo']) . ')') : '—' ?></td><td><?= $i['puntos'] ?></td></tr>
      <?php endforeach; if (!$its) echo '<tr><td colspan="6">Todavía no ha jugado.</td></tr>'; ?></table>
    </div>
    <?php
    pie();
    exit;
}

// ---------- Resumen del grupo ----------
cabecera('Progreso', 'progreso');
echo '<h1>Progreso</h1>';
if (!$grupo) { echo '<p>Primero crea un grupo en <a href="index.php">Alumnos</a>.</p>'; pie(); exit; }
if (count($grupos) > 1) {
    echo '<form method="get" class="en-linea"><div><label>Grupo</label><select name="grupo" onchange="this.form.submit()">';
    foreach ($grupos as $g) echo '<option value="' . $g['id'] . '"' . ($g['id'] == $gid ? ' selected' : '') . '>' . h($g['nombre']) . '</option>';
    echo '</select></div></form>';
}

$als = q("SELECT a.id,a.nombre,a.avatar,a.puntos_total,a.puntos,a.estrellas_extra,a.ultimo_acceso,
    (SELECT COUNT(DISTINCT lectura_id) FROM intentos i WHERE i.alumno_id=a.id AND i.tipo='lectura' AND i.aprobado=1) AS aprobadas,
    (SELECT ppm FROM intentos i WHERE i.alumno_id=a.id AND i.ppm IS NOT NULL ORDER BY i.id DESC LIMIT 1) AS ppm,
    (SELECT AVG(pct) FROM intentos i WHERE i.alumno_id=a.id AND i.tipo='lectura') AS pct_lect
    FROM alumnos a WHERE a.grupo_id=? ORDER BY a.nombre", [$gid])->fetchAll();
$ppms = array_filter(array_column($als, 'ppm'), fn($v) => $v !== null);

$tipos = q('SELECT p.tipo, AVG(r.correcta)*100 AS pct, COUNT(*) AS n FROM respuestas r JOIN intentos i ON i.id=r.intento_id
            JOIN preguntas p ON p.id=r.pregunta_id JOIN alumnos a ON a.id=i.alumno_id WHERE a.grupo_id=? GROUP BY p.tipo', [$gid])->fetchAll(PDO::FETCH_UNIQUE);
$dificiles = q('SELECT p.texto, l.titulo, COUNT(*) AS n, SUM(1-r.correcta) AS nfallos FROM respuestas r JOIN intentos i ON i.id=r.intento_id
                JOIN preguntas p ON p.id=r.pregunta_id JOIN lecturas l ON l.id=p.lectura_id JOIN alumnos a ON a.id=i.alumno_id
                WHERE a.grupo_id=? GROUP BY p.id HAVING nfallos>0 ORDER BY nfallos/n DESC, n DESC LIMIT 5', [$gid])->fetchAll();
?>
<div class="cols">
  <div class="panel dato"><b><?= count($als) ?></b> alumnos</div>
  <div class="panel dato"><b><?= $ppms ? round(array_sum($ppms) / count($ppms)) : '—' ?></b> PPM promedio del grupo<br><span class="mini">Último valor de cada alumno</span></div>
</div>

<div class="panel tabla-wrap">
  <h2>Alumnos</h2>
  <table><tr><th></th><th>Alumno</th><th>Lecturas aprobadas</th><th>Aciertos en lectura</th><th>Último PPM</th><th>Nivel</th><th>Estrellas</th><th>XP</th><th>Monedas</th><th>Última conexión</th></tr>
  <?php foreach ($als as $a): ?>
    <tr><td><?= cara($a['avatar'], '../') ?></td><td><a href="progreso.php?alumno=<?= $a['id'] ?>" data-modal><b><?= h($a['nombre']) ?></b></a></td><td><?= $a['aprobadas'] ?></td>
      <td><?= $pct($a['pct_lect']) ?></td><td><?= $a['ppm'] ?? '—' ?></td><?php $nv = nivel_de((int)$a['puntos_total']); ?><td><?= $nv ?></td><td><span><?= est() . estrellas_de($nv, (int)$a['estrellas_extra']) ?></span></td><td><?= $a['puntos_total'] ?></td><td><?= $a['puntos'] ?></td><td><?= $a['ultimo_acceso'] ? h($a['ultimo_acceso']) : 'Nunca' ?></td></tr>
  <?php endforeach; ?></table>
</div>

<div class="cols">
  <div class="panel"><h2>Áreas débiles</h2>
    <?php if ($tipos): foreach ($tipos as $t => $v): ?>
      <p><b><?= h($TIPOS[$t] ?? $t) ?>:</b> <?= $pct($v['pct']) ?> <span class="mini">(<?= $v['n'] ?> respuestas)</span></p>
    <?php endforeach; else: ?><p>Aún no hay respuestas.</p><?php endif; ?></div>
  <div class="panel"><h2>Preguntas más falladas</h2>
    <?php foreach ($dificiles as $d): ?><p><b><?= h($d['texto']) ?></b><br><span class="mini"><?= h($d['titulo']) ?> · fallada <?= $d['nfallos'] ?> de <?= $d['n'] ?> veces</span></p><?php endforeach;
    if (!$dificiles) echo '<p>Sin fallos registrados.</p>'; ?></div>
</div>
<?php pie();

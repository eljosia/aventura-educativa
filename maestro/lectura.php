<?php
require __DIR__ . '/_top.php';
$mid = (int)maestro()['id'];
$id = (int)($_GET['id'] ?? 0);
$TIPOS = ['literal' => 'Literal (está en el texto)', 'inferencial' => 'Inferencial (hay que deducir)', 'vocabulario' => 'Vocabulario'];

// Estado inicial del formulario: lo guardado, o lo que el maestro acaba de enviar si hubo errores.
$init = ['titulo' => '', 'texto' => '', 'zona' => 'bosque', 'aprobar' => 70, 'preguntas' => []];
if ($id) {
    $l = q('SELECT * FROM lecturas WHERE id=? AND maestro_id=?', [$id, $mid])->fetch() ?: redirect('lecturas.php');
    $init = ['titulo' => $l['titulo'], 'texto' => $l['texto'], 'zona' => $l['zona'], 'aprobar' => (int)$l['aprobar_pct'], 'preguntas' => []];
    foreach (q('SELECT * FROM preguntas WHERE lectura_id=? ORDER BY pos,id', [$id]) as $p) {
        $ops = array_map(fn($o) => ['texto' => $o['texto'], 'ok' => (bool)$o['correcta']], q('SELECT texto,correcta FROM opciones WHERE pregunta_id=? ORDER BY id', [$p['id']])->fetchAll());
        $init['preguntas'][] = ['texto' => $p['texto'], 'tipo' => $p['tipo'], 'expl' => (string)$p['explicacion'], 'ops' => $ops];
    }
}

$errores = [];
if (accion() === 'guardar') {
    $init = ['titulo' => trim((string)$_POST['titulo']), 'texto' => trim((string)$_POST['texto']), 'zona' => (string)$_POST['zona'],
             'aprobar' => max(10, min(100, (int)$_POST['aprobar'])), 'preguntas' => []];
    foreach ((array)($_POST['p'] ?? []) as $p) {
        $ops = [];
        foreach ((array)($p['op'] ?? []) as $j => $t) $ops[] = ['texto' => trim((string)$t), 'ok' => (string)$j === (string)($p['ok'] ?? '')];
        $tipo = isset($TIPOS[$p['tipo'] ?? '']) ? $p['tipo'] : 'literal';
        $init['preguntas'][] = ['texto' => trim((string)($p['texto'] ?? '')), 'tipo' => $tipo, 'expl' => trim((string)($p['expl'] ?? '')), 'ops' => $ops];
    }
    if ($init['titulo'] === '') $errores[] = 'Escribe un título.';
    if ($init['texto'] === '') $errores[] = 'Escribe el texto de la lectura.';
    if (!isset(ZONAS[$init['zona']])) $errores[] = 'Elige una zona.';
    if (!$init['preguntas']) $errores[] = 'Agrega al menos una pregunta.';
    $guardar = $init;
    foreach ($guardar['preguntas'] as $i => &$p) {
        $n = $i + 1;
        $p['ops'] = array_values(array_filter($p['ops'], fn($o) => $o['texto'] !== ''));
        if ($p['texto'] === '') $errores[] = "Pregunta $n: falta el enunciado.";
        if (count($p['ops']) < 2) $errores[] = "Pregunta $n: pon al menos 2 opciones con texto.";
        elseif (count(array_filter($p['ops'], fn($o) => $o['ok'])) !== 1) $errores[] = "Pregunta $n: marca cuál es la opción correcta.";
    }
    unset($p);
    if (!$errores) {
        guardar_lectura($id ?: null, $mid, $guardar);
        $_SESSION['flash'] = aviso('Lectura guardada. Ya aparece en el mapa de tus alumnos.');
        redirect('lecturas.php');
    }
}

cabecera($id ? 'Editar lectura' : 'Nueva lectura', 'lecturas');
?>
<h1><?= $id ? 'Editar lectura' : 'Nueva lectura' ?></h1>
<?php if ($errores) echo aviso('<b>Revisa esto:</b><ul><li>' . implode('</li><li>', array_map('h', $errores)) . '</li></ul>', false); ?>
<form method="post" id="f"><?= csrf_campo() ?><input type="hidden" name="accion" value="guardar">
  <div class="panel">
    <label>Título</label><input type="text" name="titulo" maxlength="120" required value="<?= h($init['titulo']) ?>">
    <div class="cols">
      <div><label>Zona del mapa donde aparece</label><?= zona_select('zona', $init['zona']) ?></div>
      <div><label>% de aciertos para aprobar</label><input type="number" name="aprobar" min="10" max="100" value="<?= (int)$init['aprobar'] ?>"></div>
    </div>
    <label>Texto de la lectura <span class="mini">(deja una línea en blanco entre párrafos)</span></label>
    <textarea name="texto" style="min-height:220px" required><?= h($init['texto']) ?></textarea>
  </div>
  <h2>Preguntas de opción múltiple</h2>
  <div id="preguntas"></div>
  <button type="button" class="btn sec" id="nueva">+ Agregar pregunta</button>
  <div class="fila"><button class="btn">Guardar lectura</button><a class="btn sec" href="lecturas.php" data-cerrar-modal>Cancelar</a></div>
  <?php if ($id): ?><p class="mini">Al guardar se reemplazan las preguntas; las estadísticas por pregunta de intentos anteriores se reinician.</p><?php endif; ?>
</form>
<script>
const INIT = <?= json_encode($init, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
const TIPOS = <?= json_encode($TIPOS, JSON_UNESCAPED_UNICODE) ?>;
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
let n = 0;
function opHtml(pi, oi, o) {
  return `<div class="op"><input type="radio" name="p[${pi}][ok]" value="${oi}" ${o.ok ? 'checked' : ''} title="Opción correcta">
    <input type="text" name="p[${pi}][op][${oi}]" value="${esc(o.texto)}" placeholder="Opción" maxlength="200"></div>`;
}
function agregar(p) {
  const pi = n++;
  const ops = p.ops.length ? p.ops : [{}, {}, {}, {}];
  const d = document.createElement('div');
  d.className = 'preg';
  d.innerHTML = `<div class="en-linea"><div style="flex:3"><label>Enunciado</label><input type="text" name="p[${pi}][texto]" value="${esc(p.texto)}" maxlength="300"></div>
      <div><label>Tipo</label><select name="p[${pi}][tipo]">${Object.entries(TIPOS).map(([k, v]) => `<option value="${k}" ${k === p.tipo ? 'selected' : ''}>${v}</option>`).join('')}</select></div></div>
    <label>Opciones <span class="mini">(marca el círculo de la correcta)</span></label>
    ${ops.map((o, oi) => opHtml(pi, oi, { texto: o.texto || '', ok: !!o.ok })).join('')}
    <label>Explicación si falla <span class="mini">(opcional)</span></label><input type="text" name="p[${pi}][expl]" value="${esc(p.expl)}" maxlength="300">
    <button type="button" class="btn chico rojo" style="margin-top:10px">Quitar pregunta</button>`;
  d.querySelector('.rojo').onclick = () => d.remove();
  document.getElementById('preguntas').append(d);
}
(INIT.preguntas.length ? INIT.preguntas : [{ texto: '', tipo: 'literal', expl: '', ops: [] }]).forEach(agregar);
document.getElementById('nueva').onclick = () => agregar({ texto: '', tipo: 'literal', expl: '', ops: [] });
</script>
<?php pie();

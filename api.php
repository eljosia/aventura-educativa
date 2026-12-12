<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');

$a = $_GET['a'] ?? '';
$in = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Exigir JSON evita peticiones cruzadas desde formularios de otros sitios (no pueden fijar este tipo sin permiso).
    if (!str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) json_out(['error' => 'Petición inválida'], 415);
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
}

// ---- Sin sesión ----
if ($a === 'grupo') {
    $g = q('SELECT id FROM grupos WHERE codigo=?', [strtoupper(trim((string)($_GET['codigo'] ?? '')))])->fetch();
    if (!$g) json_out(['error' => 'Ese código no existe. Revísalo con tu maestro.'], 404);
    json_out(['alumnos' => q('SELECT id,nombre,avatar,marco FROM alumnos WHERE grupo_id=? ORDER BY nombre', [$g['id']])->fetchAll()]);
}

if ($a === 'entrar') {
    $al = q('SELECT *, (bloqueado_hasta > NOW()) AS bloq FROM alumnos WHERE id=?', [(int)($in['alumno'] ?? 0)])->fetch();
    if (!$al) json_out(['error' => 'No encontré a ese alumno'], 404);
    if ($al['bloq']) json_out(['error' => 'Demasiados intentos. Espera 5 minutos.'], 429);
    if (!password_verify((string)($in['pin'] ?? ''), $al['pin'])) {
        q('UPDATE alumnos SET fallos=fallos+1, bloqueado_hasta=IF(fallos>=5, NOW() + INTERVAL 5 MINUTE, NULL), fallos=IF(fallos>=5, 0, fallos) WHERE id=?', [$al['id']]);
        json_out(['error' => 'PIN incorrecto'], 401);
    }
    q('UPDATE alumnos SET fallos=0, bloqueado_hasta=NULL, ultimo_acceso=NOW() WHERE id=?', [$al['id']]);
    session_regenerate_id(true);
    $_SESSION['aid'] = (int)$al['id'];
    json_out(['ok' => true]);
}

// ---- Con sesión ----
$al = alumno();
if (!$al) json_out(['error' => 'Sesión terminada', 'salir' => true], 401);
$aid = (int)$al['id'];
$mid = (int)$al['maestro_id'];
$GLOBALS['isla'] = (int)($al['isla'] ?? 1) ?: 1;
if ((int)$al['en_casa']) {   // por dentro de una casa: su mundo es el cuarto (isla 1000 + dueño); si la casa ya no existe se vuelve al mapa
    if (q('SELECT 1 FROM casas WHERE alumno_id=?', [$al['en_casa']])->fetch()) $GLOBALS['isla'] = 1000 + (int)$al['en_casa'];
    else { q('UPDATE alumnos SET en_casa=0, pos_x=25, pos_y=27 WHERE id=?', [$al['id']]); $al['en_casa'] = 0; }
}
$GLOBALS['grupo'] = (int)$al['grupo_id']; $GLOBALS['aid'] = $aid;
$out = fn(array $d = []) => json_out($d + ['yo' => yo($aid)]);

switch ($a) {
case 'salir':
    $_SESSION = [];
    session_destroy();
    json_out(['ok' => true]);

case 'lectura': {
    $l = q('SELECT id,titulo,texto,aprobar_pct FROM lecturas WHERE id=? AND maestro_id=?', [(int)($_GET['id'] ?? 0), $mid])->fetch();
    if (!$l) json_out(['error' => 'Lectura no encontrada'], 404);
    $ps = q('SELECT id,texto FROM preguntas WHERE lectura_id=? ORDER BY pos,id', [$l['id']])->fetchAll();
    foreach ($ps as &$p) {
        $p['ops'] = q('SELECT id,texto FROM opciones WHERE pregunta_id=?', [$p['id']])->fetchAll();
        shuffle($p['ops']);
    }
    unset($p);
    $out(['titulo' => $l['titulo'], 'texto' => $l['texto'], 'preguntas' => $ps]);
}

case 'lectura_enviar': {
    $l = q('SELECT id,texto,zona,aprobar_pct FROM lecturas WHERE id=? AND maestro_id=?', [(int)($in['id'] ?? 0), $mid])->fetch();
    if (!$l) json_out(['error' => 'Lectura no encontrada'], 404);
    $ps = q('SELECT id,texto,explicacion FROM preguntas WHERE lectura_id=? ORDER BY pos,id', [$l['id']])->fetchAll();
    if (!$ps) json_out(['error' => 'Esta lectura no tiene preguntas'], 400);
    $resp = (array)($in['resp'] ?? []);
    $bien = 0;
    $det = [];
    foreach ($ps as $p) {
        $oc = q('SELECT texto FROM opciones WHERE pregunta_id=? AND correcta=1', [$p['id']])->fetchColumn();
        $elegida = q('SELECT correcta FROM opciones WHERE id=? AND pregunta_id=?', [(int)($resp[$p['id']] ?? 0), $p['id']])->fetchColumn();
        $ok = (int)$elegida === 1;
        $bien += $ok;
        $det[] = ['id' => (int)$p['id'], 'texto' => $p['texto'], 'ok' => $ok, 'correcta' => $oc, 'expl' => $p['explicacion']];
    }
    $pct = (int)round(100 * $bien / count($ps));
    $aprobado = $pct >= (int)$l['aprobar_pct'];
    // Palabras por minuto con el tiempo que tardó (modo 'tiempo'; el micrófono llegará en una fase posterior).
    $seg = max(0, min(1800, (int)($in['segundos'] ?? 0)));
    $ppm = $seg >= 3 ? (int)round(palabras($l['texto']) / ($seg / 60)) : null;
    $ppm_valido = $ppm !== null && $ppm <= 350;
    // Se premia solo la mejora sobre lo ya ganado en esta lectura, así repetir sirve para mejorar pero no para acumular.
    $ya = (int)q('SELECT COALESCE(SUM(puntos),0) FROM intentos WHERE alumno_id=? AND lectura_id=?', [$aid, $l['id']])->fetchColumn();
    $pts = max(0, (int)round($pct / 10) - $ya);
    $primera = $aprobado && !q('SELECT 1 FROM intentos WHERE alumno_id=? AND lectura_id=? AND aprobado=1', [$aid, $l['id']])->fetch();
    q('INSERT INTO intentos (alumno_id,tipo,lectura_id,zona,pct,segundos,ppm,modo,aprobado,puntos) VALUES (?,?,?,?,?,?,?,?,?,?)',
      [$aid, 'lectura', $l['id'], $l['zona'], $pct, $seg ?: null, $ppm_valido ? $ppm : null, 'tiempo', (int)$aprobado, $pts]);
    $iid = (int)db()->lastInsertId();
    foreach ($det as $d) q('INSERT INTO respuestas (intento_id,pregunta_id,correcta) VALUES (?,?,?)', [$iid, $d['id'], (int)$d['ok']]);
    dar_puntos($aid, $pts);
    // Las vidas por leer cuestan: solo la PRIMERA vez que aprueba cada lectura (+1; +2 y vidas ilimitadas si no falla ninguna). Releer no da vidas.
    $vg = 0; $inf = false;
    if ($primera) { $vg = $bien === count($ps) ? 2 : 1; dar_vidas($aid, $vg); if ($bien === count($ps)) { $inf = true; q('UPDATE alumnos SET inf_hasta=NOW() + INTERVAL ? MINUTE WHERE id=?', [INF_MIN, $aid]); } }
    elseif ($aprobado) {}
    elseif (!(int)yo($aid)['inf']) perder_vida($aid);   // no comprendió lo suficiente: pierde una vida
    if ($npc = npc_por_id((int)($in['npc'] ?? 0)))
        q('INSERT INTO npc_alumno (alumno_id,npc,ayudas,libre_desde) VALUES (?,?,?, NOW() + INTERVAL ? MINUTE)
           ON DUPLICATE KEY UPDATE ayudas=ayudas+VALUES(ayudas), libre_desde=VALUES(libre_desde)', [$aid, $npc['id'], (int)$aprobado, ESPERA_NPC_MIN]);
    $out(['pct' => $pct, 'bien' => $bien, 'total' => count($ps), 'aprobado' => $aprobado, 'aprobar' => (int)$l['aprobar_pct'],
          'ppm' => $ppm_valido ? $ppm : null, 'muy_rapido' => $ppm !== null && !$ppm_valido, 'puntos' => $pts, 'vidas_ganadas' => $vg, 'inf' => $inf, 'detalle' => $det, 'npc' => $npc['id'] ?? null]);
}

case 'mundo': {
    $m = mundo();
    unset($m['tesoros']);   // el servidor es el único que sabe dónde están
    foreach ($m['npcs'] as &$n) $n['voz'] = substr(md5($n['pide']), 0, 12);   // el audio se busca por el texto, no por el id (los ids cambian al regenerar el mundo)
    unset($n);
    $out(['mundo' => $m]);
}

case 'estado': {
    $m = mundo();
    $espera = q('SELECT npc, libre_desde > NOW() FROM npc_alumno WHERE alumno_id=?', [$aid])->fetchAll(PDO::FETCH_KEY_PAIR);
    $sin = problemas_sin_ver($aid, $mid);
    $lect = (int)q('SELECT COUNT(*) FROM lecturas l WHERE l.maestro_id=? AND NOT EXISTS (SELECT 1 FROM intentos i WHERE i.alumno_id=? AND i.lectura_id=l.id)', [$mid, $aid])->fetchColumn();
    $obj = $al['objetivo'] === null ? null : (int)$al['objetivo'];
    $npcs = [];
    foreach (array_merge($m['npcs'], npcs_casa()) as $n) {
        $hay = match ($n['tipo']) {
            'mate' => true,
            'casa' => $n['dueno'] !== $aid,
            'lenguaje', 'logica' => ($sin[$n['tipo']] ?? 0) > 0,
            'sabio' => ($sin['acertijo'] ?? 0) > 0 && $obj === null,
            'lectura' => $lect > 0,
            'capitan' => yo($aid)['nivel'] >= ISLAS[3 - $m['isla']]['nivel'],
            default => false,
        };
        $npcs[$n['id']] = $hay && empty($espera[$n['id']]);
    }
    $hallados = [];
    $por = array_column($m['tesoros'], null, 'i');   // los tesoros de la otra isla no están en este mapa
    foreach (q('SELECT tesoro FROM tesoro_alumno WHERE alumno_id=?', [$aid])->fetchAll(PDO::FETCH_COLUMN) as $i)
        if (isset($por[$i])) $hallados[] = ['i' => (int)$i, 'x' => $por[$i]['x'], 'y' => $por[$i]['y']];
    $objetivo = $obj !== null && isset($por[$obj]) ? ['x' => $por[$obj]['x'], 'y' => $por[$obj]['y']] : null;
    $out(['pos' => ['x' => (int)$al['pos_x'], 'y' => (int)$al['pos_y']], 'npcs' => $npcs, 'hallados' => $hallados,
          'total_tesoros' => count($m['tesoros']), 'objetivo' => $objetivo]);
}

case 'explorar': {
    // shortcut: se confía en la posición que manda el cliente (un alumno hábil podría recorrer el mapa con peticiones falsas). Limitar saltos por llamada si hay trampa.
    $n = mundo()['n'];
    $x = max(0, min($n - 1, (int)($in['x'] ?? 25))); $y = max(0, min($n - 1, (int)($in['y'] ?? 27)));
    q('UPDATE alumnos SET pos_x=?, pos_y=? WHERE id=?', [$x, $y, $aid]);
    $ya = q('SELECT tesoro FROM tesoro_alumno WHERE alumno_id=?', [$aid])->fetchAll(PDO::FETCH_COLUMN);
    $obj = $al['objetivo'] === null ? null : (int)$al['objetivo'];
    // Los tesoros ya no se recogen al pasar: solo se ve una "grieta" muy de cerca y hay que escarbar (acción 'escarbar').
    $grietas = [];
    foreach (mundo()['tesoros'] as $t)
        if (!in_array($t['i'], $ya) && hypot($t['x'] - $x, $t['y'] - $y) <= 2.2) $grietas[] = ['x' => $t['x'], 'y' => $t['y']];
    $out(['grietas' => $grietas]);
}

case 'escarbar': {
    // shortcut: la posición la manda el cliente (igual que en 'explorar') y la animación de escarbar es solo visual; si hay trampa, añadir un retraso mínimo en servidor.
    $x = (int)($in['x'] ?? -99); $y = (int)($in['y'] ?? -99);
    $ya = q('SELECT tesoro FROM tesoro_alumno WHERE alumno_id=?', [$aid])->fetchAll(PDO::FETCH_COLUMN);
    $obj = $al['objetivo'] === null ? null : (int)$al['objetivo'];
    $hallados = [];
    foreach (mundo()['tesoros'] as $t) {
        if (in_array($t['i'], $ya) || hypot($t['x'] - $x, $t['y'] - $y) > 1.6) continue;
        q('INSERT IGNORE INTO tesoro_alumno (alumno_id,tesoro) VALUES (?,?)', [$aid, $t['i']]);
        $estrella = random_int(1, 100) <= 40;   // 60% monedas (casi nada de XP: el nivel se gana con lecturas y mates), 40% una estrella sin monedas ni XP
        if ($estrella) q('UPDATE alumnos SET estrellas_extra=estrellas_extra+1 WHERE id=?', [$aid]);
        else dar_puntos($aid, $t['puntos'], max(1, intdiv($t['puntos'], 10)));
        if ($obj === $t['i']) q('UPDATE alumnos SET objetivo=NULL WHERE id=?', [$aid]);
        $hallados[] = ['i' => $t['i'], 'x' => $t['x'], 'y' => $t['y'], 'puntos' => $estrella ? 0 : $t['puntos'], 'estrella' => $estrella];
        break;
    }
    $out(['hallados' => $hallados]);
}

case 'hablar': {
    $npc = npc_por_id((int)($in['npc'] ?? 0)) ?? json_out(['error' => 'Personaje no encontrado', 'recargar' => true], 404);   // el mapa del navegador es de otra isla (viajó en otra pestaña)
    // Un problema ya mostrado sigue siendo el mismo hasta que se responde (o pasan 20 min): cerrar y volver a abrir no lo cambia.
    $pend = $_SESSION['pend'][$npc['id']] ?? null;
    if ($pend && $pend['hasta'] > time() && ($npc['tipo'] !== 'capitan' || !empty($in['ayuda']))) { $_SESSION['reto'] = $pend['reto']; $out($pend['envio']); }
    unset($_SESSION['reto']);
    $viaje = 0;
    if ($npc['tipo'] === 'capitan') {   // el capitán ofrece pagar el pasaje o ganarlo ayudándolo con un reto de mates
        $dest = 3 - mundo()['isla']; $cfg = ISLAS[$dest]; $nv = (int)yo($aid)['nivel'];
        if (empty($in['ayuda'])) $out(['tipo' => 'capitan', 'texto' => $npc['pide'], 'destino' => $cfg['nombre'], 'nivel' => $cfg['nivel'], 'costo' => $cfg['costo'], 'ok' => $nv >= $cfg['nivel']]);
        if ($nv < $cfg['nivel'] || !$cfg['costo']) $out(['tipo' => 'nada', 'texto' => 'Todavía no puedes zarpar hasta allá.']);
        $viaje = $dest;
    }
    if ($npc['tipo'] === 'casa') {   // el dueño no se pregunta a sí mismo; a los visitantes les toca un problema según su nivel
        if ($npc['dueno'] === $aid) $out(['tipo' => 'nada', 'texto' => '¡Esta es tu casa! Cuando otros exploradores la visiten, los recibirá tu personaje con una pregunta.']);
        $nv0 = (int)yo($aid)['nivel']; $npc['nivel'] = $nv0 < 5 ? 1 : ($nv0 < 10 ? 2 : 3);
    }
    $sin = (int)yo($aid)['vidas'] <= 0 && !(int)yo($aid)['inf'];
    if ($npc['tipo'] === 'guia' && !$sin) $out(['tipo' => 'guia', 'texto' => $npc['pide']]);
    if ($sin && !in_array($npc['tipo'], ['guia', 'lectura'], true))
        $out(['tipo' => 'nada', 'texto' => 'Te veo muy cansado... Para recuperar fuerzas, lee una historia con atención: pídesela a Clara, la alcaldesa, o a un lector del mapa.']);
    $seg = (int)q('SELECT TIMESTAMPDIFF(SECOND, NOW(), libre_desde) FROM npc_alumno WHERE alumno_id=? AND npc=?', [$aid, $npc['id']])->fetchColumn();
    if ($seg > 0) $out(['tipo' => 'espera', 'segundos' => $seg]);

    if ($npc['tipo'] === 'lectura' || ($sin && $npc['tipo'] === 'guia')) {
        // Sin vidas se permite releer (primero las que aún no ha leído); si no, solo las nuevas.
        $l = q('SELECT l.id,l.titulo FROM lecturas l WHERE l.maestro_id=? AND (? OR NOT EXISTS (SELECT 1 FROM intentos i WHERE i.alumno_id=? AND i.lectura_id=l.id))
                ORDER BY EXISTS (SELECT 1 FROM intentos i WHERE i.alumno_id=? AND i.lectura_id=l.id), (l.zona=?) DESC, RAND() LIMIT 1', [$mid, (int)$sin, $aid, $aid, $npc['bioma']])->fetch();
        if (!$l) $out(['tipo' => 'nada', 'texto' => 'Ya me leíste todo lo que tenía. ¡Gracias! Vuelve cuando tenga más historias.']);
        $out(['tipo' => 'lectura', 'texto' => $npc['pide'], 'lectura' => (int)$l['id'], 'titulo' => $l['titulo']]);
    }

    $cat = match ($npc['tipo']) { 'sabio' => 'acertijo', 'capitan' => 'mate', 'casa' => ['mate', 'lenguaje', 'logica'][random_int(0, 2)], default => $npc['tipo'] };
    if ($cat === 'acertijo' && $al['objetivo'] !== null)
        $out(['tipo' => 'nada', 'texto' => 'Ya tienes una pista activa. ¡Sigue la brújula 🧭 hasta encontrar el tesoro y vuelve por otro acertijo!']);
    $p = elegir_problema($aid, $mid, $cat, (int)$npc['nivel']);
    if ($npc['tipo'] === 'casa' && !$p) { $cat = 'mate'; $p = elegir_problema($aid, $mid, $cat, (int)$npc['nivel']); }   // sin preguntas de esa categoría: una cuenta
    $firma = null; $cuenta = null; $num = null;
    if ($cat === 'mate' && (!$p || random_int(0, 1))) {   // cuenta escrita al estilo cuaderno (el catálogo aporta los problemas con texto)
        $p = null;
        for ($k = 0; $k < 25; $k++) {
            $g = cuenta_generada((int)$npc['nivel']);
            $firma = md5($g['texto']);
            if (!q('SELECT 1 FROM problema_alumno WHERE alumno_id=? AND firma=?', [$aid, $firma])->fetch()) break;
        }
        $ops = []; $texto = 'Resuelve la cuenta'; $expl = $g['explicacion']; $nivel = (int)$npc['nivel'];
        $cuenta = ['a' => $g['a'], 'b' => $g['b'], 'op' => $g['op'], 'cols' => strlen((string)$g['res'])]; $num = $g['res'];
    } elseif ($p) {
        $ops = json_decode($p['opciones'], true);
        $texto = $p['texto']; $expl = (string)$p['explicacion']; $nivel = (int)$p['nivel'];
    } else {
        $out(['tipo' => 'nada', 'texto' => 'Muchas gracias, pero ya me ayudaste con todo lo que necesitaba. ¡Vuelve cuando haya novedades!']);
    }
    shuffle($ops);
    $_SESSION['reto'] = ['npc' => $npc['id'], 'problema' => $p ? (int)$p['id'] : null, 'firma' => $firma, 'cat' => $cat, 'intentos' => 0,
                         'ok' => $cuenta ? $num : array_search(true, array_column($ops, 'ok'), true), 'cuenta' => (bool)$cuenta, 'pts' => PUNTOS_NIVEL[$nivel] ?? 5, 'expl' => $expl, 'bioma' => $npc['bioma'], 'viaje' => $viaje];
    $envio = ['tipo' => 'problema', 'categoria' => $cat, 'texto' => $texto, 'opciones' => array_column($ops, 'texto'), 'cuenta' => $cuenta, 'pts' => $_SESSION['reto']['pts']];
    $_SESSION['pend'][$npc['id']] = ['reto' => $_SESSION['reto'], 'envio' => $envio, 'hasta' => time() + 1200];
    $out($envio);
}

case 'responder': {
    $r = $_SESSION['reto'] ?? json_out(['error' => 'No hay ninguna pregunta pendiente'], 400);
    $ok = (int)($in[$r['cuenta'] ? 'respuesta' : 'opcion'] ?? -1) === $r['ok'];   // cuenta: número tecleado; si no, índice de la opción
    if (!$ok && ++$r['intentos'] < 2) { $_SESSION['reto'] = $r; $_SESSION['pend'][$r['npc']]['reto'] = $r; $out(['ok' => false, 'final' => false]); }
    unset($_SESSION['reto'], $_SESSION['pend'][$r['npc']]);
    if (!$ok && !(int)yo($aid)['inf']) perder_vida($aid);
    $pts = $ok ? ($r['intentos'] === 0 ? $r['pts'] : intdiv($r['pts'] + 1, 2)) : 0;
    $tope = false;
    if ($r['firma'] !== null && $pts > 0) {
        $hoy = (int)q('SELECT COUNT(*) FROM problema_alumno WHERE alumno_id=? AND firma IS NOT NULL AND puntos>0 AND DATE(creado)=CURDATE()', [$aid])->fetchColumn();
        if ($hoy >= TOPE_MATES_DIA) { $pts = 0; $tope = true; }
    }
    q('INSERT INTO problema_alumno (alumno_id,problema_id,firma,categoria,correcta,intentos,puntos) VALUES (?,?,?,?,?,?,?)',
      [$aid, $r['problema'], $r['firma'], $r['cat'], (int)$ok, $r['intentos'] + ($ok ? 1 : 0), $pts]);
    q('INSERT INTO npc_alumno (alumno_id,npc,ayudas,libre_desde) VALUES (?,?,?, NOW() + INTERVAL ? MINUTE)
       ON DUPLICATE KEY UPDATE ayudas=ayudas+VALUES(ayudas), libre_desde=VALUES(libre_desde)', [$aid, $r['npc'], (int)$ok, ESPERA_NPC_MIN]);
    dar_puntos($aid, $pts);
    if ($ok && !empty($r['viaje'])) $_SESSION['pase'] = $r['viaje'];   // pasaje ganado: lo canjea 'viajar'
    $casa = null;
    if ($ok && $r['npc'] >= 100000) {   // acertó la pregunta del dueño de una casa: ya puede entrar a ella
        $casa = $r['npc'] - 100000;
        q('INSERT IGNORE INTO casa_acceso (alumno_id,dueno_id) VALUES (?,?)', [$aid, $casa]);
    }
    $objetivo = null;
    if ($ok && $r['cat'] === 'acertijo') {   // el Sabio revela un tesoro que aún no se ha descubierto
        $ya = q('SELECT tesoro FROM tesoro_alumno WHERE alumno_id=?', [$aid])->fetchAll(PDO::FETCH_COLUMN);
        $libres = array_values(array_filter(mundo()['tesoros'], fn($t) => !in_array($t['i'], $ya)));
        shuffle($libres);
        usort($libres, fn($a, $b) => ($a['bioma'] !== $r['bioma']) <=> ($b['bioma'] !== $r['bioma']));   // prefiere el bioma del Sabio
        if ($libres) {
            q('UPDATE alumnos SET objetivo=? WHERE id=?', [$libres[0]['i'], $aid]);
            $objetivo = ['x' => $libres[0]['x'], 'y' => $libres[0]['y']];
        }
    }
    $out(['ok' => $ok, 'final' => true, 'correcta' => $r['ok'], 'explicacion' => $r['expl'], 'puntos' => $pts, 'tope' => $tope, 'objetivo' => $objetivo, 'npc' => $r['npc'], 'casa' => $casa, 'viaje' => $ok && !empty($r['viaje'])]);
}

case 'viajar': {
    // shortcut: no se comprueba que el alumno esté junto al capitán; el nivel y el pasaje sí se validan aquí.
    $dest = 3 - mundo()['isla']; $cfg = ISLAS[$dest];
    if ((int)yo($aid)['nivel'] < $cfg['nivel']) json_out(['error' => "Necesitas nivel {$cfg['nivel']}"], 400);
    if (($_SESSION['pase'] ?? 0) === $dest) unset($_SESSION['pase']);
    elseif ($cfg['costo'] && !q('UPDATE alumnos SET puntos=puntos-? WHERE id=? AND puntos>=?', [$cfg['costo'], $aid, $cfg['costo']])->rowCount())
        json_out(['error' => 'Te faltan monedas para el pasaje'], 400);
    $ini = mundo($dest)['inicio'];
    q('UPDATE alumnos SET isla=?, pos_x=?, pos_y=?, objetivo=NULL WHERE id=?', [$dest, $ini[0], $ini[1], $aid]);
    $out(['ok' => true]);
}

case 'diario': {
    $porCat = q('SELECT categoria, SUM(correcta) AS bien, COUNT(*) AS total FROM problema_alumno WHERE alumno_id=? GROUP BY categoria', [$aid])->fetchAll(PDO::FETCH_UNIQUE);
    $b = (mundo()['isla'] - 1) * 100;   // solo cuenta lo de esta isla
    $out(['tesoros' => (int)q('SELECT COUNT(*) FROM tesoro_alumno WHERE alumno_id=? AND tesoro BETWEEN ? AND ?', [$aid, $b, $b + 99])->fetchColumn(), 'total_tesoros' => count(mundo()['tesoros']),
          'ayudados' => (int)q('SELECT COUNT(*) FROM npc_alumno WHERE alumno_id=? AND ayudas>0 AND npc BETWEEN ? AND ?', [$aid, $b, $b + 99])->fetchColumn(),
          'total_npcs' => count(array_filter(mundo()['npcs'], fn($n) => !in_array($n['tipo'], ['guia', 'capitan'], true))),
          'lecturas' => (int)q("SELECT COUNT(DISTINCT lectura_id) FROM intentos WHERE alumno_id=? AND tipo='lectura' AND aprobado=1", [$aid])->fetchColumn(),
          'categorias' => $porCat]);
}

case 'casa': {
    // Dentro de una casa: lo decorado (del dueño). En el mapa: las casas de la isla y los personajes de sus dueños.
    $bl = require __DIR__ . '/casa_bloques.php';
    $nom = fn(array $f) => (int)$f['grupo_id'] === (int)$al['grupo_id'] ? $f['nombre'] : 'Explorador';   // los nombres de otros grupos no se muestran
    if ((int)$al['en_casa']) {
        $d = (int)$al['en_casa'];
        $f = q('SELECT nombre,grupo_id FROM alumnos WHERE id=?', [$d])->fetch();
        $out(['dentro' => true, 'bloques' => $bl, 'mio' => $d === $aid, 'dueno' => $d, 'nombre' => $nom($f),
              'celdas' => q('SELECT x,y,b FROM casa_obj WHERE alumno_id=?', [$d])->fetchAll()]);
    }
    $casas = [];
    $acc = array_map('intval', q('SELECT dueno_id FROM casa_acceso WHERE alumno_id=?', [$aid])->fetchAll(PDO::FETCH_COLUMN));   // casas a las que ya acertó la pregunta
    foreach (q('SELECT c.alumno_id,c.x,c.y,a.nombre,a.grupo_id FROM casas c JOIN alumnos a ON a.id=c.alumno_id WHERE c.isla=?', [$GLOBALS['isla']])->fetchAll() as $f)
        $casas[] = ['dueno' => (int)$f['alumno_id'], 'x' => (int)$f['x'], 'y' => (int)$f['y'], 'nombre' => $nom($f), 'mia' => (int)$f['alumno_id'] === $aid, 'acceso' => (int)$f['alumno_id'] === $aid || in_array((int)$f['alumno_id'], $acc, true)];
    $out(['dentro' => false, 'bloques' => $bl, 'casas' => $casas, 'costo' => COSTO_CASA, 'nivel' => NIVEL_CASA, 'tengo' => (bool)q('SELECT 1 FROM casas WHERE alumno_id=?', [$aid])->fetch(),
          'npcs' => npcs_casa(), 'talados' => q('SELECT x,y FROM talados WHERE isla=?', [$GLOBALS['isla']])->fetchAll(PDO::FETCH_NUM)]);
}

// Talar un árbol o picar una roca suelta (no edificios, casas ni la fuente): desaparece para todos los alumnos.
case 'talar': {
    if ((int)$al['en_casa']) json_out(['error' => 'Aquí no hay nada que talar'], 400);
    $x = (int)($in['x'] ?? -1); $y = (int)($in['y'] ?? -1);
    foreach (mundo()['altos'] as [$ax, $ay, , $esc])
        if ($ax === $x && $ay === $y && $esc < 2 && !($ax === 25 && $ay === 24)) {   // 25,24: fuente de la plaza
            q('INSERT IGNORE INTO talados (isla,x,y) VALUES (?,?,?)', [$GLOBALS['isla'], $x, $y]);
            $out(['ok' => true]);
        }
    json_out(['error' => 'Aquí no hay nada que talar'], 400);
}

// Construir (50 monedas) o mover (gratis) la casa: ocupa 2x2 casillas desde x,y. Los árboles y rocas sueltos que haya debajo se talan.
case 'casa_construir': {
    if ((int)$al['en_casa']) json_out(['error' => 'Sal de la casa primero'], 400);
    $m = mundo(); $n = $m['n']; $isla = (int)$GLOBALS['isla'];
    $x = (int)($in['x'] ?? -1); $y = (int)($in['y'] ?? -1);
    if ($x < 1 || $y < 1 || $x > $n - 3 || $y > $n - 3) json_out(['error' => 'Ahí no cabe la casa'], 400);
    $mia = q('SELECT isla,x,y FROM casas WHERE alumno_id=?', [$aid])->fetch();
    if (!$mia && (int)yo($aid)['nivel'] < NIVEL_CASA) json_out(['error' => 'Necesitas nivel ' . NIVEL_CASA . ' para construir tu casa'], 400);
    $suya = fn($cx, $cy) => $mia && (int)$mia['isla'] === $isla && $cx >= $mia['x'] && $cx <= $mia['x'] + 1 && $cy >= $mia['y'] && $cy <= $mia['y'] + 1;   // al mover, la casa de ahora no estorba
    $arbol = [];
    foreach ($m['altos'] as [$ax, $ay, , $esc]) $arbol[$ay * $n + $ax] = $esc;
    $talar = [];
    for ($j = 0; $j < 2; $j++) for ($i = 0; $i < 2; $i++) {
        $k = ($y + $j) * $n + $x + $i;
        if (in_array(hexdec($m['t'][$k]), [4, 5, 6, 7, 9], true)) json_out(['error' => 'Construye sobre pasto, arena o tierra: no en plaza, caminos ni agua'], 400);
        if ($suya($x + $i, $y + $j) || $m['b'][$k] === '0') continue;
        if (isset($arbol[$k]) && $arbol[$k] < 2 && $k !== 24 * $n + 25) { $talar[] = [$x + $i, $y + $j]; continue; }
        json_out(['error' => 'Ahí hay un obstáculo que no se puede talar'], 400);
    }
    foreach (q('SELECT x,y FROM casas WHERE isla=? AND alumno_id<>?', [$isla, $aid])->fetchAll() as $h)
        if (abs($h['x'] - $x) <= 2 && abs($h['y'] - $y) <= 2) json_out(['error' => 'Muy cerca de otra casa: deja una casilla libre entre las dos'], 400);
    foreach (array_merge($m['npcs'], [['x' => $m['inicio'][0], 'y' => $m['inicio'][1]]]) as $p)
        if ($p['x'] >= $x - 1 && $p['x'] <= $x + 2 && $p['y'] >= $y - 1 && $p['y'] <= $y + 2) json_out(['error' => 'Muy cerca de un personaje o de la salida'], 400);
    $libres = 0;   // alrededor tiene que quedar sitio para la puerta y para el personaje del dueño
    foreach ([[-1, -1], [0, -1], [1, -1], [2, -1], [-1, 0], [2, 0], [-1, 1], [2, 1], [-1, 2], [0, 2], [1, 2], [2, 2]] as [$i, $j]) {
        $k = ($y + $j) * $n + $x + $i;
        if ($m['b'][$k] === '0' && !in_array(hexdec($m['t'][$k]), [6, 7], true)) $libres++;
    }
    if ($libres < 3) json_out(['error' => 'No queda espacio libre alrededor de la casa'], 400);
    try {
        db()->beginTransaction();
        if (!$mia && !q('UPDATE alumnos SET puntos=puntos-? WHERE id=? AND puntos>=?', [COSTO_CASA, $aid, COSTO_CASA])->rowCount()) throw new RuntimeException('Te faltan monedas: la casa cuesta ' . COSTO_CASA . ' 🪙');
        foreach ($talar as [$tx, $ty]) q('INSERT IGNORE INTO talados (isla,x,y) VALUES (?,?,?)', [$isla, $tx, $ty]);
        q('REPLACE INTO casas (alumno_id,isla,x,y) VALUES (?,?,?,?)', [$aid, $isla, $x, $y]);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        json_out(['error' => $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo construir, intenta otra vez'], 400);
    }
    $out(['ok' => true]);
}

// Entrar a una casa de esta isla (la propia o de visita): el mundo pasa a ser el cuarto.
case 'casa_entrar': {
    if ((int)$al['en_casa']) json_out(['error' => 'Ya estás dentro'], 400);
    $d = (int)($in['dueno'] ?? 0);
    if (!q('SELECT 1 FROM casas WHERE alumno_id=? AND isla=?', [$d, $GLOBALS['isla']])->fetch()) json_out(['error' => 'Esa casa no está aquí'], 404);
    if ($d !== $aid && !q('SELECT 1 FROM casa_acceso WHERE alumno_id=? AND dueno_id=?', [$aid, $d])->fetch()) json_out(['error' => 'Para entrar, responde primero la pregunta de su dueño'], 403);
    q('UPDATE alumnos SET en_casa=?, pos_x=6, pos_y=9 WHERE id=?', [$d, $aid]);
    json_out(['ok' => true]);
}

// Salir de la casa: apareces frente a su puerta.
case 'casa_salir': {
    $d = (int)$al['en_casa'];
    if (!$d) json_out(['ok' => true]);
    $h = q('SELECT isla,x,y FROM casas WHERE alumno_id=?', [$d])->fetch();
    $p = casa_anillo(mundo((int)$h['isla']), (int)$h['x'], (int)$h['y'])[0] ?? [25, 27];
    q('UPDATE alumnos SET en_casa=0, pos_x=?, pos_y=? WHERE id=?', [$p[0], $p[1], $aid]);
    json_out(['ok' => true]);
}

// Poner (b>0) o quitar (b=0) una pieza en tu casa (cuarto de 10x10: x,y de 1 a 10). Poner sobre otra pieza la reemplaza y devuelve su costo.
case 'casa_poner': {
    if ((int)$al['en_casa'] !== $aid) json_out(['error' => 'Solo puedes decorar tu casa, estando dentro'], 400);
    $x = (int)($in['x'] ?? -1); $y = (int)($in['y'] ?? -1); $b = (int)($in['b'] ?? 0);
    $bl = require __DIR__ . '/casa_bloques.php';
    if ($x < 1 || $y < 1 || $x > 10 || $y > 10 || ($b && !isset($bl[$b]))) json_out(['error' => 'Casilla inválida'], 400);
    if ($x >= 5 && $x <= 7 && $y >= 9) json_out(['error' => 'Deja libre el paso hasta la puerta'], 400);
    try {
        db()->beginTransaction();
        $viejo = (int)q('SELECT b FROM casa_obj WHERE alumno_id=? AND x=? AND y=? FOR UPDATE', [$aid, $x, $y])->fetchColumn();
        if ($viejo === $b) { db()->rollBack(); $out(['ok' => true]); }
        $dif = ($b ? $bl[$b][1] : 0) - ($viejo ? $bl[$viejo][1] : 0);   // >0 paga, <0 devuelve
        if ($dif && !q('UPDATE alumnos SET puntos=puntos-? WHERE id=? AND puntos>=?', [$dif, $aid, max($dif, 0)])->rowCount()) throw new RuntimeException('Te faltan monedas');
        if ($b) q('REPLACE INTO casa_obj (alumno_id,x,y,b) VALUES (?,?,?,?)', [$aid, $x, $y, $b]);
        else q('DELETE FROM casa_obj WHERE alumno_id=? AND x=? AND y=?', [$aid, $x, $y]);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        json_out(['error' => $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo, intenta otra vez'], 400);
    }
    $out(['ok' => true]);
}

case 'tienda': {
    $it = q("SELECT a.id,a.tipo,a.clave,a.nombre,a.costo, (a.costo=0 OR aa.alumno_id IS NOT NULL) AS tengo
             FROM articulos a LEFT JOIN articulo_alumno aa ON aa.articulo_id=a.id AND aa.alumno_id=? ORDER BY a.tipo, a.costo, a.id", [$aid])->fetchAll();
    $out(['items' => $it]);
}

case 'comprar': {
    $it = q('SELECT * FROM articulos WHERE id=?', [(int)($in['id'] ?? 0)])->fetch();
    if (!$it) json_out(['error' => 'Artículo no encontrado'], 404);
    $ok = db()->beginTransaction();
    $tengo = $it['costo'] == 0 || q('SELECT 1 FROM articulo_alumno WHERE alumno_id=? AND articulo_id=?', [$aid, $it['id']])->fetch();
    if ($tengo) { db()->rollBack(); json_out(['error' => 'Ya lo tienes'], 400); }
    // La condición puntos>=costo va en el UPDATE para que dos toques seguidos no gasten dos veces.
    $n = q('UPDATE alumnos SET puntos=puntos-? WHERE id=? AND puntos>=?', [$it['costo'], $aid, $it['costo']])->rowCount();
    if (!$n) { db()->rollBack(); json_out(['error' => 'Te faltan puntos'], 400); }
    q('INSERT INTO articulo_alumno (alumno_id,articulo_id) VALUES (?,?)', [$aid, $it['id']]);
    db()->commit();
    $out(['ok' => true]);
}

case 'equipar': {
    $id = (int)($in['id'] ?? 0);
    if ($id === 0) {   // quitar lo puesto en una ranura (marco o accesorio)
        $t = (string)($in['tipo'] ?? 'marco');
        if ($t === 'marco') q('UPDATE alumnos SET marco=NULL WHERE id=?', [$aid]);
        else q('DELETE FROM equipado WHERE alumno_id=? AND tipo=?', [$aid, $t]);
        $out(['ok' => true]);
    }
    $it = q('SELECT a.* FROM articulos a LEFT JOIN articulo_alumno aa ON aa.articulo_id=a.id AND aa.alumno_id=?
             WHERE a.id=? AND (a.costo=0 OR aa.alumno_id IS NOT NULL)', [$aid, $id])->fetch();
    if (!$it) json_out(['error' => 'Aún no tienes ese artículo'], 400);
    if ($it['tipo'] === 'avatar' || $it['tipo'] === 'marco') q('UPDATE alumnos SET ' . $it['tipo'] . '=? WHERE id=?', [$it['clave'], $aid]);
    else q('REPLACE INTO equipado (alumno_id,tipo,articulo_id) VALUES (?,?,?)', [$aid, $it['tipo'], $it['id']]);
    $out(['ok' => true]);
}

default:
    json_out(['error' => 'Acción desconocida'], 404);
}

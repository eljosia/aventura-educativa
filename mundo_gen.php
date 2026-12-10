<?php
// Genera el mundo (50×50 casillas) y lo guarda en la tabla `mundo`.
// Se usa desde install.php / migrar.php; también por consola: php mundo_gen.php (REGENERA el mundo: los avances de tesoros y personajes dejan de coincidir).
declare(strict_types=1);

const N = 50;
const T_HIERBA = 0, T_ARENA = 1, T_ROCA = 2, T_NUBE = 3, T_PLAZA = 4, T_CAMINO = 5, T_AGUA = 6, T_LAVA = 7, T_PUENTE = 9;

// [nombre, rol, tipo de problema, sprite, matiz (grados), frase con la que pide ayuda]
const NPCS = [
    'bosque' => [
        ['Tomás', 'Leñador', 'mate', 'hombre', 0, '¡Qué bueno que llegas! Mis cuentas de leña no me salen.'],
        ['Rosa', 'Panadera', 'mate', 'mujer', 40, 'Tengo mucho pan y poco tiempo para contarlo. ¿Me ayudas?'],
        ['Flora', 'Botánica', 'lenguaje', 'mujer', 150, 'Estoy rotulando mis plantas y dudo de unas palabras.'],
        ['Luma', 'Hada del bosque', 'logica', 'aventurera', 280, 'Perdí el hilo de un patrón mágico. ¿Me echas una mano?'],
        ['Tito', 'Cartero', 'lectura', 'aventurero', 200, 'Tengo un mensaje que nadie ha leído en voz alta todavía.'],
        ['Ulises', 'Sabio del bosque', 'sabio', 'hombre', 270, 'Resuelve mi acertijo y te susurraré dónde hay un tesoro.'],
    ],
    'desierto' => [
        ['Zaid', 'Mercader', 'mate', 'hombre', 30, 'Mis camellos cargan cosas y yo ya perdí la cuenta.'],
        ['Nora', 'Camellera', 'mate', 'mujer', 330, 'Necesito repartir bien el agua de la caravana.'],
        ['Inés', 'Arqueóloga', 'lenguaje', 'aventurera', 60, 'Encontré unas inscripciones antiguas. ¿Entiendes estas palabras?'],
        ['Yasir', 'Genio curioso', 'logica', 'aventurero', 180, 'Mi lámpara tiene un candado de lógica. ¡Ayúdame a abrirlo!'],
        ['Amira', 'Escriba', 'lectura', 'mujer', 90, 'Escribí un relato y quiero oírlo leído en voz alta.'],
        ['Soraya', 'Sabia del desierto', 'sabio', 'mujer', 300, 'Las dunas guardan secretos. Resuelve mi acertijo y te guiaré.'],
    ],
    'volcan' => [
        ['Brasas', 'Herrero robot', 'mate', 'robot', 20, '¡Ay, mis engranajes! Necesito hacer unas cuentas para mi herrería.'],
        ['Piedad', 'Minera', 'mate', 'mujer', 10, 'Saqué muchas gemas de la mina y no sé cuántas son.'],
        ['Vera', 'Vulcanóloga', 'lenguaje', 'aventurera', 340, 'Mis notas del volcán tienen palabras confusas. ¿Me ayudas?'],
        ['Zeta', 'Zombi amable', 'logica', 'zombi', 0, 'No muerdo, lo prometo. Solo quiero resolver este acertijo de patrones.'],
        ['Basalto', 'Cronista', 'lectura', 'hombre', 120, 'Escribí la historia del volcán. ¿Me la lees en voz alta?'],
        ['Cenizo', 'Anciano sabio', 'sabio', 'aventurero', 350, 'El fuego esconde tesoros. Responde mi acertijo y te mostraré uno.'],
    ],
    'castillo' => [
        ['Rodrigo', 'Caballero', 'mate', 'aventurero', 220, 'Debo repartir las raciones de la guardia. ¿Me ayudas con las cuentas?'],
        ['Perla', 'Tesorera real', 'mate', 'mujer', 250, 'El tesoro del reino debe cuadrar al centavo.'],
        ['Pepe', 'Bufón', 'lenguaje', 'hombre', 310, '¡Estoy inventando rimas y las palabras se me enredan!'],
        ['Astro', 'Mago de las nubes', 'logica', 'robot', 200, 'Mi hechizo sigue una secuencia y me falta una pieza.'],
        ['Lupe', 'Bibliotecaria', 'lectura', 'aventurera', 160, 'Hay un libro precioso que merece leerse en voz alta.'],
        ['Celeste', 'Astrónoma', 'sabio', 'mujer', 230, 'Las estrellas me contaron dónde hay un tesoro. Resuelve mi acertijo.'],
    ],
];

function hash2(int $x, int $y, int $s): float {
    $h = ($x * 374761393 + $y * 668265263 + $s * 1274126177) & 0x7FFFFFFF;
    $h = (($h ^ ($h >> 13)) * 1274126177) & 0x7FFFFFFF;
    return (($h ^ ($h >> 16)) & 0x7FFFFFFF) / 0x7FFFFFFF;
}

function ruido(float $x, float $y, int $s): float {
    $x0 = (int)floor($x); $y0 = (int)floor($y);
    $fx = $x - $x0; $fy = $y - $y0;
    $fx = $fx * $fx * (3 - 2 * $fx); $fy = $fy * $fy * (3 - 2 * $fy);
    $a = hash2($x0, $y0, $s); $b = hash2($x0 + 1, $y0, $s); $c = hash2($x0, $y0 + 1, $s); $d = hash2($x0 + 1, $y0 + 1, $s);
    return $a + ($b - $a) * $fx + ($c - $a) * $fy + ($a - $b - $c + $d) * $fx * $fy;
}

function generar_mundo(): array {
    mt_srand(2026);
    $centros = ['bosque' => [13, 37, T_HIERBA, 'b'], 'desierto' => [38, 37, T_ARENA, 'd'], 'volcan' => [38, 12, T_ROCA, 'v'], 'castillo' => [12, 12, T_NUBE, 'c']];
    $i = fn(int $x, int $y) => $y * N + $x;
    $t = array_fill(0, N * N, T_HIERBA);
    $bio = array_fill(0, N * N, 'p');
    $bloq = array_fill(0, N * N, 0);
    $alto = [];   // índice => [emoji, escala]
    $nombre_bio = ['b' => 'bosque', 'd' => 'desierto', 'v' => 'volcan', 'c' => 'castillo'];

    // 1. Terreno: biomas por cercanía a su centro (con ruido), plaza al medio, costa y lagos
    for ($y = 0; $y < N; $y++) for ($x = 0; $x < N; $x++) {
        $mejor = null; $md = 1e9;
        foreach ($centros as $nom => [$cx, $cy, $tipo, $letra]) {
            $d = hypot($x - $cx, $y - $cy) + ruido($x / 6, $y / 6, 7) * 6;
            if ($d < $md) { $md = $d; $mejor = [$tipo, $letra]; }
        }
        [$tipo, $letra] = $mejor;
        if (hypot($x - 25, $y - 25) + ruido($x / 5, $y / 5, 3) * 2 < 5.5) { $tipo = T_PLAZA; $letra = 'p'; }
        $borde = min($x, $y, N - 1 - $x, N - 1 - $y);
        if ($borde < 2 || ($borde < 4 && ruido($x / 3, $y / 3, 11) < 0.45)) $tipo = T_AGUA;
        elseif ($letra !== 'p' && ruido($x / 7, $y / 7, 21) > ($letra === 'v' ? 0.82 : 0.75)) $tipo = $letra === 'v' ? T_LAVA : T_AGUA;
        $t[$i($x, $y)] = $tipo; $bio[$i($x, $y)] = $letra;
        if ($tipo === T_AGUA || $tipo === T_LAVA) $bloq[$i($x, $y)] = 1;
    }

    // 2. Caminos de la plaza a cada bioma (puentes si cruzan agua o lava)
    $marca = function (int $x, int $y) use (&$t, &$bloq, &$alto, $i) {
        $k = $i($x, $y);
        if ($t[$k] === T_AGUA || $t[$k] === T_LAVA) $t[$k] = T_PUENTE;
        elseif ($t[$k] !== T_PLAZA) $t[$k] = T_CAMINO;
        $bloq[$k] = 0; unset($alto[$k]);
    };
    $destinos = ['bosque' => [13, 40], 'desierto' => [38, 40], 'volcan' => [38, 15], 'castillo' => [12, 15]];
    foreach ($destinos as [$dx, $dy]) {
        $x = 25; $y = 25;
        while ($x !== $dx || $y !== $dy) {
            $marca($x, $y);
            if ($x !== $dx && ($y === $dy || mt_rand(0, 1))) $x += $dx <=> $x; else $y += $dy <=> $y;
        }
        $marca($dx, $dy);
    }

    // 3. Obstáculos altos (árboles, cactus, rocas) y decorado del suelo, con arboledas por ruido
    $obst = ['b' => [['🌲', .20], ['🌳', .08], ['🪨', .02]], 'd' => [['🌵', .06], ['🪨', .03], ['🌴', .015]],
             'v' => [['🪨', .10], ['🌑', .02]], 'c' => [['🌲', .06], ['🗿', .02], ['🌳', .04]]];
    $deco = ['b' => ['🌼', '🌸', '🍄', '🌿'], 'd' => ['🌾', '🦴', '🪨'], 'v' => ['🔥', '🪨', '💨'], 'c' => ['☁️', '✨', '🌸'], 'p' => ['🌸', '🌼']];
    $decos = [];
    for ($y = 2; $y < N - 2; $y++) for ($x = 2; $x < N - 2; $x++) {
        $k = $i($x, $y);
        if ($bloq[$k] || $t[$k] === T_CAMINO || $t[$k] === T_PUENTE || $t[$k] === T_PLAZA) continue;
        $b = $bio[$k];
        $factor = 0.35 + 1.3 * ruido($x / 4, $y / 4, 5);
        $r = mt_rand(0, 9999) / 10000;
        $acum = 0;
        foreach ($obst[$b] ?? [] as [$e, $p]) {
            $acum += $p * $factor;
            if ($r < $acum) { $alto[$k] = [$e, in_array($e, ['🪨', '🌑'], true) ? 0.9 : 1.5]; $bloq[$k] = 1; break; }
        }
        if (!isset($alto[$k]) && mt_rand(0, 99) < 9) $decos[] = [$x, $y, $deco[$b][mt_rand(0, count($deco[$b]) - 1)]];
    }
    // Plaza: fuente y flores
    $alto[$i(25, 24)] = ['⛲', 1.6]; $bloq[$i(25, 24)] = 1;
    for ($y = 19; $y <= 31; $y++) for ($x = 19; $x <= 31; $x++)
        if ($t[$i($x, $y)] === T_PLAZA && !$bloq[$i($x, $y)] && mt_rand(0, 99) < 6) $decos[] = [$x, $y, '🌸'];
    // Edificios de cada bioma (ocupan 2×2 casillas; el camino llega por el sur)
    foreach ([['bosque', 13, 37, '🏡', 2.2], ['desierto', 38, 37, '🏛️', 2.2], ['volcan', 38, 12, '🌋', 2.6], ['castillo', 12, 12, '🏰', 2.6]] as [$n, $lx, $ly, $e, $esc]) {
        for ($yy = $ly - 1; $yy <= $ly + 2; $yy++) for ($xx = $lx - 1; $xx <= $lx + 2; $xx++) {
            $k = $i($xx, $yy);
            if ($yy <= $ly + 1 && $t[$k] !== T_CAMINO) { $bloq[$k] = 0; unset($alto[$k]); if ($t[$k] === T_AGUA || $t[$k] === T_LAVA) $t[$k] = $centros[$n][2]; }
        }
        foreach ([[0, 0], [1, 0], [0, 1], [1, 1]] as [$ox, $oy]) $bloq[$i($lx + $ox, $ly + $oy)] = 1;
        $alto[$i($lx, $ly + 1)] = [$e, $esc];
    }
    // Aparición: la plaza, siempre libre
    $inicio = [25, 27];
    $bloq[$i(25, 27)] = 0; unset($alto[$i(25, 27)]);

    // 4. Casillas alcanzables desde el inicio (para no colocar nada en islas)
    $alcance = array_fill(0, N * N, false);
    $cola = [$i(25, 27)]; $alcance[$cola[0]] = true;
    while ($cola) {
        $k = array_pop($cola); $x = $k % N; $y = intdiv($k, N);
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$ox, $oy]) {
            $nx = $x + $ox; $ny = $y + $oy;
            if ($nx < 0 || $ny < 0 || $nx >= N || $ny >= N) continue;
            $nk = $i($nx, $ny);
            if (!$alcance[$nk] && !$bloq[$nk]) { $alcance[$nk] = true; $cola[] = $nk; }
        }
    }

    // 5. Personajes y tesoros
    $libres4 = function (int $x, int $y) use ($i, $bloq) {
        $n = 0;
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$ox, $oy]) $n += $bloq[$i($x + $ox, $y + $oy)] ? 0 : 1;
        return $n;
    };
    $cand = function (string $letra, int $min_plaza) use ($alcance, $bio, $t, $bloq, $i, $libres4) {
        $c = [];
        for ($y = 5; $y < N - 5; $y++) for ($x = 5; $x < N - 5; $x++) {
            $k = $i($x, $y);
            if ($alcance[$k] && $bio[$k] === $letra && !$bloq[$k] && $t[$k] !== T_CAMINO && $t[$k] !== T_PUENTE
                && hypot($x - 25, $y - 25) >= $min_plaza && $libres4($x, $y) >= 3) $c[] = [$x, $y];
        }
        shuffle($c);
        return $c;
    };
    $npcs = []; $ocupadas = [];
    $lejos = function (int $x, int $y, float $d) use (&$ocupadas) {
        foreach ($ocupadas as [$ox, $oy]) if (hypot($x - $ox, $y - $oy) < $d) return false;
        return true;
    };
    $id = 1;
    $npcs[] = ['id' => $id++, 'x' => 27, 'y' => 26, 'nombre' => 'Clara', 'rol' => 'Alcaldesa', 'tipo' => 'guia', 'bioma' => 'plaza',
               'sprite' => 'mujer', 'hue' => 320, 'nivel' => 1,
               'pide' => '¡Bienvenido a la Isla del Saber! Los vecinos necesitan ayuda: ayúdalos con sus problemas y ganarás 🪙 y experiencia. Toca el mapa para caminar.'];
    $bloq[$i(27, 26)] = 1; $ocupadas[] = [27, 26];
    $nivel = ['bosque' => 1, 'desierto' => 2, 'volcan' => 2, 'castillo' => 3];
    foreach (NPCS as $nom => $lista) {
        $c = $cand($centros[$nom][3], 8);
        foreach ($lista as [$n, $rol, $tipo, $sprite, $hue, $pide]) {
            $pos = null;
            foreach ([7, 5, 3] as $sep) {
                foreach ($c as $p) if ($lejos($p[0], $p[1], $sep)) { $pos = $p; break 2; }
            }
            if (!$pos) continue;
            $npcs[] = ['id' => $id++, 'x' => $pos[0], 'y' => $pos[1], 'nombre' => $n, 'rol' => $rol, 'tipo' => $tipo, 'bioma' => $nom,
                       'sprite' => $sprite, 'hue' => $hue, 'nivel' => $nivel[$nom], 'pide' => $pide];
            $bloq[$i($pos[0], $pos[1])] = 1; $ocupadas[] = $pos;
        }
    }
    $tesoros = []; $puntos = ['bosque' => 8, 'desierto' => 10, 'volcan' => 12, 'castillo' => 15];
    foreach ($centros as $nom => $cfg) {
        $c = $cand($cfg[3], 6); $n = 0;
        foreach ([9, 6, 4] as $sep) foreach ($c as $p) {   // tesoros espaciados; si el bioma es angosto, se acepta menor separación
            if ($n >= 5) break;
            if (!$lejos($p[0], $p[1], $sep)) continue;
            $tesoros[] = ['i' => count($tesoros), 'x' => $p[0], 'y' => $p[1], 'bioma' => $nom, 'puntos' => $puntos[$nom]];
            $ocupadas[] = $p; $n++;
        }
    }

    $altos = [];
    foreach ($alto as $k => [$e, $esc]) $altos[] = [$k % N, intdiv($k, N), $e, $esc];
    usort($altos, fn($a, $b) => [$a[1], $a[0]] <=> [$b[1], $b[0]]);
    return ['n' => N, 'inicio' => $inicio, 't' => implode('', $t), 'b' => implode('', $bloq), 'bio' => implode('', $bio),
            'altos' => $altos, 'deco' => $decos, 'npcs' => $npcs, 'tesoros' => $tesoros];
}

function guardar_mundo(array $m): void {
    q('REPLACE INTO mundo (id, datos) VALUES (1, ?)', [json_encode($m, JSON_UNESCAPED_UNICODE)]);
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require __DIR__ . '/lib.php';
    $m = generar_mundo();
    guardar_mundo($m);
    echo 'Mundo generado: ', count($m['npcs']), ' personajes, ', count($m['tesoros']), ' tesoros, ', count($m['altos']), " obstáculos.\n";
}

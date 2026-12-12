<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}

// Orden de la aventura: de abajo (inicio) hacia arriba (final).
const ZONAS = [
    'bosque'   => ['nombre' => 'Bosque Encantado', 'ico' => '🌲', 'deco' => ['🌲', '🌳', '🍄', '🦋', '🌼', '🐿️']],
    'desierto' => ['nombre' => 'Desierto Dorado',  'ico' => '🏜️', 'deco' => ['🌵', '🏺', '🐪', '🦂', '☀️']],
    'volcan'   => ['nombre' => 'Volcán Ceniza',    'ico' => '🌋', 'deco' => ['🔥', '🪨', '🌋', '💨']],
    'castillo' => ['nombre' => 'Castillo de las Nubes', 'ico' => '🏰', 'deco' => ['☁️', '⭐', '🐉', '🌙', '✨']],
];

function cfg(): array { static $c = null; return $c ??= require __DIR__ . '/config.php'; }

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $c = cfg();
        $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $to): never { header('Location: ' . $to); exit; }
function json_out(array $d, int $code = 200): never {
    http_response_code($code);
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_ok(): bool { return hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? '')); }

function maestro(): array {
    $m = !empty($_SESSION['mid']) ? q('SELECT id,nombre,email FROM maestros WHERE id=?', [$_SESSION['mid']])->fetch() : false;
    if (!$m) redirect('login.php');
    return $m;
}

function alumno(): ?array {
    $id = $_SESSION['aid'] ?? 0;
    return $id ? (q('SELECT a.*, g.maestro_id FROM alumnos a JOIN grupos g ON g.id=a.grupo_id WHERE a.id=?', [$id])->fetch() ?: null) : null;
}

// Nivel por experiencia (XP = puntos_total, nunca se gasta): XP para el nivel n = 4·(n-1)²  → nivel 5 a 64 XP, 10 a 324, 30 a 3364.
function nivel_de(int $xp): int { return 1 + (int)floor(sqrt($xp / 4)); }
// Estrellas (logro, no se gastan): 1 de regalo + 1 por nivel hasta el 3 + 1 al llegar al 5 + 1 al llegar al 10 + 1 cada 5 niveles desde ahí; más las que dan los tesoros ($extra).
// Las monedas 🪙 son `puntos`, que sí se gastan en la tienda.
function estrellas_de(int $nivel, int $extra = 0): int { return 1 + min(max($nivel - 1, 0), 2) + ($nivel >= 5) + ($nivel >= 10) + intdiv(max(0, $nivel - 10), 5) + $extra; }

function yo(int $aid): array {
    // Cada REGEN_MIN minutos desde la última vida recuperada (o desde la primera perdida) se recupera 1 vida; al llegar al máximo el reloj se apaga.
    $r = q('SELECT vidas, FLOOR(TIMESTAMPDIFF(SECOND, vidas_desde, NOW()) / ?) n FROM alumnos WHERE id=? AND vidas_desde IS NOT NULL', [REGEN_MIN * 60, $aid])->fetch();
    if ($r && $r['n'] > 0) {
        $v = min(VIDAS_MAX, (int)$r['vidas'] + (int)$r['n']);
        q('UPDATE alumnos SET vidas=?, vidas_desde=IF(?>=?, NULL, vidas_desde + INTERVAL ? MINUTE) WHERE id=?', [$v, $v, VIDAS_MAX, (int)$r['n'] * REGEN_MIN, $aid]);
    }
    $y = q('SELECT id,nombre,avatar,marco,puntos,vidas,puntos_total xp, estrellas_extra,
            GREATEST(0,COALESCE(TIMESTAMPDIFF(SECOND,NOW(),inf_hasta),0)) inf,
            IF(vidas_desde IS NULL,0,GREATEST(0,TIMESTAMPDIFF(SECOND,NOW(),vidas_desde + INTERVAL ? MINUTE))) regen FROM alumnos WHERE id=?', [REGEN_MIN, $aid])->fetch();
    $y['equipo'] = q('SELECT e.tipo, a.clave FROM equipado e JOIN articulos a ON a.id=e.articulo_id WHERE e.alumno_id=?', [$aid])->fetchAll(PDO::FETCH_UNIQUE);   // tipo => [clave]
    $y['nivel'] = nivel_de((int)$y['xp']);
    $y['estrellas'] = estrellas_de($y['nivel'], (int)$y['estrellas_extra']);
    $y['xp_ini'] = 4 * ($y['nivel'] - 1) ** 2;
    $y['xp_sig'] = 4 * $y['nivel'] ** 2;
    return $y;
}

// Agrega a la tienda los accesorios de accesorios.php que aún no estén (se puede llamar varias veces).
function sembrar_accesorios(): int {
    $n = 0;
    foreach (require __DIR__ . '/accesorios.php' as [$tipo, $clave, $nombre, $costo])
        if (!q('SELECT 1 FROM articulos WHERE tipo=? AND clave=?', [$tipo, $clave])->fetch()) {
            q('INSERT INTO articulos (tipo,clave,nombre,costo) VALUES (?,?,?,?)', [$tipo, $clave, $nombre, $costo]); $n++;
        }
    return $n;
}

function perder_vida(int $aid): void {
    q('UPDATE alumnos SET vidas=GREATEST(0, vidas-1), vidas_desde=COALESCE(vidas_desde, NOW()) WHERE id=?', [$aid]);
}
function dar_vidas(int $aid, int $n): void {
    q('UPDATE alumnos SET vidas=LEAST(?, vidas+?), vidas_desde=IF(vidas>=?, NULL, vidas_desde) WHERE id=?', [VIDAS_MAX, $n, VIDAS_MAX, $aid]);
}

// $n = monedas; $xp = experiencia (por defecto igual a las monedas).
function dar_puntos(int $aid, int $n, ?int $xp = null): void {
    if ($n <= 0) return;
    $xp ??= $n;
    $antes = nivel_de((int)q('SELECT puntos_total FROM alumnos WHERE id=?', [$aid])->fetchColumn());
    q('UPDATE alumnos SET puntos=puntos+?, puntos_total=puntos_total+? WHERE id=?', [$n, $xp, $aid]);
    if (nivel_de((int)q('SELECT puntos_total FROM alumnos WHERE id=?', [$aid])->fetchColumn()) > $antes)   // subir de nivel recupera todas las vidas
        dar_vidas($aid, 1);   // subir de nivel da 1 vida
}

function codigo_unico(): string {
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $c = '';
        for ($i = 0; $i < 6; $i++) $c .= $abc[random_int(0, 31)];
    } while (q('SELECT 1 FROM grupos WHERE codigo=?', [$c])->fetch());
    return $c;
}

// Alumno nuevo; elegirá su personaje la primera vez que entre. Devuelve el PIN en claro (solo se muestra una vez).
function crear_alumno(int $grupo, string $nombre, ?string $pin = null): string {
    $pin ??= str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    q('INSERT INTO alumnos (grupo_id,nombre,pin,pin_claro) VALUES (?,?,?,?)', [$grupo, $nombre, password_hash($pin, PASSWORD_DEFAULT), $pin]);
    return $pin;
}

function poner_pin(int $alumno, string $pin): void {
    q('UPDATE alumnos SET pin=?, pin_claro=?, fallos=0, bloqueado_hasta=NULL WHERE id=?', [password_hash($pin, PASSWORD_DEFAULT), $pin, $alumno]);
}

// Carita del personaje para tablas del panel. $base = ruta relativa a la raíz del juego ('' o '../').
function cara(string $slug, string $base = ''): string {
    if (!preg_match('/^[a-z]+$/', $slug)) return '<span class="av"><span>🙂</span></span>';
    return '<span class="av"><span class="cara" style="background-image:url(' . $base . 'assets/personajes/' . $slug . '/idle.png)"></span></span>';
}

function norm(string $s): string {
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    return preg_replace('/\s+/u', ' ', $s);
}

function palabras(string $t): int { return count(preg_split('/\s+/u', trim($t), -1, PREG_SPLIT_NO_EMPTY)); }

// ---- Mundo ----
// Islas: nivel mínimo y pasaje (monedas) para viajar a cada una; volver a la isla 1 siempre es gratis.
const ISLAS = [1 => ['nombre' => 'Isla del Saber', 'nivel' => 1, 'costo' => 0], 2 => ['nombre' => 'Isla Aurora', 'nivel' => 8, 'costo' => 60]];

// Mundo de la isla donde está el alumno ($GLOBALS['isla'], fijado en api.php).
function mundo(?int $isla = null): array {
    static $c = [];
    $isla ??= (int)($GLOBALS['isla'] ?? 1);
    if (!isset($c[$isla])) {
        if ($isla >= 1000) return $c[$isla] = mundo_casa($isla - 1000);   // dentro de la casa de un alumno
        $d = q('SELECT datos FROM mundo WHERE id=?', [$isla])->fetchColumn();
        if (!$d) throw new RuntimeException('Falta el mundo: ejecuta php install.php o php migrar.php');
        $d = json_decode($d, true);
        $talado = [];   // árboles y rocas que algún alumno ya taló
        foreach (q('SELECT x,y FROM talados WHERE isla=?', [$isla])->fetchAll() as $t) { $talado[$t['y'] * $d['n'] + $t['x']] = 1; $d['b'][$t['y'] * $d['n'] + $t['x']] = '0'; }
        if ($talado) $d['altos'] = array_values(array_filter($d['altos'], fn($a) => !isset($talado[$a[1] * $d['n'] + $a[0]])));
        foreach (q('SELECT x,y FROM casas WHERE isla=?', [$isla])->fetchAll() as $h) {   // las casas de los alumnos: edificios de 2x2 casillas que bloquean el paso
            foreach ([[0, 0], [1, 0], [0, 1], [1, 1]] as [$i, $j]) $d['b'][($h['y'] + $j) * $d['n'] + $h['x'] + $i] = '1';
            $d['altos'][] = [(int)$h['x'], (int)$h['y'] + 1, 'assets/casa/casa.svg', 2.4];
        }
        $c[$isla] = $d;
    }
    return $c[$isla];
}

const COSTO_CASA = 50;   // monedas que cuesta construir la casa (mover la casa es gratis)
const NIVEL_CASA = 10;   // nivel mínimo para construir la casa

// Interior de la casa de un alumno: cuarto de 12x12 casillas con pared alrededor (t 'f' = pared, 'e' = piso); la puerta de salida es la casilla 6,11. Se decora con la tabla casa_obj.
function mundo_casa(int $dueno): array {
    $n = 12; $t = $b = '';
    for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) { $pared = $x === 0 || $y === 0 || $x === $n - 1 || $y === $n - 1; $t .= $pared ? 'f' : 'e'; $b .= $pared ? '1' : '0'; }
    return ['isla' => 1000 + $dueno, 'n' => $n, 'inicio' => [6, 9], 't' => $t, 'b' => $b, 'bio' => str_repeat('h', $n * $n),
            'altos' => [[6, 11, 'assets/casa/puerta_casa.svg', 1.3]], 'deco' => [], 'npcs' => [], 'tesoros' => []];
}

// Casillas libres alrededor de la casa (2x2 en x,y), en orden de preferencia: [0] es donde apareces al salir y [1] donde se para el personaje del dueño.
function casa_anillo(array $m, int $x, int $y): array {
    $n = $m['n']; $r = [];
    foreach ([[0, 2], [1, 2], [-1, 1], [2, 1], [-1, 0], [2, 0], [0, -1], [1, -1], [-1, 2], [2, 2], [-1, -1], [2, -1]] as [$i, $j]) {
        $cx = $x + $i; $cy = $y + $j;
        if ($cx < 0 || $cy < 0 || $cx >= $n || $cy >= $n) continue;
        $k = $cy * $n + $cx;
        if ($m['b'][$k] === '0' && !in_array(hexdec($m['t'][$k]), [6, 7], true)) $r[] = [$cx, $cy];
    }
    return $r;
}

function npc_por_id(int $id): ?array {
    foreach (array_merge(mundo()['npcs'], $id >= 100000 ? npcs_casa() : []) as $n) if ($n['id'] === $id) return $n;
    return null;
}

const VIDAS_MAX = 5;
const REGEN_MIN = 15;   // minutos para recuperar 1 vida
const INF_MIN = 3;   // minutos de vidas ilimitadas tras aprobar una lectura
const ESPERA_NPC_MIN = 3;           // minutos que un personaje agradecido tarda en pedir otra ayuda
const PUNTOS_NIVEL = [1 => 5, 2 => 8, 3 => 12];
const TOPE_MATES_DIA = 20;          // problemas de mates generados con puntos por día

// ---- Catálogo de preguntas (sin repetir por alumno) ----
function sembrar_catalogo(int $mid): void {
    foreach (require __DIR__ . '/semillas.php' as [$cat, $niv, $texto, $ops, $ok, $expl]) {
        $o = [];
        foreach ($ops as $k => $t) $o[] = ['texto' => $t, 'ok' => $k === $ok];
        q('INSERT INTO problemas (maestro_id,categoria,nivel,texto,opciones,explicacion) VALUES (?,?,?,?,?,?)',
          [$mid, $cat, $niv, $texto, json_encode($o, JSON_UNESCAPED_UNICODE), $expl]);
    }
}

// Una pregunta del catálogo que este alumno aún no ha visto, de nivel parecido; null si ya vio todas.
function elegir_problema(int $aid, int $mid, string $cat, int $nivel): ?array {
    return q('SELECT p.* FROM problemas p WHERE p.maestro_id=? AND p.categoria=?
              AND NOT EXISTS (SELECT 1 FROM problema_alumno pa WHERE pa.alumno_id=? AND pa.problema_id=p.id)
              ORDER BY ABS(p.nivel - ?), RAND() LIMIT 1', [$mid, $cat, $aid, $nivel])->fetch() ?: null;
}

function problemas_sin_ver(int $aid, int $mid): array {
    return q('SELECT p.categoria, COUNT(*) FROM problemas p WHERE p.maestro_id=?
              AND NOT EXISTS (SELECT 1 FROM problema_alumno pa WHERE pa.alumno_id=? AND pa.problema_id=p.id) GROUP BY p.categoria', [$mid, $aid])->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Cuentas que no se acaban, para escribirlas "en el cuaderno": se generan en el servidor y se recuerda su firma para no repetirlas.
// La división siempre es exacta. Devuelve a, b, op (+ − × ÷), res y el texto de la cuenta.
function cuenta_generada(int $nivel): array {
    $r = fn(int $a, int $b) => random_int($a, $b);
    $t = $r(0, 2);
    if ($nivel <= 1) {
        if ($t < 2) { $a = $r(120, 1900); $b = $r(100, 1500); $op = '+'; }
        else { $a = $r(500, 2500); $b = $r(100, $a - 50); $op = '−'; }
    } elseif ($nivel === 2) {
        if ($t === 0) { $a = $r(12, 99); $b = $r(2, 9); $op = '×'; }
        elseif ($t === 1) { $a = $r(101, 499); $b = $r(2, 9); $op = '×'; }
        else { $b = $r(2, 9); $a = $b * $r(12, 99); $op = '÷'; }
    } else {
        if ($t === 0) { $a = $r(12, 49); $b = $r(11, 29); $op = '×'; }
        elseif ($t === 1) { $b = $r(2, 9); $a = $b * $r(100, 250); $op = '÷'; }
        else { $a = $r(3000, 9000); $b = $r(1000, $a - 500); $op = $r(0, 1) ? '+' : '−'; }
    }
    $res = match ($op) { '+' => $a + $b, '−' => $a - $b, '×' => $a * $b, '÷' => intdiv($a, $b) };
    return ['a' => $a, 'b' => $b, 'op' => $op, 'res' => $res, 'texto' => "$a $op $b", 'explicacion' => "$a $op $b = $res."];
}

// ---- Lecturas ----
// $d = [titulo, texto, zona, aprobar, preguntas => [[texto, tipo, expl, ops => [[texto, ok]]]]]
function guardar_lectura(?int $id, int $mid, array $d): int {
    $pdo = db();
    if ($id && !q('SELECT 1 FROM lecturas WHERE id=? AND maestro_id=?', [$id, $mid])->fetch()) throw new RuntimeException('Lectura ajena');
    $pdo->beginTransaction();
    try {
        if ($id) {
            q('UPDATE lecturas SET titulo=?,texto=?,zona=?,aprobar_pct=? WHERE id=?', [$d['titulo'], $d['texto'], $d['zona'], $d['aprobar'], $id]);
            q('DELETE FROM preguntas WHERE lectura_id=?', [$id]); // borra también sus opciones y estadísticas
        } else {
            q('INSERT INTO lecturas (maestro_id,titulo,texto,zona,aprobar_pct) VALUES (?,?,?,?,?)', [$mid, $d['titulo'], $d['texto'], $d['zona'], $d['aprobar']]);
            $id = (int)$pdo->lastInsertId();
        }
        foreach ($d['preguntas'] as $i => $p) {
            q('INSERT INTO preguntas (lectura_id,texto,tipo,explicacion,pos) VALUES (?,?,?,?,?)', [$id, $p['texto'], $p['tipo'], $p['expl'] ?: null, $i]);
            $pid = (int)$pdo->lastInsertId();
            foreach ($p['ops'] as $o) q('INSERT INTO opciones (pregunta_id,texto,correcta) VALUES (?,?,?)', [$pid, $o['texto'], $o['ok'] ? 1 : 0]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $id;
}

// Carga las lecturas largas de ejemplo (lecturas_demo*.php) que aún no existan; la opción correcta queda en una posición al azar.
function cargar_lecturas_demo(int $mid): void {
    foreach (glob(__DIR__ . '/lecturas_demo*.php') as $f) foreach (require $f as $d) {
        if (q('SELECT 1 FROM lecturas WHERE maestro_id=? AND titulo=?', [$mid, $d['titulo']])->fetch()) continue;   // ya cargada
        $d['preguntas'] = array_map(function ($p) {
            $ops = array_map(fn($t) => ['texto' => $t, 'ok' => false], $p[4]);
            array_splice($ops, random_int(0, count($ops)), 0, [['texto' => $p[3], 'ok' => true]]);
            return ['texto' => $p[0], 'tipo' => $p[1], 'expl' => $p[2], 'ops' => $ops];
        }, $d['preguntas']);
        guardar_lectura(null, $mid, $d);
    }
}

// Dueños de casas: el personaje del alumno se para junto a su casa (en el mapa) y pregunta del catálogo a quien pasa. Se le habla desde lejos; para ver la decoración se entra a la casa.
// $GLOBALS['aid'] / ['grupo'] = alumno y grupo de quien mira: solo ve los nombres de sus compañeros (los demás son "Explorador") y no ve su propio personaje (ya es su jugador).
function npcs_casa(): array {
    static $c = [];
    $isla = (int)($GLOBALS['isla'] ?? 1);
    if ($isla >= 1000) return [];
    if (isset($c[$isla])) return $c[$isla];
    $m = mundo($isla); $out = [];
    $filas = q('SELECT c.x,c.y,c.alumno_id a,al.avatar,al.marco,al.nombre,al.grupo_id FROM casas c JOIN alumnos al ON al.id=c.alumno_id WHERE c.isla=? ORDER BY c.alumno_id', [$isla])->fetchAll();
    $equipo = [];   // accesorios puestos de cada dueño (alumno => tipo => [clave]), para dibujarlo igual que en la tienda
    if ($filas) foreach (q('SELECT e.alumno_id, e.tipo, a.clave FROM equipado e JOIN articulos a ON a.id=e.articulo_id WHERE e.alumno_id IN (' . implode(',', array_map(fn($f) => (int)$f['a'], $filas)) . ')')->fetchAll() as $e)
        $equipo[$e['alumno_id']][$e['tipo']] = ['clave' => $e['clave']];
    foreach ($filas as $f) {
        $anillo = casa_anillo($m, (int)$f['x'], (int)$f['y']);
        if (count($anillo) < 2 || $f['avatar'] === '' || (int)$f['a'] === (int)($GLOBALS['aid'] ?? 0)) continue;
        [$x, $y] = $anillo[1];
        $out[] = ['id' => 100000 + (int)$f['a'], 'x' => $x, 'y' => $y, 'nombre' => (int)$f['grupo_id'] === (int)($GLOBALS['grupo'] ?? 0) ? $f['nombre'] : 'Explorador',
                  'rol' => 'Dueño de la casa', 'tipo' => 'casa', 'bioma' => 'casa', 'sprite' => $f['avatar'], 'marco' => $f['marco'], 'equipo' => (object)($equipo[$f['a']] ?? []), 'hue' => 0, 'nivel' => 1, 'voz' => '', 'dueno' => (int)$f['a'],
                  'pide' => '¡Bienvenido! Respóndeme esta pregunta: si aciertas, te dejo pasar a mi casa y ganas unas monedas.'];
    }
    return $c[$isla] = $out;
}

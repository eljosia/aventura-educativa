<?php
// Uso (solo por consola):
//   php install.php                      -> instala con maestro y alumnos DE PRUEBA (solo para desarrollo)
//   php install.php correo@ej.com clave  -> instala vacío con tu maestro (usar en el VPS)
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Ejecuta este archivo por consola: php install.php'); }
require __DIR__ . '/lib.php';
require __DIR__ . '/mundo_gen.php';

$c = cfg();
$pdo = new PDO("mysql:host={$c['db_host']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/schema.sql')))) as $sql) db()->exec($sql);

if (q('SELECT 1 FROM maestros LIMIT 1')->fetch()) exit("Ya está instalado. Nada que hacer.\n");

// Tienda
$av = [['aventurero', 'Aventurero', 0], ['aventurera', 'Aventurera', 0], ['hombre', 'Chico', 0], ['mujer', 'Chica', 0], ['robot', 'Robot', 40], ['zombi', 'Zombi', 60]];
foreach ($av as [$k, $n, $cost]) q("INSERT INTO articulos (tipo,clave,nombre,costo) VALUES ('avatar',?,?,?)", [$k, $n, $cost]);
foreach ([['plata', 'Plata', 25], ['oro', 'Oro', 40], ['fuego', 'Fuego', 60], ['hielo', 'Hielo', 60], ['neon', 'Neón', 70], ['arcoiris', 'Arcoíris', 80]] as [$k, $n, $cost])
    q("INSERT INTO articulos (tipo,clave,nombre,costo) VALUES ('marco',?,?,?)", [$k, $n, $cost]);

sembrar_accesorios();
guardar_mundo(generar_mundo());
guardar_mundo(generar_mundo(2));

$demo = $argc < 3;
$email = $demo ? 'maestro@demo.com' : $argv[1];
$clave = $demo ? 'maestro123' : $argv[2];
q('INSERT INTO maestros (nombre,email,clave) VALUES (?,?,?)', ['Maestro', $email, password_hash($clave, PASSWORD_DEFAULT)]);
$mid = (int)db()->lastInsertId();
q('INSERT INTO grupos (maestro_id,nombre,codigo) VALUES (?,?,?)', [$mid, '5.º A', codigo_unico()]);
$gid = (int)db()->lastInsertId();
$codigo = q('SELECT codigo FROM grupos WHERE id=?', [$gid])->fetchColumn();
sembrar_catalogo($mid);

if ($demo) {
    foreach ([['Ana', '1111'], ['Luis', '2222'], ['Sofía', '3333']] as [$n, $p]) crear_alumno($gid, $n, $p);

    cargar_lecturas_demo($mid);
}

echo "Instalado.\n";
echo "Maestro: $email / $clave\n";
echo "Código del grupo '5.º A': $codigo\n";
if ($demo) echo "AVISO: datos de prueba (alumnos Ana 1111, Luis 2222, Sofía 3333). No uses esto en el VPS.\n";

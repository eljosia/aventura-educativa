<?php
// Actualiza una instalación anterior al mundo abierto SIN borrar datos: php migrar.php
// Crea las tablas nuevas, agrega columnas, genera el mundo y siembra el catálogo de preguntas de cada maestro que aún no tiene.
// Las tablas viejas `acertijos` y `acertijo_alumno` quedan sin usar (puedes borrarlas a mano).
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Ejecuta este archivo por consola: php migrar.php'); }
require __DIR__ . '/lib.php';
require __DIR__ . '/mundo_gen.php';

// Versión de prueba anterior (bloques sueltos sobre el mapa): se devuelve su costo en monedas y se borra la tabla.
if (q("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='casa'")->fetch()) {
    $costo = [1 => 1, 2 => 1, 3 => 2, 4 => 2, 5 => 3, 6 => 4, 7 => 3, 8 => 5, 9 => 3, 10 => 6, 11 => 10];
    $col = q("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='casa' AND column_name='alumno_id'")->fetch();
    if ($col) foreach (q('SELECT alumno_id, b FROM casa')->fetchAll() as $r) q('UPDATE alumnos SET puntos=puntos+? WHERE id=?', [$costo[$r['b']] ?? 0, $r['alumno_id']]);
    db()->exec('DROP TABLE casa'); echo "Bloques de prueba anteriores devueltos en monedas\n";
}
foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/schema.sql')))) as $sql) db()->exec($sql);

foreach (['pos_x' => 'TINYINT NOT NULL DEFAULT 25', 'pos_y' => 'TINYINT NOT NULL DEFAULT 27', 'objetivo' => 'SMALLINT NULL', 'isla' => 'TINYINT NOT NULL DEFAULT 1', 'vidas' => 'TINYINT NOT NULL DEFAULT 5', 'inf_hasta' => 'DATETIME NULL', 'vidas_desde' => 'DATETIME NULL', 'pin_claro' => 'CHAR(4) NULL', 'estrellas_extra' => 'SMALLINT NOT NULL DEFAULT 0', 'en_casa' => 'INT NOT NULL DEFAULT 0'] as $col => $def) {
    $hay = q("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='alumnos' AND column_name=?", [$col])->fetch();
    if (!$hay) { db()->exec("ALTER TABLE alumnos ADD COLUMN $col $def"); echo "Columna alumnos.$col agregada\n"; }
}
db()->exec('ALTER TABLE npc_alumno MODIFY npc INT NOT NULL');   // los dueños de casas usan ids 100000 + alumno
// Accesorios: ranuras nuevas, columna emoji y catálogo
db()->exec("ALTER TABLE articulos MODIFY tipo ENUM('avatar','marco','cabeza','cara','cuello','mano','espalda','mascota','estela') NOT NULL");
if (q("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='articulos' AND column_name='emoji'")->fetch()) db()->exec('ALTER TABLE articulos DROP COLUMN emoji');   // versión anterior: los dibujos son SVG en assets/accesorios
echo sembrar_accesorios() . " accesorios nuevos en la tienda\n";
if (!q('SELECT 1 FROM mundo WHERE id=1')->fetch()) { guardar_mundo(generar_mundo()); echo "Mundo generado\n"; }
// Isla 1 ya existente: se le añade el capitán sin regenerarla (los avances de los alumnos siguen valiendo).
$m1 = json_decode((string)q('SELECT datos FROM mundo WHERE id=1')->fetchColumn(), true);
if (!isset($m1['isla'])) {
    $m1 = ['isla' => 1] + $m1;
    $m1['npcs'][] = ['id' => max(array_column($m1['npcs'], 'id')) + 1, 'x' => 23, 'y' => 26, 'nombre' => 'Capitán Brisa', 'rol' => 'Capitán del barco', 'tipo' => 'capitan', 'bioma' => 'plaza',
                     'sprite' => 'aventurero', 'hue' => 200, 'nivel' => 3, 'pide' => '¡Ahoy! Mi barco navega a la Isla Aurora. Paga el pasaje o ayúdame con mis cartas de navegación y viajas gratis.'];
    $m1['b'][26 * $m1['n'] + 23] = '1';
    guardar_mundo($m1); echo "Capitán añadido a la isla 1\n";
}
if (!q('SELECT 1 FROM mundo WHERE id=2')->fetch()) { guardar_mundo(generar_mundo(2)); echo "Isla 2 generada\n"; }
foreach (q('SELECT id FROM maestros')->fetchAll(PDO::FETCH_COLUMN) as $mid) {
    if (!q('SELECT 1 FROM problemas WHERE maestro_id=? LIMIT 1', [$mid])->fetch()) { sembrar_catalogo((int)$mid); echo "Catálogo sembrado para el maestro $mid\n"; }
    // Lecturas de ejemplo: solo agrega las que no existan por título (si borraste una, volverá a aparecer).
    $antes = (int)q('SELECT COUNT(*) FROM lecturas WHERE maestro_id=?', [$mid])->fetchColumn();
    cargar_lecturas_demo((int)$mid);
    echo 'Lecturas agregadas al maestro ' . $mid . ': ' . ((int)q('SELECT COUNT(*) FROM lecturas WHERE maestro_id=?', [$mid])->fetchColumn() - $antes) . "\n";
}
echo "Listo.\n";

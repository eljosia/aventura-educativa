<?php
// Actualiza una instalación anterior al mundo abierto SIN borrar datos: php migrar.php
// Crea las tablas nuevas, agrega columnas, genera el mundo y siembra el catálogo de preguntas de cada maestro que aún no tiene.
// Las tablas viejas `acertijos` y `acertijo_alumno` quedan sin usar (puedes borrarlas a mano).
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Ejecuta este archivo por consola: php migrar.php'); }
require __DIR__ . '/lib.php';
require __DIR__ . '/mundo_gen.php';

foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/schema.sql')))) as $sql) db()->exec($sql);

foreach (['pos_x' => 'TINYINT NOT NULL DEFAULT 25', 'pos_y' => 'TINYINT NOT NULL DEFAULT 27', 'objetivo' => 'SMALLINT NULL', 'vidas' => 'TINYINT NOT NULL DEFAULT 5', 'inf_hasta' => 'DATETIME NULL', 'vidas_desde' => 'DATETIME NULL'] as $col => $def) {
    $hay = q("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='alumnos' AND column_name=?", [$col])->fetch();
    if (!$hay) { db()->exec("ALTER TABLE alumnos ADD COLUMN $col $def"); echo "Columna alumnos.$col agregada\n"; }
}
// Accesorios: ranuras nuevas, columna emoji y catálogo
db()->exec("ALTER TABLE articulos MODIFY tipo ENUM('avatar','marco','cabeza','cara','cuello','mano','espalda','mascota','estela') NOT NULL");
if (q("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='articulos' AND column_name='emoji'")->fetch()) db()->exec('ALTER TABLE articulos DROP COLUMN emoji');   // versión anterior: los dibujos son SVG en assets/accesorios
echo sembrar_accesorios() . " accesorios nuevos en la tienda\n";
if (!q('SELECT 1 FROM mundo WHERE id=1')->fetch()) { guardar_mundo(generar_mundo()); echo "Mundo generado\n"; }
foreach (q('SELECT id FROM maestros')->fetchAll(PDO::FETCH_COLUMN) as $mid) {
    if (!q('SELECT 1 FROM problemas WHERE maestro_id=? LIMIT 1', [$mid])->fetch()) { sembrar_catalogo((int)$mid); echo "Catálogo sembrado para el maestro $mid\n"; }
}
echo "Listo.\n";

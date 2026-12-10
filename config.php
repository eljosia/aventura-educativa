<?php
// En el VPS los datos vienen de variables de entorno (DB_HOST, DB_NAME, DB_USER, DB_PASS); en desarrollo se usan los valores de la derecha.
return [
    'db_host' => getenv('DB_HOST') ?: '127.0.0.1',
    'db_name' => getenv('DB_NAME') ?: 'juego_educativo',
    'db_user' => getenv('DB_USER') ?: 'root',
    'db_pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
];

<?php
// Bloques y muebles para decorar la casa por dentro: id => [nombre, costo en monedas por pieza colocada, color de respaldo]. Quitar una pieza devuelve su costo.
// Se pueden pisar solo la flor (9) y la alfombra (12); el resto es sólido. El dibujo es assets/casa/<id>.svg.
return [
    1 => ['Tierra', 1, '#8a5a35'], 2 => ['Césped', 1, '#58a845'], 3 => ['Madera', 2, '#b9833f'], 4 => ['Piedra', 2, '#8d9096'],
    5 => ['Ladrillo', 3, '#b5533c'], 6 => ['Vidrio', 4, '#bfe6f2'], 7 => ['Techo', 3, '#7a3b3b'], 8 => ['Puerta', 5, '#6b4423'],
    9 => ['Flor', 3, '#e85d9c'], 10 => ['Antorcha', 6, '#ffb703'], 11 => ['Cama', 10, '#d94a4a'],
    12 => ['Alfombra', 3, '#c0392b'], 13 => ['Mesa', 8, '#a9743a'], 14 => ['Silla', 5, '#c58a4a'], 15 => ['Sofá', 15, '#3d7ea6'],
    16 => ['Planta', 6, '#3f9b3f'], 17 => ['Librero', 12, '#8a5a2b'], 18 => ['Cuadro', 7, '#7a4a1e'],
];

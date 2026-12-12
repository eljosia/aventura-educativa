<?php
// Catálogo de accesorios de la tienda: [ranura, clave, nombre, costo en monedas]. El dibujo es assets/accesorios/<ranura>/<clave>.svg y se pinta sobre el personaje (ver SLOT en assets/mapa.js).
// Ranuras: cabeza, cara, cuello, mano, espalda, mascota (te sigue) y estela (rastro al caminar). Cada ranura admite un solo accesorio a la vez.
return [
    // ---- Cabeza ----
    ['cabeza', 'flor', 'Flor', 15], ['cabeza', 'lazo', 'Lazo', 20], ['cabeza', 'gorra', 'Gorra', 20], ['cabeza', 'paja', 'Sombrero de paja', 25],
    ['cabeza', 'hongo', 'Hongo', 30], ['cabeza', 'casco', 'Casco', 35], ['cabeza', 'birrete', 'Birrete', 40], ['cabeza', 'calabaza', 'Calabaza', 45],
    ['cabeza', 'chistera', 'Chistera', 50], ['cabeza', 'loro', 'Loro en la cabeza', 60], ['cabeza', 'estrella', 'Estrella brillante', 90], ['cabeza', 'corona', 'Corona', 120],
    // ---- Cara ----
    ['cara', 'gafas', 'Gafas', 15], ['cara', 'curita', 'Curita', 25], ['cara', 'sol', 'Gafas de sol', 30], ['cara', 'buceo', 'Gafas de buceo', 40], ['cara', 'mascara', 'Máscara', 60],
    // ---- Cuello ----
    ['cuello', 'liston', 'Listón', 20], ['cuello', 'bufanda', 'Bufanda', 25], ['cuello', 'cascabel', 'Cascabel', 25], ['cuello', 'collar', 'Collar', 30],
    ['cuello', 'llave', 'Llave misteriosa', 35], ['cuello', 'amuleto', 'Amuleto', 45], ['cuello', 'medalla', 'Medalla', 60], ['cuello', 'diamante', 'Diamante', 90],
    // ---- Mano ----
    ['mano', 'helado', 'Helado', 15], ['mano', 'balon', 'Balón', 20], ['mano', 'globo', 'Globo', 20], ['mano', 'libro', 'Libro', 25], ['mano', 'linterna', 'Linterna', 30],
    ['mano', 'mapa', 'Mapa del tesoro', 35], ['mano', 'pocion', 'Poción', 40], ['mano', 'cana', 'Caña de pescar', 40], ['mano', 'telescopio', 'Telescopio', 50],
    ['mano', 'arco', 'Arco', 55], ['mano', 'escudo', 'Escudo', 55], ['mano', 'varita', 'Varita mágica', 60], ['mano', 'espada', 'Espada', 70], ['mano', 'tridente', 'Tridente', 120],
    // ---- Espalda ----
    ['espalda', 'mochila', 'Mochila', 30], ['espalda', 'maleta', 'Maleta', 35], ['espalda', 'tambor', 'Tambor', 50], ['espalda', 'violin', 'Violín', 55],
    ['espalda', 'guitarra', 'Guitarra', 60], ['espalda', 'paracaidas', 'Paracaídas', 80],
    // ---- Mascotas (te siguen) ----
    ['mascota', 'mariquita', 'Mariquita', 30], ['mascota', 'patito', 'Patito', 35], ['mascota', 'pollito', 'Pollito', 40], ['mascota', 'rana', 'Rana', 45], ['mascota', 'tortuga', 'Tortuga', 50],
    ['mascota', 'ardilla', 'Ardilla', 60], ['mascota', 'conejo', 'Conejo', 70], ['mascota', 'perro', 'Perro', 80], ['mascota', 'gato', 'Gato', 80], ['mascota', 'pinguino', 'Pingüino', 85],
    ['mascota', 'buho', 'Búho', 90], ['mascota', 'zorro', 'Zorro', 100], ['mascota', 'ajolote', 'Ajolote', 100], ['mascota', 'panda', 'Panda', 120], ['mascota', 'unicornio', 'Unicornio', 220], ['mascota', 'dragon', 'Dragón', 250],
    // ---- Estelas (rastro al caminar) ----
    ['estela', 'gotas', 'Gotas', 35], ['estela', 'hojas', 'Hojas', 40], ['estela', 'destellos', 'Destellos', 40], ['estela', 'petalos', 'Pétalos', 50],
    ['estela', 'notas', 'Notas musicales', 50], ['estela', 'nieve', 'Nieve', 60], ['estela', 'corazones', 'Corazones', 70], ['estela', 'fuego', 'Fuego', 90], ['estela', 'arcoiris', 'Arcoíris', 150],
];

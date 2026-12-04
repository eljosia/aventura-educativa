<?php
// Catálogo inicial de preguntas para 5.º de primaria. Cada maestro puede agregar, editar o borrar las suyas en el panel.
// [categoría, nivel 1-3, enunciado, [opciones...], posición de la correcta (0 = la primera), explicación]
return [
    // ---- Matemáticas ----
    ['mate', 1, 'Un panadero hornea 24 panes por hora. ¿Cuántos panes hornea en 5 horas?', ['100', '120', '110', '124'], 1, '24 × 5 = 120.'],
    ['mate', 1, 'Luisa tenía 350 estampas y regaló 128. ¿Cuántas le quedan?', ['212', '222', '232', '228'], 1, '350 − 128 = 222.'],
    ['mate', 1, 'En una caja caben 12 huevos. ¿Cuántos huevos hay en 7 cajas?', ['74', '84', '96', '82'], 1, '12 × 7 = 84.'],
    ['mate', 1, 'Un pescador atrapó 45 peces el lunes y 38 el martes. ¿Cuántos atrapó en total?', ['73', '83', '93', '82'], 1, '45 + 38 = 83.'],
    ['mate', 2, 'Un tren tiene 8 vagones con 36 pasajeros cada uno. ¿Cuántos pasajeros hay en total?', ['268', '288', '298', '248'], 1, '8 × 36 = 288.'],
    ['mate', 2, 'Repartimos 144 galletas en 12 bolsas iguales. ¿Cuántas galletas hay en cada bolsa?', ['10', '11', '12', '14'], 2, '144 ÷ 12 = 12.'],
    ['mate', 2, '¿Cuál es el perímetro de un rectángulo de 15 cm de largo y 9 cm de ancho?', ['24 cm', '48 cm', '135 cm', '38 cm'], 1, 'Perímetro = 2 × (15 + 9) = 48 cm.'],
    ['mate', 2, 'Mamá compró 3 kg de manzanas a $18 el kilo y pagó con $100. ¿Cuánto le devolvieron?', ['$36', '$44', '$46', '$54'], 2, '3 × 18 = 54 y 100 − 54 = 46.'],
    ['mate', 2, '¿Cuánto es 3/4 de 40?', ['10', '30', '20', '36'], 1, '40 ÷ 4 = 10, y 10 × 3 = 30.'],
    ['mate', 3, 'Un jardín rectangular mide 12 m de largo y 7 m de ancho. ¿Cuál es su área?', ['38 m²', '84 m²', '19 m²', '74 m²'], 1, 'Área = largo × ancho = 12 × 7 = 84 m².'],
    ['mate', 3, 'Si 5 cuadernos cuestan $65, ¿cuánto cuestan 8 cuadernos del mismo precio?', ['$104', '$100', '$114', '$96'], 0, 'Cada uno cuesta 65 ÷ 5 = 13, y 13 × 8 = 104.'],
    ['mate', 3, 'En una escuela hay 480 alumnos y el 25% va en bicicleta. ¿Cuántos van en bicicleta?', ['100', '120', '125', '96'], 1, 'El 25% es la cuarta parte: 480 ÷ 4 = 120.'],
    ['mate', 3, '¿Qué fracción es mayor: 3/5 o 2/3?', ['3/5', '2/3', 'Son iguales', 'No se puede saber'], 1, 'Con denominador 15: 3/5 = 9/15 y 2/3 = 10/15.'],
    ['mate', 3, 'Un reloj marca las 3:45. ¿Cuántos minutos faltan para las 4:30?', ['35', '45', '55', '25'], 1, 'De 3:45 a 4:00 son 15 min y de 4:00 a 4:30 son 30 min: 45 en total.'],
    // ---- Lenguaje ----
    ['lenguaje', 1, '¿Qué palabra es un sinónimo de «contento»?', ['triste', 'alegre', 'cansado', 'enojado'], 1, 'Contento y alegre significan casi lo mismo.'],
    ['lenguaje', 1, '¿Qué palabra es un antónimo (lo contrario) de «rápido»?', ['veloz', 'lento', 'ligero', 'pronto'], 1, 'Lento es lo contrario de rápido.'],
    ['lenguaje', 1, '¿Cuál palabra está escrita correctamente?', ['hacer', 'haser', 'aser', 'hazer'], 0, 'El verbo es «hacer», con c.'],
    ['lenguaje', 1, '¿Cuántas sílabas tiene la palabra «mariposa»?', ['3', '4', '5', '2'], 1, 'ma-ri-po-sa: cuatro sílabas.'],
    ['lenguaje', 2, 'En la oración «El perro grande corre rápido», ¿cuál palabra es un adjetivo?', ['perro', 'grande', 'corre', 'el'], 1, 'Grande dice cómo es el perro: es un adjetivo.'],
    ['lenguaje', 2, '¿Cuál palabra está escrita con la tilde correcta?', ['canción', 'cancion', 'cánciones', 'cancíon'], 0, 'Canción es aguda y termina en n: lleva tilde en la o.'],
    ['lenguaje', 2, '¿Qué significa la palabra «enorme»?', ['Muy pequeño', 'Muy grande', 'Muy rápido', 'Muy viejo'], 1, 'Enorme es algo de gran tamaño.'],
    ['lenguaje', 2, '¿Cuál es el plural de «lápiz»?', ['lápices', 'lápizes', 'lápises', 'lápizs'], 0, 'Las palabras que terminan en z cambian a c: lápices.'],
    ['lenguaje', 3, 'Elige la palabra que completa: «Ayer yo ___ al parque con mi abuela.»', ['voy', 'iré', 'fui', 'ir'], 2, 'Ayer indica pasado y la acción ya terminó: «fui».'],
    ['lenguaje', 3, '¿Qué tipo de palabra es «rápidamente»?', ['sustantivo', 'adverbio', 'adjetivo', 'verbo'], 1, 'Dice cómo se hace una acción: es un adverbio.'],
    // ---- Lógica y patrones ----
    ['logica', 1, '¿Qué número sigue? 2, 4, 6, 8, ...', ['9', '10', '12', '11'], 1, 'Va de 2 en 2.'],
    ['logica', 1, '¿Qué sigue? 🔺 🔵 🔺 🔵 🔺 ...', ['🔺', '🔵', '🔶', '⬛'], 1, 'Se alternan: después del triángulo va el círculo.'],
    ['logica', 2, '¿Qué número sigue? 3, 6, 12, 24, ...', ['30', '36', '48', '42'], 2, 'Cada número es el doble del anterior.'],
    ['logica', 2, 'Ana es más alta que Luis y Luis es más alto que Pedro. ¿Quién es el más bajo?', ['Ana', 'Luis', 'Pedro', 'No se sabe'], 2, 'Ana > Luis > Pedro, así que Pedro es el más bajo.'],
    ['logica', 2, '¿Qué número sigue? 1, 4, 9, 16, ...', ['20', '25', '24', '36'], 1, 'Son los cuadrados: 1×1, 2×2, 3×3, 4×4, 5×5 = 25.'],
    ['logica', 3, 'Si hoy es martes, ¿qué día será dentro de 10 días?', ['jueves', 'viernes', 'sábado', 'domingo'], 1, '7 días después es martes otra vez; 3 más: viernes.'],
    ['logica', 3, 'Hay 3 cajas. Cada una tiene 3 cajitas y cada cajita tiene 3 bolitas. ¿Cuántas bolitas hay en total?', ['9', '18', '27', '81'], 2, '3 × 3 × 3 = 27.'],
    ['logica', 3, '¿Qué número sigue? 1, 1, 2, 3, 5, 8, ...', ['11', '12', '13', '10'], 2, 'Cada número es la suma de los dos anteriores: 5 + 8 = 13.'],
    // ---- Acertijos del Sabio ----
    ['acertijo', 1, 'Tengo hojas pero no soy libro, tengo tronco pero no soy elefante. ¿Qué soy?', ['una roca', 'un árbol', 'una nube', 'una flor'], 1, 'Un árbol tiene hojas y tronco.'],
    ['acertijo', 1, 'Vuelo sin alas y lloro sin ojos. ¿Qué soy?', ['una nube', 'una mariposa', 'un avión', 'la luna'], 0, 'La nube «vuela» y «llora» cuando llueve.'],
    ['acertijo', 1, 'Tengo agujas pero no pincho, tengo números pero no sé contar. ¿Qué soy?', ['un reloj', 'un cactus', 'un erizo', 'una regla'], 0, 'Las agujas del reloj marcan la hora.'],
    ['acertijo', 2, 'Tengo ciudades sin casas, ríos sin agua y montañas sin piedras. ¿Qué soy?', ['un mapa', 'un libro', 'una foto', 'un globo'], 0, 'Un mapa dibuja ciudades, ríos y montañas.'],
    ['acertijo', 2, 'Cuanto más me seco, más mojada estoy. ¿Qué soy?', ['una toalla', 'una esponja', 'la lluvia', 'una sábana'], 0, 'La toalla se moja cuando te secas con ella.'],
    ['acertijo', 2, 'Tengo dientes pero no muerdo, y me usas para peinarte. ¿Qué soy?', ['un peine', 'una sierra', 'un ajo', 'un rastrillo'], 0, 'El peine tiene «dientes».'],
    ['acertijo', 3, 'Siempre viene pero nunca llega. ¿Qué es?', ['el mañana', 'el ayer', 'el hoy', 'la noche'], 0, 'Mañana siempre está por venir, pero cuando llega ya es hoy.'],
    ['acertijo', 3, 'Soy alta cuando soy joven y baja cuando soy vieja. ¿Qué soy?', ['un árbol', 'una vela', 'una torre', 'una niña'], 1, 'La vela se va consumiendo.'],
];

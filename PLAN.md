# Juego educativo web: plan e ideas

> **Estado:** Fase 1 en marcha. Ya hay un prototipo funcional en PHP + MySQL (ver sección 13). Este documento sirve para retomar el proyecto.
> **Última actualización:** 2026-12-03 (v4)
> **Idioma del juego y del panel:** español
> **Dispositivos objetivo:** teléfonos y tablets (diseño *mobile-first*), también debe funcionar en computadora.

---

## 1. Visión

Juego web educativo con un **mapa de aventura de 10 niveles** (referencia: mapa ilustrado tipo isla o reino con camino que une los niveles). Cada nivel contiene juegos interactivos de **lectura** y **matemáticas**.

Hay dos tipos de usuario:
- **Maestro** (panel de administración): registra a los alumnos y ve su progreso.
- **Alumno**: inicia sesión, ve su mapa y juega los niveles.

---

## 2. Pensado para teléfono y tablet

Esto condiciona casi todas las decisiones de diseño:

- **Diseño mobile-first:** se diseña primero para pantalla vertical de teléfono y luego se adapta a tablet y computadora.
- **Botones grandes** (mínimo ~48 px de alto) pensados para dedos de niños.
- **Sin acciones que dependan de hover** (pasar el mouse); todo con toque.
- **Orientación:** el mapa y los juegos deben funcionar en vertical. Evaluar si algunos juegos se ven mejor en horizontal en tablet.
- **PWA (app instalable):** que se pueda "Agregar a pantalla de inicio" y abrir como app, sin tienda de apps. Opcionalmente con soporte offline para contenido ya descargado.
- **Peso ligero:** imágenes optimizadas (WebP/SVG) para que cargue rápido con datos móviles o Wi-Fi escolar lento.
- **Micrófono en móvil:**
  - Requiere HTTPS y permiso del usuario.
  - Android + Chrome funciona mejor; Safari/iOS es más irregular, así que hay que probar pronto en dispositivos reales.
  - Explicar con claridad al alumno y al maestro cómo dar el permiso.
- **Arrastrar y soltar con el dedo:** los juegos de arrastrar piezas deben usar eventos táctiles, no solo de mouse.
- **Teclado en pantalla:** en juegos de escribir respuestas, el teclado tapa media pantalla; preferir opciones o teclado numérico propio.
- **Uso de datos y batería:** evitar videos pesados y animaciones constantes.
- **Accesibilidad:** buen contraste, texto legible y ajustable, sonidos con opción de silenciar.

---

## 3. Roles y acceso

### Maestro
- Crea y administra alumnos y grupos.
- Ve el progreso individual y del grupo.
- Crea o edita contenido (lecturas, preguntas, ejercicios).
- Puede desbloquear o reiniciar niveles.

### Alumno
- Login simple pensado para niños: **avatar + PIN de 4 dígitos** o **código de grupo + nombre**, en lugar de correo y contraseña.
- Ve su mapa y su avance.

### Opcional (más adelante)
- Rol de padre o tutor con vista de solo lectura.

---

## 4. El mapa

- Mapa ilustrado con **10 nodos** unidos por un camino.
- Estados de cada nodo: bloqueado (gris con candado), disponible, completado.
- Estrellas (1 a 3) por nivel según el desempeño.
- El avatar del alumno se mueve de un nivel al siguiente.
- Cada nivel puede tener un ambiente propio (bosque, desierto, volcán, castillo…).
- Los niveles **5 y 10** son "jefe": mezclan lo aprendido.
- Alternar materias: lectura, mate, lectura, mate…
- En móvil: mapa **vertical con scroll**, el camino serpentea hacia abajo o arriba.

> Decisión pendiente: ¿progreso lineal (hay que pasar el nivel para abrir el siguiente) o libre?

---

### 4.1 Mundo abierto y acertijos (decidido 2026-12-03)
- El alumno **explora libremente** el mapa; no es una fila de niveles.
- Cada zona tiene **actividades** (lectura, mate, acertijos) que se pueden hacer en cualquier orden.
- **Acertijos como guía:** al resolver uno, el juego da una pista que lleva a un lugar del mapa donde hay **puntos extra escondidos**.
- Tipos de acertijo: adivinanza de lectura, enigma de mate, secuencia o patrón, ordenar pistas de un texto.
- Los puntos extra se encuentran tocando el lugar correcto; sin pista, el alumno puede explorar pero cuesta más hallarlos.
- Pendiente: ¿las pistas se guardan en un "diario" del alumno? ¿El maestro crea acertijos propios?
- Esto sustituye la idea de 10 niveles lineales de la sección 4; los "jefes" pasan a ser zonas finales o desafíos especiales.

## 5. Juegos de lectura

### 5.1 Lectura en voz alta con micrófono (pieza más compleja)
- El texto se muestra y se **resalta palabra por palabra** mientras el alumno lee.
- Tecnología posible: reconocimiento de voz del navegador (Web Speech API) o un servicio externo más preciso.
- Al terminar: palabras por minuto, precisión y palabras difíciles.
- Puntos por resolver:
  - Qué pasa si el niño se traba o salta palabras (esperar, marcar la palabra, permitir reintento).
  - Ruido del salón.
  - Precisión del reconocimiento con voces infantiles en español.
  - Compatibilidad entre navegadores y sistemas.
  - **Privacidad:** definir si el audio se guarda o solo se procesa en vivo (son menores).
- Plan de contingencia: si el micrófono falla, ofrecer lectura sin micrófono (el alumno toca "ya terminé").

#### Decisiones 2026-12-03 sobre la lectura en voz alta
- **Dónde se usa:** en casa de cada alumno, un niño a la vez. Menos ruido, pero sin supervisión: el PPM es una referencia, no una nota oficial.
- **Navegador:** se pide **Chrome**. En Android el dictado funciona; en iPhone/iPad (todos los navegadores usan el motor de Safari) es irregular y está por verificar.
- **Detección:** al entrar, la app comprueba si hay dictado y permiso de micrófono. Si no, pasa al **modo por tiempo** (el alumno lee y toca "ya terminé"; PPM = palabras / tiempo total).
- **Panel del maestro:** cada intento indica si se midió con micrófono o por tiempo; no se comparan como iguales.
- **Privacidad:** el audio no se guarda; solo PPM, precisión, palabras difíciles y fecha.
- **Primer uso:** pantalla corta para padres que explica cómo dar permiso al micrófono en Chrome.
- **Paso previo a la Fase 1:** prototipo en un Android con Chrome y en un iPhone/iPad (Safari y Chrome) con niños reales.

### 5.2 Comprensión lectora
- **Decisiones 2026-12-03:** el maestro decide cuántas preguntas lleva cada lectura y el porcentaje que cuenta como "buen resultado". El alumno **puede repetir** la lectura para mejorar. Los puntos extra se **canjean** por recompensas (avatar, insignias; catálogo por definir). Los acertijos los crean **el maestro y el sistema** (hay unos de ejemplo cargados).
- **El micrófono se pospone** (pasa a Fase 3). La Fase 1 usa solo el modo por tiempo ("ya terminé"); el prototipo de voz ya no es paso previo.
- El maestro crea la lectura y sus preguntas de opción múltiple en el panel (texto, 3-4 opciones, correcta marcada, tipo y explicación opcional). Se mezcla el orden de las opciones. Un buen resultado da una pista de acertijo hacia puntos extra.
- Después de leer, preguntas de **opción múltiple** de un catálogo ligado a cada lectura.
- Tipos de pregunta: literal, inferencial y de vocabulario.
- Variantes lúdicas:
  - Ordenar los eventos del cuento.
  - Completar la frase.
  - Verdadero o falso.
  - Arrastrar la palabra a su definición.

---

## 6. Juegos de matemáticas

- Operaciones rápidas (suma, resta, multiplicación, división) con temporizador tipo arcade.
- Problemas con historia ("el pirata tiene 12 monedas…").
- Fracciones visuales (partir una pizza, arrastrar piezas).
- Series y patrones.
- Geometría: figuras, perímetro, área.
- Reloj y dinero (leer la hora, dar cambio en una tiendita).
- Comparar (mayor, menor, igual) y ordenar números.
- **Dificultad adaptativa:** si falla mucho baja el nivel de la pregunta; si acierta seguido, sube.

---

## 7. Motivación y recompensas

- Estrellas, monedas y vidas.
- Insignias ("Lector veloz", "Racha de 5 días").
- Personalizar el avatar con lo ganado.
- Efectos de sonido y música suaves, con opción de silenciar.
- Sin castigos fuertes: mensajes del estilo "inténtalo otra vez".

---

## 8. Panel del maestro

- Lista de alumnos con nivel actual, estrellas y última conexión.
- Gráficas de progreso por alumno y por grupo.
- Detección de áreas débiles (por ejemplo, "falla en fracciones").
- Reporte exportable (PDF o Excel).
- **Editor de contenido:** subir lecturas, crear preguntas y respuestas, elegir qué entra en cada nivel.
- Asignar tareas o desbloquear niveles manualmente.
- El panel también debe poder usarse desde tablet o teléfono (aunque el maestro probablemente lo use más en computadora).

---

## 9. Propuesta de fases

1. **Fase 1 (base):** login de alumno y maestro, mapa con 10 nodos, 2 o 3 niveles jugables (un juego de lectura sin micrófono y uno de matemáticas), panel básico para registrar alumnos y ver progreso.
2. **Fase 2:** resto de niveles, catálogo de preguntas editable, más tipos de juego, recompensas e insignias.
3. **Fase 3:** lectura con micrófono y resaltado en vivo (se prueba antes con un prototipo aparte por ser lo más riesgoso).
4. **Fase 4:** reportes, dificultad adaptativa, PWA offline, rol de padres.

---

## 10. Decisiones pendientes

> **Decididas 2026-12-03:** tecnología **PHP + MySQL** (desarrollo en Laragon, despliegue en el VPS del usuario con HTTPS). Recompensas canjeables: **avatares y marcos**. Arte: por conseguir (recursos libres), con SVG simples para el primer prototipo.


- [x] Alumnos: 5.º año de primaria (~10-11 años). Vocabulario y dificultad de ese grado.
- [x] Dispositivos: teléfonos y tablets. Falta saber Android o iOS y modelos.
- [ ] Un solo maestro o varios; una escuela o varias.
- [x] Progreso libre (mundo abierto con exploración). Falta decidir si algunas zonas se desbloquean por puntos.
- [ ] Contenido: ¿lo escribe el maestro o se sigue un libro o currículo?
- [ ] Reparto exacto de los 10 niveles (qué juego va en cada uno).
- [ ] Estilo visual del mapa y personajes (¿quién hará el arte?).
- [ ] Tecnología de voz (navegador o servicio externo).
- [ ] Hosting con HTTPS (necesario para micrófono y PWA).
- [ ] Qué datos del alumno se guardan (mínimos, por privacidad de menores).

---

## 11. Riesgos

- **Reconocimiento de voz con niños:** el punto más débil; probar temprano en dispositivos reales.
- **Privacidad de menores:** guardar solo lo indispensable y definir qué pasa con el audio.
- **Contenido y arte:** el mapa, personajes y preguntas pueden llevar más trabajo que el código.
- **Compatibilidad móvil:** las diferencias entre navegadores (sobre todo Safari/iOS) pueden dar sorpresas.

---

## 12. Próximos pasos sugeridos

1. Responder las decisiones pendientes de la sección 10.
2. Definir el reparto de los 10 niveles.
3. Bocetar el mapa vertical y las pantallas clave (login, mapa, un juego de lectura, un juego de mate, panel del maestro).
4. Hacer un prototipo pequeño del resaltado con micrófono en un teléfono real.
5. Elegir tecnologías y empezar la Fase 1.

---

## 13. Prototipo Fase 1 (2026-12-03)

**Arrancar en local (Laragon):** `php install.php` (crea la base `juego_educativo` con datos de prueba) y abrir `http://clp.test/juego-educativo/` o `php -S 127.0.0.1:8080` en esta carpeta.
Maestro de prueba: `maestro@demo.com` / `maestro123`. Alumnos de prueba: Ana 1111, Luis 2222, Sofía 3333 (el código de grupo lo imprime el instalador).
**En el VPS:** `php install.php correo@tuyo.com TuClave` (sin datos de prueba), editar `config.php`, servir con HTTPS.

**Hecho:** login de alumno (código de grupo → avatar → PIN) y de maestro; mapa vertical de mundo abierto con 4 zonas; lecturas con opción múltiple y PPM por tiempo; mates por zona; acertijos del Sabio con pista y tesoros escondidos; diario; tienda de avatares y marcos; panel del maestro (alumnos con PIN, editor de lecturas, acertijos con selector en el mapa, progreso y áreas débiles).

**Atajos conocidos (marcados `shortcut:` en el código):** los mates los genera el cliente (tope de 5 retos con puntos al día); el login del maestro solo tiene pausa de 1 s por fallo (añadir fail2ban en el VPS); sin PWA ni arte propio (todo con emojis y CSS).
**Pendiente:** probar en teléfonos reales, arte definitivo, micrófono (Fase 3), reportes exportables, PWA.

**Personajes (2026-12-03):** el alumno elige un personaje 2D la primera vez que entra (Kenney *Toon Characters 1*, CC0, en `assets/personajes/`, licencia incluida). Aventurero, aventurera, chico y chica son gratis; robot (40 ⭐) y zombi (60 ⭐) se compran en la tienda. El personaje camina por el mapa con animación de 8 cuadros; los marcos de la tienda le dan un aura. Se toca el mapa para caminar: en una actividad la abre, en un lugar vacío busca tesoros.
**Nota de instalación:** instalaciones hechas antes de este cambio deben migrar la tabla `articulos` (avatares) y `alumnos.avatar`; en el VPS se instala desde cero.

## 14. Mundo abierto 50×50 (reemplaza el mapa de 4 zonas)
- Mapa generado por `mundo_gen.php` (determinista, guardado en tabla `mundo`): plaza central + 4 biomas, ríos/lava con puentes, caminos, 25 personajes, 20 tesoros ocultos (grietas) (solo el servidor sabe dónde).
- Los personajes (NPC) piden ayuda con preguntas del **banco de preguntas** (`problemas`, editable en `maestro/problemas.php`); `problema_alumno` evita repetir; si se acaban, las cuentas se generan. Cada NPC descansa 3 min tras ayudar.
- Los Sabios dan una brújula 🧭 hacia un tesoro. Los tesoros son grietas 🕳️ que solo se ven a ≤ 2,2 casillas (`api.php?a=explorar`); hay que tocarlas y escarbar ~2,4 s (`api.php?a=escarbar`) para ganarlas.
- Actualizar una instalación existente: `php migrar.php`. Instalación nueva: `php install.php`.
- Atajos: la posición la envía el cliente (sin anti-trampa); el mapa explorado se guarda solo en el dispositivo; `progreso.php` aún no muestra estadísticas por categoría del banco.
- Vidas: 5 ❤️ máx; -1 al fallar una pregunta (2 intentos); +1 por tesoro; +1/+2 al aprobar una lectura (90%+). Con 0, solo Clara y los lectores dan lecturas (se puede releer).
- Al aprobar una lectura: vidas ilimitadas 5 min (INF_MIN en lib.php, columna alumnos.inf_hasta); el HUD muestra ♾️ con cuenta regresiva.
- Vidas y niveles: fallar pregunta o no aprobar lectura = -1 ❤️; a los 30 min (REGEN_MIN) de la primera vida perdida se recuperan todas; XP = puntos_total, nivel = 1+floor(sqrt(xp/10)); subir de nivel recupera todas las vidas.
- Banner superior rediseñado con íconos PNG de Flaticon (assets/iconos/, créditos en CREDITOS.txt y en el login).
- Lecturas de demo largas (~400 palabras, 8 preguntas) en lecturas_demo.php; cargar_lecturas_demo() en lib.php.
- Vidas más difíciles: sin vida por tesoro; +1 vida solo la primera vez que se aprueba cada lectura (+2 y 3 min ilimitadas si es perfecta); releer no da vidas; subir de nivel da +1; regeneración total a los 30 min.
- Lecturas de demo: 19 (lecturas_demo*.php, ~300-450 palabras, 8 preguntas c/u); cargar_lecturas_demo() es idempotente y salta las que ya existen por título.
- Panel del maestro rediseñado (assets/maestro.css + maestro/_top.php): tema claro, barra lateral ≥760px, pestañas inferiores en móvil, tablas que se apilan como tarjetas <720px, íconos SVG.

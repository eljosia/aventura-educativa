CREATE TABLE IF NOT EXISTS maestros (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  clave VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS grupos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  maestro_id INT NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  codigo CHAR(6) NOT NULL UNIQUE,
  FOREIGN KEY (maestro_id) REFERENCES maestros(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS alumnos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  grupo_id INT NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  pin VARCHAR(255) NOT NULL,
  pin_claro CHAR(4) NULL, -- el maestro puede ver y cambiar el PIN (4 dígitos: el hash solo protege de cara a fuera, no de un ataque de fuerza bruta)
  avatar VARCHAR(16) NOT NULL DEFAULT '', -- personaje elegido (carpeta en assets/personajes); vacío = aún no elige
  marco VARCHAR(24) NULL,
  puntos INT NOT NULL DEFAULT 0,
  puntos_total INT NOT NULL DEFAULT 0,
  fallos TINYINT NOT NULL DEFAULT 0,
  bloqueado_hasta DATETIME NULL,
  ultimo_acceso DATETIME NULL,
  pos_x TINYINT NOT NULL DEFAULT 25,
  pos_y TINYINT NOT NULL DEFAULT 27,
  objetivo SMALLINT NULL,
  isla TINYINT NOT NULL DEFAULT 1,
  vidas TINYINT NOT NULL DEFAULT 5,
  inf_hasta DATETIME NULL,
  vidas_desde DATETIME NULL,
  estrellas_extra SMALLINT NOT NULL DEFAULT 0, -- estrellas halladas en tesoros (las de nivel se calculan)
  en_casa INT NOT NULL DEFAULT 0, -- 0 = en el mapa; si no, id del alumno cuya casa está visitando por dentro
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (grupo_id) REFERENCES grupos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lecturas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  maestro_id INT NOT NULL,
  titulo VARCHAR(120) NOT NULL,
  texto TEXT NOT NULL,
  zona VARCHAR(12) NOT NULL,
  aprobar_pct TINYINT NOT NULL DEFAULT 70,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (maestro_id) REFERENCES maestros(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS preguntas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lectura_id INT NOT NULL,
  texto VARCHAR(300) NOT NULL,
  tipo ENUM('literal','inferencial','vocabulario') NOT NULL DEFAULT 'literal',
  explicacion VARCHAR(300) NULL,
  pos TINYINT NOT NULL DEFAULT 0,
  FOREIGN KEY (lectura_id) REFERENCES lecturas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS opciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pregunta_id INT NOT NULL,
  texto VARCHAR(200) NOT NULL,
  correcta TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (pregunta_id) REFERENCES preguntas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS intentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alumno_id INT NOT NULL,
  tipo ENUM('lectura','mate') NOT NULL,
  lectura_id INT NULL,
  zona VARCHAR(12) NOT NULL,
  pct TINYINT NOT NULL,
  segundos INT NULL,
  ppm INT NULL,
  modo VARCHAR(10) NOT NULL DEFAULT 'tiempo',
  aprobado TINYINT(1) NOT NULL DEFAULT 0,
  puntos INT NOT NULL DEFAULT 0,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
  FOREIGN KEY (lectura_id) REFERENCES lecturas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS respuestas (
  intento_id INT NOT NULL,
  pregunta_id INT NOT NULL,
  correcta TINYINT(1) NOT NULL,
  PRIMARY KEY (intento_id, pregunta_id),
  FOREIGN KEY (intento_id) REFERENCES intentos(id) ON DELETE CASCADE,
  FOREIGN KEY (pregunta_id) REFERENCES preguntas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS articulos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('avatar','marco','cabeza','cara','cuello','mano','espalda','mascota','estela') NOT NULL,
  clave VARCHAR(24) NOT NULL,
  nombre VARCHAR(40) NOT NULL,
  costo INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Accesorio puesto en cada ranura (cabeza, cara, cuello, mano, espalda, mascota, estela)
CREATE TABLE IF NOT EXISTS equipado (
  alumno_id INT NOT NULL,
  tipo VARCHAR(12) NOT NULL,
  articulo_id INT NOT NULL,
  PRIMARY KEY (alumno_id, tipo),
  FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
  FOREIGN KEY (articulo_id) REFERENCES articulos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS articulo_alumno (
  alumno_id INT NOT NULL,
  articulo_id INT NOT NULL,
  PRIMARY KEY (alumno_id, articulo_id),
  FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
  FOREIGN KEY (articulo_id) REFERENCES articulos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mundo (
  id TINYINT PRIMARY KEY,
  datos LONGTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS problemas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  maestro_id INT NOT NULL,
  categoria ENUM('mate','lenguaje','logica','acertijo') NOT NULL,
  nivel TINYINT NOT NULL DEFAULT 1,
  texto VARCHAR(400) NOT NULL,
  opciones TEXT NOT NULL,
  explicacion VARCHAR(300) NULL,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (maestro_id) REFERENCES maestros(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS problema_alumno (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alumno_id INT NOT NULL,
  problema_id INT NULL,
  firma CHAR(32) NULL,
  categoria VARCHAR(10) NOT NULL,
  correcta TINYINT(1) NOT NULL,
  intentos TINYINT NOT NULL,
  puntos INT NOT NULL DEFAULT 0,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (alumno_id, problema_id),
  KEY (alumno_id, firma),
  FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
  FOREIGN KEY (problema_id) REFERENCES problemas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS npc_alumno (
  alumno_id INT NOT NULL,
  npc INT NOT NULL, -- ids de la isla (<200) o 100000 + alumno (dueño de una casa)
  ayudas INT NOT NULL DEFAULT 0,
  libre_desde DATETIME NOT NULL,
  PRIMARY KEY (alumno_id, npc),
  FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tesoro_alumno (
  alumno_id INT NOT NULL,
  tesoro SMALLINT NOT NULL,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (alumno_id, tesoro),
  FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Casa de cada alumno en el mapa (ocupa 2x2 casillas desde x,y) y lo que decoró por dentro (cuarto de 10x10: x,y de 1 a 10).
CREATE TABLE IF NOT EXISTS casas (
  alumno_id INT NOT NULL PRIMARY KEY,
  isla TINYINT NOT NULL,
  x TINYINT NOT NULL,
  y TINYINT NOT NULL,
  FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Quién ya acertó la pregunta del dueño y puede entrar a su casa (dueno_id = alumno dueño de la casa).
CREATE TABLE IF NOT EXISTS casa_acceso (
  alumno_id INT NOT NULL,
  dueno_id INT NOT NULL,
  PRIMARY KEY (alumno_id, dueno_id),
  FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
  FOREIGN KEY (dueno_id) REFERENCES alumnos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS casa_obj (
  alumno_id INT NOT NULL,
  x TINYINT NOT NULL,
  y TINYINT NOT NULL,
  b TINYINT NOT NULL,
  PRIMARY KEY (alumno_id, x, y),
  FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- El mapa es global: lo que se tala lo ven todos los alumnos (de cualquier grupo) en su siguiente carga.
-- Árboles y rocas talados (ya no salen en el mundo de esa isla).
CREATE TABLE IF NOT EXISTS talados (
  isla TINYINT NOT NULL,
  x TINYINT NOT NULL,
  y TINYINT NOT NULL,
  PRIMARY KEY (isla, x, y)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

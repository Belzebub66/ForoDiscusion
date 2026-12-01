-- Foro de discusión: modelos primitivos de machine learning
-- Instalación para XAMPP/MariaDB:
-- 1. Inicia MySQL desde el panel de XAMPP.
-- 2. Importa este archivo desde phpMyAdmin, o ejecútalo con:
--    C:\xampp\mysql\bin\mysql.exe -u root -p < db\install.sql (CMD, desde la raíz)
-- La base de datos y los datos de ejemplo se crean si todavía no existen.
-- Conserva los archivos de storage\attachments: contienen los cinco adjuntos ficticios
-- vinculados abajo. Apache bloquea el acceso directo; usa attachment.php para servirlos.

CREATE DATABASE IF NOT EXISTS foro_ml_primitivo
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE foro_ml_primitivo;

CREATE TABLE IF NOT EXISTS roles (
    id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(30) NOT NULL,
    descripcion VARCHAR(150) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rol_id TINYINT UNSIGNED NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(500) NOT NULL DEFAULT '',
    correo VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_correo (correo),
    KEY idx_usuarios_rol (rol_id),
    CONSTRAINT fk_usuarios_rol
        FOREIGN KEY (rol_id) REFERENCES roles (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS descripcion VARCHAR(500) NOT NULL DEFAULT '' AFTER nombre;

CREATE TABLE IF NOT EXISTS temas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    creado_por INT UNSIGNED NULL,
    nombre VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    descripcion VARCHAR(500) NOT NULL,
    estado ENUM('activo', 'archivado') NOT NULL DEFAULT 'activo',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_temas_slug (slug),
    KEY idx_temas_estado_nombre (estado, nombre),
    KEY idx_temas_creado_por (creado_por),
    CONSTRAINT fk_temas_creador
        FOREIGN KEY (creado_por) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS publicaciones (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tema_id INT UNSIGNED NOT NULL,
    autor_id INT UNSIGNED NULL,
    titulo VARCHAR(180) NOT NULL,
    contenido MEDIUMTEXT NOT NULL,
    estado ENUM('publicada', 'borrador', 'archivada') NOT NULL DEFAULT 'publicada',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_publicaciones_tema_fecha (tema_id, creado_en),
    KEY idx_publicaciones_autor_fecha (autor_id, creado_en),
    KEY idx_publicaciones_estado_fecha (estado, creado_en),
    FULLTEXT KEY ft_publicaciones_busqueda (titulo, contenido),
    CONSTRAINT fk_publicaciones_tema
        FOREIGN KEY (tema_id) REFERENCES temas (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_publicaciones_autor
        FOREIGN KEY (autor_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS comentarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    publicacion_id INT UNSIGNED NOT NULL,
    autor_id INT UNSIGNED NULL,
    contenido TEXT NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_comentarios_publicacion_fecha (publicacion_id, creado_en),
    KEY idx_comentarios_autor (autor_id),
    CONSTRAINT fk_comentarios_publicacion
        FOREIGN KEY (publicacion_id) REFERENCES publicaciones (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_comentarios_autor
        FOREIGN KEY (autor_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS adjuntos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    publicacion_id INT UNSIGNED NOT NULL,
    subido_por INT UNSIGNED NULL,
    nombre_original VARCHAR(255) NOT NULL,
    clave_almacenamiento CHAR(36) NOT NULL,
    tipo_mime VARCHAR(100) NOT NULL,
    tamano_bytes INT UNSIGNED NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_adjuntos_clave (clave_almacenamiento),
    KEY idx_adjuntos_publicacion (publicacion_id),
    KEY idx_adjuntos_subido_por (subido_por),
    CONSTRAINT chk_adjuntos_tipo
        CHECK (tipo_mime IN ('application/pdf', 'image/jpeg', 'image/png')),
    CONSTRAINT chk_adjuntos_tamano
        CHECK (tamano_bytes BETWEEN 1 AND 5242880),
    CONSTRAINT fk_adjuntos_publicacion
        FOREIGN KEY (publicacion_id) REFERENCES publicaciones (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_adjuntos_usuario
        FOREIGN KEY (subido_por) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Hash bcrypt de demostración compatible con password_verify() de PHP.
-- Sustituye estos hashes antes de desplegar y no uses estas cuentas en producción.
INSERT IGNORE INTO roles (id, nombre, descripcion) VALUES
    (1, 'administrador', 'Administra temas, publicaciones y usuarios.'),
    (2, 'miembro', 'Participa en los temas y publica comentarios.');

INSERT IGNORE INTO usuarios (id, rol_id, nombre, correo, password_hash) VALUES
    (1, 1, 'Ada Administradora', 'ada.admin@example.test',
     '$2y$10$X1yri6ikYFTOFtDzUdYSBeYNHbW3aeky2Xyr3liEq7Gjqpho6vodO'),
    (2, 2, 'Alan Miembro', 'alan.miembro@example.test',
     '$2y$10$YU9Ifuc0KOCfmt/YKkpPRe/LjV.BSV0dkGgu.qpFydy8Q7Nu1z92K');

UPDATE usuarios
SET password_hash = '$2y$10$X1yri6ikYFTOFtDzUdYSBeYNHbW3aeky2Xyr3liEq7Gjqpho6vodO'
WHERE id = 1 AND correo = 'ada.admin@example.test';

UPDATE usuarios
SET password_hash = '$2y$10$YU9Ifuc0KOCfmt/YKkpPRe/LjV.BSV0dkGgu.qpFydy8Q7Nu1z92K'
WHERE id = 2 AND correo = 'alan.miembro@example.test';

INSERT IGNORE INTO temas (id, creado_por, nombre, slug, descripcion) VALUES
    (1, 1, 'Fundamentos', 'fundamentos', 'Conceptos básicos y primeros principios del aprendizaje automático.'),
    (2, 1, 'Regresión', 'regresion', 'Modelos lineales para estimar valores continuos.'),
    (3, 1, 'Clasificación', 'clasificacion', 'Algoritmos para asignar clases a observaciones.'),
    (4, 1, 'Agrupamiento', 'agrupamiento', 'Métodos no supervisados para encontrar grupos.'),
    (5, 1, 'Evaluación y preparación', 'evaluacion-preparacion', 'Preparación de datos y evaluación de modelos sencillos.');

INSERT IGNORE INTO publicaciones (id, tema_id, autor_id, titulo, contenido) VALUES
    (1, 1, 1, '¿Qué entendemos por un modelo de machine learning?',
     'Un modelo aprende patrones a partir de ejemplos y los usa para producir predicciones. ¿Qué ejemplos simples ayudan a explicarlo?'),
    (2, 1, 2, 'Diferencia entre algoritmo y modelo',
     'El algoritmo describe el procedimiento de aprendizaje; el modelo es el resultado ajustado con datos. Compartan analogías útiles.'),
    (3, 1, 1, 'Aprendizaje supervisado y no supervisado',
     'Comparemos ambos enfoques con ejemplos pequeños que se puedan resolver a mano.'),
    (4, 1, 2, '¿Por qué empezar con modelos simples?',
     'Los modelos sencillos facilitan entender supuestos, errores y límites antes de pasar a métodos más complejos.'),
    (5, 2, 1, 'Regresión lineal desde cero',
     '¿Cómo interpretar la pendiente y el intercepto de una recta ajustada a datos de entrenamiento?'),
    (6, 2, 2, 'Mínimos cuadrados en una dimensión',
     'La suma de errores cuadrados ofrece una forma intuitiva de encontrar la recta que mejor se ajusta a los puntos.'),
    (7, 2, 1, 'Regresión polinómica: ¿sigue siendo lineal?',
     'Aunque use potencias de la variable, el modelo puede ser lineal respecto a sus parámetros. Revisemos esa distinción.'),
    (8, 2, 2, 'Regularización L1 y L2 en modelos lineales',
     '¿Cómo ayudan las penalizaciones a controlar coeficientes grandes y qué diferencias intuitivas tienen?'),
    (9, 3, 1, 'Perceptrón: el clasificador lineal básico',
     'El perceptrón actualiza sus pesos cuando clasifica mal un ejemplo. ¿Qué limitaciones aparecen con datos no separables?'),
    (10, 3, 2, 'Regresión logística para clasificación binaria',
     'La función sigmoide convierte una combinación lineal en una probabilidad entre cero y uno.'),
    (11, 3, 1, 'K vecinos más cercanos explicado con ejemplos',
     'La clase de un punto nuevo depende de sus vecinos. Hablemos de la elección de k y la escala de las variables.'),
    (12, 3, 2, 'Clasificador Naive Bayes',
     'La independencia condicional simplifica el cálculo de probabilidades. ¿Cuándo resulta una aproximación útil?'),
    (13, 3, 1, 'Árboles de decisión pequeños y legibles',
     'Un árbol puede expresar reglas comprensibles, pero demasiada profundidad suele ajustarse al ruido.'),
    (14, 3, 2, 'Matriz de confusión sin misterio',
     'Repasemos verdaderos positivos, falsos positivos y cómo se relacionan con precisión y exhaustividad.'),
    (15, 4, 1, 'K-means paso a paso',
     'Asignar puntos al centroide más cercano y recalcular centroides se repite hasta estabilizar los grupos.'),
    (16, 4, 2, 'Elegir k en K-means',
     'El método del codo y el conocimiento del dominio aportan pistas, pero ninguno garantiza una respuesta única.'),
    (17, 4, 1, 'Agrupamiento jerárquico y dendrogramas',
     'Un dendrograma permite observar cómo se combinan grupos a distintas escalas.'),
    (18, 5, 2, 'Estandarización antes de usar distancias',
     'Variables en escalas distintas pueden dominar distancias como la euclidiana. ¿Cuándo conviene estandarizar?'),
    (19, 5, 1, 'Separar entrenamiento y prueba',
     'La evaluación con datos no vistos ayuda a estimar la generalización y a detectar sobreajuste.'),
    (20, 5, 2, 'Validación cruzada para conjuntos pequeños',
     'Dividir los datos en varios pliegues permite aprovechar mejor muestras limitadas al comparar modelos.');

INSERT IGNORE INTO comentarios (id, publicacion_id, autor_id, contenido) VALUES
    (1, 1, 2, 'Me ayuda pensar en el modelo como una regla ajustada con ejemplos.'),
    (2, 2, 1, 'También conviene distinguir el procedimiento de entrenamiento de la predicción final.'),
    (3, 5, 2, 'Un gráfico con pocos puntos hace muy visible el efecto de la pendiente.'),
    (4, 6, 1, 'Podemos calcular a mano los residuos y luego comparar sus cuadrados.'),
    (5, 9, 2, 'El problema XOR muestra claramente que una sola frontera lineal no siempre basta.'),
    (6, 10, 1, 'La salida probabilística permite cambiar el umbral según el costo de cada error.'),
    (7, 11, 2, 'La normalización es importante porque el algoritmo depende de distancias.'),
    (8, 15, 1, 'Los centroides iniciales pueden cambiar el resultado; vale la pena repetir el ajuste.'),
    (9, 18, 2, 'Para datos con valores atípicos, comparar escalado robusto con estandarización puede ser útil.'),
    (10, 19, 1, 'Es importante no usar los datos de prueba para elegir repetidamente el modelo.');

INSERT IGNORE INTO adjuntos
    (id, publicacion_id, subido_por, nombre_original, clave_almacenamiento, tipo_mime, tamano_bytes)
VALUES
    (1, 5, 1, 'ejemplo-regresion-lineal.pdf', '10000000-0000-4000-8000-000000000001', 'application/pdf', 702),
    (2, 9, 2, 'frontera-perceptron.png', '10000000-0000-4000-8000-000000000002', 'image/png', 4158),
    (3, 11, 1, 'distancias-knn.jpg', '10000000-0000-4000-8000-000000000003', 'image/jpeg', 9235),
    (4, 15, 2, 'iteraciones-kmeans.pdf', '10000000-0000-4000-8000-000000000004', 'application/pdf', 695),
    (5, 19, 1, 'particion-entrenamiento-prueba.png', '10000000-0000-4000-8000-000000000005', 'image/png', 3524);

UPDATE adjuntos SET tamano_bytes = 702
WHERE clave_almacenamiento = '10000000-0000-4000-8000-000000000001';
UPDATE adjuntos SET tamano_bytes = 4158
WHERE clave_almacenamiento = '10000000-0000-4000-8000-000000000002';
UPDATE adjuntos SET tamano_bytes = 9235
WHERE clave_almacenamiento = '10000000-0000-4000-8000-000000000003';
UPDATE adjuntos SET tamano_bytes = 695
WHERE clave_almacenamiento = '10000000-0000-4000-8000-000000000004';
UPDATE adjuntos SET tamano_bytes = 3524
WHERE clave_almacenamiento = '10000000-0000-4000-8000-000000000005';

-- =====================================================================
-- SATDE · Datos de DEMOSTRACIÓN (ficticios)
-- Ejecutar después de 01_esquema.sql
-- Ningún nombre, matrícula ni cifra corresponde a personas reales.
-- Contraseña de todos los usuarios: password
-- =====================================================================

SET NAMES utf8mb4;

-- Catálogo de carreras
INSERT INTO carreras (id, clave, nombre, activa, created_at, updated_at) VALUES
  (1, 'ISC', 'Ingeniería en Sistemas Computacionales', 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 'IND', 'Ingeniería Industrial', 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 'ADM', 'Licenciatura en Administración', 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 'ARQ', 'Arquitectura', 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, 'CIV', 'Ingeniería Civil', 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 'FOR', 'Ingeniería Forestal', 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Parámetros del sistema
INSERT INTO configuraciones (id, clave, valor, descripcion, created_at, updated_at) VALUES
  (1, 'umbral_alto', '0.7', 'Probabilidad desde la que el riesgo es alto', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 'umbral_medio', '0.4', 'Probabilidad desde la que el riesgo es medio', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 'umbral_aumento_alerta', '0.1', 'Aumento entre cortes que genera alerta (10 puntos)', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 'variables_modificables', '["promedio_general", "materias_reprobadas", "asistencia_pct", "asesorias_horas", "adeudo_colegiatura", "beca"]', 'Lista blanca para escenarios contrafactuales', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, 'variables_protegidas', '["genero", "fecha_nacimiento", "estado_civil", "foraneo", "escolaridad_padres"]', 'Nunca se envían al modelo ni al LLM', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 'llm_proveedor', '"ollama"', 'ollama | api', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (7, 'llm_modelo', '"por-definir"', 'Modelo local que se usará en Ollama', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (8, 'dias_retencion_archivos', '30', 'Días que se conservan los archivos importados', '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Usuarios (contraseña: password)
INSERT INTO users (id, name, email, password, rol, carrera_id, activo, created_at, updated_at) VALUES
  (1, 'Admin SATDE', 'admin@satde.test', '$2y$12$P0WglWZDx3gmaXlhUyxnueNHpXm4rzCXO9mDaVTh2tx8LC09.He6e', 'admin', NULL, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 'Héctor Ramírez', 'coordinador@satde.test', '$2y$12$P0WglWZDx3gmaXlhUyxnueNHpXm4rzCXO9mDaVTh2tx8LC09.He6e', 'coordinador', 1, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 'Laura Ríos', 'tutor@satde.test', '$2y$12$P0WglWZDx3gmaXlhUyxnueNHpXm4rzCXO9mDaVTh2tx8LC09.He6e', 'tutor', 1, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 'Miguel Ángel Soto', 'tutor2@satde.test', '$2y$12$P0WglWZDx3gmaXlhUyxnueNHpXm4rzCXO9mDaVTh2tx8LC09.He6e', 'tutor', 1, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, 'Patricia Gómez', 'tutor3@satde.test', '$2y$12$P0WglWZDx3gmaXlhUyxnueNHpXm4rzCXO9mDaVTh2tx8LC09.He6e', 'tutor', 2, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Periodo 2026-B y sus cortes (el corte 2 es el actual)
INSERT INTO periodos (id, nombre, fecha_inicio, fecha_fin, created_at, updated_at) VALUES
  (1, '2026-B', '2026-08-18', '2026-12-18', '2026-12-04 10:00:00', '2026-12-04 10:00:00');

INSERT INTO cortes (id, periodo_id, numero, fecha_corte, es_actual, created_at, updated_at) VALUES
  (1, 1, 0, '2026-08-29', 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 1, 1, '2026-10-30', 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 1, 2, '2026-12-04', 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Alumnos ficticios
INSERT INTO alumnos (id, matricula, codigo_anonimo, nombre, carrera_id, semestre, promedio_bachillerato, puntaje_admision, tipo_ingreso, created_at, updated_at) VALUES
  (1, '21130457', 'AN000001', 'Mariana López Torres', 1, 3, 8.2, 82, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, '22130112', 'AN000002', 'Diego Hernández Cruz', 1, 1, 7.97, 75, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, '22130390', 'AN000003', 'Sofía Ramírez Paz', 1, 2, 8.07, 78, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, '21130288', 'AN000004', 'Jorge Medina Ruiz', 1, 3, 8.13, 80, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, '22130051', 'AN000005', 'Valeria Castro Gómez', 1, 1, 8.23, 83, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, '20130199', 'AN000006', 'Andrés Fuentes León', 1, 4, 8.1, 79, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (7, '21130333', 'AN000007', 'Fernanda Ruiz Mora', 1, 3, 8.4, 88, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (8, '22130245', 'AN000008', 'Emilio Vargas Soto', 1, 2, 8.33, 86, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (9, '20130077', 'AN000009', 'Paola Nava Ibarra', 1, 4, 8.5, 91, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (10, '21130410', 'AN000010', 'Ricardo Silva Peña', 1, 3, 8.57, 93, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (11, '22140021', 'AN000011', 'Luis Ortega Díaz', 2, 1, 7.87, 72, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (12, '21140188', 'AN000012', 'Daniela Cruz Reyes', 2, 3, 8.27, 84, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (13, '20140096', 'AN000013', 'Tomás Herrera Luna', 2, 5, 8.37, 87, 'Examen', '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Variables protegidas (tabla de acceso restringido)
INSERT INTO alumnos_datos_sensibles (alumno_id, genero, fecha_nacimiento, estado_civil, foraneo, escolaridad_padres, created_at, updated_at) VALUES
  (1, 'M', '2008-01-15', 'Soltero', 1, 'Primaria', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 'H', '2007-02-15', 'Soltero', 0, 'Secundaria', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 'M', '2008-03-15', 'Soltero', 0, 'Bachillerato', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 'H', '2006-04-15', 'Soltero', 1, 'Licenciatura', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, 'M', '2008-05-15', 'Soltero', 0, 'Primaria', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 'H', '2005-06-15', 'Soltero', 0, 'Secundaria', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (7, 'M', '2007-07-15', 'Soltero', 1, 'Bachillerato', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (8, 'H', '2008-08-15', 'Soltero', 0, 'Licenciatura', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (9, 'M', '2006-09-15', 'Soltero', 0, 'Primaria', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (10, 'H', '2007-01-15', 'Soltero', 1, 'Secundaria', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (11, 'H', '2008-02-15', 'Soltero', 0, 'Bachillerato', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (12, 'M', '2007-03-15', 'Soltero', 0, 'Licenciatura', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (13, 'H', '2005-04-15', 'Soltero', 1, 'Primaria', '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Asignaciones de tutor (Valeria cambió de tutor: queda el historial)
INSERT INTO asignaciones_tutor (id, alumno_id, tutor_id, periodo_id, fecha_inicio, fecha_fin, created_at, updated_at) VALUES
  (1, 1, 3, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 2, 3, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 3, 3, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 4, 3, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, 5, 4, 1, '2026-08-18', '2026-09-14', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 5, 3, 1, '2026-09-15', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (7, 6, 3, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (8, 7, 3, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (9, 8, 4, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (10, 9, 4, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (11, 10, 4, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (12, 11, 5, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (13, 12, 5, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (14, 13, 5, 1, '2026-08-18', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Perfil de importación e importaciones de cada corte
INSERT INTO perfiles_importacion (id, nombre, mapeo, user_id, created_at, updated_at) VALUES
  (1, 'Reporte de calificaciones (ejemplo)', '{"MATRICULA": "matricula", "CALIF_FINAL": "promedio_general", "MAT_INSC": "materias_inscritas", "MAT_REP": "materias_reprobadas", "CREDITOS": "creditos_aprobados", "PCT_ASIST": "asistencia_pct", "ADEUDO": "adeudo_colegiatura", "BECA": "beca"}', 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

INSERT INTO importaciones (id, user_id, corte_id, perfil_importacion_id, nombre_archivo, hash_archivo, tipo, estado, filas_validas, filas_error, created_at, updated_at) VALUES
  (1, 1, 1, 1, 'calificaciones_2026B_corte0.csv', '39bbcaa1553dec754a911ee5c787f1edba7654ef942fc185da3aea8f6591d9aa', 'corte', 'importada', 13, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 1, 2, 1, 'calificaciones_2026B_corte1.csv', 'd5ce47f96e2daa613347b7eef21ba48c0769142f26115e91cb3167894a6218a9', 'corte', 'importada', 13, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 1, 3, 1, 'calificaciones_2026B_corte2.csv', 'e5e01d7790f6e84b9bf77a76962b396e9bbca917c56a8ea4aec760e98f64e39c', 'corte', 'importada', 13, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

INSERT INTO errores_importacion (importacion_id, fila, columna, mensaje, created_at, updated_at) VALUES
  (3, 15, 'PCT_ASIST', 'Asistencia vacía', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 16, 'SEMESTRE', 'Semestre 13 fuera de rango (1 a 12)', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 17, 'MATRICULA', 'Matrícula duplicada (21130288)', '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Registros académicos: 13 alumnos x 3 cortes
INSERT INTO registros_academicos (id, alumno_id, corte_id, importacion_id, promedio_general, materias_inscritas, materias_aprobadas, materias_reprobadas, creditos_aprobados, asistencia_pct, asesorias_horas, accesos_plataforma, adeudo_colegiatura, meses_adeudo, beca, trabaja_horas_semana, created_at, updated_at) VALUES
  (1, 1, 1, 1, 8.9, 6, 0, 0, 50, 80, 0, 24, 0, 0, 0, 20, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 1, 2, 2, 7.3, 6, 4, 2, 62, 76, 0, 10, 1, 1, 0, 20, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 1, 3, 3, 6.45, 6, 3, 3, 59, 72, 0, 3, 1, 2, 0, 20, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 2, 1, 1, 8.7, 6, 0, 0, 0, 72, 0, 21, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, 2, 2, 2, 8.6, 6, 6, 0, 18, 68, 0, 20, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 2, 3, 3, 7.75, 6, 5, 1, 15, 64, 0, 12, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (7, 3, 1, 1, 9.12, 6, 0, 0, 25, 89, 0, 27, 0, 0, 1, 10, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (8, 3, 2, 2, 8.28, 6, 5, 1, 40, 85, 0, 19, 0, 0, 1, 10, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (9, 3, 3, 3, 7.43, 6, 4, 2, 37, 81, 0, 12, 0, 0, 1, 10, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (10, 4, 1, 1, 9.22, 6, 0, 0, 50, 93, 0, 28, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (11, 4, 2, 2, 9.12, 6, 6, 0, 68, 89, 0, 27, 1, 1, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (12, 4, 3, 3, 8.28, 6, 5, 1, 65, 85, 0, 19, 1, 2, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (13, 5, 1, 1, 9.35, 6, 0, 0, 0, 98, 0, 30, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (14, 5, 2, 2, 9.25, 6, 6, 0, 18, 94, 0, 28, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (15, 5, 3, 3, 9.15, 6, 6, 0, 18, 90, 0, 27, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (16, 6, 1, 1, 9.25, 6, 0, 0, 75, 94, 0, 28, 0, 0, 0, 15, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (17, 6, 2, 2, 9.15, 6, 6, 0, 93, 90, 0, 27, 0, 0, 0, 15, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (18, 6, 3, 3, 8.3, 6, 5, 1, 90, 86, 0, 20, 0, 0, 0, 15, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (19, 7, 1, 1, 9.4, 6, 0, 0, 50, 100, 0, 30, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (20, 7, 2, 2, 9.3, 6, 6, 0, 68, 96, 0, 29, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (21, 7, 3, 3, 9.2, 6, 6, 0, 68, 92, 0, 28, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (22, 8, 1, 1, 9.4, 6, 0, 0, 25, 100, 0, 30, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (23, 8, 2, 2, 9.35, 6, 6, 0, 43, 98, 0, 30, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (24, 8, 3, 3, 9.25, 6, 6, 0, 43, 94, 0, 28, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (25, 9, 1, 1, 9.4, 6, 0, 0, 75, 100, 0, 30, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (26, 9, 2, 2, 9.4, 6, 6, 0, 93, 100, 0, 30, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (27, 9, 3, 3, 9.3, 6, 6, 0, 93, 96, 0, 29, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (28, 10, 1, 1, 9.4, 6, 0, 0, 50, 100, 0, 30, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (29, 10, 2, 2, 9.4, 6, 6, 0, 68, 100, 0, 30, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (30, 10, 3, 3, 9.33, 6, 6, 0, 68, 97, 0, 29, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (31, 11, 1, 1, 8.85, 6, 0, 0, 0, 78, 0, 23, 0, 0, 0, 25, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (32, 11, 2, 2, 8.0, 6, 5, 1, 15, 74, 0, 16, 1, 1, 0, 25, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (33, 11, 3, 3, 7.15, 6, 4, 2, 12, 70, 0, 8, 1, 2, 0, 25, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (34, 12, 1, 1, 9.2, 6, 0, 0, 50, 92, 0, 28, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (35, 12, 2, 2, 9.1, 6, 6, 0, 68, 88, 0, 26, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (36, 12, 3, 3, 8.25, 6, 5, 1, 65, 84, 0, 19, 0, 0, 1, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (37, 13, 1, 1, 9.4, 6, 0, 0, 100, 100, 0, 30, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (38, 13, 2, 2, 9.33, 6, 6, 0, 118, 97, 0, 29, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (39, 13, 3, 3, 9.22, 6, 6, 0, 118, 93, 0, 28, 0, 0, 0, 0, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Modelo de demostración (se reemplaza por el modelo real entrenado en Python)
INSERT INTO modelos_ia (id, version, algoritmo, hiperparametros, archivo, hash_archivo, activo, entrenado_en, created_at, updated_at) VALUES
  (1, 'demo-0.1', 'Reglas de demostración', '{"nota": "sin entrenar"}', 'modelos/demo.pkl', '6c764a7b2e162255969e1ce68c7e0e95bba523d1bf199412038eb148e846b00a', 1, '2026-08-20 09:00:00', '2026-12-04 10:00:00', '2026-12-04 10:00:00');

INSERT INTO ejecuciones_modelo (id, modelo_ia_id, corte_id, user_id, estado, alumnos_procesados, iniciada_en, terminada_en, created_at, updated_at) VALUES
  (1, 1, 1, 1, 'terminada', 13, '2026-08-29 18:00:00', '2026-08-29 18:01:42', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 1, 2, 1, 'terminada', 13, '2026-10-30 18:00:00', '2026-10-30 18:01:42', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 1, 3, 1, 'terminada', 13, '2026-12-04 18:00:00', '2026-12-04 18:01:42', '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Predicciones: 13 alumnos x 3 cortes
INSERT INTO predicciones (id, alumno_id, corte_id, registro_academico_id, modelo_ia_id, ejecucion_modelo_id, probabilidad, nivel, valor_base, created_at, updated_at) VALUES
  (1, 1, 1, 1, 1, 1, 0.41, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 1, 2, 2, 1, 2, 0.55, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 1, 3, 3, 1, 3, 0.82, 'alto', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 2, 1, 4, 1, 1, 0.48, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, 2, 2, 5, 1, 2, 0.67, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 2, 3, 6, 1, 3, 0.79, 'alto', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (7, 3, 1, 7, 1, 1, 0.52, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (8, 3, 2, 8, 1, 2, 0.67, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (9, 3, 3, 9, 1, 3, 0.75, 'alto', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (10, 4, 1, 10, 1, 1, 0.45, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (11, 4, 2, 11, 1, 2, 0.53, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (12, 4, 3, 12, 1, 3, 0.58, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (13, 5, 1, 13, 1, 1, 0.49, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (14, 5, 2, 14, 1, 2, 0.55, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (15, 5, 3, 15, 1, 3, 0.51, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (16, 6, 1, 16, 1, 1, 0.38, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (17, 6, 2, 17, 1, 2, 0.42, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (18, 6, 3, 18, 1, 3, 0.44, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (19, 7, 1, 19, 1, 1, 0.35, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (20, 7, 2, 20, 1, 2, 0.4, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (21, 7, 3, 21, 1, 3, 0.31, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (22, 8, 1, 22, 1, 1, 0.26, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (23, 8, 2, 23, 1, 2, 0.25, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (24, 8, 3, 24, 1, 3, 0.22, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (25, 9, 1, 25, 1, 1, 0.18, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (26, 9, 2, 26, 1, 2, 0.15, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (27, 9, 3, 27, 1, 3, 0.15, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (28, 10, 1, 28, 1, 1, 0.12, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (29, 10, 2, 29, 1, 2, 0.15, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (30, 10, 3, 30, 1, 3, 0.09, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (31, 11, 1, 31, 1, 1, 0.51, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (32, 11, 2, 32, 1, 2, 0.63, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (33, 11, 3, 33, 1, 3, 0.72, 'alto', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (34, 12, 1, 34, 1, 1, 0.33, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (35, 12, 2, 35, 1, 2, 0.37, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (36, 12, 3, 36, 1, 3, 0.41, 'medio', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (37, 13, 1, 37, 1, 1, 0.2, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (38, 13, 2, 38, 1, 2, 0.18, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (39, 13, 3, 39, 1, 3, 0.16, 'bajo', 0.18, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Factores tipo SHAP del corte actual (ordenados por importancia)
INSERT INTO factores_shap (id, prediccion_id, variable, etiqueta, valor, impacto, orden, created_at, updated_at) VALUES
  (1, 3, 'materias_reprobadas', 'Materias reprobadas', '3', 0.18, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 3, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'sí', 0.14, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 3, 'asistencia_pct', 'Asistencia', '72 %', 0.078, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 3, 'trabaja_horas_semana', 'Horas de trabajo', '20 h/sem', 0.05, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, 3, 'beca', 'Beca', 'no', 0.01, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 3, 'puntaje_admision', 'Puntaje de admisión', '82/100', -0.01, 6, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (7, 6, 'asistencia_pct', 'Asistencia', '64 %', 0.126, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (8, 6, 'materias_reprobadas', 'Materias reprobadas', '1', 0.04, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (9, 6, 'puntaje_admision', 'Puntaje de admisión', '75/100', 0.025, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (10, 6, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'no', -0.02, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (11, 6, 'beca', 'Beca', 'no', 0.01, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (12, 9, 'materias_reprobadas', 'Materias reprobadas', '2', 0.11, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (13, 9, 'beca', 'Beca', 'sí', -0.04, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (14, 9, 'trabaja_horas_semana', 'Horas de trabajo', '10 h/sem', 0.025, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (15, 9, 'asistencia_pct', 'Asistencia', '81 %', 0.024, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (16, 9, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'no', -0.02, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (17, 9, 'puntaje_admision', 'Puntaje de admisión', '78/100', 0.01, 6, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (18, 12, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'sí', 0.14, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (19, 12, 'materias_reprobadas', 'Materias reprobadas', '1', 0.04, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (20, 12, 'beca', 'Beca', 'no', 0.01, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (21, 15, 'beca', 'Beca', 'sí', -0.04, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (22, 15, 'materias_reprobadas', 'Materias reprobadas', '0', -0.03, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (23, 15, 'asistencia_pct', 'Asistencia', '90 %', -0.03, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (24, 15, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'no', -0.02, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (25, 15, 'puntaje_admision', 'Puntaje de admisión', '83/100', -0.015, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (26, 18, 'materias_reprobadas', 'Materias reprobadas', '1', 0.04, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (27, 18, 'trabaja_horas_semana', 'Horas de trabajo', '15 h/sem', 0.0375, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (28, 18, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'no', -0.02, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (29, 18, 'beca', 'Beca', 'no', 0.01, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (30, 18, 'asistencia_pct', 'Asistencia', '86 %', -0.006, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (31, 18, 'puntaje_admision', 'Puntaje de admisión', '79/100', 0.005, 6, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (32, 21, 'asistencia_pct', 'Asistencia', '92 %', -0.042, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (33, 21, 'beca', 'Beca', 'sí', -0.04, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (34, 21, 'puntaje_admision', 'Puntaje de admisión', '88/100', -0.04, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (35, 21, 'materias_reprobadas', 'Materias reprobadas', '0', -0.03, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (36, 21, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'no', -0.02, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (37, 24, 'asistencia_pct', 'Asistencia', '94 %', -0.054, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (38, 24, 'materias_reprobadas', 'Materias reprobadas', '0', -0.03, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (39, 24, 'puntaje_admision', 'Puntaje de admisión', '86/100', -0.03, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (40, 24, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'no', -0.02, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (41, 24, 'beca', 'Beca', 'no', 0.01, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (42, 27, 'asistencia_pct', 'Asistencia', '96 %', -0.066, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (43, 27, 'puntaje_admision', 'Puntaje de admisión', '91/100', -0.055, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (44, 27, 'beca', 'Beca', 'sí', -0.04, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (45, 27, 'materias_reprobadas', 'Materias reprobadas', '0', -0.03, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (46, 27, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'no', -0.02, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (47, 30, 'asistencia_pct', 'Asistencia', '97 %', -0.072, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (48, 30, 'puntaje_admision', 'Puntaje de admisión', '93/100', -0.065, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (49, 30, 'materias_reprobadas', 'Materias reprobadas', '0', -0.03, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (50, 30, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'no', -0.02, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (51, 30, 'beca', 'Beca', 'no', 0.01, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (52, 33, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'sí', 0.14, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (53, 33, 'materias_reprobadas', 'Materias reprobadas', '2', 0.11, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (54, 33, 'asistencia_pct', 'Asistencia', '70 %', 0.09, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (55, 33, 'trabaja_horas_semana', 'Horas de trabajo', '25 h/sem', 0.0625, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (56, 33, 'puntaje_admision', 'Puntaje de admisión', '72/100', 0.04, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (57, 33, 'beca', 'Beca', 'no', 0.01, 6, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (58, 36, 'materias_reprobadas', 'Materias reprobadas', '1', 0.04, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (59, 36, 'beca', 'Beca', 'sí', -0.04, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (60, 36, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'no', -0.02, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (61, 36, 'puntaje_admision', 'Puntaje de admisión', '84/100', -0.02, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (62, 36, 'asistencia_pct', 'Asistencia', '84 %', 0.006, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (63, 39, 'asistencia_pct', 'Asistencia', '93 %', -0.048, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (64, 39, 'puntaje_admision', 'Puntaje de admisión', '87/100', -0.035, 2, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (65, 39, 'materias_reprobadas', 'Materias reprobadas', '0', -0.03, 3, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (66, 39, 'adeudo_colegiatura', 'Adeudo de colegiatura', 'no', -0.02, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (67, 39, 'beca', 'Beca', 'no', 0.01, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Escenarios contrafactuales para riesgo medio y alto
INSERT INTO contrafactuales (id, prediccion_id, titulo, probabilidad_resultante, es_factible, created_at, updated_at) VALUES
  (1, 3, 'Regularizar materias y pago', 0.27, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 3, 'Asistencia y asesorías', 0.52, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 6, 'Regularizar materias y pago', 0.24, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 6, 'Asistencia y asesorías', 0.49, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, 9, 'Regularizar materias y pago', 0.2, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 9, 'Asistencia y asesorías', 0.45, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (7, 12, 'Regularizar materias y pago', 0.08, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (8, 12, 'Asistencia y asesorías', 0.28, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (9, 18, 'Regularizar materias y pago', 0.08, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (10, 18, 'Asistencia y asesorías', 0.14, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (11, 33, 'Regularizar materias y pago', 0.17, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (12, 33, 'Asistencia y asesorías', 0.42, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (13, 36, 'Regularizar materias y pago', 0.08, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (14, 36, 'Asistencia y asesorías', 0.11, 1, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

INSERT INTO contrafactual_cambios (contrafactual_id, variable, valor_actual, valor_propuesto, created_at, updated_at) VALUES
  (1, 'materias_reprobadas', '3', '1', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (1, 'adeudo_colegiatura', 'sí', 'no', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 'asistencia_pct', '72', '90', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (2, 'asesorias_horas', '0', '3', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (3, 'materias_reprobadas', '1', '0', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 'asistencia_pct', '64', '90', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (4, 'asesorias_horas', '0', '3', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (5, 'materias_reprobadas', '2', '0', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 'asistencia_pct', '81', '90', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 'asesorias_horas', '0', '3', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (7, 'materias_reprobadas', '1', '0', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (7, 'adeudo_colegiatura', 'sí', 'no', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (8, 'asistencia_pct', '85', '90', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (8, 'asesorias_horas', '0', '3', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (9, 'materias_reprobadas', '1', '0', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (10, 'asistencia_pct', '86', '90', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (10, 'asesorias_horas', '0', '3', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (11, 'materias_reprobadas', '2', '0', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (11, 'adeudo_colegiatura', 'sí', 'no', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (12, 'asistencia_pct', '70', '90', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (12, 'asesorias_horas', '0', '3', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (13, 'materias_reprobadas', '1', '0', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (14, 'asistencia_pct', '84', '90', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (14, 'asesorias_horas', '0', '3', '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Plan de intervención aceptado para Mariana y sus 3 recomendaciones
INSERT INTO planes_intervencion (id, prediccion_id, tutor_id, estado, modelo_llm, hash_prompt, tiempo_respuesta_ms, notas_tutor, decidido_en, created_at, updated_at) VALUES
  (1, 3, 3, 'aceptado', 'ollama/por-definir', '10dfe8e27f9b4c0e05c22bee68e7794c81ddacac8cd340d923a072c53f1019cc', 4200, 'Se acordó con la alumna en tutoría.', '2026-12-04 12:30:00', '2026-12-04 10:00:00', '2026-12-04 10:00:00');

INSERT INTO recomendaciones (plan_intervencion_id, orden, titulo, detalle, plazo, tipo_fuente, factor_shap_id, contrafactual_id, calificacion_tutor, created_at, updated_at) VALUES
  (1, 1, 'Canalizar a asesoría de Cálculo y Álgebra', 'Inscribirla a 3 horas semanales de asesoría y preparar los exámenes extraordinarios.', 'Antes de la semana 6', 'shap', 1, NULL, 5, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (1, 2, 'Contactar al área de becas y finanzas', 'Revisar un convenio de pago o una beca de manutención para eliminar el adeudo.', 'Esta semana', 'contrafactual', NULL, 1, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (1, 3, 'Seguimiento quincenal de asistencia', 'Acordar una meta de 90 % de asistencia y revisarla cada 15 días; considerar su horario de trabajo.', 'Todo el periodo', 'contrafactual', NULL, 2, 4, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

INSERT INTO intervenciones (alumno_id, tutor_id, plan_intervencion_id, tipo, fecha, fecha_seguimiento, siguio_recomendacion, observaciones, created_at, updated_at) VALUES
  (1, 3, NULL, 'tutoria', '2026-11-12', '2026-11-26', NULL, 'Tutoría individual. Se acordó asistir a asesorías de Cálculo (no se cumplió).', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (1, 3, 1, 'asesoria', '2026-12-04', '2026-12-18', 'si', 'Se canalizó a asesoría de Cálculo y Álgebra, 3 h por semana.', '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Alertas del corte actual (riesgo alto o aumento de 10 puntos o más)
INSERT INTO alertas (prediccion_id, prediccion_anterior_id, tutor_id, tipo, motivo, vista_en, created_at, updated_at) VALUES
  (3, 2, 3, 'riesgo_alto', 'Riesgo de 82 % (antes 55 %). 3 materia(s) reprobada(s).', '2026-12-04 12:00:00', '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (6, 5, 3, 'riesgo_alto', 'Riesgo de 79 % (antes 67 %). 1 materia(s) reprobada(s).', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (9, 8, 3, 'riesgo_alto', 'Riesgo de 75 % (antes 67 %). 2 materia(s) reprobada(s).', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00'),
  (33, 32, 5, 'riesgo_alto', 'Riesgo de 72 % (antes 63 %). 2 materia(s) reprobada(s).', NULL, '2026-12-04 10:00:00', '2026-12-04 10:00:00');

-- Bitácora de accesos (solo inserciones)
INSERT INTO bitacora_accesos (user_id, alumno_id, accion, ip, created_at) VALUES
  (1, NULL, 'importar', '127.0.0.1', '2026-12-04 17:55:00'),
  (1, NULL, 'ejecutar_modelo', '127.0.0.1', '2026-12-04 18:00:00'),
  (3, 1, 'ver_ficha', '127.0.0.1', '2026-12-04 12:05:00'),
  (3, 1, 'generar_plan', '127.0.0.1', '2026-12-04 12:10:00');



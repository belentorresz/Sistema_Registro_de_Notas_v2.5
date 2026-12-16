-- Datos de ejemplo para probar el sistema (sesiones, exámenes, notas y listas de cotejo).
-- Se puede ejecutar más de una vez: no duplica registros ni modifica notas existentes.
-- Requiere haber importado antes registronotasdb.sql.

START TRANSACTION;

-- Sesiones de aprendizaje
INSERT IGNORE INTO `sesion_de_aprendizaje` (`codigo_sesion`, `fecha`, `duracion`, `titulo`, `evidencia_aprendizaje`, `codigo_curso`, `id_grado_seccion`) VALUES
(2101, '2026-08-24', 90, 'Resolvemos problemas de proporcionalidad', 'Ficha de trabajo', 1001, 1),
(2102, '2026-09-14', 90, 'Interpretamos gráficos estadísticos', 'Ficha de trabajo', 1001, 1),
(2103, '2026-10-16', 90, 'Calculamos áreas y perímetros', 'Ficha de trabajo', 1001, 1),
(2104, '2026-08-24', 90, 'Leemos textos argumentativos', 'Ficha de trabajo', 1002, 1),
(2105, '2026-09-14', 90, 'Escribimos una carta formal', 'Ficha de trabajo', 1002, 1),
(2106, '2026-10-16', 90, 'Exponemos con claridad nuestras ideas', 'Ficha de trabajo', 1002, 1),
(2107, '2026-08-24', 90, 'Exploramos el sistema solar', 'Ficha de trabajo', 1003, 1),
(2108, '2026-09-14', 90, 'Experimentamos con mezclas y soluciones', 'Ficha de trabajo', 1003, 1),
(2109, '2026-10-16', 90, 'Construimos un circuito eléctrico simple', 'Ficha de trabajo', 1003, 1),
(2110, '2026-08-24', 90, 'Conocemos las regiones naturales del Perú', 'Ficha de trabajo', 1004, 1),
(2111, '2026-09-14', 90, 'Analizamos nuestros derechos y deberes', 'Ficha de trabajo', 1004, 1),
(2112, '2026-10-16', 90, 'Valoramos la diversidad cultural', 'Ficha de trabajo', 1004, 1),
(2113, '2026-08-24', 90, 'Reflexionamos sobre la parábola del buen samaritano', 'Ficha de trabajo', 1005, 1),
(2114, '2026-09-14', 90, 'Practicamos la solidaridad en comunidad', 'Ficha de trabajo', 1005, 1),
(2115, '2026-10-16', 90, 'Celebramos nuestras tradiciones religiosas', 'Ficha de trabajo', 1005, 1),
(2116, '2026-08-24', 90, 'Creamos un collage con materiales reciclados', 'Ficha de trabajo', 1006, 1),
(2117, '2026-09-14', 90, 'Interpretamos una danza tradicional', 'Ficha de trabajo', 1006, 1),
(2118, '2026-10-16', 90, 'Elaboramos títeres para una obra', 'Ficha de trabajo', 1006, 1);

-- Competencias
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Resuelve problemas de cantidad, regularidad y gestión de datos', 2101 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2101);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Resuelve problemas de cantidad, regularidad y gestión de datos', 2102 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2102);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Resuelve problemas de cantidad, regularidad y gestión de datos', 2103 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2103);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Lee y escribe diversos tipos de textos en su lengua materna', 2104 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2104);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Lee y escribe diversos tipos de textos en su lengua materna', 2105 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2105);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Lee y escribe diversos tipos de textos en su lengua materna', 2106 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2106);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Indaga mediante métodos científicos para construir conocimientos', 2107 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2107);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Indaga mediante métodos científicos para construir conocimientos', 2108 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2108);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Indaga mediante métodos científicos para construir conocimientos', 2109 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2109);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Construye interpretaciones históricas y gestiona el espacio', 2110 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2110);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Construye interpretaciones históricas y gestiona el espacio', 2111 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2111);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Construye interpretaciones históricas y gestiona el espacio', 2112 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2112);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Asume la experiencia del encuentro personal con Dios', 2113 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2113);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Asume la experiencia del encuentro personal con Dios', 2114 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2114);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Asume la experiencia del encuentro personal con Dios', 2115 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2115);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Crea proyectos desde los lenguajes artísticos', 2116 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2116);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Crea proyectos desde los lenguajes artísticos', 2117 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2117);
INSERT INTO `competencia` (`descripcion`, `codigo_sesion`) SELECT 'Crea proyectos desde los lenguajes artísticos', 2118 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `competencia` WHERE `codigo_sesion` = 2118);

-- Listas de cotejo y criterios
INSERT IGNORE INTO `lista_de_cotejo` (`codigo_listacot`, `proposito`, `codigo_sesion`, `id_grado_seccion`) VALUES
(3101, 'Evaluación de la sesión: Resolvemos problemas de proporcionalidad', 2101, 1),
(3102, 'Evaluación de la sesión: Interpretamos gráficos estadísticos', 2102, 1),
(3103, 'Evaluación de la sesión: Calculamos áreas y perímetros', 2103, 1),
(3104, 'Evaluación de la sesión: Leemos textos argumentativos', 2104, 1),
(3105, 'Evaluación de la sesión: Escribimos una carta formal', 2105, 1),
(3106, 'Evaluación de la sesión: Exponemos con claridad nuestras ideas', 2106, 1),
(3107, 'Evaluación de la sesión: Exploramos el sistema solar', 2107, 1),
(3108, 'Evaluación de la sesión: Experimentamos con mezclas y soluciones', 2108, 1),
(3109, 'Evaluación de la sesión: Construimos un circuito eléctrico simple', 2109, 1),
(3110, 'Evaluación de la sesión: Conocemos las regiones naturales del Perú', 2110, 1),
(3111, 'Evaluación de la sesión: Analizamos nuestros derechos y deberes', 2111, 1),
(3112, 'Evaluación de la sesión: Valoramos la diversidad cultural', 2112, 1),
(3113, 'Evaluación de la sesión: Reflexionamos sobre la parábola del buen samaritano', 2113, 1),
(3114, 'Evaluación de la sesión: Practicamos la solidaridad en comunidad', 2114, 1),
(3115, 'Evaluación de la sesión: Celebramos nuestras tradiciones religiosas', 2115, 1),
(3116, 'Evaluación de la sesión: Creamos un collage con materiales reciclados', 2116, 1),
(3117, 'Evaluación de la sesión: Interpretamos una danza tradicional', 2117, 1),
(3118, 'Evaluación de la sesión: Elaboramos títeres para una obra', 2118, 1);

INSERT IGNORE INTO `criterio` (`id_criterio`, `descripcion`, `codigo_listacot`, `activo`, `orden`) VALUES
(1101, 'Demuestra comprensión del tema', 3101, 1, 1),
(1102, 'Participa activamente en clase', 3101, 1, 2),
(1103, 'Realiza las actividades propuestas', 3101, 1, 3),
(1104, 'Muestra organización en su trabajo', 3101, 1, 4),
(1105, 'Demuestra comprensión del tema', 3102, 1, 1),
(1106, 'Participa activamente en clase', 3102, 1, 2),
(1107, 'Realiza las actividades propuestas', 3102, 1, 3),
(1108, 'Muestra organización en su trabajo', 3102, 1, 4),
(1109, 'Demuestra comprensión del tema', 3103, 1, 1),
(1110, 'Participa activamente en clase', 3103, 1, 2),
(1111, 'Realiza las actividades propuestas', 3103, 1, 3),
(1112, 'Muestra organización en su trabajo', 3103, 1, 4),
(1113, 'Demuestra comprensión del tema', 3104, 1, 1),
(1114, 'Participa activamente en clase', 3104, 1, 2),
(1115, 'Realiza las actividades propuestas', 3104, 1, 3),
(1116, 'Muestra organización en su trabajo', 3104, 1, 4),
(1117, 'Demuestra comprensión del tema', 3105, 1, 1),
(1118, 'Participa activamente en clase', 3105, 1, 2),
(1119, 'Realiza las actividades propuestas', 3105, 1, 3),
(1120, 'Muestra organización en su trabajo', 3105, 1, 4),
(1121, 'Demuestra comprensión del tema', 3106, 1, 1),
(1122, 'Participa activamente en clase', 3106, 1, 2),
(1123, 'Realiza las actividades propuestas', 3106, 1, 3),
(1124, 'Muestra organización en su trabajo', 3106, 1, 4),
(1125, 'Demuestra comprensión del tema', 3107, 1, 1),
(1126, 'Participa activamente en clase', 3107, 1, 2),
(1127, 'Realiza las actividades propuestas', 3107, 1, 3),
(1128, 'Muestra organización en su trabajo', 3107, 1, 4),
(1129, 'Demuestra comprensión del tema', 3108, 1, 1),
(1130, 'Participa activamente en clase', 3108, 1, 2),
(1131, 'Realiza las actividades propuestas', 3108, 1, 3),
(1132, 'Muestra organización en su trabajo', 3108, 1, 4),
(1133, 'Demuestra comprensión del tema', 3109, 1, 1),
(1134, 'Participa activamente en clase', 3109, 1, 2),
(1135, 'Realiza las actividades propuestas', 3109, 1, 3),
(1136, 'Muestra organización en su trabajo', 3109, 1, 4),
(1137, 'Demuestra comprensión del tema', 3110, 1, 1),
(1138, 'Participa activamente en clase', 3110, 1, 2),
(1139, 'Realiza las actividades propuestas', 3110, 1, 3),
(1140, 'Muestra organización en su trabajo', 3110, 1, 4),
(1141, 'Demuestra comprensión del tema', 3111, 1, 1),
(1142, 'Participa activamente en clase', 3111, 1, 2),
(1143, 'Realiza las actividades propuestas', 3111, 1, 3),
(1144, 'Muestra organización en su trabajo', 3111, 1, 4),
(1145, 'Demuestra comprensión del tema', 3112, 1, 1),
(1146, 'Participa activamente en clase', 3112, 1, 2),
(1147, 'Realiza las actividades propuestas', 3112, 1, 3),
(1148, 'Muestra organización en su trabajo', 3112, 1, 4),
(1149, 'Demuestra comprensión del tema', 3113, 1, 1),
(1150, 'Participa activamente en clase', 3113, 1, 2),
(1151, 'Realiza las actividades propuestas', 3113, 1, 3),
(1152, 'Muestra organización en su trabajo', 3113, 1, 4),
(1153, 'Demuestra comprensión del tema', 3114, 1, 1),
(1154, 'Participa activamente en clase', 3114, 1, 2),
(1155, 'Realiza las actividades propuestas', 3114, 1, 3),
(1156, 'Muestra organización en su trabajo', 3114, 1, 4),
(1157, 'Demuestra comprensión del tema', 3115, 1, 1),
(1158, 'Participa activamente en clase', 3115, 1, 2),
(1159, 'Realiza las actividades propuestas', 3115, 1, 3),
(1160, 'Muestra organización en su trabajo', 3115, 1, 4),
(1161, 'Demuestra comprensión del tema', 3116, 1, 1),
(1162, 'Participa activamente en clase', 3116, 1, 2),
(1163, 'Realiza las actividades propuestas', 3116, 1, 3),
(1164, 'Muestra organización en su trabajo', 3116, 1, 4),
(1165, 'Demuestra comprensión del tema', 3117, 1, 1),
(1166, 'Participa activamente en clase', 3117, 1, 2),
(1167, 'Realiza las actividades propuestas', 3117, 1, 3),
(1168, 'Muestra organización en su trabajo', 3117, 1, 4),
(1169, 'Demuestra comprensión del tema', 3118, 1, 1),
(1170, 'Participa activamente en clase', 3118, 1, 2),
(1171, 'Realiza las actividades propuestas', 3118, 1, 3),
(1172, 'Muestra organización en su trabajo', 3118, 1, 4);

INSERT IGNORE INTO `evaluacion` (`DNIestudiante`, `codigo_listacot`)
SELECT e.`DNIestudiante`, lc.`codigo_listacot` FROM `estudiante` e JOIN `lista_de_cotejo` lc ON lc.`id_grado_seccion` = e.`id_grado_seccion`;

-- Exámenes (uno ya rendido y uno próximo por curso)
INSERT IGNORE INTO `examen` (`codigo_examen`, `codigo_curso`, `tipo_examen`, `fecha`, `descripcion`, `peso`) VALUES
(4101, 1001, 'BIMESTRAL', '2026-09-25', 'Evaluación del tercer bimestre', 40.00),
(4201, 1001, 'BIMESTRAL', '2026-10-23', 'Evaluación de medio bimestre', 30.00),
(4102, 1002, 'BIMESTRAL', '2026-09-25', 'Evaluación del tercer bimestre', 40.00),
(4202, 1002, 'BIMESTRAL', '2026-10-23', 'Evaluación de medio bimestre', 30.00),
(4103, 1003, 'BIMESTRAL', '2026-09-25', 'Evaluación del tercer bimestre', 40.00),
(4203, 1003, 'BIMESTRAL', '2026-10-23', 'Evaluación de medio bimestre', 30.00),
(4104, 1004, 'BIMESTRAL', '2026-09-25', 'Evaluación del tercer bimestre', 40.00),
(4204, 1004, 'BIMESTRAL', '2026-10-23', 'Evaluación de medio bimestre', 30.00),
(4105, 1005, 'BIMESTRAL', '2026-09-25', 'Evaluación del tercer bimestre', 40.00),
(4205, 1005, 'BIMESTRAL', '2026-10-23', 'Evaluación de medio bimestre', 30.00),
(4106, 1006, 'BIMESTRAL', '2026-09-25', 'Evaluación del tercer bimestre', 40.00),
(4206, 1006, 'BIMESTRAL', '2026-10-23', 'Evaluación de medio bimestre', 30.00);

-- Notas de las sesiones ya realizadas (distribución fija calculada a partir del DNI)
INSERT IGNORE INTO `notas` (`DNIestudiante`, `codigo_sesion`, `observaciones`, `nota_final`)
SELECT t.dni, t.codigo, '',
       CASE WHEN t.h < 25 THEN 'AD' WHEN t.h < 65 THEN 'A' WHEN t.h < 88 THEN 'B' ELSE 'C' END
FROM (
    SELECT e.`DNIestudiante` AS dni, s.`codigo_sesion` AS codigo,
           CRC32(CONCAT(e.`DNIestudiante`, '-', s.`codigo_sesion`)) % 100 AS h
    FROM `estudiante` e
    JOIN `sesion_de_aprendizaje` s ON s.`id_grado_seccion` = e.`id_grado_seccion`
    WHERE s.`fecha` <= CURDATE()
) t;

-- Notas de los exámenes ya rendidos
INSERT IGNORE INTO `notas_examen` (`DNIestudiante`, `codigo_examen`, `nota_final`, `observaciones`)
SELECT t.dni, t.codigo,
       CASE WHEN t.h < 20 THEN 'AD' WHEN t.h < 60 THEN 'A' WHEN t.h < 85 THEN 'B' ELSE 'C' END, ''
FROM (
    SELECT e.`DNIestudiante` AS dni, x.`codigo_examen` AS codigo,
           CRC32(CONCAT(e.`DNIestudiante`, '-', x.`codigo_examen`)) % 100 AS h
    FROM `estudiante` e
    CROSS JOIN `examen` x
    WHERE e.`id_grado_seccion` = 1 AND x.`fecha` <= CURDATE()
) t;

-- Evaluaciones de las listas de cotejo de las sesiones ya realizadas
INSERT IGNORE INTO `evaluacion_detalle` (`DNIestudiante`, `codigo_listacot`, `id_criterio`, `cumplido`)
SELECT e.`DNIestudiante`, c.`codigo_listacot`, c.`id_criterio`,
       IF(CRC32(CONCAT(e.`DNIestudiante`, '-', c.`id_criterio`)) % 100 < 75, 1, 0)
FROM `estudiante` e
JOIN `lista_de_cotejo` lc ON lc.`id_grado_seccion` = e.`id_grado_seccion`
JOIN `sesion_de_aprendizaje` s ON s.`codigo_sesion` = lc.`codigo_sesion`
JOIN `criterio` c ON c.`codigo_listacot` = lc.`codigo_listacot` AND c.`activo` = 1
WHERE s.`fecha` <= CURDATE();

COMMIT;

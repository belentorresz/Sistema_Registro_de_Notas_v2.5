-- Actualización para bases de datos creadas con una versión anterior del sistema.
-- Se puede ejecutar más de una vez sin problemas.

-- El peso de los exámenes se registra como porcentaje (10 a 50)
ALTER TABLE `examen` MODIFY `peso` decimal(5,2) DEFAULT 30.00;

-- Exámenes guardados con el límite anterior de 9.99
UPDATE `examen` SET `peso` = 30.00 WHERE `peso` < 10;

-- Notas guardadas vacías por la versión anterior
DELETE FROM `notas` WHERE `nota_final` = '' AND (`observaciones` IS NULL OR `observaciones` = '');
DELETE FROM `notas_examen` WHERE `nota_final` = '' AND (`observaciones` IS NULL OR `observaciones` = '');
UPDATE `notas` SET `nota_final` = NULL WHERE `nota_final` = '';
UPDATE `notas_examen` SET `nota_final` = NULL WHERE `nota_final` = '';

<?php
// Configuración general. Los valores pueden sobrescribirse con variables de entorno.

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'registronotasdb');
define('DB_USER', getenv('DB_USER') ?: 'root');
if (getenv('DB_PASS') !== false) {
    define('DB_PASS', getenv('DB_PASS'));
} else {
    // Con DB_HOST propio y sin DB_PASS se asume una base local sin contraseña
    define('DB_PASS', getenv('DB_HOST') ? '' : '');
}

// Grado y sección con los que trabaja el sistema
define('GRADO_SECCION_ID', 1);

define('NOMBRE_INSTITUCION', 'Institución Nacional');
define('NOMBRE_SISTEMA', 'Sistema de Registro de Notas');

// Ponderación del promedio final
define('PESO_SESIONES', 0.7);
define('PESO_EXAMENES', 0.3);

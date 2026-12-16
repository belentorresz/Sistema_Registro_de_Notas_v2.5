<?php
require_once __DIR__ . '/database.php';

// ---------------------------------------------------------------
// Sesión
// ---------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

function requerir_login()
{
    if (empty($_SESSION['docente_id'])) {
        header('Location: login.php');
        exit();
    }
}

function docente_id()
{
    return $_SESSION['docente_id'] ?? null;
}

// ---------------------------------------------------------------
// Salida segura
// ---------------------------------------------------------------
function e($valor)
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirigir($url)
{
    header('Location: ' . $url);
    exit();
}

// Nombre de curso legible: "CIENCIA Y TECNOLOGÍA" -> "Ciencia y Tecnología"
function nombre_curso($nombre)
{
    $texto = mb_convert_case(mb_strtolower((string) $nombre, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    return preg_replace_callback('/(?<=\s)(Y|E|O|De|Del|La|Las|Los|El|En)(?=\s)/u', function ($m) {
        return mb_strtolower($m[0], 'UTF-8');
    }, $texto);
}

function fecha_corta($fecha, $formato = 'd/m/Y')
{
    if (empty($fecha)) {
        return '--';
    }
    $t = strtotime($fecha);
    return $t ? date($formato, $t) : '--';
}

function recortar($texto, $largo)
{
    $texto = (string) $texto;
    if (mb_strlen($texto, 'UTF-8') <= $largo) {
        return $texto;
    }
    return rtrim(mb_substr($texto, 0, $largo, 'UTF-8')) . '...';
}

function fecha_valida($fecha)
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $fecha);
    return $d && $d->format('Y-m-d') === $fecha;
}

// ---------------------------------------------------------------
// Mensajes flash
// ---------------------------------------------------------------
function flash($tipo, $mensaje)
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function obtener_flash()
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}

// ---------------------------------------------------------------
// Protección CSRF
// ---------------------------------------------------------------
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_campo()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valido()
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function verificar_csrf($volver_a)
{
    if (!csrf_valido()) {
        flash('error', 'La sesión del formulario expiró. Vuelva a intentarlo.');
        redirigir($volver_a);
    }
}

// ---------------------------------------------------------------
// Calificaciones
// ---------------------------------------------------------------
const NOTAS_VALIDAS = ['AD', 'A', 'B', 'C'];

const DESCRIPCION_NOTAS = [
    'AD' => 'Logro destacado',
    'A'  => 'Logro esperado',
    'B'  => 'En proceso',
    'C'  => 'En inicio',
];

function notaToValor($nota)
{
    switch ($nota) {
        case 'AD': return 4;
        case 'A':  return 3;
        case 'B':  return 2;
        case 'C':  return 1;
        default:   return 0;
    }
}

function valorToNota($valor)
{
    if ($valor <= 0)    return '';
    if ($valor >= 3.5)  return 'AD';
    if ($valor >= 2.5)  return 'A';
    if ($valor >= 1.5)  return 'B';
    return 'C';
}

function getNotaClass($nota)
{
    switch ($nota) {
        case 'AD': return 'nota-ad';
        case 'A':  return 'nota-a';
        case 'B':  return 'nota-b';
        case 'C':  return 'nota-c';
        default:   return 'nota-vacia';
    }
}

function estado_promedio($promedio)
{
    if ($promedio <= 0)   return ['Sin notas', 'estado-neutro'];
    if ($promedio >= 3.5) return ['Excelente', 'estado-ok'];
    if ($promedio >= 2.5) return ['Bueno', 'estado-info'];
    if ($promedio >= 1.5) return ['Regular', 'estado-alerta'];
    return ['Necesita mejorar', 'estado-peligro'];
}

// ---------------------------------------------------------------
// Consultas con verificación de pertenencia al docente
// ---------------------------------------------------------------
function cursos_del_docente(PDO $pdo)
{
    $stmt = $pdo->prepare('SELECT * FROM curso WHERE DNIdocente = ? ORDER BY nombre');
    $stmt->execute([docente_id()]);
    return $stmt->fetchAll();
}

function curso_del_docente(PDO $pdo, $codigo_curso)
{
    if (!ctype_digit((string) $codigo_curso)) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM curso WHERE codigo_curso = ? AND DNIdocente = ?');
    $stmt->execute([$codigo_curso, docente_id()]);
    return $stmt->fetch() ?: null;
}

function sesion_del_docente(PDO $pdo, $codigo_sesion)
{
    if (!ctype_digit((string) $codigo_sesion)) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT sa.*, c.nombre AS curso_nombre, lc.codigo_listacot
                           FROM sesion_de_aprendizaje sa
                           JOIN curso c ON sa.codigo_curso = c.codigo_curso
                           LEFT JOIN lista_de_cotejo lc ON lc.codigo_sesion = sa.codigo_sesion
                           WHERE sa.codigo_sesion = ? AND c.DNIdocente = ?');
    $stmt->execute([$codigo_sesion, docente_id()]);
    return $stmt->fetch() ?: null;
}

function examen_del_docente(PDO $pdo, $codigo_examen)
{
    if (!ctype_digit((string) $codigo_examen)) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT e.*, c.nombre AS curso_nombre
                           FROM examen e
                           JOIN curso c ON e.codigo_curso = c.codigo_curso
                           WHERE e.codigo_examen = ? AND c.DNIdocente = ?');
    $stmt->execute([$codigo_examen, docente_id()]);
    return $stmt->fetch() ?: null;
}

function estudiantes_de_seccion(PDO $pdo)
{
    $stmt = $pdo->prepare('SELECT * FROM estudiante WHERE id_grado_seccion = ? ORDER BY apellidos, nombres');
    $stmt->execute([GRADO_SECCION_ID]);
    return $stmt->fetchAll();
}

function nombre_seccion(PDO $pdo)
{
    static $nombre = null;
    if ($nombre === null) {
        $stmt = $pdo->prepare('SELECT grado, seccion FROM gradoseccion WHERE id_grado_seccion = ?');
        $stmt->execute([GRADO_SECCION_ID]);
        $fila = $stmt->fetch();
        $nombre = $fila ? trim($fila['grado'] . ' ' . $fila['seccion']) : 'Sin sección';
    }
    return $nombre;
}

// ---------------------------------------------------------------
// Exportación a Excel (tabla HTML que Excel abre directamente)
// ---------------------------------------------------------------
function nombre_archivo($texto)
{
    $texto = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $texto);
    $texto = preg_replace('/[^A-Za-z0-9]+/', '_', $texto);
    return trim($texto, '_') ?: 'reporte';
}

function excel_inicio($archivo)
{
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $archivo . '.xls"');
    header('Cache-Control: max-age=0');
    echo "\xEF\xBB\xBF";
    echo '<html><head><meta charset="UTF-8"><style>'
        . 'table{border-collapse:collapse}'
        . 'th,td{border:1px solid #9aa4b2;padding:6px 8px;font-family:Calibri,Arial,sans-serif;font-size:11pt}'
        . 'th{background:#1e3a8a;color:#fff}'
        . '.titulo{background:#0f172a;color:#fff;font-size:14pt;font-weight:bold;text-align:center}'
        . '.subtitulo{background:#e2e8f0;text-align:center}'
        . '.grupo{background:#cbd5e1;color:#0f172a}'
        . '.resumen{background:#f1f5f9;font-weight:bold}'
        . '.nota-ad{background:#d1fae5}.nota-a{background:#dbeafe}.nota-b{background:#fef3c7}.nota-c{background:#fee2e2}'
        . '</style></head><body><table>';
}

function excel_fin()
{
    echo '</table></body></html>';
    exit();
}

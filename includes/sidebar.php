<?php
// Menú lateral agrupado. Define $grupo_activo y $item_activo para la barra superior.

$menu = [
    [
        'titulo' => 'Inicio', 'icono' => 'fa-house',
        'items'  => [['dashboard.php', [], 'Panel general', 'fa-gauge-high']],
    ],
    [
        'titulo' => 'Cursos', 'icono' => 'fa-book',
        'items'  => [
            ['cursos.php', [], 'Mis cursos', 'fa-layer-group'],
            ['cursos.php', ['nuevo' => 'sesion'], 'Nueva sesión', 'fa-calendar-plus'],
            ['cursos.php', ['nuevo' => 'examen'], 'Nuevo examen', 'fa-file-circle-plus'],
        ],
    ],
    [
        'titulo' => 'Calificaciones', 'icono' => 'fa-pen-to-square',
        'items'  => [
            ['registrar_notas.php', [], 'Notas de sesiones', 'fa-chalkboard-user'],
            ['registrar_examen.php', [], 'Notas de exámenes', 'fa-file-signature'],
            ['lista_cotejo.php', [], 'Listas de cotejo', 'fa-list-check'],
        ],
    ],
    [
        'titulo' => 'Reportes', 'icono' => 'fa-chart-column',
        'items'  => [
            ['reportes.php', [], 'Reporte de sesiones', 'fa-table'],
            ['reportes.php', ['vista' => 'completo'], 'Reporte completo', 'fa-table-list'],
        ],
    ],
    [
        'titulo' => 'Estudiantes', 'icono' => 'fa-users',
        'items'  => [['estudiantes.php', [], 'Listado y rendimiento', 'fa-address-book']],
    ],
    [
        'titulo' => 'Mi cuenta', 'icono' => 'fa-circle-user',
        'items'  => [
            ['configuracion.php', [], 'Datos personales', 'fa-id-card'],
            ['configuracion.php', ['seccion' => 'contrasena'], 'Cambiar contraseña', 'fa-key'],
        ],
    ],
];

// Páginas internas que pertenecen a una opción del menú
$equivalencias = ['gestion_criterios.php' => 'lista_cotejo.php'];
$archivo_menu = $equivalencias[$pagina_actual] ?? $pagina_actual;

// La opción activa es la que coincide con el archivo y con más parámetros de la URL
$grupo_activo = null;
$item_activo = null;
$mejor = -1;
foreach ($menu as $g => $grupo) {
    foreach ($grupo['items'] as $i => [$archivo, $params]) {
        if ($archivo !== $archivo_menu) {
            continue;
        }
        $coincide = true;
        foreach ($params as $clave => $valor) {
            if (($_GET[$clave] ?? null) !== $valor) {
                $coincide = false;
            }
        }
        if ($coincide && count($params) > $mejor) {
            $mejor = count($params);
            $grupo_activo = $g;
            $item_activo = $i;
        }
    }
}

function url_menu($archivo, array $params)
{
    return $archivo . ($params ? '?' . http_build_query($params) : '');
}
?>
<aside class="sidebar" id="sidebar" aria-label="Menú principal">
    <div class="sidebar-marca">
        <a href="dashboard.php" class="marca">
            <img src="img/logo.png" alt="" class="marca-logo">
            <span class="marca-texto">
                <strong><?php echo e(NOMBRE_INSTITUCION); ?></strong>
                <small><?php echo e(NOMBRE_SISTEMA); ?></small>
            </span>
        </a>
        <button type="button" class="btn-icono sidebar-cerrar" data-cerrar-menu aria-label="Cerrar menú"><i class="fas fa-xmark"></i></button>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($menu as $g => $grupo):
            $abierto = $g === $grupo_activo;
            $unico = count($grupo['items']) === 1;
        ?>
            <?php if ($unico):
                [$archivo, $params, $texto] = $grupo['items'][0]; ?>
                <a href="<?php echo e(url_menu($archivo, $params)); ?>" class="nav-grupo nav-directo<?php echo $abierto ? ' activo' : ''; ?>"<?php echo $abierto ? ' aria-current="page"' : ''; ?>>
                    <span class="nav-icono"><i class="fas <?php echo $grupo['icono']; ?>"></i></span>
                    <span class="nav-texto"><?php echo e($grupo['titulo']); ?></span>
                </a>
            <?php else: ?>
                <div class="nav-bloque<?php echo $abierto ? ' abierto' : ''; ?>">
                    <button type="button" class="nav-grupo<?php echo $abierto ? ' activo' : ''; ?>" aria-expanded="<?php echo $abierto ? 'true' : 'false'; ?>" data-submenu>
                        <span class="nav-icono"><i class="fas <?php echo $grupo['icono']; ?>"></i></span>
                        <span class="nav-texto"><?php echo e($grupo['titulo']); ?></span>
                        <i class="fas fa-chevron-down nav-flecha"></i>
                    </button>
                    <div class="submenu">
                        <ul>
                            <?php foreach ($grupo['items'] as $i => [$archivo, $params, $texto, $icono]):
                                $activo = $abierto && $i === $item_activo; ?>
                            <li>
                                <a href="<?php echo e(url_menu($archivo, $params)); ?>" class="nav-sub<?php echo $activo ? ' activo' : ''; ?>"<?php echo $activo ? ' aria-current="page"' : ''; ?>>
                                    <i class="fas <?php echo $icono; ?>"></i>
                                    <span><?php echo e($texto); ?></span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-pie">
        <div class="sidebar-usuario">
            <span class="usuario-avatar"><?php echo e(mb_strtoupper(mb_substr($_SESSION['docente_nombres'] ?? 'D', 0, 1, 'UTF-8'), 'UTF-8')); ?></span>
            <span class="usuario-datos">
                <span class="usuario-nombre"><?php echo e(($_SESSION['docente_nombres'] ?? '') . ' ' . ($_SESSION['docente_apellidos'] ?? '')); ?></span>
                <span class="usuario-rol">Docente - <?php echo e(nombre_seccion($pdo)); ?></span>
            </span>
        </div>
        <form method="POST" action="logout.php">
            <?php echo csrf_campo(); ?>
            <button type="submit" class="btn btn-secundario btn-bloque btn-salir">
                <i class="fas fa-right-from-bracket"></i> Cerrar sesión
            </button>
        </form>
    </div>
</aside>
<div class="sidebar-velo" id="sidebarVelo"></div>

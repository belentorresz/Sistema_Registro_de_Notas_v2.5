<?php
require_once 'includes/funciones.php';
require_once 'includes/guardar_notas.php';
requerir_login();

$cursos = cursos_del_docente($pdo);
$curso = curso_del_docente($pdo, $_GET['curso'] ?? '');
$sesion = sesion_del_docente($pdo, $_GET['sesion'] ?? ($_POST['sesion_id'] ?? ''));

// Si llega solo la sesión, se deduce el curso
if ($sesion && (!$curso || (int) $curso['codigo_curso'] !== (int) $sesion['codigo_curso'])) {
    $curso = curso_del_docente($pdo, $sesion['codigo_curso']);
}

$estudiantes = $sesion ? estudiantes_de_seccion($pdo) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_notas'])) {
    $volver = 'registrar_notas.php' . ($sesion ? '?curso=' . (int) $sesion['codigo_curso'] . '&sesion=' . (int) $sesion['codigo_sesion'] : '');
    verificar_csrf($volver);

    if (!$sesion) {
        flash('error', 'La sesión seleccionada no es válida.');
        redirigir('registrar_notas.php');
    }
    try {
        $total = guardar_notas($pdo, 'notas', 'codigo_sesion', (int) $sesion['codigo_sesion'], $estudiantes);
        flash('exito', 'Notas guardadas correctamente (' . $total . ' calificadas).');
    } catch (PDOException $e) {
        error_log('Error al guardar notas de sesión: ' . $e->getMessage());
        flash('error', 'No se pudieron guardar las notas. Intente nuevamente.');
    }
    redirigir($volver);
}

$sesiones = [];
if ($curso) {
    $stmt = $pdo->prepare('SELECT * FROM sesion_de_aprendizaje WHERE codigo_curso = ? ORDER BY fecha DESC, codigo_sesion DESC');
    $stmt->execute([$curso['codigo_curso']]);
    $sesiones = $stmt->fetchAll();
}

$notas_existentes = [];
if ($sesion) {
    $stmt = $pdo->prepare('SELECT * FROM notas WHERE codigo_sesion = ?');
    $stmt->execute([$sesion['codigo_sesion']]);
    foreach ($stmt->fetchAll() as $n) {
        $notas_existentes[$n['DNIestudiante']] = $n;
    }
}

$titulo_pagina = 'Notas de sesiones';
include 'includes/header.php';
?>
            <div class="cabecera-pagina">
                <div>
                    <h1>Notas de sesiones</h1>
                    <p>Registre las calificaciones de cada sesión de aprendizaje</p>
                </div>
            </div>

            <form method="GET" class="filtros glass">
                <div class="campo">
                    <label for="curso">Curso</label>
                    <select id="curso" name="curso" data-enviar-al-cambiar>
                        <option value="">Seleccione un curso</option>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?php echo (int) $c['codigo_curso']; ?>"<?php echo $curso && (int) $curso['codigo_curso'] === (int) $c['codigo_curso'] ? ' selected' : ''; ?>><?php echo e(nombre_curso($c['nombre'])); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($curso): ?>
                <div class="campo">
                    <label for="sesion">Sesión</label>
                    <select id="sesion" name="sesion" data-enviar-al-cambiar>
                        <option value="">Seleccione una sesión</option>
                        <?php foreach ($sesiones as $s): ?>
                            <option value="<?php echo (int) $s['codigo_sesion']; ?>"<?php echo $sesion && (int) $sesion['codigo_sesion'] === (int) $s['codigo_sesion'] ? ' selected' : ''; ?>>
                                <?php echo e(recortar($s['titulo'], 60) . ' (' . fecha_corta($s['fecha']) . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <noscript><button type="submit" class="btn btn-primario">Ver</button></noscript>
            </form>

            <?php if ($sesion && $estudiantes): ?>
                <section class="panel glass info-bloque">
                    <div class="info-grid">
                        <div><small>Curso</small><strong><?php echo e(nombre_curso($sesion['curso_nombre'])); ?></strong></div>
                        <div><small>Sesión</small><strong><?php echo e($sesion['titulo']); ?></strong></div>
                        <div><small>Fecha</small><strong><?php echo fecha_corta($sesion['fecha']); ?></strong></div>
                        <div><small>Duración</small><strong><?php echo (int) $sesion['duracion']; ?> minutos</strong></div>
                        <div><small>Evidencia</small><strong><?php echo e($sesion['evidencia_aprendizaje']); ?></strong></div>
                    </div>
                    <div class="acciones">
                        <a href="lista_cotejo.php?sesion=<?php echo (int) $sesion['codigo_sesion']; ?>" class="btn btn-secundario btn-sm">
                            <i class="fas fa-list-check"></i> Lista de cotejo
                        </a>
                    </div>
                </section>

                <?php
                $campo_id = ['sesion_id', $sesion['codigo_sesion']];
                $titulo_tabla = 'Registro de notas';
                include 'includes/tabla_notas.php';
                ?>
            <?php elseif ($sesion): ?>
                <div class="vacio glass">
                    <i class="fas fa-users"></i>
                    <h3>No hay estudiantes</h3>
                    <p>No se encontraron estudiantes en la sección <?php echo e(nombre_seccion($pdo)); ?>.</p>
                </div>
            <?php elseif ($curso): ?>
                <div class="vacio glass">
                    <i class="fas fa-list-ul"></i>
                    <h3><?php echo $sesiones ? 'Seleccione una sesión' : 'Este curso no tiene sesiones'; ?></h3>
                    <p><?php echo $sesiones ? 'Elija la sesión cuyas notas desea registrar.' : 'Cree una sesión desde la página de cursos.'; ?></p>
                    <?php if (!$sesiones): ?><a href="cursos.php" class="btn btn-primario btn-sm">Ir a cursos</a><?php endif; ?>
                </div>
            <?php else: ?>
                <div class="vacio glass">
                    <i class="fas fa-filter"></i>
                    <h3>Seleccione un curso</h3>
                    <p>Elija un curso para comenzar a registrar notas.</p>
                </div>
            <?php endif; ?>
<?php include 'includes/footer.php'; ?>

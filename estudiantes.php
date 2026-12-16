<?php
require_once 'includes/funciones.php';
requerir_login();

$filtro = trim((string) ($_GET['filtro'] ?? ''));
$seccion = nombre_seccion($pdo);

// Detalle de un estudiante
$detalle = null;
if (isset($_GET['dni'])) {
    $stmt = $pdo->prepare('SELECT * FROM estudiante WHERE DNIestudiante = ? AND id_grado_seccion = ?');
    $stmt->execute([(string) $_GET['dni'], GRADO_SECCION_ID]);
    $detalle = $stmt->fetch() ?: null;
    if (!$detalle) {
        flash('error', 'El estudiante solicitado no existe.');
        redirigir('estudiantes.php');
    }

    // Resumen por curso del docente
    $stmt = $pdo->prepare("SELECT c.codigo_curso, c.nombre,
                             (SELECT COUNT(*) FROM sesion_de_aprendizaje sa WHERE sa.codigo_curso = c.codigo_curso) AS sesiones,
                             (SELECT COUNT(*) FROM notas n JOIN sesion_de_aprendizaje sa ON n.codigo_sesion = sa.codigo_sesion
                                WHERE sa.codigo_curso = c.codigo_curso AND n.DNIestudiante = :dni1 AND n.nota_final IN ('AD','A','B','C')) AS calificadas,
                             (SELECT AVG(CASE n.nota_final WHEN 'AD' THEN 4 WHEN 'A' THEN 3 WHEN 'B' THEN 2 WHEN 'C' THEN 1 END)
                                FROM notas n JOIN sesion_de_aprendizaje sa ON n.codigo_sesion = sa.codigo_sesion
                                WHERE sa.codigo_curso = c.codigo_curso AND n.DNIestudiante = :dni2) AS promedio_sesiones,
                             (SELECT SUM(CASE ne.nota_final WHEN 'AD' THEN 4 WHEN 'A' THEN 3 WHEN 'B' THEN 2 WHEN 'C' THEN 1 END * ex.peso)
                                   / NULLIF(SUM(CASE WHEN ne.nota_final IN ('AD','A','B','C') THEN ex.peso END), 0)
                                FROM notas_examen ne JOIN examen ex ON ne.codigo_examen = ex.codigo_examen
                                WHERE ex.codigo_curso = c.codigo_curso AND ne.DNIestudiante = :dni3) AS promedio_examenes
                           FROM curso c
                           WHERE c.DNIdocente = :docente
                           ORDER BY c.nombre");
    $stmt->execute([
        'dni1' => $detalle['DNIestudiante'],
        'dni2' => $detalle['DNIestudiante'],
        'dni3' => $detalle['DNIestudiante'],
        'docente' => docente_id(),
    ]);
    $resumen_cursos = $stmt->fetchAll();
} else {
    $sql = 'SELECT e.*,
              (SELECT COUNT(*) FROM notas n
                 JOIN sesion_de_aprendizaje sa ON n.codigo_sesion = sa.codigo_sesion
                 JOIN curso c ON sa.codigo_curso = c.codigo_curso
               WHERE n.DNIestudiante = e.DNIestudiante AND c.DNIdocente = ? AND n.nota_final IN (\'AD\',\'A\',\'B\',\'C\')) AS total_notas
            FROM estudiante e
            WHERE e.id_grado_seccion = ?';
    $parametros = [docente_id(), GRADO_SECCION_ID];
    if ($filtro !== '') {
        $sql .= ' AND (e.nombres LIKE ? OR e.apellidos LIKE ? OR e.DNIestudiante LIKE ?)';
        $like = '%' . addcslashes($filtro, '%_\\') . '%';
        array_push($parametros, $like, $like, $like);
    }
    $sql .= ' ORDER BY e.apellidos, e.nombres';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $estudiantes = $stmt->fetchAll();
}

$titulo_pagina = 'Estudiantes';
include 'includes/header.php';
?>
<?php if ($detalle): ?>
            <div class="cabecera-pagina">
                <div>
                    <h1><?php echo e($detalle['nombres'] . ' ' . $detalle['apellidos']); ?></h1>
                    <p>DNI <?php echo e($detalle['DNIestudiante']); ?> - <?php echo e($seccion); ?></p>
                </div>
                <a href="estudiantes.php" class="btn btn-secundario btn-sm"><i class="fas fa-arrow-left"></i> Volver</a>
            </div>

            <section class="panel glass">
                <div class="panel-cabecera">
                    <h2>Rendimiento por curso</h2>
                </div>
                <?php if ($resumen_cursos): ?>
                <div class="tabla-contenedor">
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>Curso</th>
                                <th class="text-center">Sesiones calificadas</th>
                                <th class="text-center">Prom. sesiones</th>
                                <th class="text-center">Prom. exámenes</th>
                                <th class="text-center">Promedio final</th>
                                <th>Estado</th>
                                <th class="text-center">Reporte</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resumen_cursos as $rc):
                                $ps = (float) $rc['promedio_sesiones'];
                                $pe = (float) $rc['promedio_examenes'];
                                $pf = ($ps > 0 && $pe > 0) ? $ps * PESO_SESIONES + $pe * PESO_EXAMENES : ($ps ?: $pe);
                                $estado = estado_promedio($pf);
                            ?>
                            <tr>
                                <td><strong><?php echo e(nombre_curso($rc['nombre'])); ?></strong></td>
                                <td class="text-center"><?php echo (int) $rc['calificadas']; ?> / <?php echo (int) $rc['sesiones']; ?></td>
                                <td class="text-center"><?php echo $ps > 0 ? number_format($ps, 2) : '--'; ?></td>
                                <td class="text-center"><?php echo $pe > 0 ? number_format($pe, 2) : '--'; ?></td>
                                <td class="text-center"><span class="nota <?php echo getNotaClass(valorToNota($pf)); ?>"><?php echo $pf > 0 ? number_format($pf, 2) . ' (' . valorToNota($pf) . ')' : '--'; ?></span></td>
                                <td><span class="estado <?php echo $estado[1]; ?>"><?php echo $estado[0]; ?></span></td>
                                <td class="text-center">
                                    <a href="reportes.php?curso=<?php echo (int) $rc['codigo_curso']; ?>" class="btn-icono" title="Ver reporte del curso" aria-label="Ver reporte del curso"><i class="fas fa-chart-column"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="vacio vacio-sm">
                        <i class="fas fa-book"></i>
                        <p>No tiene cursos asignados.</p>
                    </div>
                <?php endif; ?>
            </section>
<?php else: ?>
            <div class="cabecera-pagina">
                <div>
                    <h1>Estudiantes</h1>
                    <p>Estudiantes de la sección <?php echo e($seccion); ?></p>
                </div>
            </div>

            <form method="GET" class="filtros glass">
                <div class="campo campo-crece">
                    <label for="filtro">Buscar</label>
                    <div class="campo-icono">
                        <i class="fas fa-magnifying-glass"></i>
                        <input type="search" id="filtro" name="filtro" maxlength="100" placeholder="Nombre, apellido o DNI" value="<?php echo e($filtro); ?>">
                    </div>
                </div>
                <div class="campo campo-boton">
                    <button type="submit" class="btn btn-primario"><i class="fas fa-magnifying-glass"></i> Buscar</button>
                    <?php if ($filtro !== ''): ?><a href="estudiantes.php" class="btn btn-secundario">Limpiar</a><?php endif; ?>
                </div>
            </form>

            <section class="panel glass">
                <div class="panel-cabecera">
                    <h2>Listado</h2>
                    <span class="chip"><?php echo count($estudiantes); ?> estudiantes</span>
                </div>
                <?php if ($estudiantes): ?>
                <div class="tabla-contenedor">
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th class="col-num">N.º</th>
                                <th>DNI</th>
                                <th>Apellidos</th>
                                <th>Nombres</th>
                                <th class="text-center">Notas registradas</th>
                                <th class="text-center">Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estudiantes as $i => $est): ?>
                            <tr>
                                <td class="col-num"><?php echo $i + 1; ?></td>
                                <td><?php echo e($est['DNIestudiante']); ?></td>
                                <td><strong><?php echo e($est['apellidos']); ?></strong></td>
                                <td><?php echo e($est['nombres']); ?></td>
                                <td class="text-center"><?php echo (int) $est['total_notas']; ?></td>
                                <td class="text-center">
                                    <a href="estudiantes.php?dni=<?php echo urlencode($est['DNIestudiante']); ?>" class="btn-icono" title="Ver rendimiento" aria-label="Ver rendimiento de <?php echo e($est['nombres']); ?>">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="vacio vacio-sm">
                        <i class="fas fa-user-slash"></i>
                        <p><?php echo $filtro !== '' ? 'Ningún estudiante coincide con la búsqueda.' : 'No hay estudiantes registrados.'; ?></p>
                    </div>
                <?php endif; ?>
            </section>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>

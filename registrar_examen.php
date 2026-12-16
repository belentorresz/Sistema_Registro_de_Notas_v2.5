<?php
require_once 'includes/funciones.php';
require_once 'includes/guardar_notas.php';
requerir_login();

$cursos = cursos_del_docente($pdo);
$curso = curso_del_docente($pdo, $_GET['curso'] ?? '');
$examen = examen_del_docente($pdo, $_GET['examen'] ?? ($_POST['examen_id'] ?? ''));

if ($examen && (!$curso || (int) $curso['codigo_curso'] !== (int) $examen['codigo_curso'])) {
    $curso = curso_del_docente($pdo, $examen['codigo_curso']);
}

$estudiantes = $examen ? estudiantes_de_seccion($pdo) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_notas'])) {
    $volver = 'registrar_examen.php' . ($examen ? '?curso=' . (int) $examen['codigo_curso'] . '&examen=' . (int) $examen['codigo_examen'] : '');
    verificar_csrf($volver);

    if (!$examen) {
        flash('error', 'El examen seleccionado no es válido.');
        redirigir('registrar_examen.php');
    }
    try {
        $total = guardar_notas($pdo, 'notas_examen', 'codigo_examen', (int) $examen['codigo_examen'], $estudiantes);
        flash('exito', 'Notas del examen guardadas correctamente (' . $total . ' calificadas).');
    } catch (PDOException $e) {
        error_log('Error al guardar notas de examen: ' . $e->getMessage());
        flash('error', 'No se pudieron guardar las notas. Intente nuevamente.');
    }
    redirigir($volver);
}

$examenes = [];
if ($curso) {
    $stmt = $pdo->prepare('SELECT * FROM examen WHERE codigo_curso = ? ORDER BY fecha DESC, codigo_examen DESC');
    $stmt->execute([$curso['codigo_curso']]);
    $examenes = $stmt->fetchAll();
}

$notas_existentes = [];
if ($examen) {
    $stmt = $pdo->prepare('SELECT * FROM notas_examen WHERE codigo_examen = ?');
    $stmt->execute([$examen['codigo_examen']]);
    foreach ($stmt->fetchAll() as $n) {
        $notas_existentes[$n['DNIestudiante']] = $n;
    }
}

// Exportación a Excel del examen seleccionado
if ($examen && ($_GET['exportar'] ?? '') === 'excel') {
    excel_inicio('notas_examen_' . nombre_archivo($examen['curso_nombre'] . '_' . $examen['tipo_examen']) . '_' . date('Y-m-d'));

    echo '<tr><td colspan="5" class="titulo">' . e(mb_strtoupper(NOMBRE_INSTITUCION, 'UTF-8')) . '</td></tr>';
    echo '<tr><td colspan="5" class="subtitulo">Notas del examen ' . e(mb_strtolower($examen['tipo_examen'], 'UTF-8')) . ' - ' . e(nombre_curso($examen['curso_nombre']))
        . ' - ' . e($examen['descripcion']) . '</td></tr>';
    echo '<tr><td colspan="5" class="subtitulo">Fecha del examen: ' . fecha_corta($examen['fecha']) . ' - Emisión: ' . date('d/m/Y') . '</td></tr>';
    echo '<tr><th>N.º</th><th>DNI</th><th>Estudiante</th><th>Nota</th><th>Observaciones</th></tr>';

    $distribucion = array_fill_keys(NOTAS_VALIDAS, 0);
    $sin_nota = 0;
    foreach ($estudiantes as $i => $est) {
        $fila = $notas_existentes[$est['DNIestudiante']] ?? null;
        $nota = $fila['nota_final'] ?? '';
        if (isset($distribucion[$nota])) {
            $distribucion[$nota]++;
        } else {
            $sin_nota++;
        }
        echo '<tr><td>' . ($i + 1) . '</td>'
            . '<td style="mso-number-format:\'@\'">' . e($est['DNIestudiante']) . '</td>'
            . '<td>' . e($est['apellidos'] . ', ' . $est['nombres']) . '</td>'
            . '<td class="' . getNotaClass($nota) . '">' . e($nota) . '</td>'
            . '<td>' . e($fila['observaciones'] ?? '') . '</td></tr>';
    }

    $resumen = [];
    foreach ($distribucion as $nota => $cantidad) {
        $resumen[] = $nota . ': ' . $cantidad;
    }
    $resumen[] = 'Sin nota: ' . $sin_nota;
    $resumen[] = 'Total: ' . count($estudiantes);
    echo '<tr><td colspan="3" class="resumen">Distribución de notas</td><td colspan="2" class="resumen">' . e(implode(' | ', $resumen)) . '</td></tr>';
    excel_fin();
}

$titulo_pagina = 'Notas de exámenes';
include 'includes/header.php';
?>
            <div class="cabecera-pagina">
                <div>
                    <h1>Notas de exámenes</h1>
                    <p>Registre y exporte las calificaciones de los exámenes</p>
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
                    <label for="examen">Examen</label>
                    <select id="examen" name="examen" data-enviar-al-cambiar>
                        <option value="">Seleccione un examen</option>
                        <?php foreach ($examenes as $ex): ?>
                            <option value="<?php echo (int) $ex['codigo_examen']; ?>"<?php echo $examen && (int) $examen['codigo_examen'] === (int) $ex['codigo_examen'] ? ' selected' : ''; ?>>
                                <?php echo e($ex['tipo_examen'] . ' - ' . recortar($ex['descripcion'], 40) . ' (' . fecha_corta($ex['fecha']) . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <noscript><button type="submit" class="btn btn-primario">Ver</button></noscript>
            </form>

            <?php if ($examen && $estudiantes): ?>
                <section class="panel glass info-bloque">
                    <div class="info-grid">
                        <div><small>Curso</small><strong><?php echo e(nombre_curso($examen['curso_nombre'])); ?></strong></div>
                        <div><small>Tipo</small><strong><?php echo e($examen['tipo_examen']); ?></strong></div>
                        <div><small>Fecha</small><strong><?php echo fecha_corta($examen['fecha']); ?></strong></div>
                        <div><small>Descripción</small><strong><?php echo e($examen['descripcion']); ?></strong></div>
                        <div><small>Peso</small><strong><?php echo number_format((float) $examen['peso'], 2); ?>%</strong></div>
                    </div>
                    <div class="acciones">
                        <a href="?curso=<?php echo (int) $examen['codigo_curso']; ?>&amp;examen=<?php echo (int) $examen['codigo_examen']; ?>&amp;exportar=excel" class="btn btn-exito btn-sm">
                            <i class="fas fa-file-excel"></i> Exportar a Excel
                        </a>
                    </div>
                </section>

                <?php
                $campo_id = ['examen_id', $examen['codigo_examen']];
                $titulo_tabla = 'Registro de notas del examen';
                include 'includes/tabla_notas.php';
                ?>
            <?php elseif ($examen): ?>
                <div class="vacio glass">
                    <i class="fas fa-users"></i>
                    <h3>No hay estudiantes</h3>
                    <p>No se encontraron estudiantes en la sección <?php echo e(nombre_seccion($pdo)); ?>.</p>
                </div>
            <?php elseif ($curso): ?>
                <div class="vacio glass">
                    <i class="fas fa-file-lines"></i>
                    <h3><?php echo $examenes ? 'Seleccione un examen' : 'Este curso no tiene exámenes'; ?></h3>
                    <p><?php echo $examenes ? 'Elija el examen cuyas notas desea registrar.' : 'Cree un examen desde la página de cursos.'; ?></p>
                    <?php if (!$examenes): ?><a href="cursos.php" class="btn btn-primario btn-sm">Ir a cursos</a><?php endif; ?>
                </div>
            <?php else: ?>
                <div class="vacio glass">
                    <i class="fas fa-filter"></i>
                    <h3>Seleccione un curso</h3>
                    <p>Elija un curso para registrar las notas de sus exámenes.</p>
                </div>
            <?php endif; ?>
<?php include 'includes/footer.php'; ?>

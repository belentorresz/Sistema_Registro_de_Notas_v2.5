<?php
require_once 'includes/funciones.php';
requerir_login();

$cursos = cursos_del_docente($pdo);
$curso = curso_del_docente($pdo, $_GET['curso'] ?? '');

$sesiones = $examenes = $estudiantes = $filas = [];

if ($curso) {
    $codigo = (int) $curso['codigo_curso'];

    $stmt = $pdo->prepare('SELECT * FROM sesion_de_aprendizaje WHERE codigo_curso = ? ORDER BY fecha, codigo_sesion');
    $stmt->execute([$codigo]);
    $sesiones = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM examen WHERE codigo_curso = ? ORDER BY fecha, codigo_examen');
    $stmt->execute([$codigo]);
    $examenes = $stmt->fetchAll();

    $estudiantes = estudiantes_de_seccion($pdo);

    // Todas las notas del curso en dos consultas
    $notas_sesion = [];
    $stmt = $pdo->prepare('SELECT n.* FROM notas n
                           JOIN sesion_de_aprendizaje sa ON n.codigo_sesion = sa.codigo_sesion
                           WHERE sa.codigo_curso = ?');
    $stmt->execute([$codigo]);
    foreach ($stmt->fetchAll() as $n) {
        $notas_sesion[$n['DNIestudiante']][$n['codigo_sesion']] = $n;
    }

    $notas_examen = [];
    $stmt = $pdo->prepare('SELECT ne.* FROM notas_examen ne
                           JOIN examen ex ON ne.codigo_examen = ex.codigo_examen
                           WHERE ex.codigo_curso = ?');
    $stmt->execute([$codigo]);
    foreach ($stmt->fetchAll() as $n) {
        $notas_examen[$n['DNIestudiante']][$n['codigo_examen']] = $n;
    }

    foreach ($estudiantes as $est) {
        $dni = $est['DNIestudiante'];
        $fila = ['estudiante' => $est, 'sesiones' => [], 'examenes' => [], 'observaciones' => []];

        $suma = 0;
        $calificadas = 0;
        foreach ($sesiones as $s) {
            $n = $notas_sesion[$dni][$s['codigo_sesion']] ?? null;
            $nota = $n['nota_final'] ?? '';
            $fila['sesiones'][$s['codigo_sesion']] = in_array($nota, NOTAS_VALIDAS, true) ? $nota : '';
            if (notaToValor($nota) > 0) {
                $suma += notaToValor($nota);
                $calificadas++;
            }
            if (!empty($n['observaciones'])) {
                $fila['observaciones'][] = 'Sesión ' . fecha_corta($s['fecha'], 'd/m') . ': ' . $n['observaciones'];
            }
        }

        $suma_ponderada = 0;
        $peso_total = 0;
        foreach ($examenes as $ex) {
            $n = $notas_examen[$dni][$ex['codigo_examen']] ?? null;
            $nota = $n['nota_final'] ?? '';
            $fila['examenes'][$ex['codigo_examen']] = in_array($nota, NOTAS_VALIDAS, true) ? $nota : '';
            $peso = max((float) $ex['peso'], 0.01);
            if (notaToValor($nota) > 0) {
                $suma_ponderada += notaToValor($nota) * $peso;
                $peso_total += $peso;
            }
            if (!empty($n['observaciones'])) {
                $fila['observaciones'][] = 'Examen ' . mb_strtolower($ex['tipo_examen'], 'UTF-8') . ': ' . $n['observaciones'];
            }
        }

        $prom_s = $calificadas ? $suma / $calificadas : 0;
        $prom_e = $peso_total ? $suma_ponderada / $peso_total : 0;

        if ($prom_s > 0 && $prom_e > 0) {
            $final = $prom_s * PESO_SESIONES + $prom_e * PESO_EXAMENES;
        } else {
            $final = $prom_s ?: $prom_e;
        }

        $fila['promedio_sesiones'] = $prom_s;
        $fila['promedio_examenes'] = $prom_e;
        $fila['promedio_final'] = $final;
        $filas[] = $fila;
    }
}

function formato_promedio($valor)
{
    return $valor > 0 ? number_format($valor, 2) . ' (' . valorToNota($valor) . ')' : '--';
}

// Exportación a Excel
$exportar = $_GET['exportar'] ?? '';
if ($curso && in_array($exportar, ['sesiones', 'completo'], true)) {
    $completo = $exportar === 'completo';
    $columnas = 3 + count($sesiones) + ($completo ? count($examenes) + 3 : 1) + 1;

    excel_inicio('notas_' . ($completo ? 'completas_' : 'sesiones_') . nombre_archivo($curso['nombre']) . '_' . date('Y-m-d'));
    echo '<tr><td colspan="' . $columnas . '" class="titulo">' . e(mb_strtoupper(NOMBRE_INSTITUCION, 'UTF-8')) . '</td></tr>';
    echo '<tr><td colspan="' . $columnas . '" class="subtitulo">' . ($completo ? 'Reporte completo de notas' : 'Reporte de notas de sesiones')
        . ' - ' . e(nombre_curso($curso['nombre'])) . ' - ' . e(nombre_seccion($pdo)) . '</td></tr>';
    echo '<tr><td colspan="' . $columnas . '" class="subtitulo">Fecha de emisión: ' . date('d/m/Y') . '</td></tr>';

    echo '<tr><th rowspan="2">N.º</th><th rowspan="2">DNI</th><th rowspan="2">Estudiante</th>';
    if ($sesiones) {
        echo '<th colspan="' . count($sesiones) . '" class="grupo">Sesiones de aprendizaje</th>';
    }
    if ($completo && $examenes) {
        echo '<th colspan="' . count($examenes) . '" class="grupo">Exámenes</th>';
    }
    echo $completo
        ? '<th rowspan="2">Prom. sesiones</th><th rowspan="2">Prom. exámenes</th><th rowspan="2">Promedio final</th>'
        : '<th rowspan="2">Promedio sesiones</th>';
    echo '<th rowspan="2">Observaciones</th></tr><tr>';
    foreach ($sesiones as $s) {
        echo '<th>' . e(recortar($s['titulo'], 25)) . '<br>' . fecha_corta($s['fecha'], 'd/m') . '</th>';
    }
    if ($completo) {
        foreach ($examenes as $ex) {
            echo '<th>' . e($ex['tipo_examen']) . '<br>' . fecha_corta($ex['fecha'], 'd/m') . '</th>';
        }
    }
    echo '</tr>';

    $distribucion = array_fill_keys(NOTAS_VALIDAS, 0);
    $sin_nota = 0;
    foreach ($filas as $i => $fila) {
        $est = $fila['estudiante'];
        echo '<tr><td>' . ($i + 1) . '</td><td style="mso-number-format:\'@\'">' . e($est['DNIestudiante']) . '</td>'
            . '<td>' . e($est['apellidos'] . ', ' . $est['nombres']) . '</td>';
        foreach ($sesiones as $s) {
            $nota = $fila['sesiones'][$s['codigo_sesion']];
            echo '<td class="' . getNotaClass($nota) . '">' . e($nota) . '</td>';
        }
        if ($completo) {
            foreach ($examenes as $ex) {
                $nota = $fila['examenes'][$ex['codigo_examen']];
                echo '<td class="' . getNotaClass($nota) . '">' . e($nota) . '</td>';
            }
            echo '<td>' . formato_promedio($fila['promedio_sesiones']) . '</td>';
            echo '<td>' . formato_promedio($fila['promedio_examenes']) . '</td>';
            $base = $fila['promedio_final'];
        } else {
            $base = $fila['promedio_sesiones'];
        }
        echo '<td class="' . getNotaClass(valorToNota($base)) . '">' . formato_promedio($base) . '</td>';
        echo '<td>' . e(implode('; ', $fila['observaciones'])) . '</td></tr>';

        $letra = valorToNota($base);
        if ($letra) {
            $distribucion[$letra]++;
        } else {
            $sin_nota++;
        }
    }

    $resumen = [];
    foreach ($distribucion as $nota => $cantidad) {
        $resumen[] = $nota . ': ' . $cantidad;
    }
    $resumen[] = 'Sin notas: ' . $sin_nota;
    $resumen[] = 'Total: ' . count($filas);
    echo '<tr><td colspan="3" class="resumen">Distribución de promedios</td><td colspan="' . ($columnas - 3) . '" class="resumen">' . e(implode(' | ', $resumen)) . '</td></tr>';
    excel_fin();
}

// Resumen para la vista
$distribucion = array_fill_keys(NOTAS_VALIDAS, 0);
$suma_final = 0;
$con_promedio = 0;
foreach ($filas as $fila) {
    $letra = valorToNota($fila['promedio_final']);
    if ($letra) {
        $distribucion[$letra]++;
        $suma_final += $fila['promedio_final'];
        $con_promedio++;
    }
}
$promedio_general = $con_promedio ? $suma_final / $con_promedio : 0;

$completa = ($_GET['vista'] ?? '') === 'completo';
$titulo_pagina = $completa ? 'Reporte completo' : 'Reporte de sesiones';
include 'includes/header.php';
?>
            <div class="cabecera-pagina">
                <div>
                    <h1>Reportes de notas</h1>
                    <p>Consulte, imprima y descargue las calificaciones por curso</p>
                </div>
            </div>

            <form method="GET" class="filtros glass no-imprimir">
                <div class="campo">
                    <label for="curso">Curso</label>
                    <select id="curso" name="curso" data-enviar-al-cambiar>
                        <option value="">Seleccione un curso</option>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?php echo (int) $c['codigo_curso']; ?>"<?php echo $curso && (int) $curso['codigo_curso'] === (int) $c['codigo_curso'] ? ' selected' : ''; ?>><?php echo e(nombre_curso($c['nombre'])); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($completa): ?><input type="hidden" name="vista" value="completo"><?php endif; ?>
                <noscript><button type="submit" class="btn btn-primario">Ver</button></noscript>
            </form>

            <?php if ($curso && $filas): ?>
                <section class="panel glass">
                    <div class="panel-cabecera">
                        <div>
                            <h2><?php echo e(nombre_curso($curso['nombre'])); ?></h2>
                            <div class="chips">
                                <span class="chip"><i class="fas fa-users"></i> <?php echo count($filas); ?> estudiantes</span>
                                <span class="chip"><i class="fas fa-calendar-days"></i> <?php echo count($sesiones); ?> sesiones</span>
                                <span class="chip"><i class="fas fa-file-lines"></i> <?php echo count($examenes); ?> exámenes</span>
                            </div>
                        </div>
                        <div class="acciones no-imprimir">
                            <a href="?curso=<?php echo (int) $curso['codigo_curso']; ?>&amp;exportar=sesiones" class="btn btn-exito btn-sm"><i class="fas fa-file-excel"></i> Excel sesiones</a>
                            <a href="?curso=<?php echo (int) $curso['codigo_curso']; ?>&amp;exportar=completo" class="btn btn-exito btn-sm"><i class="fas fa-file-excel"></i> Excel completo</a>
                            <button type="button" class="btn btn-secundario btn-sm" data-imprimir><i class="fas fa-print"></i> Imprimir / PDF</button>
                        </div>
                    </div>

                    <div class="barra-vistas no-imprimir">
                        <div class="segmentado" role="tablist" aria-label="Vista del reporte">
                            <button type="button" class="<?php echo $completa ? '' : 'activo'; ?>" role="tab" aria-selected="<?php echo $completa ? 'false' : 'true'; ?>" data-vista="vistaSesiones">Solo sesiones</button>
                            <button type="button" class="<?php echo $completa ? 'activo' : ''; ?>" role="tab" aria-selected="<?php echo $completa ? 'true' : 'false'; ?>" data-vista="vistaCompleta">Completo (sesiones y exámenes)</button>
                        </div>
                        <div class="campo-icono buscador">
                            <i class="fas fa-magnifying-glass"></i>
                            <input type="search" placeholder="Buscar estudiante" aria-label="Buscar estudiante" data-filtrar-tabla="tablaSesiones tablaCompleta">
                        </div>
                    </div>

                    <div class="vista" id="vistaSesiones"<?php echo $completa ? ' hidden' : ''; ?>>
                        <div class="tabla-contenedor">
                            <table class="tabla tabla-reporte" id="tablaSesiones">
                                <thead>
                                    <tr>
                                        <th class="col-num">N.º</th>
                                        <th>Estudiante</th>
                                        <?php foreach ($sesiones as $s): ?>
                                            <th class="text-center" title="<?php echo e($s['titulo']); ?>"><?php echo e(recortar($s['titulo'], 14)); ?><small class="d-block"><?php echo fecha_corta($s['fecha'], 'd/m'); ?></small></th>
                                        <?php endforeach; ?>
                                        <th class="text-center">Promedio</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($filas as $i => $fila): $est = $fila['estudiante']; $estado = estado_promedio($fila['promedio_sesiones']); ?>
                                    <tr>
                                        <td class="col-num"><?php echo $i + 1; ?></td>
                                        <td><strong><?php echo e($est['apellidos']); ?></strong><small class="texto-suave d-block"><?php echo e($est['nombres']); ?></small></td>
                                        <?php foreach ($sesiones as $s): $nota = $fila['sesiones'][$s['codigo_sesion']]; ?>
                                            <td class="text-center"><span class="nota <?php echo getNotaClass($nota); ?>"><?php echo $nota ?: '--'; ?></span></td>
                                        <?php endforeach; ?>
                                        <td class="text-center"><span class="nota <?php echo getNotaClass(valorToNota($fila['promedio_sesiones'])); ?>"><?php echo formato_promedio($fila['promedio_sesiones']); ?></span></td>
                                        <td><span class="estado <?php echo $estado[1]; ?>"><?php echo $estado[0]; ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="vista" id="vistaCompleta"<?php echo $completa ? '' : ' hidden'; ?>>
                        <div class="tabla-contenedor">
                            <table class="tabla tabla-reporte" id="tablaCompleta">
                                <thead>
                                    <tr>
                                        <th rowspan="2" class="col-num">N.º</th>
                                        <th rowspan="2">Estudiante</th>
                                        <?php if ($sesiones): ?><th colspan="<?php echo count($sesiones); ?>" class="text-center th-grupo">Sesiones</th><?php endif; ?>
                                        <?php if ($examenes): ?><th colspan="<?php echo count($examenes); ?>" class="text-center th-grupo">Exámenes</th><?php endif; ?>
                                        <th rowspan="2" class="text-center">Prom. sesiones</th>
                                        <th rowspan="2" class="text-center">Prom. exámenes</th>
                                        <th rowspan="2" class="text-center">Promedio final</th>
                                        <th rowspan="2">Estado</th>
                                    </tr>
                                    <tr>
                                        <?php foreach ($sesiones as $s): ?>
                                            <th class="text-center" title="<?php echo e($s['titulo']); ?>"><?php echo fecha_corta($s['fecha'], 'd/m'); ?></th>
                                        <?php endforeach; ?>
                                        <?php foreach ($examenes as $ex): ?>
                                            <th class="text-center" title="<?php echo e($ex['descripcion']); ?>"><?php echo e(recortar($ex['tipo_examen'], 10)); ?><small class="d-block"><?php echo fecha_corta($ex['fecha'], 'd/m'); ?></small></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($filas as $i => $fila): $est = $fila['estudiante']; $estado = estado_promedio($fila['promedio_final']); ?>
                                    <tr>
                                        <td class="col-num"><?php echo $i + 1; ?></td>
                                        <td><strong><?php echo e($est['apellidos']); ?></strong><small class="texto-suave d-block"><?php echo e($est['nombres']); ?></small></td>
                                        <?php foreach ($sesiones as $s): $nota = $fila['sesiones'][$s['codigo_sesion']]; ?>
                                            <td class="text-center"><span class="nota <?php echo getNotaClass($nota); ?>"><?php echo $nota ?: '--'; ?></span></td>
                                        <?php endforeach; ?>
                                        <?php foreach ($examenes as $ex): $nota = $fila['examenes'][$ex['codigo_examen']]; ?>
                                            <td class="text-center"><span class="nota <?php echo getNotaClass($nota); ?>"><?php echo $nota ?: '--'; ?></span></td>
                                        <?php endforeach; ?>
                                        <td class="text-center"><?php echo formato_promedio($fila['promedio_sesiones']); ?></td>
                                        <td class="text-center"><?php echo formato_promedio($fila['promedio_examenes']); ?></td>
                                        <td class="text-center"><span class="nota <?php echo getNotaClass(valorToNota($fila['promedio_final'])); ?>"><?php echo formato_promedio($fila['promedio_final']); ?></span></td>
                                        <td><span class="estado <?php echo $estado[1]; ?>"><?php echo $estado[0]; ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="ayuda">
                            <i class="fas fa-circle-info"></i>
                            Promedio final = <?php echo PESO_SESIONES * 100; ?>% sesiones + <?php echo PESO_EXAMENES * 100; ?>% exámenes (los exámenes se ponderan entre sí según su peso).
                            Si solo hay notas de un tipo, se usa ese promedio. Escala: AD = 4, A = 3, B = 2, C = 1.
                        </p>
                    </div>
                </section>

                <section class="grid-estadisticas">
                    <article class="estadistica glass">
                        <span class="estadistica-icono"><i class="fas fa-chart-simple"></i></span>
                        <div><strong><?php echo $con_promedio ? number_format($promedio_general, 2) : '--'; ?></strong><span>Promedio final general</span></div>
                    </article>
                    <?php foreach (DESCRIPCION_NOTAS as $nota => $texto): ?>
                    <article class="estadistica glass">
                        <span class="nota nota-grande <?php echo getNotaClass($nota); ?>"><?php echo $nota; ?></span>
                        <div><strong><?php echo $distribucion[$nota]; ?></strong><span><?php echo $texto; ?></span></div>
                    </article>
                    <?php endforeach; ?>
                </section>
            <?php elseif ($curso): ?>
                <div class="vacio glass">
                    <i class="fas fa-users"></i>
                    <h3>No hay estudiantes</h3>
                    <p>No se encontraron estudiantes en la sección <?php echo e(nombre_seccion($pdo)); ?>.</p>
                </div>
            <?php else: ?>
                <div class="vacio glass">
                    <i class="fas fa-filter"></i>
                    <h3>Seleccione un curso</h3>
                    <p>Elija un curso para ver su reporte de notas.</p>
                </div>
            <?php endif; ?>
<?php include 'includes/footer.php'; ?>

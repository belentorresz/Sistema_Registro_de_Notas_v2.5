<?php
require_once 'includes/funciones.php';
requerir_login();

const TIPOS_EXAMEN = ['BIMESTRAL' => 'Bimestral', 'RECUPERACIÓN' => 'Recuperación', 'SUSTITUTORIO' => 'Sustitutorio'];

function siguiente_codigo(PDO $pdo, $tabla, $columna, $minimo)
{
    $codigo = (int) $pdo->query("SELECT COALESCE(MAX($columna), 0) + 1 FROM $tabla")->fetchColumn();
    return max($codigo, $minimo);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf('cursos.php');

    // Nueva sesión de aprendizaje
    if (isset($_POST['agregar_sesion'])) {
        $curso = curso_del_docente($pdo, $_POST['codigo_curso'] ?? '');
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $fecha = (string) ($_POST['fecha'] ?? '');
        $duracion = filter_var($_POST['duracion'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 30, 'max_range' => 180]]);
        $evidencia = trim((string) ($_POST['evidencia'] ?? ''));
        $competencia = trim((string) ($_POST['competencia'] ?? ''));

        $errores = [];
        if (!$curso)                                   $errores[] = 'El curso seleccionado no es válido.';
        if ($titulo === '' || mb_strlen($titulo) > 150) $errores[] = 'El título es obligatorio (máximo 150 caracteres).';
        if (!fecha_valida($fecha))                     $errores[] = 'La fecha no es válida.';
        if ($duracion === false)                       $errores[] = 'La duración debe estar entre 30 y 180 minutos.';
        if ($evidencia === '' || mb_strlen($evidencia) > 150) $errores[] = 'La evidencia es obligatoria (máximo 150 caracteres).';
        if ($competencia === '' || mb_strlen($competencia) > 150) $errores[] = 'La competencia es obligatoria (máximo 150 caracteres).';

        if ($errores) {
            flash('error', implode(' ', $errores));
            redirigir('cursos.php' . (!empty($curso) ? '?curso=' . (int) $curso['codigo_curso'] : ''));
        }

        try {
            $pdo->beginTransaction();

            $codigo_sesion = siguiente_codigo($pdo, 'sesion_de_aprendizaje', 'codigo_sesion', 2001);
            $stmt = $pdo->prepare('INSERT INTO sesion_de_aprendizaje (codigo_sesion, fecha, duracion, titulo, evidencia_aprendizaje, codigo_curso, id_grado_seccion)
                                   VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$codigo_sesion, $fecha, $duracion, $titulo, $evidencia, $curso['codigo_curso'], GRADO_SECCION_ID]);

            $stmt = $pdo->prepare('INSERT INTO competencia (descripcion, codigo_sesion) VALUES (?, ?)');
            $stmt->execute([$competencia, $codigo_sesion]);

            // Lista de cotejo con criterios iniciales
            $codigo_lista = siguiente_codigo($pdo, 'lista_de_cotejo', 'codigo_listacot', 3001);
            $stmt = $pdo->prepare('INSERT INTO lista_de_cotejo (codigo_listacot, proposito, codigo_sesion, id_grado_seccion) VALUES (?, ?, ?, ?)');
            $stmt->execute([$codigo_lista, recortar('Evaluación de la sesión: ' . $titulo, 147), $codigo_sesion, GRADO_SECCION_ID]);

            $criterios = [
                'Demuestra comprensión del tema',
                'Participa activamente en clase',
                'Realiza las actividades propuestas',
                'Muestra organización en su trabajo',
            ];
            $stmt = $pdo->prepare('INSERT INTO criterio (descripcion, codigo_listacot, activo, orden) VALUES (?, ?, 1, ?)');
            foreach ($criterios as $i => $criterio) {
                $stmt->execute([$criterio, $codigo_lista, $i + 1]);
            }

            $stmt = $pdo->prepare('INSERT INTO evaluacion (DNIestudiante, codigo_listacot)
                                   SELECT DNIestudiante, ? FROM estudiante WHERE id_grado_seccion = ?');
            $stmt->execute([$codigo_lista, GRADO_SECCION_ID]);

            $pdo->commit();
            flash('exito', 'Sesión "' . $titulo . '" agregada a ' . $curso['nombre'] . '.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('Error al agregar sesión: ' . $e->getMessage());
            flash('error', 'No se pudo guardar la sesión. Intente nuevamente.');
        }
        redirigir('cursos.php' . (!empty($curso) ? '?curso=' . (int) $curso['codigo_curso'] : ''));
    }

    // Nuevo examen
    if (isset($_POST['agregar_examen'])) {
        $curso = curso_del_docente($pdo, $_POST['codigo_curso'] ?? '');
        $tipo = (string) ($_POST['tipo_examen'] ?? '');
        $fecha = (string) ($_POST['fecha_examen'] ?? '');
        $descripcion = trim((string) ($_POST['descripcion_examen'] ?? ''));
        $peso = filter_var($_POST['peso_examen'] ?? '', FILTER_VALIDATE_FLOAT);

        $errores = [];
        if (!$curso)                                      $errores[] = 'El curso seleccionado no es válido.';
        if (!isset(TIPOS_EXAMEN[$tipo]))                  $errores[] = 'Seleccione un tipo de examen.';
        if (!fecha_valida($fecha))                        $errores[] = 'La fecha no es válida.';
        if ($descripcion === '' || mb_strlen($descripcion) > 200) $errores[] = 'La descripción es obligatoria (máximo 200 caracteres).';
        if ($peso === false || $peso < 10 || $peso > 50)  $errores[] = 'El peso debe estar entre 10 y 50.';

        if ($errores) {
            flash('error', implode(' ', $errores));
            redirigir('cursos.php' . (!empty($curso) ? '?curso=' . (int) $curso['codigo_curso'] : ''));
        }

        try {
            $pdo->beginTransaction();
            $codigo_examen = siguiente_codigo($pdo, 'examen', 'codigo_examen', 4001);
            $stmt = $pdo->prepare('INSERT INTO examen (codigo_examen, codigo_curso, tipo_examen, fecha, descripcion, peso) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$codigo_examen, $curso['codigo_curso'], $tipo, $fecha, $descripcion, round($peso, 2)]);
            $pdo->commit();
            flash('exito', 'Examen agregado a ' . $curso['nombre'] . '.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('Error al agregar examen: ' . $e->getMessage());
            flash('error', 'No se pudo guardar el examen. Intente nuevamente.');
        }
        redirigir('cursos.php' . (!empty($curso) ? '?curso=' . (int) $curso['codigo_curso'] . '&ver=examenes' : ''));
    }

    // Editar sesión
    if (isset($_POST['editar_sesion'])) {
        $sesion = sesion_del_docente($pdo, $_POST['codigo_sesion'] ?? '');
        if (!$sesion) {
            flash('error', 'La sesión indicada no existe o no le pertenece.');
            redirigir('cursos.php');
        }
        $volver = 'cursos.php?curso=' . (int) $sesion['codigo_curso'];

        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $fecha = (string) ($_POST['fecha'] ?? '');
        $duracion = filter_var($_POST['duracion'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 30, 'max_range' => 180]]);
        $evidencia = trim((string) ($_POST['evidencia'] ?? ''));
        $competencia = trim((string) ($_POST['competencia'] ?? ''));

        $errores = [];
        if ($titulo === '' || mb_strlen($titulo) > 150) $errores[] = 'El título es obligatorio (máximo 150 caracteres).';
        if (!fecha_valida($fecha))                     $errores[] = 'La fecha no es válida.';
        if ($duracion === false)                       $errores[] = 'La duración debe estar entre 30 y 180 minutos.';
        if ($evidencia === '' || mb_strlen($evidencia) > 150) $errores[] = 'La evidencia es obligatoria (máximo 150 caracteres).';
        if ($competencia === '' || mb_strlen($competencia) > 150) $errores[] = 'La competencia es obligatoria (máximo 150 caracteres).';
        if ($errores) {
            flash('error', implode(' ', $errores));
            redirigir($volver);
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE sesion_de_aprendizaje SET titulo = ?, fecha = ?, duracion = ?, evidencia_aprendizaje = ? WHERE codigo_sesion = ?');
            $stmt->execute([$titulo, $fecha, $duracion, $evidencia, $sesion['codigo_sesion']]);

            $stmt = $pdo->prepare('SELECT id_competencia FROM competencia WHERE codigo_sesion = ? ORDER BY id_competencia LIMIT 1');
            $stmt->execute([$sesion['codigo_sesion']]);
            $id_competencia = $stmt->fetchColumn();
            if ($id_competencia) {
                $pdo->prepare('UPDATE competencia SET descripcion = ? WHERE id_competencia = ?')->execute([$competencia, $id_competencia]);
            } else {
                $pdo->prepare('INSERT INTO competencia (descripcion, codigo_sesion) VALUES (?, ?)')->execute([$competencia, $sesion['codigo_sesion']]);
            }

            $pdo->prepare('UPDATE lista_de_cotejo SET proposito = ? WHERE codigo_sesion = ?')
                ->execute([recortar('Evaluación de la sesión: ' . $titulo, 147), $sesion['codigo_sesion']]);

            $pdo->commit();
            flash('exito', 'Sesión actualizada correctamente.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('Error al editar sesión: ' . $e->getMessage());
            flash('error', 'No se pudo actualizar la sesión. Intente nuevamente.');
        }
        redirigir($volver);
    }

    // Eliminar sesión junto con sus notas, competencia y lista de cotejo
    if (isset($_POST['eliminar_sesion'])) {
        $sesion = sesion_del_docente($pdo, $_POST['codigo_sesion'] ?? '');
        if (!$sesion) {
            flash('error', 'La sesión indicada no existe o no le pertenece.');
            redirigir('cursos.php');
        }
        $codigo = (int) $sesion['codigo_sesion'];
        $listas = 'SELECT codigo_listacot FROM lista_de_cotejo WHERE codigo_sesion = ?';

        try {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM evaluacion_detalle WHERE codigo_listacot IN ($listas)")->execute([$codigo]);
            $pdo->prepare("DELETE FROM evaluacion WHERE codigo_listacot IN ($listas)")->execute([$codigo]);
            $pdo->prepare("DELETE FROM criterio WHERE codigo_listacot IN ($listas)")->execute([$codigo]);
            $pdo->prepare('DELETE FROM lista_de_cotejo WHERE codigo_sesion = ?')->execute([$codigo]);
            $pdo->prepare('DELETE FROM competencia WHERE codigo_sesion = ?')->execute([$codigo]);
            $pdo->prepare('DELETE FROM notas WHERE codigo_sesion = ?')->execute([$codigo]);
            $pdo->prepare('DELETE FROM sesion_de_aprendizaje WHERE codigo_sesion = ?')->execute([$codigo]);
            $pdo->commit();
            flash('exito', 'Sesión "' . $sesion['titulo'] . '" eliminada.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('Error al eliminar sesión: ' . $e->getMessage());
            flash('error', 'No se pudo eliminar la sesión. Intente nuevamente.');
        }
        redirigir('cursos.php?curso=' . (int) $sesion['codigo_curso']);
    }

    // Editar examen
    if (isset($_POST['editar_examen'])) {
        $examen = examen_del_docente($pdo, $_POST['codigo_examen'] ?? '');
        if (!$examen) {
            flash('error', 'El examen indicado no existe o no le pertenece.');
            redirigir('cursos.php');
        }
        $volver = 'cursos.php?curso=' . (int) $examen['codigo_curso'] . '&ver=examenes';

        $tipo = (string) ($_POST['tipo_examen'] ?? '');
        $fecha = (string) ($_POST['fecha_examen'] ?? '');
        $descripcion = trim((string) ($_POST['descripcion_examen'] ?? ''));
        $peso = filter_var($_POST['peso_examen'] ?? '', FILTER_VALIDATE_FLOAT);

        $errores = [];
        if (!isset(TIPOS_EXAMEN[$tipo]))                  $errores[] = 'Seleccione un tipo de examen.';
        if (!fecha_valida($fecha))                        $errores[] = 'La fecha no es válida.';
        if ($descripcion === '' || mb_strlen($descripcion) > 200) $errores[] = 'La descripción es obligatoria (máximo 200 caracteres).';
        if ($peso === false || $peso < 10 || $peso > 50)  $errores[] = 'El peso debe estar entre 10 y 50.';
        if ($errores) {
            flash('error', implode(' ', $errores));
            redirigir($volver);
        }

        try {
            $stmt = $pdo->prepare('UPDATE examen SET tipo_examen = ?, fecha = ?, descripcion = ?, peso = ? WHERE codigo_examen = ?');
            $stmt->execute([$tipo, $fecha, $descripcion, round($peso, 2), $examen['codigo_examen']]);
            flash('exito', 'Examen actualizado correctamente.');
        } catch (PDOException $e) {
            error_log('Error al editar examen: ' . $e->getMessage());
            flash('error', 'No se pudo actualizar el examen. Intente nuevamente.');
        }
        redirigir($volver);
    }

    // Eliminar examen junto con sus notas
    if (isset($_POST['eliminar_examen'])) {
        $examen = examen_del_docente($pdo, $_POST['codigo_examen'] ?? '');
        if (!$examen) {
            flash('error', 'El examen indicado no existe o no le pertenece.');
            redirigir('cursos.php');
        }
        try {
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM notas_examen WHERE codigo_examen = ?')->execute([$examen['codigo_examen']]);
            $pdo->prepare('DELETE FROM examen WHERE codigo_examen = ?')->execute([$examen['codigo_examen']]);
            $pdo->commit();
            flash('exito', 'Examen "' . $examen['descripcion'] . '" eliminado.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('Error al eliminar examen: ' . $e->getMessage());
            flash('error', 'No se pudo eliminar el examen. Intente nuevamente.');
        }
        redirigir('cursos.php?curso=' . (int) $examen['codigo_curso'] . '&ver=examenes');
    }

    redirigir('cursos.php');
}

// Datos para la vista
$stmt = $pdo->prepare("SELECT c.*,
                         (SELECT COUNT(*) FROM sesion_de_aprendizaje s WHERE s.codigo_curso = c.codigo_curso) AS total_sesiones,
                         (SELECT COUNT(*) FROM examen x WHERE x.codigo_curso = c.codigo_curso) AS total_examenes,
                         (SELECT AVG(CASE n.nota_final WHEN 'AD' THEN 4 WHEN 'A' THEN 3 WHEN 'B' THEN 2 WHEN 'C' THEN 1 END)
                            FROM notas n JOIN sesion_de_aprendizaje s ON n.codigo_sesion = s.codigo_sesion
                            WHERE s.codigo_curso = c.codigo_curso) AS promedio
                       FROM curso c
                       WHERE c.DNIdocente = ?
                       ORDER BY c.nombre");
$stmt->execute([docente_id()]);
$cursos = $stmt->fetchAll();

// Curso seleccionado (por defecto, el primero)
$curso_sel = null;
foreach ($cursos as $c) {
    if ((string) $c['codigo_curso'] === (string) ($_GET['curso'] ?? '')) {
        $curso_sel = $c;
    }
}
if (!$curso_sel && $cursos) {
    $curso_sel = $cursos[0];
}

$total_estudiantes = count(estudiantes_de_seccion($pdo));
$sesiones = $examenes = [];

if ($curso_sel) {
    $stmt = $pdo->prepare("SELECT sa.*,
                             (SELECT comp.descripcion FROM competencia comp WHERE comp.codigo_sesion = sa.codigo_sesion ORDER BY comp.id_competencia LIMIT 1) AS competencia,
                             (SELECT lc.codigo_listacot FROM lista_de_cotejo lc WHERE lc.codigo_sesion = sa.codigo_sesion LIMIT 1) AS codigo_listacot,
                             (SELECT COUNT(*) FROM notas n WHERE n.codigo_sesion = sa.codigo_sesion AND n.nota_final IN ('AD','A','B','C')) AS calificados
                           FROM sesion_de_aprendizaje sa
                           WHERE sa.codigo_curso = ?
                           ORDER BY sa.fecha DESC, sa.codigo_sesion DESC");
    $stmt->execute([$curso_sel['codigo_curso']]);
    $sesiones = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT ex.*,
                             (SELECT COUNT(*) FROM notas_examen ne WHERE ne.codigo_examen = ex.codigo_examen AND ne.nota_final IN ('AD','A','B','C')) AS calificados
                           FROM examen ex
                           WHERE ex.codigo_curso = ?
                           ORDER BY ex.fecha DESC, ex.codigo_examen DESC");
    $stmt->execute([$curso_sel['codigo_curso']]);
    $examenes = $stmt->fetchAll();
}

$meses_cortos = ['ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SET', 'OCT', 'NOV', 'DIC'];
$hoy = date('Y-m-d');
$seccion = nombre_seccion($pdo);
$abrir = $_GET['nuevo'] ?? '';
$pestana = ($_GET['ver'] ?? '') === 'examenes' ? 'examenes' : 'sesiones';

function avance_html($calificados, $total)
{
    $porcentaje = $total ? round($calificados / $total * 100) : 0;
    $clase = $porcentaje >= 100 ? 'estado-ok' : ($porcentaje > 0 ? 'estado-alerta' : 'estado-neutro');
    return '<div class="avance">'
         . '<div class="avance-texto"><span>' . $calificados . ' de ' . $total . ' con nota</span><span class="estado ' . $clase . '">' . $porcentaje . '%</span></div>'
         . '<div class="barra barra-sm"><span class="barra-relleno" style="width: ' . $porcentaje . '%"></span></div>'
         . '</div>';
}

$titulo_pagina = $abrir === 'sesion' ? 'Nueva sesión' : ($abrir === 'examen' ? 'Nuevo examen' : 'Mis cursos');
include 'includes/header.php';
?>
            <div class="cabecera-pagina">
                <div>
                    <h1>Mis cursos</h1>
                    <p>Elija un curso para ver y gestionar sus sesiones de aprendizaje y exámenes</p>
                </div>
                <?php if ($cursos): ?>
                <div class="acciones">
                    <button type="button" class="btn btn-secundario" data-abrir-modal="modalExamen" data-curso="<?php echo (int) $curso_sel['codigo_curso']; ?>"><i class="fas fa-file-circle-plus"></i> Nuevo examen</button>
                    <button type="button" class="btn btn-primario" data-abrir-modal="modalSesion" data-curso="<?php echo (int) $curso_sel['codigo_curso']; ?>"><i class="fas fa-calendar-plus"></i> Nueva sesión</button>
                </div>
                <?php endif; ?>
            </div>

            <?php if (!$cursos): ?>
                <div class="vacio glass">
                    <i class="fas fa-book"></i>
                    <h3>No tiene cursos asignados</h3>
                    <p>Cuando se le asignen cursos aparecerán aquí.</p>
                </div>
            <?php else: ?>

            <div class="cursos-layout">
                <aside class="cursos-lista glass" aria-label="Cursos">
                    <h2 class="cursos-lista-titulo">Cursos <span class="chip"><?php echo count($cursos); ?></span></h2>
                    <nav>
                        <?php foreach ($cursos as $i => $c):
                            $activo = (int) $c['codigo_curso'] === (int) $curso_sel['codigo_curso'];
                            $prom = (float) $c['promedio']; ?>
                        <a href="cursos.php?curso=<?php echo (int) $c['codigo_curso']; ?>" class="curso-opcion<?php echo $activo ? ' activo' : ''; ?>"<?php echo $activo ? ' aria-current="true"' : ''; ?>>
                            <span class="curso-opcion-icono tono-<?php echo $i % 6 + 1; ?>"><i class="fas fa-book-open"></i></span>
                            <span class="curso-opcion-texto">
                                <strong><?php echo e(nombre_curso($c['nombre'])); ?></strong>
                                <small><?php echo (int) $c['total_sesiones']; ?> sesiones - <?php echo (int) $c['total_examenes']; ?> exámenes</small>
                            </span>
                            <span class="nota <?php echo getNotaClass(valorToNota($prom)); ?>"><?php echo $prom > 0 ? valorToNota($prom) : '--'; ?></span>
                        </a>
                        <?php endforeach; ?>
                    </nav>
                </aside>

                <section class="curso-detalle">
                    <?php $prom_sel = (float) $curso_sel['promedio']; ?>
                    <div class="panel glass curso-resumen">
                        <div class="curso-resumen-cabecera">
                            <span class="curso-opcion-icono icono-grande tono-<?php echo array_search($curso_sel, $cursos, true) % 6 + 1; ?>"><i class="fas fa-book-open"></i></span>
                            <div>
                                <h2><?php echo e(nombre_curso($curso_sel['nombre'])); ?></h2>
                                <p class="texto-suave">Código <?php echo (int) $curso_sel['codigo_curso']; ?> - <?php echo e($seccion); ?> - <?php echo e($_SESSION['docente_nombres'] . ' ' . $_SESSION['docente_apellidos']); ?></p>
                            </div>
                        </div>
                        <div class="mini-kpis">
                            <div><small>Sesiones</small><strong><?php echo count($sesiones); ?></strong></div>
                            <div><small>Exámenes</small><strong><?php echo count($examenes); ?></strong></div>
                            <div><small>Estudiantes</small><strong><?php echo $total_estudiantes; ?></strong></div>
                            <div><small>Promedio</small><strong><?php echo $prom_sel > 0 ? number_format($prom_sel, 2) . ' ' . valorToNota($prom_sel) : '--'; ?></strong></div>
                        </div>
                        <div class="acciones-grandes">
                            <a href="registrar_notas.php?curso=<?php echo (int) $curso_sel['codigo_curso']; ?>" class="accion-grande">
                                <span class="lista-icono"><i class="fas fa-chalkboard-user"></i></span>
                                <span><strong>Notas de sesiones</strong><small>Registrar calificaciones</small></span>
                            </a>
                            <a href="registrar_examen.php?curso=<?php echo (int) $curso_sel['codigo_curso']; ?>" class="accion-grande">
                                <span class="lista-icono icono-violeta"><i class="fas fa-file-signature"></i></span>
                                <span><strong>Notas de exámenes</strong><small>Registrar y exportar</small></span>
                            </a>
                            <a href="reportes.php?curso=<?php echo (int) $curso_sel['codigo_curso']; ?>" class="accion-grande">
                                <span class="lista-icono icono-verde"><i class="fas fa-chart-column"></i></span>
                                <span><strong>Reporte del curso</strong><small>Promedios y Excel</small></span>
                            </a>
                        </div>
                    </div>

                    <div class="panel glass">
                        <div class="panel-cabecera">
                            <div class="segmentado" role="tablist" aria-label="Contenido del curso">
                                <button type="button" role="tab" class="<?php echo $pestana === 'sesiones' ? 'activo' : ''; ?>" aria-selected="<?php echo $pestana === 'sesiones' ? 'true' : 'false'; ?>" data-vista="panelSesiones">
                                    <i class="fas fa-calendar-days"></i> Sesiones de aprendizaje <span class="contador"><?php echo count($sesiones); ?></span>
                                </button>
                                <button type="button" role="tab" class="<?php echo $pestana === 'examenes' ? 'activo' : ''; ?>" aria-selected="<?php echo $pestana === 'examenes' ? 'true' : 'false'; ?>" data-vista="panelExamenes">
                                    <i class="fas fa-file-lines"></i> Exámenes <span class="contador"><?php echo count($examenes); ?></span>
                                </button>
                            </div>
                        </div>

                        <div class="vista" id="panelSesiones"<?php echo $pestana === 'sesiones' ? '' : ' hidden'; ?>>
                            <?php if ($sesiones): ?>
                            <ul class="tarjetas-lista">
                                <?php foreach ($sesiones as $s): $t = strtotime($s['fecha']); $futura = $s['fecha'] > $hoy; ?>
                                <li class="item-actividad">
                                    <span class="evento-fecha<?php echo $futura ? ' evento-futuro' : ''; ?>">
                                        <strong><?php echo date('d', $t); ?></strong>
                                        <small><?php echo $meses_cortos[(int) date('n', $t) - 1]; ?></small>
                                    </span>
                                    <div class="item-actividad-cuerpo">
                                        <div class="item-actividad-titulo">
                                            <h3><?php echo e($s['titulo']); ?></h3>
                                            <?php if ($futura): ?><span class="estado estado-info"><i class="fas fa-clock"></i> Programada</span><?php endif; ?>
                                        </div>
                                        <div class="chips">
                                            <span class="chip chip-suave"><i class="fas fa-calendar"></i> <?php echo fecha_corta($s['fecha']); ?></span>
                                            <span class="chip chip-suave"><i class="fas fa-hourglass-half"></i> <?php echo (int) $s['duracion']; ?> min</span>
                                            <span class="chip chip-suave"><i class="fas fa-paperclip"></i> <?php echo e($s['evidencia_aprendizaje']); ?></span>
                                        </div>
                                        <?php if ($s['competencia']): ?>
                                            <p class="item-actividad-texto"><strong>Competencia:</strong> <?php echo e($s['competencia']); ?></p>
                                        <?php endif; ?>
                                        <?php echo avance_html((int) $s['calificados'], $total_estudiantes); ?>
                                    </div>
                                    <div class="item-actividad-acciones">
                                        <a href="registrar_notas.php?curso=<?php echo (int) $curso_sel['codigo_curso']; ?>&amp;sesion=<?php echo (int) $s['codigo_sesion']; ?>" class="btn btn-primario btn-sm"><i class="fas fa-pen-to-square"></i> Registrar notas</a>
                                        <a href="lista_cotejo.php?sesion=<?php echo (int) $s['codigo_sesion']; ?>" class="btn btn-secundario btn-sm"><i class="fas fa-list-check"></i> Lista de cotejo</a>
                                        <?php if ($s['codigo_listacot']): ?>
                                        <a href="gestion_criterios.php?sesion=<?php echo (int) $s['codigo_sesion']; ?>" class="btn btn-secundario btn-sm"><i class="fas fa-sliders"></i> Criterios</a>
                                        <?php endif; ?>
                                        <div class="acciones-secundarias">
                                            <button type="button" class="btn btn-secundario btn-sm" title="Editar sesión"
                                                    data-abrir-modal="modalEditarSesion"
                                                    data-codigo="<?php echo (int) $s['codigo_sesion']; ?>"
                                                    data-titulo="<?php echo e($s['titulo']); ?>"
                                                    data-fecha="<?php echo e($s['fecha']); ?>"
                                                    data-duracion="<?php echo (int) $s['duracion']; ?>"
                                                    data-evidencia="<?php echo e($s['evidencia_aprendizaje']); ?>"
                                                    data-competencia="<?php echo e($s['competencia']); ?>">
                                                <i class="fas fa-pen"></i> Editar
                                            </button>
                                            <form method="POST" class="form-en-linea"
                                                  data-confirmar="<?php echo e('Se eliminará la sesión "' . $s['titulo'] . '" junto con su lista de cotejo' . ((int) $s['calificados'] ? ' y ' . (int) $s['calificados'] . ' notas registradas' : '') . '. Esta acción no se puede deshacer.'); ?>"
                                                  data-confirmar-titulo="Eliminar sesión" data-confirmar-boton="Eliminar sesión">
                                                <?php echo csrf_campo(); ?>
                                                <input type="hidden" name="eliminar_sesion" value="1">
                                                <input type="hidden" name="codigo_sesion" value="<?php echo (int) $s['codigo_sesion']; ?>">
                                                <button type="submit" class="btn btn-peligro btn-sm" title="Eliminar sesión"><i class="fas fa-trash"></i> Eliminar</button>
                                            </form>
                                        </div>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                            <?php else: ?>
                                <div class="vacio vacio-sm">
                                    <i class="fas fa-calendar-plus"></i>
                                    <p>Este curso aún no tiene sesiones.</p>
                                    <button type="button" class="btn btn-primario btn-sm" data-abrir-modal="modalSesion" data-curso="<?php echo (int) $curso_sel['codigo_curso']; ?>">Crear la primera sesión</button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="vista" id="panelExamenes"<?php echo $pestana === 'examenes' ? '' : ' hidden'; ?>>
                            <?php if ($examenes): ?>
                            <ul class="tarjetas-lista">
                                <?php foreach ($examenes as $ex): $t = strtotime($ex['fecha']); $futuro = $ex['fecha'] > $hoy; ?>
                                <li class="item-actividad">
                                    <span class="evento-fecha evento-examen<?php echo $futuro ? ' evento-futuro' : ''; ?>">
                                        <strong><?php echo date('d', $t); ?></strong>
                                        <small><?php echo $meses_cortos[(int) date('n', $t) - 1]; ?></small>
                                    </span>
                                    <div class="item-actividad-cuerpo">
                                        <div class="item-actividad-titulo">
                                            <h3><?php echo e(TIPOS_EXAMEN[$ex['tipo_examen']] ?? $ex['tipo_examen']); ?> - <?php echo e($ex['descripcion']); ?></h3>
                                            <?php if ($futuro): ?><span class="estado estado-info"><i class="fas fa-clock"></i> Programado</span><?php endif; ?>
                                        </div>
                                        <div class="chips">
                                            <span class="chip chip-suave"><i class="fas fa-calendar"></i> <?php echo fecha_corta($ex['fecha']); ?></span>
                                            <span class="chip chip-suave"><i class="fas fa-scale-balanced"></i> Peso <?php echo number_format((float) $ex['peso'], 2); ?>%</span>
                                        </div>
                                        <?php echo avance_html((int) $ex['calificados'], $total_estudiantes); ?>
                                    </div>
                                    <div class="item-actividad-acciones">
                                        <a href="registrar_examen.php?curso=<?php echo (int) $curso_sel['codigo_curso']; ?>&amp;examen=<?php echo (int) $ex['codigo_examen']; ?>" class="btn btn-primario btn-sm"><i class="fas fa-pen-to-square"></i> Registrar notas</a>
                                        <a href="registrar_examen.php?curso=<?php echo (int) $curso_sel['codigo_curso']; ?>&amp;examen=<?php echo (int) $ex['codigo_examen']; ?>&amp;exportar=excel" class="btn btn-secundario btn-sm"><i class="fas fa-file-excel"></i> Excel</a>
                                        <div class="acciones-secundarias">
                                            <button type="button" class="btn btn-secundario btn-sm" title="Editar examen"
                                                    data-abrir-modal="modalEditarExamen"
                                                    data-codigo="<?php echo (int) $ex['codigo_examen']; ?>"
                                                    data-tipo="<?php echo e($ex['tipo_examen']); ?>"
                                                    data-fecha="<?php echo e($ex['fecha']); ?>"
                                                    data-descripcion="<?php echo e($ex['descripcion']); ?>"
                                                    data-peso="<?php echo e($ex['peso']); ?>">
                                                <i class="fas fa-pen"></i> Editar
                                            </button>
                                            <form method="POST" class="form-en-linea"
                                                  data-confirmar="<?php echo e('Se eliminará el examen "' . $ex['descripcion'] . '"' . ((int) $ex['calificados'] ? ' y sus ' . (int) $ex['calificados'] . ' notas registradas' : '') . '. Esta acción no se puede deshacer.'); ?>"
                                                  data-confirmar-titulo="Eliminar examen" data-confirmar-boton="Eliminar examen">
                                                <?php echo csrf_campo(); ?>
                                                <input type="hidden" name="eliminar_examen" value="1">
                                                <input type="hidden" name="codigo_examen" value="<?php echo (int) $ex['codigo_examen']; ?>">
                                                <button type="submit" class="btn btn-peligro btn-sm" title="Eliminar examen"><i class="fas fa-trash"></i> Eliminar</button>
                                            </form>
                                        </div>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                            <?php else: ?>
                                <div class="vacio vacio-sm">
                                    <i class="fas fa-file-circle-plus"></i>
                                    <p>Este curso aún no tiene exámenes.</p>
                                    <button type="button" class="btn btn-primario btn-sm" data-abrir-modal="modalExamen" data-curso="<?php echo (int) $curso_sel['codigo_curso']; ?>">Crear el primer examen</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            </div>
            <?php endif; ?>

    <?php if ($cursos): ?>
    <div class="modal" id="modalSesion" role="dialog" aria-modal="true" aria-labelledby="modalSesionTitulo" hidden<?php echo $abrir === 'sesion' ? ' data-abrir-al-cargar' : ''; ?>>
        <div class="modal-caja glass">
            <div class="modal-cabecera">
                <div>
                    <h3 id="modalSesionTitulo">Nueva sesión de aprendizaje</h3>
                    <p class="subtitulo">El código y la lista de cotejo se crean automáticamente</p>
                </div>
                <button type="button" class="btn-icono" data-cerrar-modal aria-label="Cerrar"><i class="fas fa-xmark"></i></button>
            </div>
            <form method="POST" class="formulario">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="agregar_sesion" value="1">
                <div class="campo">
                    <label for="curso_sesion">Curso</label>
                    <select id="curso_sesion" name="codigo_curso" required data-valor="curso">
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?php echo (int) $c['codigo_curso']; ?>"<?php echo (int) $c['codigo_curso'] === (int) $curso_sel['codigo_curso'] ? ' selected' : ''; ?>><?php echo e(nombre_curso($c['nombre'])); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo">
                    <label for="titulo">Título de la sesión</label>
                    <input type="text" id="titulo" name="titulo" required maxlength="150" placeholder="Ej.: Resolución de problemas con fracciones">
                </div>
                <div class="fila-campos">
                    <div class="campo">
                        <label for="fecha">Fecha</label>
                        <input type="date" id="fecha" name="fecha" required data-hoy>
                    </div>
                    <div class="campo">
                        <label for="duracion">Duración (minutos)</label>
                        <input type="number" id="duracion" name="duracion" required min="30" max="180" value="90">
                    </div>
                </div>
                <div class="campo">
                    <label for="evidencia">Evidencia de aprendizaje</label>
                    <input type="text" id="evidencia" name="evidencia" required maxlength="150" placeholder="Ej.: Ficha de ejercicios resueltos">
                </div>
                <div class="campo">
                    <label for="competencia">Competencia</label>
                    <textarea id="competencia" name="competencia" rows="3" required maxlength="150" placeholder="Describa la competencia a desarrollar"></textarea>
                </div>
                <div class="botones">
                    <button type="button" class="btn btn-secundario" data-cerrar-modal>Cancelar</button>
                    <button type="submit" class="btn btn-primario"><i class="fas fa-floppy-disk"></i> Guardar sesión</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="modalExamen" role="dialog" aria-modal="true" aria-labelledby="modalExamenTitulo" hidden<?php echo $abrir === 'examen' ? ' data-abrir-al-cargar' : ''; ?>>
        <div class="modal-caja glass">
            <div class="modal-cabecera">
                <div>
                    <h3 id="modalExamenTitulo">Nuevo examen</h3>
                    <p class="subtitulo">Bimestral, de recuperación o sustitutorio</p>
                </div>
                <button type="button" class="btn-icono" data-cerrar-modal aria-label="Cerrar"><i class="fas fa-xmark"></i></button>
            </div>
            <form method="POST" class="formulario">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="agregar_examen" value="1">
                <div class="campo">
                    <label for="curso_examen">Curso</label>
                    <select id="curso_examen" name="codigo_curso" required data-valor="curso">
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?php echo (int) $c['codigo_curso']; ?>"<?php echo (int) $c['codigo_curso'] === (int) $curso_sel['codigo_curso'] ? ' selected' : ''; ?>><?php echo e(nombre_curso($c['nombre'])); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fila-campos">
                    <div class="campo">
                        <label for="tipo_examen">Tipo de examen</label>
                        <select id="tipo_examen" name="tipo_examen" required>
                            <option value="">Seleccione</option>
                            <?php foreach (TIPOS_EXAMEN as $valor => $texto): ?>
                                <option value="<?php echo e($valor); ?>"><?php echo e($texto); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="fecha_examen">Fecha</label>
                        <input type="date" id="fecha_examen" name="fecha_examen" required data-hoy>
                    </div>
                </div>
                <div class="campo">
                    <label for="descripcion_examen">Descripción</label>
                    <input type="text" id="descripcion_examen" name="descripcion_examen" required maxlength="200" placeholder="Ej.: Examen del primer bimestre">
                </div>
                <div class="campo">
                    <label for="peso_examen">Peso entre los exámenes del curso (%)</label>
                    <input type="number" id="peso_examen" name="peso_examen" required min="10" max="50" step="0.01" value="30">
                    <small class="ayuda">Entre 10 y 50. Se usa para ponderar los exámenes entre sí.</small>
                </div>
                <div class="botones">
                    <button type="button" class="btn btn-secundario" data-cerrar-modal>Cancelar</button>
                    <button type="submit" class="btn btn-primario"><i class="fas fa-floppy-disk"></i> Guardar examen</button>
                </div>
            </form>
        </div>
    </div>
    <div class="modal" id="modalEditarSesion" role="dialog" aria-modal="true" aria-labelledby="modalEditarSesionTitulo" hidden>
        <div class="modal-caja glass">
            <div class="modal-cabecera">
                <div>
                    <h3 id="modalEditarSesionTitulo">Editar sesión de aprendizaje</h3>
                    <p class="subtitulo">Las notas y la lista de cotejo se conservan</p>
                </div>
                <button type="button" class="btn-icono" data-cerrar-modal aria-label="Cerrar"><i class="fas fa-xmark"></i></button>
            </div>
            <form method="POST" class="formulario">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="editar_sesion" value="1">
                <input type="hidden" name="codigo_sesion" data-valor="codigo">
                <div class="campo">
                    <label for="edit_titulo">Título de la sesión</label>
                    <input type="text" id="edit_titulo" name="titulo" required maxlength="150" data-valor="titulo">
                </div>
                <div class="fila-campos">
                    <div class="campo">
                        <label for="edit_fecha">Fecha</label>
                        <input type="date" id="edit_fecha" name="fecha" required data-valor="fecha">
                    </div>
                    <div class="campo">
                        <label for="edit_duracion">Duración (minutos)</label>
                        <input type="number" id="edit_duracion" name="duracion" required min="30" max="180" data-valor="duracion">
                    </div>
                </div>
                <div class="campo">
                    <label for="edit_evidencia">Evidencia de aprendizaje</label>
                    <input type="text" id="edit_evidencia" name="evidencia" required maxlength="150" data-valor="evidencia">
                </div>
                <div class="campo">
                    <label for="edit_competencia">Competencia</label>
                    <textarea id="edit_competencia" name="competencia" rows="3" required maxlength="150" data-valor="competencia"></textarea>
                </div>
                <div class="botones">
                    <button type="button" class="btn btn-secundario" data-cerrar-modal>Cancelar</button>
                    <button type="submit" class="btn btn-primario"><i class="fas fa-floppy-disk"></i> Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="modalEditarExamen" role="dialog" aria-modal="true" aria-labelledby="modalEditarExamenTitulo" hidden>
        <div class="modal-caja glass">
            <div class="modal-cabecera">
                <div>
                    <h3 id="modalEditarExamenTitulo">Editar examen</h3>
                    <p class="subtitulo">Las notas registradas se conservan</p>
                </div>
                <button type="button" class="btn-icono" data-cerrar-modal aria-label="Cerrar"><i class="fas fa-xmark"></i></button>
            </div>
            <form method="POST" class="formulario">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="editar_examen" value="1">
                <input type="hidden" name="codigo_examen" data-valor="codigo">
                <div class="fila-campos">
                    <div class="campo">
                        <label for="edit_tipo_examen">Tipo de examen</label>
                        <select id="edit_tipo_examen" name="tipo_examen" required data-valor="tipo">
                            <?php foreach (TIPOS_EXAMEN as $valor => $texto): ?>
                                <option value="<?php echo e($valor); ?>"><?php echo e($texto); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="edit_fecha_examen">Fecha</label>
                        <input type="date" id="edit_fecha_examen" name="fecha_examen" required data-valor="fecha">
                    </div>
                </div>
                <div class="campo">
                    <label for="edit_descripcion_examen">Descripción</label>
                    <input type="text" id="edit_descripcion_examen" name="descripcion_examen" required maxlength="200" data-valor="descripcion">
                </div>
                <div class="campo">
                    <label for="edit_peso_examen">Peso entre los exámenes del curso (%)</label>
                    <input type="number" id="edit_peso_examen" name="peso_examen" required min="10" max="50" step="0.01" data-valor="peso">
                </div>
                <div class="botones">
                    <button type="button" class="btn btn-secundario" data-cerrar-modal>Cancelar</button>
                    <button type="submit" class="btn btn-primario"><i class="fas fa-floppy-disk"></i> Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
<?php include 'includes/footer.php'; ?>

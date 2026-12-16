<?php
require_once 'includes/funciones.php';
requerir_login();

// Sin sesión indicada: se muestra un selector de curso y sesión
if (($_GET['sesion'] ?? '') === '') {
    $cursos = cursos_del_docente($pdo);
    $curso = curso_del_docente($pdo, $_GET['curso'] ?? '');
    $sesiones = [];
    if ($curso) {
        $stmt = $pdo->prepare("SELECT sa.*,
                                 (SELECT COUNT(*) FROM evaluacion_detalle ed
                                    JOIN lista_de_cotejo lc ON lc.codigo_listacot = ed.codigo_listacot
                                    WHERE lc.codigo_sesion = sa.codigo_sesion AND ed.cumplido = 1) AS cumplidos
                               FROM sesion_de_aprendizaje sa
                               WHERE sa.codigo_curso = ?
                               ORDER BY sa.fecha DESC, sa.codigo_sesion DESC");
        $stmt->execute([$curso['codigo_curso']]);
        $sesiones = $stmt->fetchAll();
    }

    $titulo_pagina = 'Listas de cotejo';
    include 'includes/header.php';
    ?>
            <div class="cabecera-pagina">
                <div>
                    <h1>Listas de cotejo</h1>
                    <p>Elija el curso y la sesión que desea evaluar</p>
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
                <noscript><button type="submit" class="btn btn-primario">Ver</button></noscript>
            </form>

            <?php if ($curso && $sesiones): ?>
            <section class="panel glass">
                <div class="panel-cabecera">
                    <h2>Sesiones de <?php echo e(nombre_curso($curso['nombre'])); ?></h2>
                    <span class="chip"><?php echo count($sesiones); ?> sesiones</span>
                </div>
                <ul class="tarjetas-lista">
                    <?php foreach ($sesiones as $s): ?>
                    <li class="item-actividad">
                        <span class="lista-icono"><i class="fas fa-list-check"></i></span>
                        <div class="item-actividad-cuerpo">
                            <div class="item-actividad-titulo"><h3><?php echo e($s['titulo']); ?></h3></div>
                            <div class="chips">
                                <span class="chip chip-suave"><i class="fas fa-calendar"></i> <?php echo fecha_corta($s['fecha']); ?></span>
                                <span class="chip chip-suave"><i class="fas fa-check"></i> <?php echo (int) $s['cumplidos']; ?> criterios cumplidos registrados</span>
                            </div>
                        </div>
                        <div class="item-actividad-acciones">
                            <a href="lista_cotejo.php?sesion=<?php echo (int) $s['codigo_sesion']; ?>" class="btn btn-primario btn-sm"><i class="fas fa-list-check"></i> Evaluar</a>
                            <a href="gestion_criterios.php?sesion=<?php echo (int) $s['codigo_sesion']; ?>" class="btn btn-secundario btn-sm"><i class="fas fa-sliders"></i> Criterios</a>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <?php elseif ($curso): ?>
            <div class="vacio glass">
                <i class="fas fa-calendar-plus"></i>
                <h3>Este curso no tiene sesiones</h3>
                <p>Cree una sesión para poder usar su lista de cotejo.</p>
                <a href="cursos.php?curso=<?php echo (int) $curso['codigo_curso']; ?>&amp;nuevo=sesion" class="btn btn-primario btn-sm">Nueva sesión</a>
            </div>
            <?php else: ?>
            <div class="vacio glass">
                <i class="fas fa-filter"></i>
                <h3>Seleccione un curso</h3>
                <p>Se mostrarán sus sesiones con su lista de cotejo.</p>
            </div>
            <?php endif; ?>
    <?php
    include 'includes/footer.php';
    exit();
}

$sesion = sesion_del_docente($pdo, $_GET['sesion']);
if (!$sesion) {
    flash('error', 'La sesión solicitada no existe o no le pertenece.');
    redirigir('lista_cotejo.php');
}

$codigo_lista = $sesion['codigo_listacot'] ? (int) $sesion['codigo_listacot'] : null;
$url_pagina = 'lista_cotejo.php?sesion=' . (int) $sesion['codigo_sesion'];

$criterios = [];
if ($codigo_lista) {
    $stmt = $pdo->prepare('SELECT * FROM criterio WHERE codigo_listacot = ? AND activo = 1 ORDER BY orden, id_criterio');
    $stmt->execute([$codigo_lista]);
    $criterios = $stmt->fetchAll();
}
$estudiantes = estudiantes_de_seccion($pdo);

// Guardado: cada casilla mostrada se guarda como cumplida (1) o no cumplida (0)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_evaluaciones'])) {
    verificar_csrf($url_pagina);

    if (!$codigo_lista || !$criterios) {
        flash('error', 'Esta sesión no tiene criterios activos para evaluar.');
        redirigir($url_pagina);
    }

    $marcadas = is_array($_POST['evaluaciones'] ?? null) ? $_POST['evaluaciones'] : [];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO evaluacion_detalle (DNIestudiante, codigo_listacot, id_criterio, cumplido)
                               VALUES (?, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE cumplido = VALUES(cumplido), fecha_evaluacion = CURRENT_TIMESTAMP');
        foreach ($estudiantes as $est) {
            $dni = $est['DNIestudiante'];
            foreach ($criterios as $criterio) {
                $id = (int) $criterio['id_criterio'];
                $cumplido = isset($marcadas[$dni][$id]) ? 1 : 0;
                $stmt->execute([$dni, $codigo_lista, $id, $cumplido]);
            }
        }
        $pdo->commit();
        flash('exito', 'Evaluaciones guardadas correctamente.');
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('Error en lista de cotejo: ' . $e->getMessage());
        flash('error', 'No se pudieron guardar las evaluaciones. Intente nuevamente.');
    }
    redirigir($url_pagina);
}

$evaluaciones = [];
if ($codigo_lista) {
    $stmt = $pdo->prepare('SELECT DNIestudiante, id_criterio, cumplido FROM evaluacion_detalle WHERE codigo_listacot = ?');
    $stmt->execute([$codigo_lista]);
    foreach ($stmt->fetchAll() as $fila) {
        $evaluaciones[$fila['DNIestudiante']][$fila['id_criterio']] = (int) $fila['cumplido'];
    }
}

function clase_resultado($porcentaje)
{
    if ($porcentaje >= 90) return 'estado-ok';
    if ($porcentaje >= 50) return 'estado-alerta';
    return 'estado-peligro';
}

// Resumen
$total_criterios = count($criterios);
$completos = $parciales = $pendientes = $total_cumplidos = 0;
$cumplidos_por_estudiante = [];
foreach ($estudiantes as $est) {
    $n = 0;
    foreach ($criterios as $criterio) {
        $n += $evaluaciones[$est['DNIestudiante']][$criterio['id_criterio']] ?? 0;
    }
    $cumplidos_por_estudiante[$est['DNIestudiante']] = $n;
    $total_cumplidos += $n;
    if ($total_criterios && $n === $total_criterios) $completos++;
    elseif ($n > 0) $parciales++;
    else $pendientes++;
}
$posibles = count($estudiantes) * $total_criterios;
$progreso = $posibles ? round($total_cumplidos / $posibles * 100) : 0;

$titulo_pagina = 'Lista de cotejo';
include 'includes/header.php';
?>
            <div class="cabecera-pagina">
                <div>
                    <h1>Lista de cotejo</h1>
                    <p>Evaluación de criterios por estudiante</p>
                </div>
                <a href="cursos.php?curso=<?php echo (int) $sesion['codigo_curso']; ?>" class="btn btn-secundario btn-sm"><i class="fas fa-arrow-left"></i> Volver al curso</a>
            </div>

            <section class="panel glass info-bloque">
                <div class="info-grid">
                    <div><small>Curso</small><strong><?php echo e(nombre_curso($sesion['curso_nombre'])); ?></strong></div>
                    <div><small>Sesión</small><strong><?php echo e($sesion['titulo']); ?></strong></div>
                    <div><small>Fecha</small><strong><?php echo fecha_corta($sesion['fecha']); ?></strong></div>
                    <div><small>Lista de cotejo</small><strong><?php echo $codigo_lista ? 'Código ' . $codigo_lista : 'No disponible'; ?></strong></div>
                </div>
                <?php if ($codigo_lista): ?>
                <div class="acciones">
                    <a href="gestion_criterios.php?sesion=<?php echo (int) $sesion['codigo_sesion']; ?>" class="btn btn-secundario btn-sm">
                        <i class="fas fa-sliders"></i> Gestionar criterios
                    </a>
                </div>
                <?php endif; ?>
            </section>

            <?php if ($codigo_lista && $criterios && $estudiantes): ?>
                <section class="grid-estadisticas">
                    <article class="estadistica glass">
                        <span class="estadistica-icono"><i class="fas fa-gauge"></i></span>
                        <div><strong><?php echo $progreso; ?>%</strong><span>Progreso total</span></div>
                    </article>
                    <article class="estadistica glass">
                        <span class="estadistica-icono icono-verde"><i class="fas fa-circle-check"></i></span>
                        <div><strong><?php echo $completos; ?></strong><span>Completos</span></div>
                    </article>
                    <article class="estadistica glass">
                        <span class="estadistica-icono icono-ambar"><i class="fas fa-circle-half-stroke"></i></span>
                        <div><strong><?php echo $parciales; ?></strong><span>Parciales</span></div>
                    </article>
                    <article class="estadistica glass">
                        <span class="estadistica-icono icono-rojo"><i class="fas fa-circle-xmark"></i></span>
                        <div><strong><?php echo $pendientes; ?></strong><span>Sin criterios cumplidos</span></div>
                    </article>
                </section>

                <section class="panel glass">
                    <div class="panel-cabecera">
                        <h2>Criterios de evaluación</h2>
                    </div>
                    <ol class="criterios">
                        <?php foreach ($criterios as $i => $criterio): ?>
                            <li><span class="criterio-num">C<?php echo $i + 1; ?></span> <?php echo e($criterio['descripcion']); ?></li>
                        <?php endforeach; ?>
                    </ol>
                </section>

                <form method="POST" class="panel glass" id="formCotejo" data-enviar-una-vez data-avisar-cambios>
                    <?php echo csrf_campo(); ?>
                    <input type="hidden" name="guardar_evaluaciones" value="1">

                    <div class="panel-cabecera">
                        <h2>Evaluación de estudiantes</h2>
                        <div class="campo-icono buscador">
                            <i class="fas fa-magnifying-glass"></i>
                            <input type="search" placeholder="Buscar estudiante" aria-label="Buscar estudiante" data-filtrar-tabla="tablaCotejo">
                        </div>
                    </div>
                    <div class="barra-herramientas">
                        <span class="texto-suave">Marque los criterios que cumple cada estudiante.</span>
                        <div class="acciones leyenda">
                            <button type="button" class="btn btn-secundario btn-sm" data-marcar-todo="1"><i class="fas fa-check-double"></i> Marcar todo</button>
                            <button type="button" class="btn btn-secundario btn-sm" data-marcar-todo="0"><i class="fas fa-eraser"></i> Desmarcar todo</button>
                        </div>
                    </div>

                    <div class="tabla-contenedor">
                        <table class="tabla tabla-cotejo" id="tablaCotejo">
                            <thead>
                                <tr>
                                    <th class="col-num">N.º</th>
                                    <th>Estudiante</th>
                                    <?php foreach ($criterios as $i => $criterio): ?>
                                        <th class="text-center" title="<?php echo e($criterio['descripcion']); ?>">C<?php echo $i + 1; ?></th>
                                    <?php endforeach; ?>
                                    <th>Resultado</th>
                                    <th class="text-center">Fila</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($estudiantes as $i => $est):
                                    $dni = $est['DNIestudiante'];
                                    $n = $cumplidos_por_estudiante[$dni];
                                    $porcentaje = $total_criterios ? round($n / $total_criterios * 100) : 0;
                                ?>
                                <tr data-fila-cotejo>
                                    <td class="col-num"><?php echo $i + 1; ?></td>
                                    <td>
                                        <strong><?php echo e($est['apellidos'] . ', ' . $est['nombres']); ?></strong>
                                        <small class="texto-suave d-block">DNI <?php echo e($dni); ?></small>
                                    </td>
                                    <?php foreach ($criterios as $j => $criterio): ?>
                                    <td class="text-center">
                                        <label class="casilla">
                                            <input type="checkbox" name="evaluaciones[<?php echo e($dni); ?>][<?php echo (int) $criterio['id_criterio']; ?>]" value="1"
                                                   <?php echo !empty($evaluaciones[$dni][$criterio['id_criterio']]) ? 'checked' : ''; ?>
                                                   aria-label="Criterio <?php echo $j + 1; ?> - <?php echo e($est['nombres']); ?>">
                                            <span class="casilla-caja"><i class="fas fa-check"></i></span>
                                        </label>
                                    </td>
                                    <?php endforeach; ?>
                                    <td>
                                        <div class="resultado">
                                            <span class="estado <?php echo clase_resultado($porcentaje); ?>" data-resultado-porcentaje><?php echo $porcentaje; ?>%</span>
                                            <div class="barra barra-sm"><span class="barra-relleno" data-resultado-barra style="width: <?php echo $porcentaje; ?>%"></span></div>
                                            <small data-resultado-texto><?php echo $n; ?>/<?php echo $total_criterios; ?></small>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="acciones acciones-centro">
                                            <button type="button" class="btn-icono" data-marcar-fila="1" title="Marcar todos" aria-label="Marcar todos los criterios"><i class="fas fa-check"></i></button>
                                            <button type="button" class="btn-icono" data-marcar-fila="0" title="Desmarcar todos" aria-label="Desmarcar todos los criterios"><i class="fas fa-xmark"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="fila-sin-resultados" hidden>
                                    <td colspan="<?php echo $total_criterios + 4; ?>" class="text-center texto-suave">Ningún estudiante coincide con la búsqueda.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="barra-guardar">
                        <div class="barra-guardar-info">
                            <strong><?php echo count($estudiantes); ?> estudiantes - <?php echo $total_criterios; ?> criterios</strong>
                        </div>
                        <button type="submit" class="btn btn-primario"><i class="fas fa-floppy-disk"></i> Guardar evaluaciones</button>
                    </div>
                </form>
            <?php elseif ($codigo_lista && !$criterios): ?>
                <div class="vacio glass">
                    <i class="fas fa-list-check"></i>
                    <h3>No hay criterios activos</h3>
                    <p>Agregue o active criterios para poder evaluar a los estudiantes.</p>
                    <a href="gestion_criterios.php?sesion=<?php echo (int) $sesion['codigo_sesion']; ?>" class="btn btn-primario btn-sm">Gestionar criterios</a>
                </div>
            <?php elseif (!$estudiantes): ?>
                <div class="vacio glass">
                    <i class="fas fa-users"></i>
                    <h3>No hay estudiantes</h3>
                    <p>No se encontraron estudiantes en la sección <?php echo e(nombre_seccion($pdo)); ?>.</p>
                </div>
            <?php else: ?>
                <div class="vacio glass">
                    <i class="fas fa-clipboard"></i>
                    <h3>Lista de cotejo no disponible</h3>
                    <p>Esta sesión no tiene una lista de cotejo asociada.</p>
                    <a href="cursos.php" class="btn btn-primario btn-sm">Volver a cursos</a>
                </div>
            <?php endif; ?>
<?php include 'includes/footer.php'; ?>

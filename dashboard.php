<?php
require_once 'includes/funciones.php';
requerir_login();

$dni = docente_id();
$hoy = date('Y-m-d');
$valor_sql = "CASE n.nota_final WHEN 'AD' THEN 4 WHEN 'A' THEN 3 WHEN 'B' THEN 2 WHEN 'C' THEN 1 END";

$stmt = $pdo->prepare('SELECT COUNT(*) FROM estudiante WHERE id_grado_seccion = ?');
$stmt->execute([GRADO_SECCION_ID]);
$total_estudiantes = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) AS total, SUM(sa.fecha <= ?) AS realizadas
                       FROM sesion_de_aprendizaje sa
                       JOIN curso c ON sa.codigo_curso = c.codigo_curso
                       WHERE c.DNIdocente = ?');
$stmt->execute([$hoy, $dni]);
$fila = $stmt->fetch();
$total_sesiones = (int) $fila['total'];
$sesiones_realizadas = (int) $fila['realizadas'];

// Notas por curso y por letra (base de casi todos los indicadores)
$stmt = $pdo->prepare("SELECT c.codigo_curso, c.nombre,
                         (SELECT COUNT(*) FROM sesion_de_aprendizaje s WHERE s.codigo_curso = c.codigo_curso) AS sesiones,
                         (SELECT COUNT(*) FROM examen x WHERE x.codigo_curso = c.codigo_curso) AS examenes,
                         SUM(n.nota_final = 'AD') AS ad, SUM(n.nota_final = 'A') AS a,
                         SUM(n.nota_final = 'B') AS b, SUM(n.nota_final = 'C') AS c,
                         AVG($valor_sql) AS promedio
                       FROM curso c
                       LEFT JOIN sesion_de_aprendizaje sa ON sa.codigo_curso = c.codigo_curso
                       LEFT JOIN notas n ON n.codigo_sesion = sa.codigo_sesion AND n.nota_final IN ('AD','A','B','C')
                       WHERE c.DNIdocente = ?
                       GROUP BY c.codigo_curso, c.nombre
                       ORDER BY c.nombre");
$stmt->execute([$dni]);
$cursos = $stmt->fetchAll();

$conteo = array_fill_keys(NOTAS_VALIDAS, 0);
foreach ($cursos as $c) {
    $conteo['AD'] += (int) $c['ad'];
    $conteo['A'] += (int) $c['a'];
    $conteo['B'] += (int) $c['b'];
    $conteo['C'] += (int) $c['c'];
}
$total_notas = array_sum($conteo);
$suma = 0;
foreach ($conteo as $nota => $cantidad) {
    $suma += notaToValor($nota) * $cantidad;
}
$promedio_general = $total_notas ? $suma / $total_notas : 0;
$porcentaje_logro = $total_notas ? round(($conteo['AD'] + $conteo['A']) / $total_notas * 100) : 0;

// Avance de registro: notas puestas frente a las esperadas en sesiones ya realizadas
$esperadas = $sesiones_realizadas * $total_estudiantes;
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notas n
                       JOIN sesion_de_aprendizaje sa ON n.codigo_sesion = sa.codigo_sesion
                       JOIN curso c ON sa.codigo_curso = c.codigo_curso
                       WHERE c.DNIdocente = ? AND sa.fecha <= ? AND n.nota_final IN ('AD','A','B','C')");
$stmt->execute([$dni, $hoy]);
$registradas = (int) $stmt->fetchColumn();
$avance = $esperadas ? min(100, round($registradas / $esperadas * 100)) : 0;

// Evolución mensual del promedio
$stmt = $pdo->prepare("SELECT DATE_FORMAT(sa.fecha, '%Y-%m') AS mes, AVG($valor_sql) AS promedio, COUNT(*) AS notas
                       FROM notas n
                       JOIN sesion_de_aprendizaje sa ON n.codigo_sesion = sa.codigo_sesion
                       JOIN curso c ON sa.codigo_curso = c.codigo_curso
                       WHERE c.DNIdocente = ? AND n.nota_final IN ('AD','A','B','C')
                       GROUP BY mes
                       ORDER BY mes");
$stmt->execute([$dni]);
$evolucion = $stmt->fetchAll();

// Estudiantes con el promedio más bajo
$stmt = $pdo->prepare("SELECT e.DNIestudiante, e.nombres, e.apellidos,
                         AVG($valor_sql) AS promedio, SUM(n.nota_final = 'C') AS en_inicio, COUNT(*) AS notas
                       FROM notas n
                       JOIN estudiante e ON e.DNIestudiante = n.DNIestudiante
                       JOIN sesion_de_aprendizaje sa ON n.codigo_sesion = sa.codigo_sesion
                       JOIN curso c ON sa.codigo_curso = c.codigo_curso
                       WHERE c.DNIdocente = ? AND n.nota_final IN ('AD','A','B','C')
                       GROUP BY e.DNIestudiante, e.nombres, e.apellidos
                       ORDER BY promedio ASC, en_inicio DESC
                       LIMIT 5");
$stmt->execute([$dni]);
$apoyo = $stmt->fetchAll();

// Sesiones y exámenes para actividad reciente y próxima
$stmt = $pdo->prepare("(SELECT 'sesion' AS tipo, sa.codigo_sesion AS codigo, sa.titulo, sa.fecha, c.nombre AS curso, c.codigo_curso
                        FROM sesion_de_aprendizaje sa JOIN curso c ON sa.codigo_curso = c.codigo_curso
                        WHERE c.DNIdocente = ?)
                       UNION ALL
                       (SELECT 'examen', ex.codigo_examen, CONCAT('Examen ', LOWER(ex.tipo_examen)), ex.fecha, c.nombre, c.codigo_curso
                        FROM examen ex JOIN curso c ON ex.codigo_curso = c.codigo_curso
                        WHERE c.DNIdocente = ?)
                       ORDER BY fecha DESC");
$stmt->execute([$dni, $dni]);
$eventos = $stmt->fetchAll();
$recientes = array_slice(array_values(array_filter($eventos, fn($ev) => $ev['fecha'] && $ev['fecha'] <= $hoy)), 0, 5);
$proximos = array_slice(array_reverse(array_values(array_filter($eventos, fn($ev) => $ev['fecha'] && $ev['fecha'] > $hoy))), 0, 5);

function tiempo_relativo($fecha)
{
    $dif = (int) (new DateTime('today'))->diff(new DateTime($fecha))->format('%r%a');
    if ($dif === 0)  return 'Hoy';
    if ($dif === -1) return 'Ayer';
    if ($dif === 1)  return 'Mañana';
    if ($dif > 0)    return 'En ' . $dif . ' días';
    $dias = -$dif;
    if ($dias < 30)  return 'Hace ' . $dias . ' días';
    $meses = intdiv($dias, 30);
    if ($meses < 12) return 'Hace ' . $meses . ($meses === 1 ? ' mes' : ' meses');
    $anios = intdiv($dias, 365);
    return 'Hace ' . $anios . ($anios === 1 ? ' año' : ' años');
}

$meses_cortos = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Dic'];
function etiqueta_mes($mes, $meses_cortos)
{
    [$anio, $m] = explode('-', $mes);
    return $meses_cortos[(int) $m - 1] . ' ' . $anio;
}

// Datos para las gráficas
$cursos_con_notas = array_values(array_filter($cursos, fn($c) => $c['promedio'] !== null));
$datos_graficos = [
    'distribucion' => [
        'etiquetas' => array_map(fn($n) => $n . ' - ' . DESCRIPCION_NOTAS[$n], NOTAS_VALIDAS),
        'claves'    => NOTAS_VALIDAS,
        'valores'   => array_values($conteo),
    ],
    'promedioCursos' => [
        'etiquetas' => array_map(fn($c) => nombre_curso($c['nombre']), $cursos_con_notas),
        'valores'   => array_map(fn($c) => round((float) $c['promedio'], 2), $cursos_con_notas),
    ],
    'evolucion' => [
        'etiquetas' => array_map(fn($f) => etiqueta_mes($f['mes'], $meses_cortos), $evolucion),
        'valores'   => array_map(fn($f) => round((float) $f['promedio'], 2), $evolucion),
        'notas'     => array_map(fn($f) => (int) $f['notas'], $evolucion),
    ],
    'porCurso' => [
        'etiquetas' => array_map(fn($c) => nombre_curso($c['nombre']), $cursos_con_notas),
        'series'    => [
            'AD' => array_map(fn($c) => (int) $c['ad'], $cursos_con_notas),
            'A'  => array_map(fn($c) => (int) $c['a'], $cursos_con_notas),
            'B'  => array_map(fn($c) => (int) $c['b'], $cursos_con_notas),
            'C'  => array_map(fn($c) => (int) $c['c'], $cursos_con_notas),
        ],
    ],
];

$hora = (int) date('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');

$titulo_pagina = 'Panel general';
$scripts_pagina = ['https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js', 'js/graficos.js?v=1'];
include 'includes/header.php';
?>
            <section class="bienvenida glass">
                <div>
                    <span class="etiqueta"><i class="fas fa-calendar-day"></i> <?php echo e(nombre_seccion($pdo)); ?> - Año escolar <?php echo date('Y'); ?></span>
                    <h1><?php echo $saludo; ?>, <?php echo e($_SESSION['docente_nombres']); ?></h1>
                    <p>Este es el resumen del rendimiento de sus estudiantes y de las actividades de sus cursos.</p>
                </div>
                <div class="bienvenida-acciones">
                    <a href="registrar_notas.php" class="btn btn-primario"><i class="fas fa-pen-to-square"></i> Registrar notas</a>
                    <a href="cursos.php?nuevo=sesion" class="btn btn-secundario"><i class="fas fa-calendar-plus"></i> Nueva sesión</a>
                </div>
            </section>

            <section class="grid-kpi">
                <article class="kpi glass">
                    <div class="kpi-cabecera">
                        <span>Estudiantes</span>
                        <span class="estadistica-icono"><i class="fas fa-users"></i></span>
                    </div>
                    <strong class="kpi-valor" data-contar="<?php echo $total_estudiantes; ?>"><?php echo $total_estudiantes; ?></strong>
                    <small>En <?php echo count($cursos); ?> cursos asignados</small>
                </article>
                <article class="kpi glass">
                    <div class="kpi-cabecera">
                        <span>Sesiones realizadas</span>
                        <span class="estadistica-icono icono-ambar"><i class="fas fa-calendar-check"></i></span>
                    </div>
                    <strong class="kpi-valor"><span data-contar="<?php echo $sesiones_realizadas; ?>"><?php echo $sesiones_realizadas; ?></span><small> / <?php echo $total_sesiones; ?></small></strong>
                    <small><?php echo $total_sesiones - $sesiones_realizadas; ?> programadas</small>
                </article>
                <article class="kpi glass">
                    <div class="kpi-cabecera">
                        <span>Promedio general</span>
                        <span class="estadistica-icono icono-violeta"><i class="fas fa-chart-simple"></i></span>
                    </div>
                    <strong class="kpi-valor">
                        <?php if ($total_notas): ?>
                            <span data-contar="<?php echo number_format($promedio_general, 2, '.', ''); ?>" data-decimales="2"><?php echo number_format($promedio_general, 2); ?></span>
                            <span class="nota <?php echo getNotaClass(valorToNota($promedio_general)); ?>"><?php echo valorToNota($promedio_general); ?></span>
                        <?php else: ?>--<?php endif; ?>
                    </strong>
                    <small><?php echo $porcentaje_logro; ?>% de notas en logro esperado o destacado</small>
                </article>
                <article class="kpi glass">
                    <div class="kpi-cabecera">
                        <span>Avance de registro</span>
                        <span class="estadistica-icono icono-verde"><i class="fas fa-list-check"></i></span>
                    </div>
                    <strong class="kpi-valor"><span><span data-contar="<?php echo $avance; ?>"><?php echo $avance; ?></span>%</span></strong>
                    <div class="barra barra-sm"><span class="barra-relleno" style="width: <?php echo $avance; ?>%"></span></div>
                    <small><?php echo $registradas; ?> de <?php echo $esperadas; ?> notas de sesiones realizadas</small>
                </article>
            </section>

            <script type="application/json" id="datosGraficos"><?php echo json_encode($datos_graficos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?></script>

            <?php if ($total_notas > 0): ?>
            <div class="grid-graficos">
                <section class="panel glass grafico-panel">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Distribución de calificaciones</h2>
                            <p class="subtitulo">Todas las notas de sesiones registradas</p>
                        </div>
                        <button type="button" class="btn-texto" data-alternar-tabla="tablaDistribucion" aria-pressed="false"><i class="fas fa-table"></i> Ver tabla</button>
                    </div>
                    <div class="grafico grafico-dona" data-grafico-de="tablaDistribucion">
                        <canvas id="graficoDistribucion" role="img" aria-label="Gráfico de dona con la distribución de calificaciones"></canvas>
                        <div class="dona-centro"><strong><?php echo $total_notas; ?></strong><span>notas</span></div>
                    </div>
                    <table class="tabla tabla-datos" id="tablaDistribucion" hidden>
                        <thead><tr><th>Calificación</th><th class="text-center">Cantidad</th><th class="text-center">Porcentaje</th></tr></thead>
                        <tbody>
                            <?php foreach ($conteo as $nota => $cantidad): ?>
                            <tr><td><span class="nota <?php echo getNotaClass($nota); ?>"><?php echo $nota; ?></span> <?php echo DESCRIPCION_NOTAS[$nota]; ?></td><td class="text-center"><?php echo $cantidad; ?></td><td class="text-center"><?php echo round($cantidad / $total_notas * 100); ?>%</td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>

                <section class="panel glass grafico-panel">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Promedio por curso</h2>
                            <p class="subtitulo">Escala de 1 (C) a 4 (AD)</p>
                        </div>
                        <button type="button" class="btn-texto" data-alternar-tabla="tablaPromedioCursos" aria-pressed="false"><i class="fas fa-table"></i> Ver tabla</button>
                    </div>
                    <div class="grafico" data-grafico-de="tablaPromedioCursos">
                        <canvas id="graficoPromedioCursos" role="img" aria-label="Gráfico de barras con el promedio de cada curso"></canvas>
                    </div>
                    <table class="tabla tabla-datos" id="tablaPromedioCursos" hidden>
                        <thead><tr><th>Curso</th><th class="text-center">Promedio</th></tr></thead>
                        <tbody>
                            <?php foreach ($cursos_con_notas as $c): ?>
                            <tr><td><?php echo e(nombre_curso($c['nombre'])); ?></td><td class="text-center"><?php echo number_format((float) $c['promedio'], 2); ?> (<?php echo valorToNota((float) $c['promedio']); ?>)</td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>

                <section class="panel glass grafico-panel">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Evolución del promedio</h2>
                            <p class="subtitulo">Promedio mensual de las sesiones</p>
                        </div>
                        <button type="button" class="btn-texto" data-alternar-tabla="tablaEvolucion" aria-pressed="false"><i class="fas fa-table"></i> Ver tabla</button>
                    </div>
                    <div class="grafico" data-grafico-de="tablaEvolucion">
                        <canvas id="graficoEvolucion" role="img" aria-label="Gráfico de línea con la evolución mensual del promedio"></canvas>
                    </div>
                    <table class="tabla tabla-datos" id="tablaEvolucion" hidden>
                        <thead><tr><th>Mes</th><th class="text-center">Promedio</th><th class="text-center">Notas</th></tr></thead>
                        <tbody>
                            <?php foreach ($evolucion as $f): ?>
                            <tr><td><?php echo etiqueta_mes($f['mes'], $meses_cortos); ?></td><td class="text-center"><?php echo number_format((float) $f['promedio'], 2); ?></td><td class="text-center"><?php echo (int) $f['notas']; ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>

                <section class="panel glass grafico-panel">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Calificaciones por curso</h2>
                            <p class="subtitulo">Proporción de cada nivel de logro</p>
                        </div>
                        <button type="button" class="btn-texto" data-alternar-tabla="tablaPorCurso" aria-pressed="false"><i class="fas fa-table"></i> Ver tabla</button>
                    </div>
                    <div class="grafico" data-grafico-de="tablaPorCurso">
                        <canvas id="graficoPorCurso" role="img" aria-label="Gráfico de barras apiladas con las calificaciones de cada curso"></canvas>
                    </div>
                    <table class="tabla tabla-datos" id="tablaPorCurso" hidden>
                        <thead><tr><th>Curso</th><th class="text-center">AD</th><th class="text-center">A</th><th class="text-center">B</th><th class="text-center">C</th></tr></thead>
                        <tbody>
                            <?php foreach ($cursos_con_notas as $c): ?>
                            <tr><td><?php echo e(nombre_curso($c['nombre'])); ?></td><td class="text-center"><?php echo (int) $c['ad']; ?></td><td class="text-center"><?php echo (int) $c['a']; ?></td><td class="text-center"><?php echo (int) $c['b']; ?></td><td class="text-center"><?php echo (int) $c['c']; ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
            </div>
            <?php else: ?>
            <div class="vacio glass">
                <i class="fas fa-chart-pie"></i>
                <h3>Aún no hay calificaciones</h3>
                <p>Las gráficas aparecerán cuando registre las primeras notas.</p>
                <a href="registrar_notas.php" class="btn btn-primario btn-sm">Registrar notas</a>
            </div>
            <?php endif; ?>

            <div class="grid-3">
                <section class="panel glass">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Requieren apoyo</h2>
                            <p class="subtitulo">Promedios más bajos en sesiones</p>
                        </div>
                        <a href="estudiantes.php" class="enlace">Ver todos</a>
                    </div>
                    <?php if ($apoyo): ?>
                        <ul class="lista lista-compacta">
                            <?php foreach ($apoyo as $est): $p = (float) $est['promedio']; ?>
                            <li>
                                <a href="estudiantes.php?dni=<?php echo urlencode($est['DNIestudiante']); ?>" class="lista-item">
                                    <span class="avatar-iniciales"><?php echo e(mb_substr($est['nombres'], 0, 1, 'UTF-8') . mb_substr($est['apellidos'], 0, 1, 'UTF-8')); ?></span>
                                    <span class="lista-texto">
                                        <strong><?php echo e($est['apellidos'] . ', ' . $est['nombres']); ?></strong>
                                        <small><?php echo (int) $est['en_inicio']; ?> notas en inicio de <?php echo (int) $est['notas']; ?></small>
                                    </span>
                                    <span class="nota <?php echo getNotaClass(valorToNota($p)); ?>"><?php echo number_format($p, 2); ?></span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="vacio vacio-sm"><i class="fas fa-user-check"></i><p>Sin datos todavía.</p></div>
                    <?php endif; ?>
                </section>

                <section class="panel glass">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Próximas actividades</h2>
                            <p class="subtitulo">Sesiones y exámenes programados</p>
                        </div>
                    </div>
                    <?php if ($proximos): ?>
                        <ul class="eventos">
                            <?php foreach ($proximos as $ev): $t = strtotime($ev['fecha']); ?>
                            <li>
                                <span class="evento-fecha<?php echo $ev['tipo'] === 'examen' ? ' evento-examen' : ''; ?>">
                                    <strong><?php echo date('d', $t); ?></strong>
                                    <small><?php echo mb_strtoupper($meses_cortos[(int) date('n', $t) - 1], 'UTF-8'); ?></small>
                                </span>
                                <div>
                                    <strong><?php echo e($ev['titulo']); ?></strong>
                                    <small><?php echo e(nombre_curso($ev['curso'])); ?> - <?php echo tiempo_relativo($ev['fecha']); ?></small>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="vacio vacio-sm"><i class="fas fa-calendar-check"></i><p>No hay actividades programadas.</p></div>
                    <?php endif; ?>
                </section>

                <section class="panel glass">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Actividad reciente</h2>
                            <p class="subtitulo">Últimas sesiones y exámenes</p>
                        </div>
                    </div>
                    <?php if ($recientes): ?>
                        <ul class="linea-tiempo">
                            <?php foreach ($recientes as $ev): ?>
                            <li>
                                <span class="linea-marca <?php echo $ev['tipo'] === 'examen' ? 'marca-examen' : ''; ?>">
                                    <i class="fas <?php echo $ev['tipo'] === 'examen' ? 'fa-file-signature' : 'fa-chalkboard-user'; ?>"></i>
                                </span>
                                <div>
                                    <strong><?php echo e($ev['titulo']); ?></strong>
                                    <small><?php echo e(nombre_curso($ev['curso'])); ?> - <?php echo tiempo_relativo($ev['fecha']); ?></small>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="vacio vacio-sm"><i class="fas fa-clock-rotate-left"></i><p>No hay actividad registrada.</p></div>
                    <?php endif; ?>
                </section>
            </div>
<?php include 'includes/footer.php'; ?>

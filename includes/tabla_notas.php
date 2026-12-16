<?php
// Tabla de registro de notas compartida por sesiones y exámenes.
// Requiere: $estudiantes, $notas_existentes, $campo_id (nombre e id del elemento evaluado), $titulo_tabla
?>
<form method="POST" class="panel glass" id="formNotas" data-enviar-una-vez data-avisar-cambios>
    <?php echo csrf_campo(); ?>
    <input type="hidden" name="guardar_notas" value="1">
    <input type="hidden" name="<?php echo e($campo_id[0]); ?>" value="<?php echo (int) $campo_id[1]; ?>">

    <div class="panel-cabecera">
        <h2><?php echo e($titulo_tabla); ?></h2>
        <div class="campo-icono buscador">
            <i class="fas fa-magnifying-glass"></i>
            <input type="search" placeholder="Buscar estudiante" aria-label="Buscar estudiante" data-filtrar-tabla="tablaNotas">
        </div>
    </div>

    <div class="barra-herramientas">
        <span class="texto-suave">Completar los que no tienen nota con:</span>
        <div class="acciones">
            <?php foreach (DESCRIPCION_NOTAS as $nota => $texto): ?>
                <button type="button" class="pildora-accion <?php echo getNotaClass($nota); ?>" data-completar-nota="<?php echo $nota; ?>" title="<?php echo e($texto); ?>"><?php echo $nota; ?></button>
            <?php endforeach; ?>
        </div>
        <span class="leyenda texto-suave">
            <?php foreach (DESCRIPCION_NOTAS as $nota => $texto): ?>
                <span><strong><?php echo $nota; ?></strong> <?php echo e($texto); ?></span>
            <?php endforeach; ?>
        </span>
    </div>

    <div class="tabla-contenedor">
        <table class="tabla tabla-notas" id="tablaNotas">
            <thead>
                <tr>
                    <th class="col-num">N.º</th>
                    <th>Estudiante</th>
                    <th>Nota</th>
                    <th>Observaciones</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($estudiantes as $i => $est):
                    $dni = $est['DNIestudiante'];
                    $actual = $notas_existentes[$dni] ?? null;
                    $nota_actual = $actual['nota_final'] ?? '';
                    $calificado = in_array($nota_actual, NOTAS_VALIDAS, true);
                    $grupo = 'nota_' . preg_replace('/[^A-Za-z0-9]/', '', $dni);
                ?>
                <tr data-fila-nota>
                    <td class="col-num"><?php echo $i + 1; ?></td>
                    <td>
                        <strong><?php echo e($est['apellidos'] . ', ' . $est['nombres']); ?></strong>
                        <small class="texto-suave d-block">DNI <?php echo e($dni); ?></small>
                    </td>
                    <td>
                        <div class="pildoras" role="radiogroup" aria-label="Nota de <?php echo e($est['nombres'] . ' ' . $est['apellidos']); ?>">
                            <?php foreach (DESCRIPCION_NOTAS as $nota => $texto): $id = $grupo . '_' . $nota; ?>
                                <input type="radio" class="pildora-radio" name="notas[<?php echo e($dni); ?>]" id="<?php echo $id; ?>" value="<?php echo $nota; ?>"<?php echo $nota_actual === $nota ? ' checked' : ''; ?>>
                                <label for="<?php echo $id; ?>" class="pildora <?php echo getNotaClass($nota); ?>" title="<?php echo e($texto); ?>"><?php echo $nota; ?></label>
                            <?php endforeach; ?>
                            <input type="radio" class="pildora-radio" name="notas[<?php echo e($dni); ?>]" id="<?php echo $grupo; ?>_vacia" value=""<?php echo $calificado ? '' : ' checked'; ?>>
                            <label for="<?php echo $grupo; ?>_vacia" class="pildora pildora-quitar" title="Sin nota" aria-label="Sin nota"><i class="fas fa-xmark"></i></label>
                        </div>
                    </td>
                    <td>
                        <input type="text" name="observaciones[<?php echo e($dni); ?>]" maxlength="200"
                               value="<?php echo e($actual['observaciones'] ?? ''); ?>" placeholder="Observaciones" class="input-obs">
                    </td>
                    <td>
                        <span class="estado <?php echo $calificado ? 'estado-ok' : 'estado-neutro'; ?>" data-estado-nota
                              data-guardado="<?php echo $calificado ? e($nota_actual) : ''; ?>">
                            <?php if ($calificado): ?>
                                <i class="fas fa-circle-check"></i> Calificado
                            <?php else: ?>
                                <i class="fas fa-clock"></i> Pendiente
                            <?php endif; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr class="fila-sin-resultados" hidden>
                    <td colspan="5" class="text-center texto-suave">Ningún estudiante coincide con la búsqueda.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="barra-guardar">
        <div class="barra-guardar-info">
            <strong id="contadorNotas"></strong>
            <span class="texto-suave" id="avisoCambios" hidden><i class="fas fa-circle-exclamation"></i> Hay cambios sin guardar</span>
        </div>
        <button type="submit" class="btn btn-primario">
            <i class="fas fa-floppy-disk"></i> Guardar notas
        </button>
    </div>
</form>

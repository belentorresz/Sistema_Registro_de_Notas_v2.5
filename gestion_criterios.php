<?php
require_once 'includes/funciones.php';
requerir_login();

$sesion = sesion_del_docente($pdo, $_GET['sesion'] ?? '');
if (!$sesion || !$sesion['codigo_listacot']) {
    flash('error', 'La sesión solicitada no existe, no le pertenece o no tiene lista de cotejo.');
    redirigir('cursos.php');
}

$codigo_lista = (int) $sesion['codigo_listacot'];
$url_pagina = 'gestion_criterios.php?sesion=' . (int) $sesion['codigo_sesion'];

function criterios_de_lista(PDO $pdo, $codigo_lista, $activo)
{
    $stmt = $pdo->prepare('SELECT * FROM criterio WHERE codigo_listacot = ? AND activo = ? ORDER BY orden, id_criterio');
    $stmt->execute([$codigo_lista, $activo ? 1 : 0]);
    return $stmt->fetchAll();
}

// Reasigna el orden 1..n de los criterios activos según el arreglo recibido
function guardar_orden(PDO $pdo, array $criterios)
{
    $stmt = $pdo->prepare('UPDATE criterio SET orden = ? WHERE id_criterio = ?');
    foreach (array_values($criterios) as $i => $criterio) {
        $stmt->execute([$i + 1, $criterio['id_criterio']]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf($url_pagina);
    $accion = (string) ($_POST['accion'] ?? '');

    // El criterio debe pertenecer a la lista de esta sesión
    $criterio = null;
    if (isset($_POST['id_criterio'])) {
        $stmt = $pdo->prepare('SELECT * FROM criterio WHERE id_criterio = ? AND codigo_listacot = ?');
        $stmt->execute([(int) $_POST['id_criterio'], $codigo_lista]);
        $criterio = $stmt->fetch() ?: null;
        if (!$criterio) {
            flash('error', 'El criterio indicado no existe en esta lista.');
            redirigir($url_pagina);
        }
    }

    try {
        $pdo->beginTransaction();

        switch ($accion) {
            case 'agregar':
                $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
                if ($descripcion === '' || mb_strlen($descripcion) > 150) {
                    throw new RuntimeException('La descripción es obligatoria (máximo 150 caracteres).');
                }
                $activos = criterios_de_lista($pdo, $codigo_lista, true);
                $stmt = $pdo->prepare('INSERT INTO criterio (descripcion, codigo_listacot, orden, activo) VALUES (?, ?, ?, 1)');
                $stmt->execute([$descripcion, $codigo_lista, count($activos) + 1]);
                flash('exito', 'Criterio agregado correctamente.');
                break;

            case 'editar':
                $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
                if (!$criterio || $descripcion === '' || mb_strlen($descripcion) > 150) {
                    throw new RuntimeException('La descripción es obligatoria (máximo 150 caracteres).');
                }
                $stmt = $pdo->prepare('UPDATE criterio SET descripcion = ? WHERE id_criterio = ?');
                $stmt->execute([$descripcion, $criterio['id_criterio']]);
                flash('exito', 'Criterio actualizado correctamente.');
                break;

            case 'subir':
            case 'bajar':
                $activos = criterios_de_lista($pdo, $codigo_lista, true);
                $ids = array_column($activos, 'id_criterio');
                $pos = $criterio ? array_search($criterio['id_criterio'], $ids) : false;
                $destino = $accion === 'subir' ? $pos - 1 : $pos + 1;
                if ($pos !== false && isset($activos[$destino])) {
                    [$activos[$pos], $activos[$destino]] = [$activos[$destino], $activos[$pos]];
                    guardar_orden($pdo, $activos);
                }
                break;

            case 'desactivar':
            case 'activar':
                if (!$criterio) {
                    throw new RuntimeException('Criterio no válido.');
                }
                $activar = $accion === 'activar';
                $orden = $activar ? count(criterios_de_lista($pdo, $codigo_lista, true)) + 1 : $criterio['orden'];
                $stmt = $pdo->prepare('UPDATE criterio SET activo = ?, orden = ? WHERE id_criterio = ?');
                $stmt->execute([$activar ? 1 : 0, $orden, $criterio['id_criterio']]);
                guardar_orden($pdo, criterios_de_lista($pdo, $codigo_lista, true));
                flash('exito', $activar ? 'Criterio activado.' : 'Criterio desactivado.');
                break;

            case 'eliminar':
                if (!$criterio) {
                    throw new RuntimeException('Criterio no válido.');
                }
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM evaluacion_detalle WHERE id_criterio = ? AND cumplido = 1');
                $stmt->execute([$criterio['id_criterio']]);
                if ((int) $stmt->fetchColumn() > 0) {
                    throw new RuntimeException('El criterio ya tiene evaluaciones registradas. Puede desactivarlo en su lugar.');
                }
                $pdo->prepare('DELETE FROM evaluacion_detalle WHERE id_criterio = ?')->execute([$criterio['id_criterio']]);
                $pdo->prepare('DELETE FROM criterio WHERE id_criterio = ?')->execute([$criterio['id_criterio']]);
                guardar_orden($pdo, criterios_de_lista($pdo, $codigo_lista, true));
                flash('exito', 'Criterio eliminado correctamente.');
                break;

            default:
                throw new RuntimeException('Acción no reconocida.');
        }

        $pdo->commit();
    } catch (RuntimeException $e) {
        $pdo->rollBack();
        flash('error', $e->getMessage());
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('Error en criterios: ' . $e->getMessage());
        flash('error', 'No se pudo completar la acción. Intente nuevamente.');
    }
    redirigir($url_pagina);
}

$activos = criterios_de_lista($pdo, $codigo_lista, true);
$inactivos = criterios_de_lista($pdo, $codigo_lista, false);

// Formulario de acción reutilizable para cada botón
function boton_accion($accion, $id, $icono, $titulo, $clase = '', $confirmar = '')
{
    $html = '<form method="POST" class="form-en-linea"' . ($confirmar ? ' data-confirmar="' . e($confirmar) . '"' : '') . '>'
          . csrf_campo()
          . '<input type="hidden" name="accion" value="' . e($accion) . '">'
          . '<input type="hidden" name="id_criterio" value="' . (int) $id . '">'
          . '<button type="submit" class="btn-icono ' . $clase . '" title="' . e($titulo) . '" aria-label="' . e($titulo) . '"><i class="fas ' . $icono . '"></i></button>'
          . '</form>';
    return $html;
}

$titulo_pagina = 'Criterios de evaluación';
include 'includes/header.php';
?>
            <div class="cabecera-pagina">
                <div>
                    <h1>Criterios de evaluación</h1>
                    <p>Administre los criterios de la lista de cotejo</p>
                </div>
                <div class="acciones">
                    <a href="lista_cotejo.php?sesion=<?php echo (int) $sesion['codigo_sesion']; ?>" class="btn btn-primario btn-sm"><i class="fas fa-list-check"></i> Ir a la lista de cotejo</a>
                    <a href="cursos.php" class="btn btn-secundario btn-sm"><i class="fas fa-arrow-left"></i> Cursos</a>
                </div>
            </div>

            <section class="panel glass info-bloque">
                <div class="info-grid">
                    <div><small>Curso</small><strong><?php echo e(nombre_curso($sesion['curso_nombre'])); ?></strong></div>
                    <div><small>Sesión</small><strong><?php echo e($sesion['titulo']); ?></strong></div>
                    <div><small>Lista de cotejo</small><strong>Código <?php echo $codigo_lista; ?></strong></div>
                </div>
            </section>

            <section class="panel glass">
                <div class="panel-cabecera">
                    <h2><i class="fas fa-circle-plus"></i> Agregar criterio</h2>
                </div>
                <form method="POST" class="formulario fila-agregar">
                    <?php echo csrf_campo(); ?>
                    <input type="hidden" name="accion" value="agregar">
                    <div class="campo">
                        <label for="descripcion" class="sr-only">Descripción del criterio</label>
                        <input type="text" id="descripcion" name="descripcion" required maxlength="150" placeholder="Describa el criterio de evaluación">
                    </div>
                    <button type="submit" class="btn btn-primario"><i class="fas fa-plus"></i> Agregar</button>
                </form>
            </section>

            <section class="panel glass">
                <div class="panel-cabecera">
                    <h2><i class="fas fa-circle-check"></i> Criterios activos</h2>
                    <span class="chip"><?php echo count($activos); ?> criterios</span>
                </div>
                <?php if ($activos): ?>
                    <ul class="lista">
                        <?php foreach ($activos as $i => $criterio): ?>
                        <li class="lista-item">
                            <span class="criterio-num">C<?php echo $i + 1; ?></span>
                            <div class="lista-texto"><strong><?php echo e($criterio['descripcion']); ?></strong></div>
                            <div class="acciones">
                                <button type="button" class="btn-icono" title="Editar" aria-label="Editar criterio"
                                        data-abrir-modal="modalEditar" data-id="<?php echo (int) $criterio['id_criterio']; ?>" data-descripcion="<?php echo e($criterio['descripcion']); ?>">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <?php if ($i > 0) echo boton_accion('subir', $criterio['id_criterio'], 'fa-arrow-up', 'Subir'); ?>
                                <?php if ($i < count($activos) - 1) echo boton_accion('bajar', $criterio['id_criterio'], 'fa-arrow-down', 'Bajar'); ?>
                                <?php echo boton_accion('desactivar', $criterio['id_criterio'], 'fa-eye-slash', 'Desactivar', 'btn-icono-alerta'); ?>
                                <?php echo boton_accion('eliminar', $criterio['id_criterio'], 'fa-trash', 'Eliminar', 'btn-icono-peligro', '¿Eliminar este criterio? Esta acción no se puede deshacer.'); ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="vacio vacio-sm">
                        <i class="fas fa-list-check"></i>
                        <p>No hay criterios activos.</p>
                    </div>
                <?php endif; ?>
            </section>

            <?php if ($inactivos): ?>
            <section class="panel glass">
                <div class="panel-cabecera">
                    <h2><i class="fas fa-eye-slash"></i> Criterios inactivos</h2>
                    <span class="chip"><?php echo count($inactivos); ?> criterios</span>
                </div>
                <ul class="lista">
                    <?php foreach ($inactivos as $criterio): ?>
                    <li class="lista-item inactivo">
                        <span class="criterio-num"><i class="fas fa-minus"></i></span>
                        <div class="lista-texto"><strong><?php echo e($criterio['descripcion']); ?></strong></div>
                        <div class="acciones">
                            <?php echo boton_accion('activar', $criterio['id_criterio'], 'fa-eye', 'Activar', 'btn-icono-exito'); ?>
                            <?php echo boton_accion('eliminar', $criterio['id_criterio'], 'fa-trash', 'Eliminar', 'btn-icono-peligro', '¿Eliminar este criterio? Esta acción no se puede deshacer.'); ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <?php endif; ?>

    <div class="modal" id="modalEditar" role="dialog" aria-modal="true" aria-labelledby="modalEditarTitulo" hidden>
        <div class="modal-caja glass">
            <div class="modal-cabecera">
                <h3 id="modalEditarTitulo">Editar criterio</h3>
                <button type="button" class="btn-icono" data-cerrar-modal aria-label="Cerrar"><i class="fas fa-xmark"></i></button>
            </div>
            <form method="POST" class="formulario">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id_criterio" data-valor="id">
                <div class="campo">
                    <label for="edit_descripcion">Descripción</label>
                    <textarea id="edit_descripcion" name="descripcion" rows="3" required maxlength="150" data-valor="descripcion"></textarea>
                </div>
                <div class="botones">
                    <button type="button" class="btn btn-secundario" data-cerrar-modal>Cancelar</button>
                    <button type="submit" class="btn btn-primario"><i class="fas fa-floppy-disk"></i> Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
<?php include 'includes/footer.php'; ?>

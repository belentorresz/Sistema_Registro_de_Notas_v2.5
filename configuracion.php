<?php
require_once 'includes/funciones.php';
requerir_login();

function cargar_docente(PDO $pdo)
{
    $stmt = $pdo->prepare("SELECT d.*, GROUP_CONCAT(td.telefono SEPARATOR ', ') AS telefonos
                           FROM docente d
                           LEFT JOIN telefono_docente td ON d.DNIdocente = td.DNIdocente
                           WHERE d.DNIdocente = ?
                           GROUP BY d.DNIdocente");
    $stmt->execute([docente_id()]);
    return $stmt->fetch();
}

$docente = cargar_docente($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf('configuracion.php');

    if (isset($_POST['guardar_perfil'])) {
        $nombres = trim((string) ($_POST['nombres'] ?? ''));
        $apellidos = trim((string) ($_POST['apellidos'] ?? ''));
        $correo = trim((string) ($_POST['correo'] ?? ''));
        $telefono = trim((string) ($_POST['telefono'] ?? ''));

        $errores = [];
        if ($nombres === '' || mb_strlen($nombres) > 100)     $errores[] = 'Los nombres son obligatorios (máximo 100 caracteres).';
        if ($apellidos === '' || mb_strlen($apellidos) > 100) $errores[] = 'Los apellidos son obligatorios (máximo 100 caracteres).';
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 100) $errores[] = 'El correo electrónico no es válido.';
        if ($telefono !== '' && !preg_match('/^\+?[0-9 ]{6,20}$/', $telefono)) $errores[] = 'El teléfono solo puede contener números (6 a 20 dígitos).';

        if (!$errores) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM docente WHERE correo = ? AND DNIdocente <> ?');
            $stmt->execute([$correo, docente_id()]);
            if ($stmt->fetchColumn() > 0) {
                $errores[] = 'Ese correo ya está registrado por otro docente.';
            }
        }

        if ($errores) {
            flash('error', implode(' ', $errores));
            redirigir('configuracion.php');
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE docente SET nombres = ?, apellidos = ?, correo = ? WHERE DNIdocente = ?');
            $stmt->execute([$nombres, $apellidos, $correo, docente_id()]);

            $pdo->prepare('DELETE FROM telefono_docente WHERE DNIdocente = ?')->execute([docente_id()]);
            if ($telefono !== '') {
                $stmt = $pdo->prepare('INSERT INTO telefono_docente (DNIdocente, telefono) VALUES (?, ?)');
                $stmt->execute([docente_id(), $telefono]);
            }
            $pdo->commit();

            $_SESSION['docente_nombres'] = $nombres;
            $_SESSION['docente_apellidos'] = $apellidos;
            flash('exito', 'Información personal actualizada.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('Error al actualizar perfil: ' . $e->getMessage());
            flash('error', 'No se pudo actualizar la información. Intente nuevamente.');
        }
        redirigir('configuracion.php');
    }

    if (isset($_POST['cambiar_contrasena'])) {
        $actual = (string) ($_POST['contrasena_actual'] ?? '');
        $nueva = (string) ($_POST['nueva_contrasena'] ?? '');
        $confirmar = (string) ($_POST['confirmar_contrasena'] ?? '');

        if (!password_verify($actual, (string) $docente['contrasena'])) {
            flash('error', 'La contraseña actual es incorrecta.');
        } elseif (mb_strlen($nueva) < 8) {
            flash('error', 'La nueva contraseña debe tener al menos 8 caracteres.');
        } elseif ($nueva !== $confirmar) {
            flash('error', 'Las contraseñas nuevas no coinciden.');
        } elseif ($nueva === $actual) {
            flash('error', 'La nueva contraseña debe ser diferente de la actual.');
        } else {
            $stmt = $pdo->prepare('UPDATE docente SET contrasena = ? WHERE DNIdocente = ?');
            $stmt->execute([password_hash($nueva, PASSWORD_DEFAULT), docente_id()]);
            session_regenerate_id(true);
            flash('exito', 'Contraseña actualizada correctamente.');
        }
        redirigir('configuracion.php');
    }

    redirigir('configuracion.php');
}

$titulo_pagina = 'Configuración';
include 'includes/header.php';
?>
            <div class="cabecera-pagina">
                <div>
                    <h1>Configuración</h1>
                    <p>Gestione su información personal y su contraseña</p>
                </div>
            </div>

            <div class="grid-2">
                <section class="panel glass">
                    <div class="panel-cabecera">
                        <h2><i class="fas fa-id-card"></i> Información personal</h2>
                    </div>
                    <form method="POST" class="formulario">
                        <?php echo csrf_campo(); ?>
                        <input type="hidden" name="guardar_perfil" value="1">
                        <div class="campo">
                            <label for="dni">DNI</label>
                            <input type="text" id="dni" value="<?php echo e($docente['DNIdocente']); ?>" readonly disabled>
                        </div>
                        <div class="fila-campos">
                            <div class="campo">
                                <label for="nombres">Nombres</label>
                                <input type="text" id="nombres" name="nombres" required maxlength="100" autocomplete="given-name" value="<?php echo e($docente['nombres']); ?>">
                            </div>
                            <div class="campo">
                                <label for="apellidos">Apellidos</label>
                                <input type="text" id="apellidos" name="apellidos" required maxlength="100" autocomplete="family-name" value="<?php echo e($docente['apellidos']); ?>">
                            </div>
                        </div>
                        <div class="campo">
                            <label for="correo">Correo electrónico</label>
                            <input type="email" id="correo" name="correo" required maxlength="100" autocomplete="email" value="<?php echo e($docente['correo']); ?>">
                        </div>
                        <div class="campo">
                            <label for="telefono">Teléfono</label>
                            <input type="tel" id="telefono" name="telefono" maxlength="20" autocomplete="tel" pattern="\+?[0-9 ]{6,20}" value="<?php echo e($docente['telefonos']); ?>">
                            <small class="ayuda">Déjelo vacío para eliminar el teléfono registrado.</small>
                        </div>
                        <div class="botones">
                            <button type="reset" class="btn btn-secundario">Deshacer cambios</button>
                            <button type="submit" class="btn btn-primario"><i class="fas fa-floppy-disk"></i> Guardar</button>
                        </div>
                    </form>
                </section>

                <section class="panel glass<?php echo ($_GET['seccion'] ?? '') === 'contrasena' ? ' resaltado' : ''; ?>" id="contrasena">
                    <div class="panel-cabecera">
                        <h2><i class="fas fa-key"></i> Cambiar contraseña</h2>
                    </div>
                    <form method="POST" class="formulario">
                        <?php echo csrf_campo(); ?>
                        <input type="hidden" name="cambiar_contrasena" value="1">
                        <div class="campo">
                            <label for="contrasena_actual">Contraseña actual</label>
                            <input type="password" id="contrasena_actual" name="contrasena_actual" required autocomplete="current-password"<?php echo ($_GET['seccion'] ?? '') === 'contrasena' ? ' autofocus' : ''; ?>>
                        </div>
                        <div class="campo">
                            <label for="nueva_contrasena">Nueva contraseña</label>
                            <input type="password" id="nueva_contrasena" name="nueva_contrasena" required minlength="8" autocomplete="new-password">
                            <small class="ayuda">Mínimo 8 caracteres.</small>
                        </div>
                        <div class="campo">
                            <label for="confirmar_contrasena">Confirmar nueva contraseña</label>
                            <input type="password" id="confirmar_contrasena" name="confirmar_contrasena" required minlength="8" autocomplete="new-password">
                        </div>
                        <div class="botones">
                            <button type="submit" class="btn btn-primario"><i class="fas fa-lock"></i> Actualizar contraseña</button>
                        </div>
                    </form>
                </section>
            </div>
<?php include 'includes/footer.php'; ?>

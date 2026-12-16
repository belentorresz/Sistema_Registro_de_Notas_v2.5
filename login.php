<?php
require_once 'includes/funciones.php';

if (!empty($_SESSION['docente_id'])) {
    redirigir('dashboard.php');
}

$error = '';
$usuario = '';

// Bloqueo temporal tras varios intentos fallidos
$espera = max(0, ($_SESSION['login_bloqueo'] ?? 0) - time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $contrasena = (string) ($_POST['contrasena'] ?? '');

    if (!csrf_valido()) {
        $error = 'La página expiró. Vuelva a intentarlo.';
    } elseif ($espera > 0) {
        $error = 'Demasiados intentos fallidos. Espere ' . $espera . ' segundos.';
    } elseif ($usuario === '' || $contrasena === '') {
        $error = 'Ingrese su usuario y contraseña.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM docente WHERE DNIdocente = ?');
        $stmt->execute([$usuario]);
        $docente = $stmt->fetch();

        if ($docente && password_verify($contrasena, (string) $docente['contrasena'])) {
            session_regenerate_id(true);
            unset($_SESSION['login_intentos'], $_SESSION['login_bloqueo']);
            $_SESSION['docente_id'] = $docente['DNIdocente'];
            $_SESSION['docente_nombres'] = $docente['nombres'];
            $_SESSION['docente_apellidos'] = $docente['apellidos'];

            if (password_needs_rehash($docente['contrasena'], PASSWORD_DEFAULT)) {
                $stmt = $pdo->prepare('UPDATE docente SET contrasena = ? WHERE DNIdocente = ?');
                $stmt->execute([password_hash($contrasena, PASSWORD_DEFAULT), $docente['DNIdocente']]);
            }
            redirigir('dashboard.php');
        }

        $_SESSION['login_intentos'] = ($_SESSION['login_intentos'] ?? 0) + 1;
        if ($_SESSION['login_intentos'] >= 5) {
            $_SESSION['login_bloqueo'] = time() + 60;
            $_SESSION['login_intentos'] = 0;
        }
        $error = 'Usuario o contraseña incorrectos.';
    }
}

$titulo_pagina = 'Iniciar sesión';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <?php include 'includes/head.php'; ?>
</head>
<body class="publico">
    <div class="fondo" aria-hidden="true">
        <span class="mancha mancha-1"></span>
        <span class="mancha mancha-2"></span>
        <span class="mancha mancha-3"></span>
    </div>

    <div class="tema-flotante"><?php include 'includes/boton_tema.php'; ?></div>

    <main class="acceso">
        <section class="acceso-tarjeta glass">
            <div class="acceso-cabecera">
                <img src="img/logo.png" alt="Logo de <?php echo e(NOMBRE_INSTITUCION); ?>" class="acceso-logo">
                <h1>Acceso al sistema</h1>
                <p><?php echo e(NOMBRE_INSTITUCION); ?> - Plataforma de gestión académica</p>
            </div>

            <?php if ($error): ?>
                <div class="alerta alerta-error" role="alert">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?php echo e($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="formulario">
                <?php echo csrf_campo(); ?>
                <div class="campo">
                    <label for="usuario">Usuario (DNI)</label>
                    <div class="campo-icono">
                        <i class="fas fa-user"></i>
                        <input type="text" id="usuario" name="usuario" required maxlength="8"
                               autocomplete="username" placeholder="Ingrese su usuario" value="<?php echo e($usuario); ?>">
                    </div>
                </div>

                <div class="campo">
                    <label for="contrasena">Contraseña</label>
                    <div class="campo-icono">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="contrasena" name="contrasena" required
                               autocomplete="current-password" placeholder="Ingrese su contraseña">
                        <button type="button" class="ver-clave" data-ver-clave="contrasena" aria-label="Mostrar contraseña">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primario btn-bloque">
                    <i class="fas fa-right-to-bracket"></i> Iniciar sesión
                </button>
            </form>

            <div class="demo">
                <div class="demo-titulo">
                    <i class="fas fa-circle-info"></i>
                    <span>Acceso de prueba</span>
                </div>
                <div class="demo-fila">
                    <span>Usuario</span>
                    <code>demo</code>
                    <button type="button" class="btn-icono" data-copiar="demo" aria-label="Copiar usuario"><i class="fas fa-copy"></i></button>
                </div>
                <div class="demo-fila">
                    <span>Contraseña</span>
                    <code>password</code>
                    <button type="button" class="btn-icono" data-copiar="password" aria-label="Copiar contraseña"><i class="fas fa-copy"></i></button>
                </div>
            </div>

            <p class="acceso-pie">
                <a href="index.php"><i class="fas fa-arrow-left"></i> Volver al inicio</a>
                <span>¿Olvidó su contraseña? Solicítela al administrador.</span>
            </p>
        </section>
    </main>

    <script src="js/script.js?v=8"></script>
</body>
</html>

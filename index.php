<?php
require_once 'includes/funciones.php';

if (!empty($_SESSION['docente_id'])) {
    redirigir('dashboard.php');
}
$titulo_pagina = 'Bienvenido';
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

    <div class="portada">
        <header class="portada-cabecera glass">
            <span class="marca">
                <img src="img/logo.png" alt="" class="marca-logo">
                <span class="marca-texto">
                    <strong><?php echo e(NOMBRE_INSTITUCION); ?></strong>
                    <small><?php echo e(NOMBRE_SISTEMA); ?></small>
                </span>
            </span>
            <div class="acciones">
                <?php include 'includes/boton_tema.php'; ?>
                <a href="login.php" class="btn btn-primario btn-sm">
                    <i class="fas fa-right-to-bracket"></i> Ingresar
                </a>
            </div>
        </header>

        <main class="portada-principal">
            <section class="portada-hero">
                <span class="etiqueta"><i class="fas fa-graduation-cap"></i> Gestión académica</span>
                <h1>Registro de notas claro, rápido y ordenado</h1>
                <p>Registra calificaciones por sesión y por examen, evalúa con listas de cotejo y obtén reportes listos para Excel o impresión.</p>
                <a href="login.php" class="btn btn-primario btn-lg">
                    <i class="fas fa-right-to-bracket"></i> Acceder al sistema
                </a>
            </section>

            <section class="portada-tarjetas">
                <article class="tarjeta glass">
                    <span class="tarjeta-icono"><i class="fas fa-chart-line"></i></span>
                    <h3>Seguimiento académico</h3>
                    <p>Promedios por sesión, por examen y final de cada estudiante.</p>
                </article>
                <article class="tarjeta glass">
                    <span class="tarjeta-icono"><i class="fas fa-list-check"></i></span>
                    <h3>Listas de cotejo</h3>
                    <p>Criterios propios por sesión, con avance por estudiante.</p>
                </article>
                <article class="tarjeta glass">
                    <span class="tarjeta-icono"><i class="fas fa-file-export"></i></span>
                    <h3>Reportes</h3>
                    <p>Exportación a Excel e impresión o guardado en PDF.</p>
                </article>
            </section>
        </main>

        <footer class="pie">
            <p>&copy; <?php echo date('Y'); ?> <?php echo e(NOMBRE_INSTITUCION); ?>. Todos los derechos reservados.</p>
        </footer>
    </div>

    <script src="js/script.js?v=8"></script>
</body>
</html>

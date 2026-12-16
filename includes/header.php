<?php
// Inicio del diseño de las páginas internas. Requiere $titulo_pagina.
requerir_login();
$pagina_actual = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <?php include __DIR__ . '/head.php'; ?>
</head>
<body class="app">
    <div class="fondo" aria-hidden="true">
        <span class="mancha mancha-1"></span>
        <span class="mancha mancha-2"></span>
        <span class="mancha mancha-3"></span>
    </div>

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="principal">
        <header class="topbar glass">
            <div class="topbar-izq">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">
                    <i class="fas fa-bars"></i>
                </button>
                <nav class="migas" aria-label="Ubicación">
                    <?php if ($grupo_activo !== null && $menu[$grupo_activo]['titulo'] !== ($titulo_pagina ?? '')): ?>
                        <span class="migas-seccion"><i class="fas <?php echo $menu[$grupo_activo]['icono']; ?>"></i> <?php echo e($menu[$grupo_activo]['titulo']); ?></span>
                        <i class="fas fa-chevron-right migas-sep"></i>
                    <?php endif; ?>
                    <span class="migas-actual"><?php echo e($titulo_pagina ?? ''); ?></span>
                </nav>
            </div>
            <div class="topbar-der">
                <span class="fecha-hoy" data-fecha-hoy></span>
                <?php include __DIR__ . '/boton_tema.php'; ?>
                <a href="configuracion.php" class="usuario" title="Mi cuenta">
                    <span class="usuario-avatar"><?php echo e(mb_strtoupper(mb_substr($_SESSION['docente_nombres'] ?? 'D', 0, 1, 'UTF-8'), 'UTF-8')); ?></span>
                </a>
            </div>
        </header>

        <main class="contenido">
            <?php foreach (obtener_flash() as $aviso): ?>
                <div class="alerta alerta-<?php echo e($aviso['tipo']); ?>" role="status">
                    <i class="fas <?php echo $aviso['tipo'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'; ?>"></i>
                    <span><?php echo e($aviso['mensaje']); ?></span>
                    <button type="button" class="alerta-cerrar" aria-label="Cerrar aviso"><i class="fas fa-xmark"></i></button>
                </div>
            <?php endforeach; ?>

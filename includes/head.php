<?php
// Etiquetas comunes del <head>. Requiere $titulo_pagina.
?>
<meta charset="UTF-8">
<script>
    (function () {
        var tema = 'light';
        try { if (localStorage.getItem('tema') === 'dark') tema = 'dark'; } catch (e) {}
        document.documentElement.setAttribute('data-theme', tema);
    })();
</script>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#1e3a8a">
<title><?php echo e(($titulo_pagina ?? 'Inicio') . ' - ' . NOMBRE_INSTITUCION); ?></title>
<link rel="icon" type="image/png" href="img/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/style.css?v=8">

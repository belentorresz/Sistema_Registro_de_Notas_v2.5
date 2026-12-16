        </main>

        <footer class="pie">
            <p>&copy; <?php echo date('Y'); ?> <?php echo e(NOMBRE_INSTITUCION); ?> - <?php echo e(NOMBRE_SISTEMA); ?></p>
        </footer>
    </div>

    <?php foreach ($scripts_pagina ?? [] as $script): ?>
    <script src="<?php echo e($script); ?>"></script>
    <?php endforeach; ?>
    <script src="js/script.js?v=8"></script>
</body>
</html>

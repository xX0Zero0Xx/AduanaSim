<div class="aduana-module-view">
    <div class="aduana-module-view__heading"><div><span class="aduana-eyebrow aduana-eyebrow--muted">ADMINISTRACIÓN · ACCESO</span><h3>Disponibilidad de módulos</h3><p>Activa o desactiva COVE y DODA para capturistas que aún no han completado un pedimento validado.</p></div></div>
    <?php if(session('status')): ?><div class="aduana-alert aduana-alert--ok"><?php echo e(session('status')); ?></div><?php endif; ?>
    <div class="aduana-choice-grid">
        <?php $__currentLoopData = ['cove' => 'COVE', 'doda' => 'DODA']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <article class="aduana-choice-card">
                <span class="aduana-module-card__kicker">MÓDULO DE CAPTURA</span>
                <h4><?php echo e($label); ?></h4>
                <p>Disponibilidad para cuentas capturista que todavía no tengan un pedimento validado.</p>
                <strong class="aduana-status"><?php echo e($moduleSettings[$key] ? 'Activo' : 'Desactivado'); ?></strong>
                <form method="POST" action="<?php echo e(route('admin.modulos.update', $key)); ?>" style="margin-top:1rem">
                    <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                    <input type="hidden" name="enabled" value="<?php echo e($moduleSettings[$key] ? 0 : 1); ?>">
                    <button class="aduana-btn <?php echo e($moduleSettings[$key] ? '' : 'aduana-btn--primary'); ?>" type="submit"><?php echo e($moduleSettings[$key] ? 'Desactivar' : 'Activar'); ?></button>
                </form>
            </article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</div>
<?php /**PATH C:\Users\lenovo\OneDrive\Escritorio\MAMADASIM 2\AduanaSim\resources\views/dashboard/partials/roles/admin/modulos.blade.php ENDPATH**/ ?>
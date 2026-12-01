<div class="aduana-module-view">
    <div class="aduana-module-view__heading"><div><span class="aduana-eyebrow aduana-eyebrow--muted">AUDITORÍA · EVENTOS</span><h3>Actividad del sistema</h3><p>Accesos, cambios de usuarios y movimientos de documentos con responsable, hora y módulo.</p></div></div>
    <?php if($events->isEmpty()): ?>
        <div class="aduana-empty-state"><strong>Aún no hay actividad registrada</strong><p>Los accesos y cambios aparecerán en esta bitácora.</p></div>
    <?php else: ?>
        <div class="aduana-table-wrap"><table class="aduana-table"><thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Módulo</th><th>Acción / detalle</th></tr></thead><tbody>
            <?php $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><?php echo e($event['created_at']?->format('d/m/Y H:i:s')); ?></td><td><strong><?php echo e($event['user']); ?></strong></td><td><?php echo e($event['module']); ?></td><td><?php echo e($event['description']); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody></table></div>
    <?php endif; ?>
</div>
<?php /**PATH C:\Users\lenovo\OneDrive\Escritorio\MAMADASIM 2\AduanaSim\resources\views/dashboard/partials/roles/admin/actividad.blade.php ENDPATH**/ ?>
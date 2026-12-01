<div class="aduana-module-view">
    <div class="aduana-module-view__heading"><div><span class="aduana-eyebrow aduana-eyebrow--muted">DOCUMENTACIÓN · PDF</span><h3>Catálogos y documentos</h3><p>Archivos PDF de referencia incluidos en la carpeta Documentacion.</p></div></div>
    <?php if($files->isEmpty()): ?>
        <div class="aduana-empty-state"><strong>No hay PDF disponibles</strong><p>Agrega los documentos de catálogo a Documentacion para mostrarlos aquí.</p></div>
    <?php else: ?>
        <div class="aduana-table-wrap"><table class="aduana-table"><thead><tr><th>Documento PDF</th><th>Carpeta</th><th></th></tr></thead><tbody>
            <?php $__currentLoopData = $files; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $file): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><strong><?php echo e($file['name']); ?></strong></td><td><?php echo e(dirname($file['path']) === '.' ? 'Documentacion' : 'Documentacion/'.dirname($file['path'])); ?></td><td><a class="aduana-link" href="<?php echo e($file['url']); ?>">Abrir aquí</a></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody></table></div>
    <?php endif; ?>
</div>
<?php /**PATH C:\Users\lenovo\OneDrive\Escritorio\MAMADASIM 2\AduanaSim\resources\views/dashboard/partials/roles/admin/catalogos.blade.php ENDPATH**/ ?>
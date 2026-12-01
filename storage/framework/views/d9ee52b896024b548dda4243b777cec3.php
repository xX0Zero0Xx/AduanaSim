<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
    <section class="aduana-module-view">
        <a href="<?php echo e(route('dashboard', ['tab' => 'pendientes'])); ?>">← Por revisar</a>
        <h3>Historial de pedimentos de <?php echo e($usuario->name); ?></h3>
        <?php echo $__env->make('capturista.partials.flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <table class="aduana-table"><thead><tr><th>Folio</th><th>Estado</th><th>Actualizado</th><th>Acción</th></tr></thead>
        <tbody><?php $__empty_1 = true; $__currentLoopData = $pedimentos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pedimento): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr><td><a href="<?php echo e(route('agente.revisiones.show', ['pedimento', $pedimento])); ?>"><?php echo e($pedimento->folio); ?></a>
                    <?php $__currentLoopData = $pedimento->aiDocuments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $archivo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div><a href="<?php echo e(route('agente.validaciones.file', $archivo)); ?>"><?php echo e($archivo->original_name); ?></a></div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </td>
                <td><?php echo e($pedimento->etiquetaEstatus()); ?></td><td><?php echo e($pedimento->updated_at?->format('d/m/Y H:i')); ?></td>
                <td><?php if($pedimento->estatus === 'enviado'): ?>
                    <form method="POST" action="<?php echo e(route('agente.revisiones.validar', ['pedimento', $pedimento])); ?>">
                        <?php echo csrf_field(); ?> <button class="aduana-btn aduana-btn--primary">Validar con IA</button>
                    </form>
                <?php endif; ?></td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="4">Todavía no hay pedimentos.</td></tr><?php endif; ?></tbody></table>
        <?php echo e($pedimentos->links()); ?>

    </section>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php /**PATH C:\Users\lenovo\OneDrive\Escritorio\MAMADASIM 2\AduanaSim\resources\views/agente/usuarios/historial.blade.php ENDPATH**/ ?>
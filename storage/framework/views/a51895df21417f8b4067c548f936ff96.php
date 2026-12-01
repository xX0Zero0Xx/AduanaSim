<h3>Validador de IA</h3>
<p>Envía un PDF de práctica a Gemini para revisar tu captura antes de enviarla al agente.</p>
<?php echo $__env->make('capturista.partials.flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<form class="aduana-form-stack" method="POST" enctype="multipart/form-data" action="<?php echo e(route('capturista.ia')); ?>">
    <?php echo csrf_field(); ?>
    <label>Tipo de documento
        <select class="aduana-input" name="tipo">
            <?php $__currentLoopData = ['pedimento' => 'Pedimento', 'cove' => 'COVE', 'doda' => 'DODA']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tipo => $nombre): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($tipo); ?>" <?php if(old('tipo') === $tipo): echo 'selected'; endif; ?>><?php echo e($nombre); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </label>
    <label>Archivo PDF (máximo 5 MB)
        <input class="aduana-input" type="file" name="archivo" accept="application/pdf" required>
    </label>
    <button class="aduana-btn aduana-btn--primary">Validar archivo</button>
</form>
<?php if($resultado = session('dictamen')): ?>
    <section role="status"><h4><?php echo e($resultado['valido'] ? 'Revisión favorable' : 'Requiere correcciones'); ?></h4>
        <p><?php echo e($resultado['observaciones']); ?></p></section>
<?php endif; ?>

<details class="aduana-module-card"><summary>Adjuntar evidencia para el agente</summary>
    <?php echo $__env->make('dashboard.partials.modulo-ia.adjuntos', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</details>
<?php /**PATH C:\Users\lenovo\OneDrive\Escritorio\MAMADASIM 2\AduanaSim\resources\views/dashboard/partials/modulo-ia/index.blade.php ENDPATH**/ ?>
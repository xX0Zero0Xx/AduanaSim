
<div class="aduana-module-view">
    <div class="aduana-module-view__heading"><div><span class="aduana-eyebrow aduana-eyebrow--muted">CAPTURA · REVISIÓN ASISTIDA</span><h3>Validador de IA</h3><p>Adjunta el PDF o la imagen correspondiente a un pedimento enviado. El agente la analizará con IA antes de decidir la validación.</p></div></div>
    <?php if(session('status')): ?><div class="aduana-alert aduana-alert--ok"><?php echo e(session('status')); ?></div><?php endif; ?>
    <?php if(session('error')): ?><div class="aduana-alert aduana-alert--danger"><?php echo e(session('error')); ?></div><?php endif; ?>
    <?php if($errors->any()): ?><div class="aduana-alert aduana-alert--danger"><ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div><?php endif; ?>
    <?php if($capturistaPedimentos->isEmpty()): ?>
        <div class="aduana-empty-state"><strong>No tienes pedimentos enviados</strong><p>Envía un pedimento a validación para poder adjuntar su archivo de referencia.</p><a class="aduana-btn aduana-btn--primary" href="<?php echo e(route('capturista.pedimentos.index')); ?>">Ver mis pedimentos</a></div>
    <?php else: ?>
        <form method="POST" action="<?php echo e(route('capturista.validador-ia.store')); ?>" enctype="multipart/form-data" class="aduana-form-stack" style="max-width:720px">
            <?php echo csrf_field(); ?>
            <div><label class="aduana-label" for="pedimento_id">Pedimento enviado</label><select class="aduana-input" name="pedimento_id" id="pedimento_id" required><option value="">Selecciona un folio</option><?php $__currentLoopData = $capturistaPedimentos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pedimento): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($pedimento->id); ?>" <?php if(old('pedimento_id') == $pedimento->id): echo 'selected'; endif; ?>><?php echo e($pedimento->folio); ?> · <?php echo e(ucfirst($pedimento->tipo)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
            <div><label class="aduana-label" for="archivo">Archivo de referencia (PDF, JPG o PNG; máximo 15 MB)</label><input class="aduana-input" type="file" name="archivo" id="archivo" accept="application/pdf,image/jpeg,image/png" required></div>
            <button class="aduana-btn aduana-btn--primary" type="submit">Enviar archivo al agente</button>
        </form>
    <?php endif; ?>
    <div style="margin-top:1.5rem"><h4>Archivos enviados</h4>
        <?php if($capturistaAiDocuments->isEmpty()): ?><p>Aún no has adjuntado archivos.</p>
        <?php else: ?> <div class="aduana-table-wrap"><table class="aduana-table"><thead><tr><th>Archivo</th><th>Pedimento</th><th>Estado</th><th>Fecha</th></tr></thead><tbody><?php $__currentLoopData = $capturistaAiDocuments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $archivo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><?php echo e($archivo->original_name); ?><?php if($archivo->analysis): ?><details style="margin-top:.4rem"><summary class="aduana-link">Ver análisis</summary><div style="white-space:pre-wrap;margin-top:.4rem"><?php echo e($archivo->analysis); ?></div></details><?php endif; ?></td><td><?php echo e($archivo->pedimento?->folio ?? '—'); ?></td><td><?php echo e($archivo->analyzed_at ? 'Analizado' : 'Pendiente de análisis'); ?></td><td><?php echo e($archivo->created_at?->format('d/m/Y H:i')); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody></table></div><?php endif; ?>
    </div>
    <p class="text-xs text-slate-500" style="margin-top:1rem">La IA brinda apoyo académico. Su análisis no sustituye la revisión del agente ni representa una validación oficial.</p>
</div>
<?php /**PATH C:\Users\lenovo\OneDrive\Escritorio\MAMADASIM 2\AduanaSim\resources\views/dashboard/partials/modulo-ia/adjuntos.blade.php ENDPATH**/ ?>
<section class="aduana-role-home">
    <div class="aduana-home__intro">
        <div>
            <span class="aduana-eyebrow aduana-eyebrow--muted">VISTA GENERAL · CAPTURISTA</span>
            <h3>Tu espacio de prácticas</h3>
            <p>Elabora documentos, guarda avances como borrador y envía tus ejercicios al agente para su validación académica.</p>
        </div>
    </div>

    <div class="aduana-stat-grid aduana-stat-grid--three">
        <article class="aduana-stat-card">
            <span class="aduana-stat-card__label">Mis borradores</span>
            <strong><?php echo e($stats['borradores'] ?? 0); ?></strong>
            <small>Documentos en elaboración</small>
        </article>
        <article class="aduana-stat-card">
            <span class="aduana-stat-card__label">En validación</span>
            <strong><?php echo e($stats['enviados'] ?? 0); ?></strong>
            <small>En espera de revisión</small>
        </article>
        <article class="aduana-stat-card">
            <span class="aduana-stat-card__label">Documentos validados</span>
            <strong><?php echo e($stats['validados'] ?? 0); ?></strong>
            <small>Ejercicios revisados</small>
        </article>
    </div>

    <div class="aduana-role-section-title">
        <div>
            <h4>Crear un documento</h4>
            <p>Selecciona el tipo de documento que deseas preparar.</p>
        </div>
    </div>

    <div class="aduana-module-grid">
        <article class="aduana-module-card">
            <div class="aduana-module-card__icon aduana-module-card__icon--navy">▤</div>
            <span class="aduana-module-card__kicker">DOCUMENTACIÓN ADUANERA</span>
            <h4>Pedimentos</h4>
            <p>Práctica de pedimentos tradicionales y simplificados.</p>
            <a href="<?php echo e(route('capturista.pedimentos.index')); ?>" class="aduana-text-action">Abrir módulo <span>→</span></a>
        </article>
        <article class="aduana-module-card">
            <div class="aduana-module-card__icon aduana-module-card__icon--teal">▧</div>
            <span class="aduana-module-card__kicker">COMPROBANTE DE VALOR</span>
            <h4>Cove</h4>
            <p>Captura datos de valor y relaciónalos con un pedimento.</p>
            <?php if($pedimentoCompleto || $modulos['cove']): ?>
            <a href="<?php echo e(route('capturista.coves.index')); ?>" class="aduana-text-action">Abrir módulo <span>→</span></a>
            <?php else: ?>
                <span>Requiere un pedimento validado</span>
            <?php endif; ?>
        </article>
        <article class="aduana-module-card">
            <div class="aduana-module-card__icon aduana-module-card__icon--gold">▦</div>
            <span class="aduana-module-card__kicker">DESPACHO ADUANERO</span>
            <h4>Doda</h4>
            <p>Prepara la información para la representación académica del DODA.</p>
            <?php if($pedimentoCompleto || $modulos['doda']): ?>
            <a href="<?php echo e(route('capturista.dodas.index')); ?>" class="aduana-text-action">Abrir módulo <span>→</span></a>
            <?php else: ?>
                <span>Requiere un pedimento validado</span>
            <?php endif; ?>
        </article>
    </div>

    <div class="aduana-notice">
        <span class="aduana-notice__icon">i</span>
        <div>
        </div>
    </div>
</section>
<?php /**PATH C:\Users\lenovo\OneDrive\Escritorio\MAMADASIM 2\AduanaSim\resources\views/dashboard/partials/roles/capturista/inicio.blade.php ENDPATH**/ ?>
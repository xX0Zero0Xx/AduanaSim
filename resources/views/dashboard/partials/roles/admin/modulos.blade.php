<div class="aduana-module-view">
    <div class="aduana-module-view__heading"><div><span class="aduana-eyebrow aduana-eyebrow--muted">ADMINISTRACIÓN · ACCESO</span><h3>Disponibilidad de módulos</h3><p>Activa o desactiva COVE y DODA para capturistas que aún no han completado un pedimento validado.</p></div></div>
    @if (session('status'))<div class="aduana-alert aduana-alert--ok">{{ session('status') }}</div>@endif
    <div class="aduana-choice-grid">
        @foreach (['cove' => 'COVE', 'doda' => 'DODA'] as $key => $label)
            <article class="aduana-choice-card">
                <span class="aduana-module-card__kicker">MÓDULO DE CAPTURA</span>
                <h4>{{ $label }}</h4>
                <p>Disponibilidad para cuentas capturista que todavía no tengan un pedimento validado.</p>
                <strong class="aduana-status">{{ $moduleSettings[$key] ? 'Activo' : 'Desactivado' }}</strong>
                <form method="POST" action="{{ route('admin.modulos.update', $key) }}" style="margin-top:1rem">
                    @csrf @method('PATCH')
                    <input type="hidden" name="enabled" value="{{ $moduleSettings[$key] ? 0 : 1 }}">
                    <button class="aduana-btn {{ $moduleSettings[$key] ? '' : 'aduana-btn--primary' }}" type="submit">{{ $moduleSettings[$key] ? 'Desactivar' : 'Activar' }}</button>
                </form>
            </article>
        @endforeach
    </div>
</div>

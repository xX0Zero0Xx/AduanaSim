<h3>Acceso a COVE y DODA</h3>
<p>Esta configuración aplica a capturistas que aún no tienen un pedimento validado.</p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@foreach ($modulos as $nombre => $activo)
    <form method="POST" action="{{ route('admin.modulos.update', $nombre) }}" class="aduana-module-card">
        @csrf @method('PUT')
        <h4>{{ strtoupper($nombre) }} · {{ $activo ? 'Activo' : 'Inactivo' }}</h4>
        <button class="aduana-btn" name="activo" value="1" @disabled($activo)>Activar</button>
        <button class="aduana-btn" name="activo" value="0" @disabled(! $activo)>Desactivar</button>
    </form>
@endforeach

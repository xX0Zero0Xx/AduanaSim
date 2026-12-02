<h3>Validador de IA</h3>
<p>Envía un PDF de práctica a Gemini para revisar tu captura antes de enviarla al agente.</p>
@include('capturista.partials.flash')
<form class="aduana-form-stack" method="POST" enctype="multipart/form-data" action="{{ route('capturista.ia') }}">
    @csrf
    <label>Tipo de documento
        <select class="aduana-input" name="tipo">
            @foreach (['pedimento' => 'Pedimento', 'cove' => 'COVE', 'doda' => 'DODA'] as $tipo => $nombre)
                <option value="{{ $tipo }}" @selected(old('tipo') === $tipo)>{{ $nombre }}</option>
            @endforeach
        </select>
    </label>
    <label>Archivo PDF (máximo 5 MB)
        <input class="aduana-input" type="file" name="archivo" accept="application/pdf" required>
    </label>
    <button class="aduana-btn aduana-btn--primary">Validar archivo</button>
</form>
@if ($resultado = session('dictamen'))
    <section role="status"><h4>{{ $resultado['valido'] ? 'Revisión favorable' : 'Requiere correcciones' }}</h4>
        <p>{{ $resultado['observaciones'] }}</p></section>
@endif

<details class="aduana-module-card"><summary>Adjuntar evidencia para el agente</summary>
    @include('dashboard.partials.modulo-ia.adjuntos')
</details>

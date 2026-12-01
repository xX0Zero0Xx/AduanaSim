
<div class="aduana-module-view">
    <div class="aduana-module-view__heading"><div><span class="aduana-eyebrow aduana-eyebrow--muted">CAPTURA · REVISIÓN ASISTIDA</span><h3>Validador de IA</h3><p>Adjunta el PDF o la imagen correspondiente a un pedimento enviado. El agente la analizará con IA antes de decidir la validación.</p></div></div>
    @if (session('status'))<div class="aduana-alert aduana-alert--ok">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="aduana-alert aduana-alert--danger">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="aduana-alert aduana-alert--danger"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if ($capturistaPedimentos->isEmpty())
        <div class="aduana-empty-state"><strong>No tienes pedimentos enviados</strong><p>Envía un pedimento a validación para poder adjuntar su archivo de referencia.</p><a class="aduana-btn aduana-btn--primary" href="{{ route('capturista.pedimentos.index') }}">Ver mis pedimentos</a></div>
    @else
        <form method="POST" action="{{ route('capturista.validador-ia.store') }}" enctype="multipart/form-data" class="aduana-form-stack" style="max-width:720px">
            @csrf
            <div><label class="aduana-label" for="pedimento_id">Pedimento enviado</label><select class="aduana-input" name="pedimento_id" id="pedimento_id" required><option value="">Selecciona un folio</option>@foreach ($capturistaPedimentos as $pedimento)<option value="{{ $pedimento->id }}" @selected(old('pedimento_id') == $pedimento->id)>{{ $pedimento->folio }} · {{ ucfirst($pedimento->tipo) }}</option>@endforeach</select></div>
            <div><label class="aduana-label" for="archivo">Archivo de referencia (PDF, JPG o PNG; máximo 15 MB)</label><input class="aduana-input" type="file" name="archivo" id="archivo" accept="application/pdf,image/jpeg,image/png" required></div>
            <button class="aduana-btn aduana-btn--primary" type="submit">Enviar archivo al agente</button>
        </form>
    @endif
    <div style="margin-top:1.5rem"><h4>Archivos enviados</h4>
        @if ($capturistaAiDocuments->isEmpty())<p>Aún no has adjuntado archivos.</p>
        @else <div class="aduana-table-wrap"><table class="aduana-table"><thead><tr><th>Archivo</th><th>Pedimento</th><th>Estado</th><th>Fecha</th></tr></thead><tbody>@foreach ($capturistaAiDocuments as $archivo)<tr><td>{{ $archivo->original_name }}@if($archivo->analysis)<details style="margin-top:.4rem"><summary class="aduana-link">Ver análisis</summary><div style="white-space:pre-wrap;margin-top:.4rem">{{ $archivo->analysis }}</div></details>@endif</td><td>{{ $archivo->pedimento?->folio ?? '—' }}</td><td>{{ $archivo->analyzed_at ? 'Analizado' : 'Pendiente de análisis' }}</td><td>{{ $archivo->created_at?->format('d/m/Y H:i') }}</td></tr>@endforeach</tbody></table></div>@endif
    </div>
    <p class="text-xs text-slate-500" style="margin-top:1rem">La IA brinda apoyo académico. Su análisis no sustituye la revisión del agente ni representa una validación oficial.</p>
</div>

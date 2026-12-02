<x-app-layout>
    <div class="aduana-dashboard"><section class="aduana-module-view">
        <div class="aduana-module-view__heading"><div><span class="aduana-eyebrow aduana-eyebrow--muted">HISTORIAL DEL CAPTURISTA</span><h3>{{ $usuario->name }}</h3><p>{{ $usuario->departamento?->clave ?? 'Sin departamento' }} · {{ $usuario->email }}</p></div><a href="{{ route('dashboard', ['tab' => 'usuarios']) }}" class="aduana-btn aduana-btn--ghost">← Volver</a></div>
        @if (session('status'))<div class="aduana-alert aduana-alert--ok">{{ session('status') }}</div>@endif
        @if (session('error'))<div class="aduana-alert aduana-alert--danger">{{ session('error') }}</div>@endif
        @if ($pedimentos->isEmpty())
            <div class="aduana-empty-state"><strong>Sin pedimentos</strong><p>Este capturista aún no ha formado pedimentos.</p></div>
        @else
            @foreach ($pedimentos as $pedimento)
                <article class="aduana-choice-card" style="margin-bottom:1rem">
                    <div style="display:flex;gap:1rem;justify-content:space-between;flex-wrap:wrap;align-items:center"><div><span class="aduana-module-card__kicker">{{ ucfirst($pedimento->tipo) }} · {{ $pedimento->etiquetaEstatus() }}</span><h4>{{ $pedimento->folio }}</h4><p>{{ $pedimento->created_at?->format('d/m/Y H:i') }} · {{ $pedimento->partidas->count() }} partida(s)</p></div><a class="aduana-btn" href="{{ route('agente.revisiones.show', ['pedimento', $pedimento->id]) }}">Abrir pedimento</a></div>
                    @if ($pedimento->aiDocuments->isNotEmpty())
                        <div class="aduana-table-wrap" style="margin-top:1rem"><table class="aduana-table"><thead><tr><th>Archivo</th><th>Estado</th><th>Análisis</th><th>Acción</th></tr></thead><tbody>
                            @foreach ($pedimento->aiDocuments as $archivo)
                                <tr><td><a class="aduana-link" href="{{ route('agente.validaciones.file',$archivo) }}">{{ $archivo->original_name }}</a></td><td>{{ $archivo->analyzed_at ? 'Analizado' : 'Pendiente' }}</td><td>@if($archivo->analysis)<details><summary>Ver análisis</summary><div style="white-space:pre-wrap;margin-top:.5rem">{{ $archivo->analysis }}</div></details>@else — @endif</td><td>@if($pedimento->estatus === 'enviado')<form method="POST" action="{{ route('agente.validaciones.analyze', $archivo) }}">@csrf<button class="aduana-btn aduana-btn--primary" type="submit">Validar con IA</button></form>@else — @endif</td></tr>
                            @endforeach
                        </tbody></table></div>
                    @else
                        <p style="margin-top:.8rem">No se adjuntó archivo para análisis de IA.</p>
                    @endif
                </article>
            @endforeach
        @endif
    </section></div>
</x-app-layout>

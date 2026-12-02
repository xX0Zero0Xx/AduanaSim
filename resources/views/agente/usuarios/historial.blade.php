<x-app-layout>
    <section class="aduana-module-view">
        <a href="{{ route('dashboard', ['tab' => 'pendientes']) }}">← Por revisar</a>
        <h3>Historial de pedimentos de {{ $usuario->name }}</h3>
        @include('capturista.partials.flash')
        <table class="aduana-table"><thead><tr><th>Folio</th><th>Estado</th><th>Actualizado</th><th>Acción</th></tr></thead>
        <tbody>@forelse ($pedimentos as $pedimento)
            <tr><td><a href="{{ route('agente.revisiones.show', ['pedimento', $pedimento]) }}">{{ $pedimento->folio }}</a>
                    @foreach ($pedimento->aiDocuments as $archivo)
                        <div><a href="{{ route('agente.validaciones.file', $archivo) }}">{{ $archivo->original_name }}</a></div>
                    @endforeach
                </td>
                <td>{{ $pedimento->etiquetaEstatus() }}</td><td>{{ $pedimento->updated_at?->format('d/m/Y H:i') }}</td>
                <td>@if ($pedimento->estatus === 'enviado')
                    <form method="POST" action="{{ route('agente.revisiones.validar', ['pedimento', $pedimento]) }}">
                        @csrf <button class="aduana-btn aduana-btn--primary">Validar con IA</button>
                    </form>
                @endif</td></tr>
        @empty<tr><td colspan="4">Todavía no hay pedimentos.</td></tr>@endforelse</tbody></table>
        {{ $pedimentos->links() }}
    </section>
</x-app-layout>

<div class="aduana-module-view">
    <div class="aduana-module-view__heading"><div><span class="aduana-eyebrow aduana-eyebrow--muted">AUDITORÍA · EVENTOS</span><h3>Actividad del sistema</h3><p>Accesos, cambios de usuarios y movimientos de documentos con responsable, hora y módulo.</p></div></div>
    @if ($events->isEmpty())
        <div class="aduana-empty-state"><strong>Aún no hay actividad registrada</strong><p>Los accesos y cambios aparecerán en esta bitácora.</p></div>
    @else
        <div class="aduana-table-wrap"><table class="aduana-table"><thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Módulo</th><th>Acción / detalle</th></tr></thead><tbody>
            @foreach ($events as $event)
                <tr><td>{{ $event['created_at']?->format('d/m/Y H:i:s') }}</td><td><strong>{{ $event['user'] }}</strong></td><td>{{ $event['module'] }}</td><td>{{ $event['description'] }}</td></tr>
            @endforeach
        </tbody></table></div>
    @endif
</div>

<h3>Actividad del sistema</h3>
<table class="aduana-table"><thead><tr><th>Fecha y hora (Ciudad de México)</th><th>Usuario</th><th>Módulo</th><th>Acción</th></tr></thead>
<tbody>@forelse ($actividad as $evento)
    <tr><td>{{ \Illuminate\Support\Carbon::parse($evento->fecha)->timezone('America/Mexico_City')->format('d/m/Y H:i:s') }}</td>
        <td>{{ $evento->usuario }}</td><td>{{ $evento->modulo }}</td><td>{{ $evento->accion }}</td></tr>
@empty<tr><td colspan="4">Aún no hay actividad registrada.</td></tr>@endforelse</tbody></table>
{{ $actividad->appends(['tab'=>'auditoria'])->links() }}

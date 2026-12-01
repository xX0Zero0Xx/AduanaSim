<!doctype html><html lang="es"><head><meta charset="utf-8">
<title>{{ $titulo }}</title><style>
body {font: 9pt DejaVu Sans,sans-serif;color:#172e40}
table {width:100%;border-collapse:collapse} th,td {padding:4px;border:1px solid #bccbd1}
th {background:#e0eeee} thead {display:table-header-group}
</style></head><body><h1>{{ $titulo }}</h1>
<table><thead><tr>@foreach($columnas as $campo)<th>{{ ucfirst(str_replace('_',' ', $campo)) }}</th>@endforeach</tr></thead>
<tbody>@forelse($registros as $fila)<tr>@foreach($columnas as $campo)<td>{{ $campo === 'activo' ? ($fila->activo ? 'Sí' : 'No') : $fila->$campo }}</td>@endforeach</tr>
@empty<tr><td colspan="{{ count($columnas) }}">Sin registros cargados.</td></tr>@endforelse</tbody></table></body></html>

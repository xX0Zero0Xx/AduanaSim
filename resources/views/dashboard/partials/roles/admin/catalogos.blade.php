<div class="aduana-module-view">
    <div class="aduana-module-view__heading"><div><span class="aduana-eyebrow aduana-eyebrow--muted">DOCUMENTACIÓN · PDF</span><h3>Catálogos y documentos</h3><p>Archivos PDF de referencia incluidos en la carpeta Documentacion.</p></div></div>
    @if ($files->isEmpty())
        <div class="aduana-empty-state"><strong>No hay PDF disponibles</strong><p>Agrega los documentos de catálogo a Documentacion para mostrarlos aquí.</p></div>
    @else
        <div class="aduana-table-wrap"><table class="aduana-table"><thead><tr><th>Documento PDF</th><th>Carpeta</th><th></th></tr></thead><tbody>
            @foreach ($files as $file)
                <tr><td><strong>{{ $file['name'] }}</strong></td><td>{{ dirname($file['path']) === '.' ? 'Documentacion' : 'Documentacion/'.dirname($file['path']) }}</td><td><a class="aduana-link" href="{{ $file['url'] }}">Abrir aquí</a></td></tr>
            @endforeach
        </tbody></table></div>
    @endif
</div>

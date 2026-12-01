<h3>Catálogos aduaneros</h3>
<ul>@foreach ($catalogos as $clave => $nombre)
    <li><a class="aduana-link" href="{{ route('admin.catalogos.pdf', $clave) }}">{{ $nombre }} (PDF)</a></li>
@endforeach</ul>

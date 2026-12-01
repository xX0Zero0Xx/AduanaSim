<div x-data>
    <button type="button" class="aduana-btn aduana-btn--danger" @click="$refs.confirmacion.showModal()">Eliminar</button>
    <dialog x-ref="confirmacion" class="rounded-xl p-6">
        <h4>{{ $pregunta }}</h4><p>{{ $detalle }}</p>
        <form method="POST" action="{{ $url }}">
            @csrf @method('DELETE')
            <button type="button" class="aduana-btn" @click="$refs.confirmacion.close()">Cancelar</button>
            <button class="aduana-btn aduana-btn--danger">Confirmar eliminación</button>
        </form>
    </dialog>
</div>

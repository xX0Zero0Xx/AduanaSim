
<div class="space-y-6">

    <div>
        <h3 class="text-xl font-semibold text-slate-800">
            Validación asistida por IA
        </h3>

        <p class="mt-2 text-sm text-slate-600">
            Revisa documentos de los capturistas antes de completar la validación.
            Gemini identifica posibles omisiones, inconsistencias y problemas de redacción para apoyar tu revisión.
        </p>
    </div>

    <div class="space-y-5">
        @if ($errors->has('gemini'))
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                {{ $errors->first('gemini') }}
            </div>
        @endif

        @if (session('ia_error'))
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                {{ session('ia_error') }}
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('agente.documentos.analisis-ia') }}"
            class="space-y-5 rounded-xl border border-slate-200 bg-white p-5"
            x-data="{
                documentos: @js($iaDocuments ?? []),
                departamentoId: '',
                capturistaId: '',
                documento: '',
                enviando: false,
                get departamentosDisponibles() {
                    return [...new Map(this.documentos.map((documento) => [
                        documento.departamento_id,
                        { id: documento.departamento_id, nombre: documento.departamento },
                    ])).values()].sort((a, b) => a.nombre.localeCompare(b.nombre));
                },
                get capturistasDisponibles() {
                    return [...new Map(this.documentos
                        .filter((documento) => !this.departamentoId || documento.departamento_id === this.departamentoId)
                        .map((documento) => [
                            documento.capturista_id,
                            { id: documento.capturista_id, nombre: documento.capturista },
                        ])).values()].sort((a, b) => a.nombre.localeCompare(b.nombre));
                },
                get documentosDisponibles() {
                    return this.documentos.filter((documento) =>
                        (!this.departamentoId || documento.departamento_id === this.departamentoId)
                        && (!this.capturistaId || documento.capturista_id === this.capturistaId)
                    );
                },
            }"
            @submit="enviando = true"
        >
            @csrf

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="filtro-departamento" class="block text-sm font-medium text-slate-700">
                        1. Filtrar por departamento
                    </label>
                    <select
                        id="filtro-departamento"
                        x-model="departamentoId"
                        @change="capturistaId = ''; documento = ''"
                        class="mt-2 w-full rounded-lg border-slate-300"
                    >
                        <option value="">Todos los departamentos</option>
                        <template x-for="departamento in departamentosDisponibles" :key="departamento.id">
                            <option :value="departamento.id" x-text="departamento.nombre"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label for="filtro-capturista" class="block text-sm font-medium text-slate-700">
                        2. Filtrar por capturista
                    </label>
                    <select
                        id="filtro-capturista"
                        x-model="capturistaId"
                        @change="documento = ''"
                        :disabled="capturistasDisponibles.length === 0"
                        class="mt-2 w-full rounded-lg border-slate-300 disabled:cursor-not-allowed disabled:bg-slate-100"
                    >
                        <option value="">Todos los capturistas</option>
                        <template x-for="capturista in capturistasDisponibles" :key="capturista.id">
                            <option :value="capturista.id" x-text="capturista.nombre"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div>
                <label for="documento" class="block text-sm font-medium text-slate-700">
                    3. Seleccionar documento enviado
                </label>
                <select
                    id="documento"
                    name="documento"
                    x-model="documento"
                    required
                    :disabled="documentosDisponibles.length === 0"
                    class="mt-2 w-full rounded-lg border-slate-300 disabled:cursor-not-allowed disabled:bg-slate-100"
                >
                    <option value="">Selecciona un Pedimento, COVE o DODA</option>
                    <template x-for="registro in documentosDisponibles" :key="registro.valor">
                        <option :value="registro.valor" x-text="`${registro.tipo} — ${registro.folio} · ${registro.capturista}`"></option>
                    </template>
                </select>
                @error('documento')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p
                    x-show="documentos.length === 0"
                    class="mt-2 rounded-lg bg-slate-50 p-4 text-sm text-slate-600"
                >
                    No hay documentos enviados disponibles para analizar.
                </p>
                <p
                    x-cloak
                    x-show="documentos.length > 0 && documentosDisponibles.length === 0"
                    class="mt-2 text-sm text-slate-600"
                >
                    No hay documentos que coincidan con los filtros seleccionados.
                </p>
            </div>

            <button
                type="submit"
                :disabled="enviando || !documento"
                class="rounded-lg bg-slate-800 px-5 py-2 text-sm font-medium text-white enabled:hover:bg-slate-700 disabled:cursor-not-allowed disabled:bg-slate-300"
            >
                <span x-show="!enviando">Analizar con Gemini</span>
                <span x-cloak x-show="enviando">Analizando documento…</span>
            </button>
        </form>

        @if (session('ia_resultado'))
            @php($resultado = session('ia_resultado'))
            <section aria-labelledby="ia-result-title" class="space-y-4 rounded-xl border border-teal-200 bg-white p-5">
                <div>
                    <h4 id="ia-result-title" class="text-lg font-semibold text-slate-800">
                        Resultado: {{ $resultado['tipo'] }} — {{ $resultado['folio'] }}
                    </h4>
                    <p class="mt-1 text-sm font-medium text-teal-800">
                        {{ str_replace('_', ' ', ucfirst($resultado['analisis']['conclusion'])) }}
                    </p>
                    <p class="mt-2 text-sm text-slate-700">{{ $resultado['analisis']['resumen'] }}</p>
                </div>

                @if (count($resultado['analisis']['hallazgos']) > 0)
                    <ul class="space-y-3">
                        @foreach ($resultado['analisis']['hallazgos'] as $hallazgo)
                            <li class="rounded-lg bg-slate-50 p-4">
                                <p class="font-medium text-slate-800">
                                    {{ $hallazgo['campo'] }} · {{ ucfirst($hallazgo['severidad']) }}
                                </p>
                                <p class="mt-1 text-sm text-slate-700">{{ $hallazgo['detalle'] }}</p>
                                <p class="mt-1 text-sm text-slate-600">Sugerencia: {{ $hallazgo['sugerencia'] }}</p>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
                        No se encontraron hallazgos sugeridos; verifica el documento manualmente antes de decidir.
                    </p>
                @endif
            </section>
        @endif

        <p class="text-xs text-slate-500">
            El resultado es una sugerencia generada por IA. No sustituye las reglas aduaneras ni la decisión final del agente.
        </p>
    </div>
</div>

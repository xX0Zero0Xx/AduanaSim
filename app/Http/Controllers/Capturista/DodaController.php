<?php

namespace App\Http\Controllers\Capturista;

use App\Http\Controllers\Controller;
use App\Models\DocumentEvent;
use App\Models\Doda;
use App\Models\Pedimento;
use App\Support\PdfRuntime;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DodaController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $dodas = Doda::visiblesPara($user)
            ->with(['user:id,name', 'departamento:id,clave,nombre', 'pedimentos:id,folio'])
            ->when($request->estatus, fn ($q, $e) => $q->where('estatus', $e))
            ->when($request->q, fn ($q, $term) => $q->where('folio', 'like', "%{$term}%"))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('capturista.dodas.index', compact('dodas'));
    }

    public function create(): View
    {
        $user = Auth::user();

        return view('capturista.dodas.create', [
            'catalogos' => $this->catalogos(),
            'pedimentos' => Pedimento::visiblesPara($user)
                ->whereIn('estatus', ['borrador', 'enviado', 'validado'])
                ->orderByDesc('id')
                ->limit(80)
                ->get(['id', 'folio', 'nombre_operador', 'estatus']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $send = $request->input('accion') === 'validar';
        $data = $send ? $this->validateDodaForSubmission($request) : $this->validateDoda($request);
        $pedimentoIds = (array) $request->input('pedimento_ids', []);

        $user = Auth::user();
        $doda = DB::transaction(function () use ($data, $pedimentoIds, $send, $user) {
            $doda = Doda::create([
                ...$data,
                'user_id' => $user->id,
                'agente_id' => $user->agente_id,
                'departamento_id' => $user->departamento_id,
                'folio' => Doda::generarFolio(),
                'estatus' => $send ? 'enviado' : 'borrador',
                'enviado_at' => $send ? now() : null,
                'enviado_por' => $send ? $user->id : null,
            ]);

            $doda->pedimentos()->sync(array_filter($pedimentoIds));
            $doda->regenerarCadenas();
            DocumentEvent::create([
                'document_type' => 'doda',
                'document_id' => $doda->id,
                'user_id' => $user->id,
                'action' => $send ? 'submitted' : 'created',
                'from_status' => null,
                'to_status' => $doda->estatus,
            ]);

            return $doda;
        });

        return redirect()
            ->route('capturista.dodas.show', $doda)
            ->with('status', $send
                ? "DODA {$doda->folio} enviado a validación."
                : "DODA {$doda->folio} creado como borrador.");
    }

    public function show(Doda $doda): View
    {
        $this->authorizeVisible($doda);
        $doda->load(['pedimentos', 'user:id,name', 'revisor:id,name']);

        return view('capturista.dodas.show', compact('doda'));
    }

    public function edit(Doda $doda): View|RedirectResponse
    {
        $this->authorizeVisible($doda);

        if (! $doda->puedeEditarse()) {
            return redirect()->route('capturista.dodas.show', $doda)
                ->with('error', 'Solo se pueden editar DODA en borrador o devueltos.');
        }

        $user = Auth::user();
        $doda->load('pedimentos');

        return view('capturista.dodas.edit', [
            'doda' => $doda,
            'catalogos' => $this->catalogos(),
            'pedimentos' => Pedimento::visiblesPara($user)->orderByDesc('id')->limit(80)->get(['id', 'folio', 'nombre_operador', 'estatus']),
        ]);
    }

    public function update(Request $request, Doda $doda): RedirectResponse
    {
        $this->authorizeVisible($doda);

        if (! $doda->puedeEditarse()) {
            return back()->with('error', 'Este DODA ya no puede editarse.');
        }

        $send = $request->input('accion') === 'validar';
        $data = $send ? $this->validateDodaForSubmission($request) : $this->validateDoda($request);
        $pedimentoIds = (array) $request->input('pedimento_ids', []);

        DB::transaction(function () use ($doda, $data, $pedimentoIds, $send) {
            $previousStatus = $doda->estatus;
            $doda->update([
                ...$data,
                'observaciones_revision' => null,
                'estatus' => $send ? 'enviado' : $doda->estatus,
                'enviado_at' => $send ? now() : $doda->enviado_at,
                'enviado_por' => $send ? Auth::id() : $doda->enviado_por,
            ]);
            $doda->pedimentos()->sync(array_filter($pedimentoIds));
            $doda->regenerarCadenas();
            DocumentEvent::create([
                'document_type' => 'doda',
                'document_id' => $doda->id,
                'user_id' => Auth::id(),
                'action' => $send ? 'submitted' : 'updated',
                'from_status' => $previousStatus,
                'to_status' => $doda->estatus,
            ]);
        });

        return redirect()
            ->route('capturista.dodas.show', $doda)
            ->with('status', $send ? 'DODA enviado a validación.' : 'DODA actualizado.');
    }

    public function destroy(Doda $doda): RedirectResponse
    {
        $this->authorizeVisible($doda);

        if ($doda->estatus !== 'borrador') {
            return back()->with('error', 'Solo se pueden eliminar borradores.');
        }

        $folio = $doda->folio;
        $doda->pedimentos()->detach();
        $doda->delete();

        return redirect()
            ->route('capturista.dodas.index')
            ->with('status', "DODA {$folio} eliminado.");
    }

    public function enviar(Doda $doda): RedirectResponse
    {
        $this->authorizeVisible($doda);

        if (! $doda->puedeEnviarse()) {
            return back()->with('error', 'Este DODA no puede enviarse a validación.');
        }

        if ($doda->pedimentos()->count() === 0) {
            return back()->withErrors(['validacion' => 'Asocia al menos un pedimento antes de enviar.']);
        }
        $missing = $this->missingRequiredDodaFields($doda);
        if ($missing !== []) {
            return back()->withErrors(['validacion' => 'Completa antes de enviar: '.implode(', ', $missing)]);
        }

        DB::transaction(function () use ($doda) {
            $doda->update([
                'estatus' => 'enviado',
                'enviado_at' => now(),
                'enviado_por' => Auth::id(),
                'observaciones_revision' => null,
            ]);
            DocumentEvent::create([
                'document_type' => 'doda',
                'document_id' => $doda->id,
                'user_id' => Auth::id(),
                'action' => 'submitted',
                'from_status' => 'borrador',
                'to_status' => 'enviado',
            ]);
        });

        return back()->with('status', "DODA {$doda->folio} enviado a validación.");
    }

    public function pdf(Doda $doda): Response
    {
        $this->authorizeVisible($doda);
        PdfRuntime::assertAvailable();
        $doda->load(['pedimentos', 'user']);

        $pdf = Pdf::loadView('pdf.doda', ['doda' => $doda])
            ->setPaper('letter', 'portrait');

        return $pdf->stream("doda-{$doda->folio}.pdf");
    }

    private function validateDoda(Request $request): array
    {
        $data = $request->validate([
            'aduana_clave' => ['nullable', 'string', 'max:10'],
            'patente' => ['nullable', 'string', 'max:20'],
            'numero_operacion' => ['nullable', 'string', 'max:40'],
            'fecha_operacion' => ['nullable', 'date'],
            'medio_transporte_clave' => ['nullable', 'string', 'max:10'],
            'placa_o_identificacion' => ['nullable', 'string', 'max:80'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'pedimento_ids' => ['nullable', 'array'],
            'pedimento_ids.*' => ['integer', 'exists:pedimentos,id'],
        ]);

        $pedimentoIds = array_filter((array) ($data['pedimento_ids'] ?? []));
        if ($pedimentoIds !== []) {
            $ownedCount = Pedimento::visiblesPara(Auth::user())->whereIn('id', $pedimentoIds)->count();
            abort_unless($ownedCount === count(array_unique($pedimentoIds)), 403, 'Solo puedes asociar tus propios pedimentos.');
        }

        return $data;
    }

    private function validateDodaForSubmission(Request $request): array
    {
        $data = $this->validateDoda($request);
        $required = $request->validate([
            'aduana_clave' => ['required', 'string', 'max:10'],
            'patente' => ['required', 'string', 'max:20'],
            'numero_operacion' => ['required', 'string', 'max:40'],
            'fecha_operacion' => ['required', 'date'],
            'medio_transporte_clave' => ['required', 'string', 'max:10'],
            'placa_o_identificacion' => ['required', 'string', 'max:80'],
            'pedimento_ids' => ['required', 'array', 'min:1'],
            'pedimento_ids.*' => ['integer', 'exists:pedimentos,id'],
        ]);

        $pedimentoIds = $request->input('pedimento_ids', []);
        $ownedCount = Pedimento::visiblesPara(Auth::user())->whereIn('id', $pedimentoIds)->count();
        abort_unless($ownedCount === count(array_unique($pedimentoIds)), 403, 'Solo puedes asociar tus propios pedimentos.');

        return array_merge($data, $required);
    }

    private function missingRequiredDodaFields(Doda $doda): array
    {
        $fields = [
            'aduana_clave' => 'Aduana',
            'patente' => 'Patente',
            'numero_operacion' => 'Número de operación',
            'fecha_operacion' => 'Fecha de operación',
            'medio_transporte_clave' => 'Medio de transporte',
            'placa_o_identificacion' => 'Placa o identificación',
        ];
        $missing = [];

        foreach ($fields as $field => $label) {
            if (blank($doda->{$field})) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    private function catalogos(): array
    {
        $out = [
            'aduanas' => collect(),
            'medios' => collect(),
        ];

        if (DB::getSchemaBuilder()->hasTable('cat_aduanas')) {
            $out['aduanas'] = DB::table('cat_aduanas')->where('activo', true)->orderBy('denominacion')->get(['clave', 'denominacion as nombre']);
        }

        if (DB::getSchemaBuilder()->hasTable('cat_medios_transporte')) {
            $out['medios'] = DB::table('cat_medios_transporte')->where('activo', true)->orderBy('descripcion')->get(['clave', 'descripcion as nombre']);
        }

        return $out;
    }

    private function authorizeVisible(Doda $doda): void
    {
        $visible = Doda::visiblesPara(Auth::user())->whereKey($doda->id)->exists();
        abort_unless($visible, 403);
    }
}

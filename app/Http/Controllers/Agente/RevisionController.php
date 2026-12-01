<?php

namespace App\Http\Controllers\Agente;

use App\Http\Controllers\Controller;
use App\Models\Cove;
use App\Models\Departamento;
use App\Models\DocumentEvent;
use App\Models\Doda;
use App\Models\Pedimento;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RevisionController extends Controller
{
    public function index(Request $request, string $bandeja = 'pendientes'): View
    {
        $map = [
            'pendientes' => 'enviado',
            'validados' => 'validado',
            'devueltos' => 'devuelto',
            'historial' => null,
        ];

        abort_unless(array_key_exists($bandeja, $map), 404);

        $estatus = $map[$bandeja];
        $tipo = $request->get('tipo', 'todos');
        $departamentoId = $request->get('departamento_id');
        $capturistaId = $request->integer('capturista_id') ?: null;
        $fechaDesde = $request->date('fecha_desde');
        $fechaHasta = $request->date('fecha_hasta');

        $items = $this->collectDocuments(
            $estatus,
            $tipo,
            $departamentoId,
            $bandeja === 'historial' ? 120 : 80,
            $capturistaId,
            $fechaDesde,
            $fechaHasta,
        );
        $departamentos = Departamento::where('activo', true)
            ->when(! Auth::user()->isAdmin(), fn ($q) => $q->where('agente_id', Auth::id()))
            ->orderBy('clave')
            ->get();
        $capturistas = User::where('rol', 'capturista')
            ->when(! Auth::user()->isAdmin(), fn ($q) => $q->where('agente_id', Auth::id()))
            ->orderBy('name')
            ->get(['id', 'name']);

        $titulos = [
            'pendientes' => 'Por revisar',
            'validados' => 'Documentos validados',
            'devueltos' => 'Documentos no validados',
            'historial' => 'Estatus de validación',
        ];

        return view('agente.revisiones.index', [
            'bandeja' => $bandeja,
            'titulo' => $titulos[$bandeja],
            'items' => $items,
            'tipo' => $tipo,
            'estatusFiltro' => $estatus,
            'departamentos' => $departamentos,
            'departamentoId' => $departamentoId,
            'capturistas' => $capturistas,
            'capturistaId' => $capturistaId,
            'fechaDesde' => $fechaDesde?->format('Y-m-d'),
            'fechaHasta' => $fechaHasta?->format('Y-m-d'),
        ]);
    }

    public function show(string $tipo, int $id): View
    {
        $doc = $this->resolve($tipo, $id);
        $doc->loadMissing(['user.departamento']);

        if ($tipo === 'pedimento') {
            $doc->load('partidas');
        } elseif ($tipo === 'cove') {
            $doc->load(['facturas', 'mercancias', 'pedimento']);
        } elseif ($tipo === 'doda') {
            $doc->load('pedimentos');
        }

        return view('agente.revisiones.show', [
            'tipo' => $tipo,
            'doc' => $doc,
        ]);
    }

    public function validar(Request $request, string $tipo, int $id): RedirectResponse
    {
        $doc = $this->resolve($tipo, $id);
        abort_unless($doc->estatus === 'enviado', 422, 'Solo se pueden validar documentos en estatus enviado.');

        $data = $request->validate([
            'dictamen' => ['required', 'in:validado'],
            'observaciones_revision' => ['nullable', 'string', 'max:2000'],
        ], [
            'dictamen.required' => 'Selecciona Válido antes de confirmar la revisión.',
        ]);

        $previousStatus = $doc->estatus;

        DB::transaction(function () use ($doc, $data, $previousStatus) {
            $doc->update([
                'estatus' => 'validado',
                'validado_at' => now(),
                'revisado_por' => Auth::id(),
                'observaciones_revision' => $data['observaciones_revision'] ?? null,
            ]);

            DocumentEvent::create([
                'document_type' => $doc instanceof Pedimento ? 'pedimento' : ($doc instanceof Cove ? 'cove' : 'doda'),
                'document_id' => $doc->id,
                'user_id' => Auth::id(),
                'action' => 'approved',
                'from_status' => $previousStatus,
                'to_status' => 'validado',
                'observations' => $data['observaciones_revision'] ?? null,
            ]);
        });

        return redirect()
            ->route('agente.revisiones.index', 'validados')
            ->with('status', ucfirst($tipo)." {$doc->folio} validado correctamente.");
    }

    public function devolver(Request $request, string $tipo, int $id): RedirectResponse
    {
        $doc = $this->resolve($tipo, $id);
        abort_unless(in_array($doc->estatus, ['enviado', 'validado'], true), 422, 'No se puede devolver este documento.');

        $data = $request->validate([
            'dictamen' => ['required', 'in:devuelto'],
            'observaciones_revision' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'dictamen.required' => 'Selecciona No válido antes de devolver el documento.',
            'observaciones_revision.required' => 'Debes indicar observaciones para devolver el documento.',
        ]);

        $previousStatus = $doc->estatus;

        DB::transaction(function () use ($doc, $data, $previousStatus) {
            $doc->update([
                'estatus' => 'devuelto',
                'validado_at' => null,
                'revisado_por' => Auth::id(),
                'observaciones_revision' => $data['observaciones_revision'],
            ]);

            DocumentEvent::create([
                'document_type' => $doc instanceof Pedimento ? 'pedimento' : ($doc instanceof Cove ? 'cove' : 'doda'),
                'document_id' => $doc->id,
                'user_id' => Auth::id(),
                'action' => 'returned',
                'from_status' => $previousStatus,
                'to_status' => 'devuelto',
                'observations' => $data['observaciones_revision'],
            ]);
        });

        return redirect()
            ->route('agente.revisiones.index', 'pendientes')
            ->with('status', ucfirst($tipo)." {$doc->folio} devuelto con observaciones.");
    }

    private function collectDocuments(
        ?string $estatus,
        string $tipo,
        $departamentoId,
        int $limit,
        ?int $capturistaId = null,
        $fechaDesde = null,
        $fechaHasta = null,
    ) {
        $items = collect();
        $actor = Auth::user();

        $userFilter = function ($q) use ($departamentoId) {
            $q->with('departamento');
            if ($departamentoId) {
                $q->where('departamento_id', $departamentoId);
            }
        };

        $push = function ($docs, string $label, string $key) use ($items) {
            foreach ($docs as $doc) {
                $dept = $doc->user?->departamento;
                $items->push([
                    'tipo' => $label,
                    'tipo_key' => $key,
                    'id' => $doc->id,
                    'folio' => $doc->folio,
                    'estatus' => $doc->estatus,
                    'etiqueta' => $doc->etiquetaEstatus(),
                    'fecha' => $doc->updated_at,
                    'enviado_at' => $doc->enviado_at,
                    'validado_at' => $doc->validado_at ?? null,
                    'capturista' => $doc->user->name ?? '—',
                    'departamento' => $dept ? $dept->clave : '—',
                    'departamento_nombre' => $dept ? $dept->nombre : null,
                    'extra' => match ($key) {
                        'pedimento' => $doc->nombre_operador,
                        'cove' => $doc->emisor_nombre,
                        'doda' => $doc->placa_o_identificacion,
                        default => null,
                    },
                    'url' => route('agente.revisiones.show', [$key, $doc->id]),
                ]);
            }
        };

        $queryLimit = (int) ceil($limit / 3) + 5;

        if ($tipo === 'todos' || $tipo === 'pedimento') {
            $q = Pedimento::with(['user' => $userFilter])->latest();
            if ($estatus) {
                $q->where('estatus', $estatus);
            } else {
                $q->whereIn('estatus', ['validado', 'devuelto']);
            }
            if ($departamentoId) {
                $q->whereHas('user', fn ($u) => $u->where('departamento_id', $departamentoId));
            }
            if ($capturistaId) {
                $q->where('user_id', $capturistaId);
            }
            if ($fechaDesde) {
                $q->whereDate('created_at', '>=', $fechaDesde);
            }
            if ($fechaHasta) {
                $q->whereDate('created_at', '<=', $fechaHasta);
            }
            $q->where(function ($q) use ($actor) {
                if (! $actor->isAdmin()) {
                    $q->where('agente_id', $actor->id);
                }
            });
            $push($q->limit($queryLimit)->get(), 'Pedimento', 'pedimento');
        }

        if ($tipo === 'todos' || $tipo === 'cove') {
            $q = Cove::with(['user' => $userFilter])->latest();
            if ($estatus) {
                $q->where('estatus', $estatus);
            } else {
                $q->whereIn('estatus', ['validado', 'devuelto']);
            }
            if ($departamentoId) {
                $q->whereHas('user', fn ($u) => $u->where('departamento_id', $departamentoId));
            }
            if ($capturistaId) {
                $q->where('user_id', $capturistaId);
            }
            if ($fechaDesde) {
                $q->whereDate('created_at', '>=', $fechaDesde);
            }
            if ($fechaHasta) {
                $q->whereDate('created_at', '<=', $fechaHasta);
            }
            $q->where(function ($q) use ($actor) {
                if (! $actor->isAdmin()) {
                    $q->where('agente_id', $actor->id);
                }
            });
            $push($q->limit($queryLimit)->get(), 'COVE', 'cove');
        }

        if ($tipo === 'todos' || $tipo === 'doda') {
            $q = Doda::with(['user' => $userFilter])->latest();
            if ($estatus) {
                $q->where('estatus', $estatus);
            } else {
                $q->whereIn('estatus', ['validado', 'devuelto']);
            }
            if ($departamentoId) {
                $q->whereHas('user', fn ($u) => $u->where('departamento_id', $departamentoId));
            }
            if ($capturistaId) {
                $q->where('user_id', $capturistaId);
            }
            if ($fechaDesde) {
                $q->whereDate('created_at', '>=', $fechaDesde);
            }
            if ($fechaHasta) {
                $q->whereDate('created_at', '<=', $fechaHasta);
            }
            $q->where(function ($q) use ($actor) {
                if (! $actor->isAdmin()) {
                    $q->where('agente_id', $actor->id);
                }
            });
            $push($q->limit($queryLimit)->get(), 'DODA', 'doda');
        }

        return $items->sortByDesc(fn ($i) => $i['fecha'])->values()->take($limit);
    }

    private function resolve(string $tipo, int $id)
    {
        $actor = Auth::user();
        $query = match ($tipo) {
            'pedimento' => Pedimento::visiblesPara($actor),
            'cove' => Cove::visiblesPara($actor),
            'doda' => Doda::visiblesPara($actor),
            default => abort(404),
        };

        return $query->findOrFail($id);
    }
}

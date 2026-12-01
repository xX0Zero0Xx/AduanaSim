<?php

namespace App\Http\Controllers\Agente;

use App\Http\Controllers\Controller;
use App\Models\Cove;
use App\Models\Departamento;
use App\Models\DocumentEvent;
use App\Models\Doda;
use App\Models\Pedimento;
use App\Models\User;
use App\Services\ValidadorIa;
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

        $evento = $tipo === 'pedimento' && $doc->estatus === 'enviado' ? $this->ultimoEvento($doc) : null;

        return view('agente.revisiones.show', [
            'tipo' => $tipo,
            'doc' => $doc,
            'eventoId' => $evento?->id ?? 0,
            'dictamen' => $this->esDictamen($evento) ? $evento : null,
        ]);
    }

    public function validar(ValidadorIa $ia, string $tipo, int $id): RedirectResponse
    {
        $doc = $this->resolve($tipo, $id);
        abort_unless($doc->estatus === 'enviado', 409, 'Este documento ya no está pendiente.');
        $doc->load(match ($tipo) {
            'pedimento' => ['partidas'],
            'cove' => ['facturas', 'mercancias', 'pedimento'],
            'doda' => ['pedimentos'],
        });
        $archivo = $doc instanceof Pedimento ? $doc->aiDocuments()->orderByDesc('id')->first() : null;
        $adjunto = null;
        if ($archivo) {
            $bytes = \Illuminate\Support\Facades\Storage::disk('local')->get($archivo->path);
            if ($bytes === null) {
                throw \Illuminate\Validation\ValidationException::withMessages(['ia' => 'No se pudo leer la evidencia adjunta.']);
            }
            $adjunto = ['inlineData' => ['mimeType' => $archivo->mime_type, 'data' => base64_encode($bytes)]];
        }
        $contenido = $doc->makeHidden(['observaciones_revision'])->toJson(JSON_UNESCAPED_UNICODE);
        try {
            $resultado = $ia->revisar($tipo, ['text' => $contenido], $adjunto);
        } catch (\Illuminate\Validation\ValidationException $error) {
            return redirect()->route('agente.revisiones.show', [$tipo, $id])->withErrors($error->errors());
        }
        $estado = $resultado['valido'] ? 'validado' : 'devuelto';

        DB::transaction(function () use ($doc, $resultado, $tipo, $estado, $archivo) {
            $actual = $doc->newQuery()->visiblesPara(Auth::user())->lockForUpdate()->findOrFail($doc->id);
            abort_unless($actual->estatus === 'enviado' && $doc->getRawOriginal('updated_at') === $actual->getRawOriginal('updated_at'),
                409, 'El documento cambió durante la revisión. Actualiza el historial.');
            if ($actual instanceof Pedimento) {
                abort_unless($actual->aiDocuments()->orderByDesc('id')->value('id') === $archivo?->id,
                    409, 'Se adjuntó otra evidencia durante la revisión. Vuelve a validar con IA.');
            }
            $archivo?->update(['analysis' => $resultado['observaciones'], 'analyzed_by' => Auth::id(), 'analyzed_at' => now()]);
            if ($actual instanceof Pedimento) {
                DocumentEvent::create([
                    'document_type' => 'pedimento', 'document_id' => $doc->id, 'user_id' => Auth::id(),
                    'action' => $resultado['valido'] ? 'ia_favorable' : 'ia_con_hallazgos',
                    'from_status' => 'enviado', 'to_status' => 'enviado', 'observations' => $resultado['observaciones'],
                ]);
                return;
            }
            $actual->update([
                'estatus' => $estado,
                'validado_at' => $resultado['valido'] ? now() : null,
                'revisado_por' => Auth::id(),
                'observaciones_revision' => $resultado['observaciones'],
            ]);
            DocumentEvent::create([
                'document_type' => $tipo, 'document_id' => $doc->id, 'user_id' => Auth::id(),
                'action' => $resultado['valido'] ? 'approved' : 'returned',
                'from_status' => 'enviado', 'to_status' => $estado, 'observations' => $resultado['observaciones'],
            ]);
        });

        return redirect()->route('agente.revisiones.show', [$tipo, $id])
            ->with('status', $tipo === 'pedimento' ? 'Análisis listo. Revisa los hallazgos y decide si apruebas o devuelves el pedimento.' : "Dictamen de IA: {$estado}.");
    }

    private function ultimoEvento(Pedimento $doc): ?DocumentEvent
    {
        return DocumentEvent::where('document_type', 'pedimento')->where('document_id', $doc->id)->latest('id')->first();
    }

    private function esDictamen(?DocumentEvent $ultimo): bool
    {
        return $ultimo && in_array($ultimo->action, ['ia_favorable', 'ia_con_hallazgos'], true);
    }

    public function resolverPedimento(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'decision' => 'required|in:aprobar,devolver',
            'mensaje' => 'nullable|required_if:decision,devolver|string|max:2000',
            'dictamen_id' => 'nullable|required_if:decision,aprobar|integer',
            'evento_id' => 'required_without:dictamen_id|integer|min:0',
        ]);

        DB::transaction(function () use ($data, $id) {
            $doc = Pedimento::visiblesPara(Auth::user())->lockForUpdate()->findOrFail($id);
            $evento = $this->ultimoEvento($doc);
            $dictamen = $this->esDictamen($evento) ? $evento : null;
            $vigente = isset($data['dictamen_id'])
                ? $dictamen && $dictamen->id === (int) $data['dictamen_id']
                : ! $dictamen && ($evento?->id ?? 0) === (int) $data['evento_id'];
            abort_unless($doc->estatus === 'enviado' && $vigente,
                409, 'El expediente cambió. Abre de nuevo el pedimento y revisa el dictamen vigente.');

            $aprobado = $data['decision'] === 'aprobar';
            $estado = $aprobado ? 'validado' : 'devuelto';
            $mensaje = trim($data['mensaje'] ?? '');
            $notas = ($mensaje !== '' ? "Mensaje del agente:\n{$mensaje}\n\n" : '').($dictamen ? "Hallazgos de IA:\n".$dictamen->observations : "Devolución manual sin dictamen de IA.");
            $doc->update([
                'estatus' => $estado, 'validado_at' => $aprobado ? now() : null,
                'revisado_por' => Auth::id(), 'observaciones_revision' => $notas,
            ]);
            DocumentEvent::create([
                'document_type' => 'pedimento', 'document_id' => $id, 'user_id' => Auth::id(),
                'action' => $aprobado ? 'approved' : 'returned', 'from_status' => 'enviado',
                'to_status' => $estado, 'observations' => $notas,
            ]);
        });

        return redirect()->route('agente.revisiones.show', ['pedimento', $id])
            ->with('status', $data['decision'] === 'aprobar' ? 'Pedimento aprobado.' : 'Pedimento devuelto al capturista con tus observaciones.');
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

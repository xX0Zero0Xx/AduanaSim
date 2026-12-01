<?php

use App\Http\Controllers\Agente\AnalisisController;
use App\Http\Controllers\Agente\DepartamentoController;
use App\Http\Controllers\Agente\RevisionController;
use App\Http\Controllers\Agente\UsuarioController;
use App\Http\Controllers\Capturista\CoveController;
use App\Http\Controllers\Capturista\DodaController;
use App\Http\Controllers\Capturista\HistorialController;
use App\Http\Controllers\Capturista\PedimentoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Models\Cove;
use App\Models\Departamento;
use App\Models\Doda;
use App\Models\Pedimento;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        $stats = null;
        $historialItems = collect();
        $iaDocuments = [
            'pedimento' => collect(),
            'cove' => collect(),
            'doda' => collect(),
        ];

        if ($user->isCapturista()) {
            $stats = [
                'borradores' => Pedimento::visiblesPara($user)->where('estatus', 'borrador')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'borrador')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'borrador')->count(),
                'enviados' => Pedimento::visiblesPara($user)->where('estatus', 'enviado')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'enviado')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'enviado')->count(),
                'validados' => Pedimento::visiblesPara($user)->where('estatus', 'validado')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'validado')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'validado')->count(),
            ];

            // Historial unificado (misma pestaña del panel)
            Pedimento::visiblesPara($user)->latest()->limit(40)->get()->each(function ($doc) use ($historialItems) {
                $historialItems->push([
                    'tipo' => 'Pedimento',
                    'folio' => $doc->folio,
                    'estatus' => $doc->estatus,
                    'etiqueta' => $doc->etiquetaEstatus(),
                    'fecha' => $doc->updated_at,
                    'url' => route('capturista.pedimentos.show', $doc),
                    'extra' => $doc->nombre_operador,
                ]);
            });
            Cove::visiblesPara($user)->latest()->limit(40)->get()->each(function ($doc) use ($historialItems) {
                $historialItems->push([
                    'tipo' => 'COVE',
                    'folio' => $doc->folio,
                    'estatus' => $doc->estatus,
                    'etiqueta' => $doc->etiquetaEstatus(),
                    'fecha' => $doc->updated_at,
                    'url' => route('capturista.coves.show', $doc),
                    'extra' => $doc->emisor_nombre,
                ]);
            });
            Doda::visiblesPara($user)->latest()->limit(40)->get()->each(function ($doc) use ($historialItems) {
                $historialItems->push([
                    'tipo' => 'DODA',
                    'folio' => $doc->folio,
                    'estatus' => $doc->estatus,
                    'etiqueta' => $doc->etiquetaEstatus(),
                    'fecha' => $doc->updated_at,
                    'url' => route('capturista.dodas.show', $doc),
                    'extra' => $doc->transporte_identificacion ?? null,
                ]);
            });
            $historialItems = $historialItems->sortByDesc(fn ($i) => $i['fecha'])->values();
        }

        $agentHistorial = collect();
        $agentDepartamentos = collect();
        if ($user->isAgente() || $user->isAdmin()) {
            $iaDocumentGroups = [
                [
                    'tipo' => 'pedimento',
                    'etiqueta' => 'Pedimento',
                    'documentos' => Pedimento::visiblesPara($user)->where('estatus', 'enviado')
                        ->with(['user:id,name', 'departamento:id,clave,nombre'])
                        ->latest()->limit(50)->get(['id', 'folio', 'user_id', 'departamento_id']),
                ],
                [
                    'tipo' => 'cove',
                    'etiqueta' => 'COVE',
                    'documentos' => Cove::visiblesPara($user)->where('estatus', 'enviado')
                        ->with(['user:id,name', 'departamento:id,clave,nombre'])
                        ->latest()->limit(50)->get(['id', 'folio', 'user_id', 'departamento_id']),
                ],
                [
                    'tipo' => 'doda',
                    'etiqueta' => 'DODA',
                    'documentos' => Doda::visiblesPara($user)->where('estatus', 'enviado')
                        ->with(['user:id,name', 'departamento:id,clave,nombre'])
                        ->latest()->limit(50)->get(['id', 'folio', 'user_id', 'departamento_id']),
                ],
            ];
            $iaDocuments = collect($iaDocumentGroups)->flatMap(fn (array $group) => $group['documentos']->map(
                fn ($documento) => [
                    'valor' => $group['tipo'].':'.$documento->id,
                    'tipo' => $group['etiqueta'],
                    'folio' => $documento->folio,
                    'departamento_id' => $documento->departamento_id === null
                        ? 'sin-departamento'
                        : (string) $documento->departamento_id,
                    'departamento' => $documento->departamento
                        ? $documento->departamento->clave.' — '.$documento->departamento->nombre
                        : 'Sin departamento',
                    'capturista_id' => (string) $documento->user_id,
                    'capturista' => $documento->user?->name ?? 'Capturista no disponible',
                ]
            ))->values();
            $agentStats = [
                'pendientes' => Pedimento::visiblesPara($user)->where('estatus', 'enviado')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'enviado')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'enviado')->count(),
                'validados' => Pedimento::visiblesPara($user)->where('estatus', 'validado')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'validado')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'validado')->count(),
                'devueltos' => Pedimento::visiblesPara($user)->where('estatus', 'devuelto')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'devuelto')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'devuelto')->count(),
            ];

            // Historial rápido (solo validado / devuelto) para la pestaña del panel
            $pushHist = function ($docs, string $label, string $key) use ($agentHistorial) {
                foreach ($docs as $doc) {
                    $dept = $doc->user?->departamento;
                    $agentHistorial->push([
                        'tipo' => $label,
                        'folio' => $doc->folio,
                        'estatus' => $doc->estatus,
                        'etiqueta' => $doc->etiquetaEstatus(),
                        'capturista' => $doc->user->name ?? '—',
                        'departamento' => $dept->clave ?? '—',
                        'url' => route('agente.revisiones.show', [$key, $doc->id]),
                        'fecha' => $doc->updated_at,
                    ]);
                }
            };
            $userWith = method_exists(User::class, 'departamento') && Schema::hasColumn('users', 'departamento_id')
                ? ['user.departamento']
                : ['user'];
            $pushHist(Pedimento::visiblesPara($user)->with($userWith)->whereIn('estatus', ['validado', 'devuelto'])->latest()->limit(30)->get(), 'Pedimento', 'pedimento');
            $pushHist(Cove::visiblesPara($user)->with($userWith)->whereIn('estatus', ['validado', 'devuelto'])->latest()->limit(30)->get(), 'COVE', 'cove');
            $pushHist(Doda::visiblesPara($user)->with($userWith)->whereIn('estatus', ['validado', 'devuelto'])->latest()->limit(30)->get(), 'DODA', 'doda');
            $agentHistorial = $agentHistorial->sortByDesc(fn ($i) => $i['fecha'])->values()->take(40);
            $agentDepartamentos = Departamento::where('activo', true)
                ->when(! $user->isAdmin(), fn ($q) => $q->where('agente_id', $user->id))
                ->orderBy('clave')
                ->get();
        } else {
            $agentStats = null;
        }

        return view('dashboard', [
            'user' => $user,
            'registeredUserCount' => $user->isAdmin() ? User::query()->count() : null,
            'stats' => $stats,
            'historialItems' => $historialItems,
            'agentStats' => $agentStats ?? null,
            'agentHistorial' => $agentHistorial ?? collect(),
            'agentDepartamentos' => $agentDepartamentos ?? collect(),
            'iaDocuments' => $iaDocuments,
        ]);
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::post('/usuarios', [UserController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UserController::class, 'update'])->name('usuarios.update');
        Route::patch('/usuarios/{usuario}/suspend', [UserController::class, 'suspend'])->name('usuarios.suspend');
        Route::patch('/usuarios/{usuario}/activate', [UserController::class, 'activate'])->name('usuarios.activate');
        Route::delete('/usuarios/{usuario}', [UserController::class, 'destroy'])->name('usuarios.destroy');
    });

    // Agente — revisión y organización
    Route::middleware('role:agente,admin')->prefix('agente')->name('agente.')->group(function () {
        Route::get('/revisiones/{bandeja}', [RevisionController::class, 'index'])
            ->whereIn('bandeja', ['pendientes', 'validados', 'devueltos', 'historial'])
            ->name('revisiones.index');
        Route::get('/revisiones', fn () => redirect()->route('agente.revisiones.index', 'pendientes'));
        Route::get('/documento/{tipo}/{id}', [RevisionController::class, 'show'])
            ->whereIn('tipo', ['pedimento', 'cove', 'doda'])
            ->name('revisiones.show');
        Route::post('/documento/{tipo}/{id}/validar', [RevisionController::class, 'validar'])
            ->whereIn('tipo', ['pedimento', 'cove', 'doda'])
            ->name('revisiones.validar');
        Route::post('/documento/{tipo}/{id}/devolver', [RevisionController::class, 'devolver'])
            ->whereIn('tipo', ['pedimento', 'cove', 'doda'])
            ->name('revisiones.devolver');

        // Usuarios capturista + departamentos
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        // Agente no elimina usuarios
        // Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
        Route::post('/departamentos', [DepartamentoController::class, 'store'])->name('departamentos.store');
        Route::put('/departamentos/{departamento}', [DepartamentoController::class, 'update'])->name('departamentos.update');

        // El análisis IA queda protegido por el rol y consulta el documento desde el scope de su agente.
        Route::post('/documentos/analizar-ia', [AnalisisController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('documentos.analisis-ia');
    });

    // Capturista (+ admin/agente para supervisión)
    Route::middleware('role:capturista,admin')->prefix('capturista')->name('capturista.')->group(function () {
        Route::get('pedimentos/lookup', [PedimentoController::class, 'lookup'])->name('pedimentos.lookup');
        Route::resource('pedimentos', PedimentoController::class);
        Route::post('pedimentos/{pedimento}/enviar', [PedimentoController::class, 'enviar'])->name('pedimentos.enviar');
        Route::get('pedimentos/{pedimento}/pdf/{formato?}', [PedimentoController::class, 'pdf'])->name('pedimentos.pdf');
        Route::get('coves/{cove}/pdf', [CoveController::class, 'pdf'])->name('coves.pdf');
        Route::get('dodas/{doda}/pdf', [DodaController::class, 'pdf'])->name('dodas.pdf');

        Route::resource('coves', CoveController::class);
        Route::post('coves/{cove}/enviar', [CoveController::class, 'enviar'])->name('coves.enviar');

        Route::resource('dodas', DodaController::class);
        Route::post('dodas/{doda}/enviar', [DodaController::class, 'enviar'])->name('dodas.enviar');

        Route::get('historial', [HistorialController::class, 'index'])->name('historial.index');
    });
});

require __DIR__.'/auth.php';
